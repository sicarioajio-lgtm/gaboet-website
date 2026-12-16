<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use Filament\Widgets\ChartWidget;

class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Pemasukan 6 bulan terakhir';

    protected ?string $description = 'Total pembayaran diterima per bulan (juta Rupiah, termasuk PPN)';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $values = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($i);
            $labels[] = $start->translatedFormat('M Y');
            $values[] = round(Payment::whereBetween('paid_at', [$start, $start->copy()->endOfMonth()])->sum('amount') / 1_000_000, 2);
        }

        return [
            'datasets' => [[
                'label' => 'Pemasukan (juta Rp)',
                'data' => $values,
                'backgroundColor' => '#6366f1',
                'borderRadius' => 4,
                'maxBarThickness' => 36,
            ]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'grid' => ['color' => 'rgba(148,163,184,.2)']],
                'x' => ['grid' => ['display' => false]],
            ],
        ];
    }
}
