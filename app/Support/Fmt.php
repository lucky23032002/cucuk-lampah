<?php
namespace App\Support;

class Fmt
{
    public static function terbilang(int $n): string
    {
        if ($n === 0) return 'nol';
        $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $t = fn (int $x) => self::terbilang($x);
        if ($n < 12) return $s[$n];
        if ($n < 20) return $s[$n - 10] . ' belas';
        if ($n < 100) return $s[intdiv($n, 10)] . ' puluh' . ($n % 10 ? ' ' . $s[$n % 10] : '');
        if ($n < 200) return 'seratus' . ($n - 100 ? ' ' . $t($n - 100) : '');
        if ($n < 1000) return $s[intdiv($n, 100)] . ' ratus' . ($n % 100 ? ' ' . $t($n % 100) : '');
        if ($n < 2000) return 'seribu' . ($n - 1000 ? ' ' . $t($n - 1000) : '');
        if ($n < 1000000) return $t(intdiv($n, 1000)) . ' ribu' . ($n % 1000 ? ' ' . $t($n % 1000) : '');
        if ($n < 1000000000) return $t(intdiv($n, 1000000)) . ' juta' . ($n % 1000000 ? ' ' . $t($n % 1000000) : '');
        return $t(intdiv($n, 1000000000)) . ' miliar' . ($n % 1000000000 ? ' ' . $t($n % 1000000000) : '');
    }
}
