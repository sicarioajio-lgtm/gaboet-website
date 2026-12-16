<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Pricing;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $month = now()->startOfMonth();
        $prev = now()->subMonthNoOverflow()->startOfMonth();

        $ordersNow = Order::where('created_at', '>=', $month)->count();
        $ordersPrev = Order::whereBetween('created_at', [$prev, $month])->count();
        $cashNow = (int) Payment::where('paid_at', '>=', $month)->sum('amount');
        $cashPrev = (int) Payment::whereBetween('paid_at', [$prev, $month])->sum('amount');
        $waiting = Invoice::where('status', PaymentStatus::Pending)->whereHas('order', fn ($q) => $q->where('stage', '!=', OrderStage::Batal));
        $running = Order::whereIn('stage', array_map(fn ($state) => $state->value, OrderStage::running()));
        $receivable = (clone $running)->with('payments')->get()->sum(fn (Order $o) => $o->outstanding());

        $trend = fn (int $now, int $before) => $before === 0 ? null : (($now >= $before ? '+' : '') . round(($now - $before) / $before * 100) . '% dari bulan lalu');

        return [
            Stat::make('Pemasukan bulan ini', Pricing::rupiah($cashNow))
                ->description($trend($cashNow, $cashPrev) ?? 'DP + pelunasan, termasuk PPN')
                ->color('success')->icon('heroicon-o-banknotes'),
            Stat::make('Order masuk bulan ini', (string) $ordersNow)
                ->description($trend($ordersNow, $ordersPrev) ?? 'Dari halaman order website')
                ->icon('heroicon-o-shopping-bag'),
            Stat::make('Menunggu pembayaran', (string) (clone $waiting)->count())
                ->description(Pricing::rupiah((int) (clone $waiting)->sum('amount')) . ' dalam invoice terbuka')
                ->color('warning')->icon('heroicon-o-clock'),
            Stat::make('Proyek berjalan', (string) (clone $running)->count())
                ->description('Piutang ' . Pricing::rupiah($receivable))
                ->color('info')->icon('heroicon-o-wrench-screwdriver'),
        ];
    }
}
