<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class FonnteService 
{
    /**
     * Kirim pesan WhatsApp via Fonnte
     * 
     * @param string|array $target Single nomor HP atau Array kumpulan nomor HP
     * @param string $message Isi pesan WhatsApp
     * @return array|null
     */
    public static function send($target, string $message): ?array
    {
        // Mengambil token dari config (dengan fallback env)
        $token = config('services.fonnte.token') ?? env('FONNTE_TOKEN');

        // 1. Sanitasi & Filter Nomor Telepon Valid (Minimal 10 digit)
        if (is_array($target)) {
            $formattedTargets = array_map(function($number) {
                // Hapus semua karakter selain angka (spasi, strip, +)
                return preg_replace('/[^0-9]/', '', (string) $number);
            }, $target);

            // Menyaring nomor dummy/sampah yang kurang dari 10 digit
            $validTargets = array_filter($formattedTargets, function($number) {
                return strlen($number) >= 10;
            });

            // Gabungkan nomor-nomor valid dengan pemisah koma
            $target = implode(',', $validTargets);
        } else {
            $target = preg_replace('/[^0-9]/', '', (string) $target);
            if (strlen($target) < 10) {
                $target = '';
            }
        }

        // Jika tidak ada nomor target yang valid, hentikan eksekusi secara aman
        if (empty($target)) {
            Log::warning('Fonnte: Pengiriman dibatalkan, tidak ada nomor target yang valid (min 10 digit).');
            return null;
        }

        // 2. Eksekusi Pengiriman ke API Fonnte
        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->post('https://api.fonnte.com/send', [
                'target'      => $target,
                'message'     => $message,
                'countryCode' => '62', // Otomatis mengonversi nomor 08xx menjadi 628xx di Fonnte
            ]);

            if ($response->failed()) {
                Log::error('Gagal kirim WA Fonnte: ' . $response->body());
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error('Error koneksi Fonnte: ' . $e->getMessage());
            return null;
        }
    }
}