<?php

namespace App\Filament\Support;

use App\Services\Pricing;

final class Money
{
    public static function fmt(): \Closure
    {
        return fn ($state) => $state === null ? '—' : Pricing::rupiah((int) $state);
    }
}
