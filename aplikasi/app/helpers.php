<?php

use Carbon\CarbonInterface;

if (! function_exists('tgl')) {
    /** Format tanggal-waktu Indonesia, contoh: 16 Nov 2026, 08:30 */
    function tgl(?CarbonInterface $waktu, bool $jam = true): string
    {
        if (! $waktu) {
            return '—';
        }

        return $waktu->locale('id')->translatedFormat($jam ? 'd M Y, H:i' : 'd M Y');
    }
}

if (! function_exists('angka')) {
    function angka(int|float|null $n): string
    {
        return number_format((float) $n, 0, ',', '.');
    }
}

if (! function_exists('bertanda')) {
    /** Angka dengan tanda + / - */
    function bertanda(int $n): string
    {
        return ($n > 0 ? '+' : ($n < 0 ? '−' : '')) . angka(abs($n));
    }
}

if (! function_exists('rupiah')) {
    /** Format rupiah, contoh: Rp40.000 */
    function rupiah(int|float|null $n): string
    {
        return $n === null ? '—' : 'Rp' . angka($n);
    }
}
