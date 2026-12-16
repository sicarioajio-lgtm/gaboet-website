<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Tahapan proyek, urut dari order masuk sampai selesai. */
enum OrderStage: string implements HasLabel, HasColor
{
    case MenungguDp = 'menunggu_dp';
    case DpLunas = 'dp_lunas';
    case Kickoff = 'kickoff';
    case Pengerjaan = 'pengerjaan';
    case Review = 'review';
    case SerahTerima = 'serah_terima';
    case Selesai = 'selesai';
    case Batal = 'batal';

    public function getLabel(): string
    {
        return match ($this) {
            self::MenungguDp => 'Menunggu DP',
            self::DpLunas => 'DP diterima',
            self::Kickoff => 'Kick-off & ruang lingkup',
            self::Pengerjaan => 'Pengerjaan',
            self::Review => 'Review klien',
            self::SerahTerima => 'Serah terima',
            self::Selesai => 'Selesai',
            self::Batal => 'Dibatalkan',
        };
    }

    public function labelEn(): string
    {
        return match ($this) {
            self::MenungguDp => 'Awaiting down payment',
            self::DpLunas => 'Down payment received',
            self::Kickoff => 'Kick-off & scope',
            self::Pengerjaan => 'In development',
            self::Review => 'Client review',
            self::SerahTerima => 'Handover',
            self::Selesai => 'Completed',
            self::Batal => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MenungguDp => 'gray',
            self::DpLunas, self::Kickoff => 'info',
            self::Pengerjaan, self::Review => 'warning',
            self::SerahTerima, self::Selesai => 'success',
            self::Batal => 'danger',
        };
    }

    /** Tahapan "aktif" (proyek sedang berjalan). */
    public static function running(): array
    {
        return [self::DpLunas, self::Kickoff, self::Pengerjaan, self::Review, self::SerahTerima];
    }
}
