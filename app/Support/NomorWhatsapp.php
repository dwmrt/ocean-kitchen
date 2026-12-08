<?php

namespace App\Support;

class NomorWhatsapp
{
    /**
     * Ubah nomor HP Indonesia (081..., +6281..., 6281..., 81...) menjadi tautan wa.me.
     */
    public static function tautan(string $noHp): string
    {
        $angka = preg_replace('/\D+/', '', $noHp) ?? '';

        if (str_starts_with($angka, '0')) {
            $angka = '62'.substr($angka, 1);
        } elseif (str_starts_with($angka, '8')) {
            $angka = '62'.$angka;
        }

        return 'https://wa.me/'.$angka;
    }
}
