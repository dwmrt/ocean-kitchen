<?php

namespace App\Support;

/**
 * Nomor WhatsApp Indonesia: satu sumber (config toko.whatsapp, dari .env)
 * untuk tautan wa.me dan teks yang ditampilkan, supaya keduanya tidak bisa berbeda.
 */
class NomorWhatsapp
{
    /**
     * Ubah nomor HP Indonesia (081..., +6281..., 6281..., 81...) menjadi tautan wa.me.
     */
    public static function tautan(string $noHp): string
    {
        return 'https://wa.me/'.self::internasional($noHp);
    }

    /**
     * Teks yang enak dibaca: "+62 812-3456-7890". Nomor yang terlalu pendek ditampilkan apa adanya.
     */
    public static function tampil(string $noHp): string
    {
        $angka = self::internasional($noHp);

        if ($angka === '') {
            return '';
        }

        if (! str_starts_with($angka, '62') || strlen($angka) < 10) {
            return '+'.$angka;
        }

        $sisa = substr($angka, 2);

        return '+62 '.substr($sisa, 0, 3).'-'.substr($sisa, 3, 4).'-'.substr($sisa, 7);
    }

    /** Hanya angka, diawali kode negara 62. */
    private static function internasional(string $noHp): string
    {
        $angka = preg_replace('/\D+/', '', $noHp) ?? '';

        if (str_starts_with($angka, '0')) {
            return '62'.substr($angka, 1);
        }

        if (str_starts_with($angka, '8')) {
            return '62'.$angka;
        }

        return $angka;
    }
}
