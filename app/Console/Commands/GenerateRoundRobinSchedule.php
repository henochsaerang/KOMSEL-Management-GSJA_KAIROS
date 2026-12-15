<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\JadwalPrioritas;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Services\OldApiService;

class GenerateRoundRobinSchedule extends Command
{
    protected $signature = 'kunjungan:generate-round-robin';
    protected $description = 'Fase 2: Distribusi Round-Robin per Leader_ID (Pohon & Serangga)';

    public function handle()
    {
        // Bersihkan rekomendasi lama biar segar tiap minggu
        JadwalPrioritas::where('status_jadwal', 'Direkomendasikan')->delete();

        // Panggil OldApiService biar otomatis narik API kalau cache kosong
        $apiService = app(OldApiService::class);
        $leaderList = collect(Cache::remember('api_leader_list_v2', 3600, fn() => $apiService->getAllLeaders() ?: []));
        
        foreach ($leaderList as $leader) {
            $l = (object)$leader;
            $leaderId = $l->id;
            $komsels = is_string($l->komsels) ? json_decode($l->komsels, true) : (array)($l->komsels ?? []);
            
            if (empty($komsels)) continue;

            $antreanPerKomsel = [];
            foreach ($komsels as $kId) {
                // Ambil jemaat 'Menunggu' yang BELUM dikunjungi 'Selesai' di tabel kunjungans
                $members = JadwalPrioritas::where('komsel_id', $kId)
                    ->where('status_jadwal', 'Menunggu')
                    ->whereNull('leader_id') // Baris master
                    ->whereNotExists(function ($query) use ($kId) {
                        $query->select(DB::raw(1))
                              ->from('kunjungans')
                              ->whereColumn('kunjungans.member_id', 'jadwal_prioritas.member_id')
                              ->where('kunjungans.status', 'Selesai');
                    })
                    ->orderByDesc('skor_urgensi')
                    ->orderByDesc('akumulasi_aging') // Sorting lapis 2
                    ->orderBy('id', 'asc')           // Sorting lapis 3 mutlak
                    ->get();

                if ($members->count() > 0) {
                    $antreanPerKomsel[$kId] = $members->toArray();
                }
            }

            if (empty($antreanPerKomsel)) continue;

            // Sorting Komsel berdasarkan skor jemaat tertinggi
            uasort($antreanPerKomsel, fn($a, $b) => $b[0]['skor_urgensi'] <=> $a[0]['skor_urgensi']);

            $komselKeys = array_keys($antreanPerKomsel);
            $totalKomsel = count($komselKeys);
            $terpilih = 0;
            $idx = 0;

            while ($terpilih < 3) {
                $semuaKosong = true;
                foreach ($komselKeys as $key) {
                    if (count($antreanPerKomsel[$key]) > 0) $semuaKosong = false;
                }
                if ($semuaKosong) break;

                $kId = $komselKeys[$idx % $totalKomsel];
                
                if (count($antreanPerKomsel[$kId]) > 0) {
                    $dataMaster = array_shift($antreanPerKomsel[$kId]);
                    
                    // Buat baris rekomendasi spesifik untuk Leader ini
                    JadwalPrioritas::create([
                        'leader_id' => $leaderId,
                        'member_id' => $dataMaster['member_id'],
                        'komsel_id' => $dataMaster['komsel_id'],
                        'skor_urgensi' => $dataMaster['skor_urgensi'],
                        'kategori' => $dataMaster['kategori'],
                        'akumulasi_aging' => $dataMaster['akumulasi_aging'],
                        'status_jadwal' => 'Direkomendasikan'
                    ]);
                    $terpilih++;
                }
                $idx++;
            }
        }

        $this->info("Rill! Rekomendasi per Leader/Partner berhasil di-generate secara terpisah.");
    }
}