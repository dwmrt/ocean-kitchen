<?php

namespace App\Support;

/**
 * Format angka gaya Indonesia (titik ribuan, koma desimal) untuk tampilan admin.
 */
class Angka
{
    /** Nol di belakang koma dibuang: 14000.00 -> "14.000", 2.5 -> "2,5". */
    public static function desimal(float|int|string|null $nilai, int $maksDesimal = 0): string
    {
        $teks = number_format((float) $nilai, $maksDesimal, ',', '.');

        return $maksDesimal > 0 ? rtrim(rtrim($teks, '0'), ',') : $teks;
    }

    public static function rupiah(float|int|string|null $nilai): string
    {
        return 'Rp '.self::desimal($nilai, 0);
    }
}
