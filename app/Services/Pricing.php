<?php

namespace App\Services;

use App\Models\Package;
use App\Models\Setting;

/** Perhitungan DP & PPN. Selalu dihitung di server — angka dari browser tidak dipercaya. */
class Pricing
{
    public static function ppn(int $amount, float $percent): int
    {
        return (int) round($amount * $percent / 100);
    }

    public static function ppnPercentFor(string $country): float
    {
        $domestic = $country === 'ID';
        return ($domestic || Setting::get('ppn_foreign_clients')) ? (float) Setting::get('ppn_percent') : 0.0;
    }

    public static function quote(Package $package, string $country): array
    {
        $dpPercent = (int) Setting::get('dp_percent');
        $dp = (int) round($package->price * $dpPercent / 100);
        $ppnPercent = static::ppnPercentFor($country);
        $ppn = static::ppn($dp, $ppnPercent);

        return [
            'package' => $package->code,
            'name' => $package->name,
            'price' => $package->price,
            'dp_percent' => $dpPercent,
            'dp' => $dp,
            'ppn_percent' => $ppnPercent,
            'ppn' => $ppn,
            'total' => $dp + $ppn,
            'remaining' => $package->price - $dp,
        ];
    }

    public static function rupiah(int|float|null $n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }
}
