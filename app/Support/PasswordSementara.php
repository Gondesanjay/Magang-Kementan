<?php

namespace App\Support;

class PasswordSementara
{
    private const HURUF_BESAR = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const HURUF_KECIL = 'abcdefghijkmnpqrstuvwxyz';
    private const ANGKA = '23456789';

    /** Password acak (bawaan 10 karakter), selalu memuat huruf besar, kecil, dan angka. */
    public static function buat(int $panjang = 10): string
    {
        $panjang = max(8, $panjang);
        $semua = self::HURUF_BESAR . self::HURUF_KECIL . self::ANGKA;

        $karakter = [
            self::ambil(self::HURUF_BESAR),
            self::ambil(self::HURUF_KECIL),
            self::ambil(self::ANGKA),
        ];

        while (count($karakter) < $panjang) {
            $karakter[] = self::ambil($semua);
        }

        for ($i = count($karakter) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$karakter[$i], $karakter[$j]] = [$karakter[$j], $karakter[$i]];
        }

        return implode('', $karakter);
    }

    private static function ambil(string $himpunan): string
    {
        return $himpunan[random_int(0, strlen($himpunan) - 1)];
    }
}
