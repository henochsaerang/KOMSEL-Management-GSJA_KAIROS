<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Kunjungan;
use App\Models\User;
use App\Services\OldApiService;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class ExportEvaluasiPaper extends Command
{
    protected $signature = 'paper:export-evaluasi';
    protected $description = 'Export data evaluasi paper hybrid scheduling (SD, Jain Index, Starvation, SR)';

    public function handle(OldApiService $apiService)
    {
        $startDate = Carbon::create(2026, 5, 10)->startOfDay();
        $endDate   = Carbon::create(2026, 8, 11)->endOfDay();

        $this->info("Menarik data evaluasi periode: 10 Mei 2026 s/d 11 Agustus 2026...");

        // Ambil Data Jemaat dari Cache/API
        $jemaatList = collect(Cache::remember('api_jemaat_list_v2', 3600, fn() => $apiService->getAllJemaat() ?: []));
        $jemaatMap = $jemaatList->keyBy('id');

        // =========================================================================
        // BAGIAN A: BEBAN KERJA PER LEADER (Untuk SD & Jain's Fairness Index)
        // =========================================================================
        $kunjunganSelesai = Kunjungan::whereBetween('tanggal', [$startDate, $endDate])
            ->where('status', 'Selesai')
            ->get();

        $workloadPerLeader = $kunjunganSelesai->groupBy('pic_id')->map(function ($items, $picId) {
            $picUser = User::find($picId);
            return [
                'leader_id' => $picId,
                'leader_name' => $picUser ? $picUser->name : 'ID '.$picId,
                'total_kunjungan_selesai' => $items->count(),
            ];
        });

        // Simpan CSV Bagian A
        $csvA = "Leader ID,Nama Leader,Total Kunjungan Selesai\n";
        foreach ($workloadPerLeader as $row) {
            $csvA .= "{$row['leader_id']},\"{$row['leader_name']}\",{$row['total_kunjungan_selesai']}\n";
        }
        file_put_contents(storage_path('app/evaluasi_A_workload_leaders.csv'), $csvA);
        $this->info("✓ File A (Workload Leaders) selesai dibuat: storage/app/evaluasi_A_workload_leaders.csv");


        // =========================================================================
        // BAGIAN B: DAFTAR KUNJUNGAN & AGING KETIKA DIPROSES
        // =========================================================================
        $csvB = "Kunjungan ID,Anonim Jemaat ID,Tanggal Kunjungan,Bulan Terlewat,Skor Aging,Kategori\n";
        $agingDistribution = [0 => 0, 10 => 0, 20 => 0, 30 => 0, 40 => 0, 50 => 0, 60 => 0, 70 => 0];

        foreach ($kunjunganSelesai as $visit) {
            $tglKunjungan = Carbon::parse($visit->tanggal);

            // Cari kunjungan SEBELUM kunjungan ini untuk hitung aging saat itu
            $prevVisit = Kunjungan::where('member_id', $visit->member_id)
                ->where('status', 'Selesai')
                ->where('tanggal', '<', $visit->tanggal)
                ->orderBy('tanggal', 'desc')
                ->first();

            if ($prevVisit) {
                $diffMonths = Carbon::parse($prevVisit->tanggal)->diffInMonths($tglKunjungan);
                $skorAging = min($diffMonths * 10, 70);
                $kategori = 'Pernah Dikunjungi';
            } else {
                $diffMonths = 'N/A';
                $skorAging = 70;
                $kategori = 'Belum Pernah';
            }

            // Catat distribusi
            if (isset($agingDistribution[$skorAging])) {
                $agingDistribution[$skorAging]++;
            }

            $anonId = "Jemaat_" . substr(md5($visit->member_id), 0, 6);
            $csvB .= "{$visit->id},{$anonId},{$tglKunjungan->format('Y-m-d')},{$diffMonths},{$skorAging},{$kategori}\n";
        }
        file_put_contents(storage_path('app/evaluasi_B_kunjungan_aging.csv'), $csvB);
        $this->info("✓ File B (Kunjungan & Aging) selesai dibuat: storage/app/evaluasi_B_kunjungan_aging.csv");


        // =========================================================================
        // BAGIAN C: SNAPSHOT STARVATION RATE POPULASI JEMAAT (Awal vs Akhir)
        // =========================================================================
        $csvC = "Anonim Jemaat ID,Komsel ID,Aging_Awal_Mei_2026,Skor_Awal_Mei,Starved_Awal,Aging_Akhir_Agustus_2026,Skor_Akhir_Agustus,Starved_Akhir\n";
        
        $totalJemaatAktif = 0;
        $starvedAwalCount = 0;
        $starvedAkhirCount = 0;

        foreach ($jemaatList as $jemaat) {
            $j = (object)$jemaat;
            if (empty($j->id) || empty($j->komsel_id)) continue;

            $totalJemaatAktif++;
            $anonId = "Jemaat_" . substr(md5($j->id), 0, 6);

            // 1. Snapshot Titik Awal (10 Mei 2026)
            $visitBeforeStart = Kunjungan::where('member_id', $j->id)
                ->where('status', 'Selesai')
                ->where('tanggal', '<', $startDate)
                ->orderBy('tanggal', 'desc')
                ->first();

            if ($visitBeforeStart) {
                $agingAwal = Carbon::parse($visitBeforeStart->tanggal)->diffInMonths($startDate);
                $skorAwal = min($agingAwal * 10, 70);
            } else {
                $agingAwal = 7; // Asumsi >= 7 bulan belum pernah
                $skorAwal = 70;
            }
            $isStarvedAwal = ($skorAwal >= 70) ? 1 : 0;
            if ($isStarvedAwal) $starvedAwalCount++;

            // 2. Snapshot Titik Akhir (11 Agustus 2026)
            $visitBeforeEnd = Kunjungan::where('member_id', $j->id)
                ->where('status', 'Selesai')
                ->where('tanggal', '<=', $endDate)
                ->orderBy('tanggal', 'desc')
                ->first();

            if ($visitBeforeEnd) {
                $agingAkhir = Carbon::parse($visitBeforeEnd->tanggal)->diffInMonths($endDate);
                $skorAkhir = min($agingAkhir * 10, 70);
            } else {
                $agingAkhir = 7;
                $skorAkhir = 70;
            }
            $isStarvedAkhir = ($skorAkhir >= 70) ? 1 : 0;
            if ($isStarvedAkhir) $starvedAkhirCount++;

            $csvC .= "{$anonId},{$j->komsel_id},{$agingAwal},{$skorAwal},{$isStarvedAwal},{$agingAkhir},{$skorAkhir},{$isStarvedAkhir}\n";
        }
        file_put_contents(storage_path('app/evaluasi_C_starvation_rate_populasi.csv'), $csvC);
        $this->info("✓ File C (Snapshot Populasi SR) selesai dibuat: storage/app/evaluasi_C_starvation_rate_populasi.csv");

        // =========================================================================
        // SUMMARY OUTPUT DI TERMINAL
        // =========================================================================
        $this->newLine();
        $this->info("=== RINGKASAN DATA EVALUASI ===");
        $this->line("1. Total Kunjungan Selesai: " . $kunjunganSelesai->count());
        $this->line("2. Total Jemaat Dianalisis: " . $totalJemaatAktif);
        $srAwal = $totalJemaatAktif > 0 ? round(($starvedAwalCount / $totalJemaatAktif) * 100, 2) : 0;
        $srAkhir = $totalJemaatAktif > 0 ? round(($starvedAkhirCount / $totalJemaatAktif) * 100, 2) : 0;
        $this->line("3. Starvation Rate Awal (Mei 2026)  : {$srAwal}% ({$starvedAwalCount} jemaat)");
        $this->line("4. Starvation Rate Akhir (Agu 2026) : {$srAkhir}% ({$starvedAkhirCount} jemaat)");
        $this->newLine();
        $this->info("Rekap Distribusi Aging Kunjungan (Poin B):");
        foreach ($agingDistribution as $skor => $jml) {
            $this->line(" - Skor {$skor} Poin : {$jml} kunjungan");
        }
    }
}