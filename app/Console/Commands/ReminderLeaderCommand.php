<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Schedule;
use App\Services\FonnteService;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReminderLeaderCommand extends Command
{
    // Nama perintah untuk dieksekusi di terminal atau scheduler
    protected $signature = 'app:reminder-leader';
    protected $description = 'Kirim reminder WA ke leader 20 menit sebelum ibadah komsel dimulai';

    public function handle()
    {
        // Pastikan timezone sesuai dengan server/lokasi ibadah
        $now = Carbon::now('Asia/Makassar');
        
        // Cari jam yang tepat 20 menit dari sekarang (format H:i)
        $targetTime = $now->copy()->addMinutes(20)->format('H:i');
        $today = $now->format('Y-m-d');

        // Cari jadwal hari ini yang jamnya match dan status masih Menunggu
        $schedules = Schedule::where('tanggal', $today)
            ->where('time', 'LIKE', $targetTime . '%')
            ->where('status', 'Menunggu')
            ->get();

        if ($schedules->isEmpty()) {
            return; // Tidak ada jadwal dalam 20 menit ke depan, hentikan eksekusi
        }

        // Ambil data leader dari Cache persis seperti cara di KomselController
        $leaders = Cache::get('api_leader_list_v2', []);

        foreach ($schedules as $schedule) {
            $targetLeaderPhone = null;
            $leaderName = 'Leader';

            // Cari leader yang pegang komsel_id jadwal ini
            foreach ($leaders as $leader) {
                $l = (array) $leader;
                $ks = $l['komsels'] ?? [];
                if (is_string($ks)) $ks = json_decode($ks, true);
                
                if (is_array($ks) && in_array((int)$schedule->komsel_id, array_map('intval', $ks))) {
                    $targetLeaderPhone = $l['no_hp'] ?? null;
                    $leaderName = $l['nama'] ?? $l['name'] ?? 'Leader';
                    break; // Kalau udah ketemu 1 leader, stop pencarian untuk komsel ini
                }
            }

            // Jika nomor HP ditemukan, kirim pesan Fonnte
            if ($targetLeaderPhone) {
                $pesan = "*REMINDER JADWAL KOMSEL*\n\nShalom Kak {$leaderName}, ibadah akan dimulai 20 menit lagi pada pukul " . \Carbon\Carbon::parse($schedule->time)->format('H:i') . " WITA.\n\nJangan lupa untuk segera masuk ke aplikasi dan mengubah status jadwal menjadi *Berlangsung* saat ibadah dimulai, dan *Selesai* beserta laporannya setelah ibadah selesai.\n\nTuhan Yesus Memberkati!";
                
                FonnteService::send($targetLeaderPhone, $pesan);
                Log::info("Reminder WA Fonnte terkirim ke {$leaderName} ({$targetLeaderPhone}) untuk jadwal Komsel ID {$schedule->komsel_id}");
            }
        }
    }
}