<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\JadwalPrioritas;
use App\Models\Kunjungan;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use App\Services\OldApiService;

class GeneratePrioritySchedule extends Command
{
    protected $signature = 'kunjungan:generate-priority';
    protected $description = 'Generate skor prioritas jemaat (Fase 1: Weighted Priority & Aging)';

    public function handle()
    {
        JadwalPrioritas::where('status_jadwal', 'Menunggu')->delete();

        // Panggil OldApiService biar kalau cache kosong, dia otomatis nembak API lagi
        $apiService = app(OldApiService::class);

        // Tarik sumber daya dari API cache / tembak langsung
        $jemaatList = collect(Cache::remember('api_jemaat_list_v2', 3600, fn() => $apiService->getAllJemaat() ?: []));
        $leaderList = collect(Cache::remember('api_leader_list_v2', 3600, fn() => $apiService->getAllLeaders() ?: []));
        
        // Buat array kumpulan ID Leader biar nyarinya sat-set
        $leaderIds = $leaderList->pluck('id')->toArray();
        
        $now = Carbon::now();
        $count = 0;

        foreach ($jemaatList as $jemaat) {
            $j = (object)$jemaat;
            
            // SKIP MUTLAK: Jika data jemaat kosong ATAU Jemaat tersebut adalah seorang Leader!
            if (empty($j->id) || empty($j->komsel_id) || in_array($j->id, $leaderIds)) {
                continue; 
            }

            $skorUrgensi = 0;
            $kategori = 'Pastoral';
            $akumulasiAging = 0;
            $isUltah = false;

            // Logika Hard Priority (Ulang Tahun)
            if (!empty($j->tgl_lahir)) {
                try {
                    $tglLahir = Carbon::parse($j->tgl_lahir);
                    $ultahTahunIni = Carbon::create($now->year, $tglLahir->month, $tglLahir->day);
                    
                    if ($ultahTahunIni->isCurrentWeek()) {
                        $skorUrgensi = 80;
                        $kategori = 'Ultah';
                        $isUltah = true;
                    }
                } catch (\Exception $e) {}
            }

            // Logika Soft Priority (Aging Pastoral)
            if (!$isUltah) {
                $kunjunganTerakhir = Kunjungan::where('member_id', $j->id)
                    ->where('status', 'Selesai')
                    ->orderBy('tanggal', 'desc')
                    ->first();

                if ($kunjunganTerakhir) {
                    $bulanTerlewat = Carbon::parse($kunjunganTerakhir->tanggal)->diffInMonths($now);
                    $akumulasiAging = $bulanTerlewat * 10;
                } else {
                    $akumulasiAging = 70; 
                    $kategori = 'Belum Pernah';
                }

                $skorUrgensi = min($akumulasiAging, 70);
            }

            // Insert ke tabel
            if ($skorUrgensi > 0) {
                JadwalPrioritas::create([
                    'member_id' => $j->id,
                    'komsel_id' => $j->komsel_id,
                    'skor_urgensi' => $skorUrgensi,
                    'kategori' => $kategori,
                    'akumulasi_aging' => $akumulasiAging,
                    'status_jadwal' => 'Menunggu'
                ]);
                $count++;
            }
        }

        $this->info("Mantap! Berhasil meng-generate {$count} antrean jadwal prioritas jemaat murni (Leader di-skip!).");
    }
}