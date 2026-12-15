<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Kunjungan;
use Carbon\Carbon;

class CheckExpiredKunjungan extends Command
{
    // Nama command untuk dijalankan di scheduler
    protected $signature = 'kunjungan:check-expired';
    protected $description = 'Membatalkan jadwal kunjungan yang sudah melewati tanggal target';

    public function handle()
    {
        // Cari kunjungan yang statusnya masih 'Terjadwal' tapi tanggalnya udah lewat dari sekarang
        $expiredKunjungans = Kunjungan::where('status', 'Terjadwal')
            ->where('tanggal', '<', Carbon::now())
            ->get();

        $count = 0;
        foreach ($expiredKunjungans as $kunjungan) {
            $kunjungan->update(['status' => 'Batal']);
            $count++;
            
         
        }

        $this->info("Berhasil membatalkan {$count} kunjungan kadaluarsa.");
    }
}