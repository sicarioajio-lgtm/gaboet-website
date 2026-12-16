<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ActivityLog;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        $count = fn (\Closure $scope) => (string) $scope(Order::query())->count();
        $running = array_map(fn ($state) => $state->value, OrderStage::running());

        return [
            'semua' => Tab::make('Semua'),
            'menunggu' => Tab::make('Menunggu DP')
                ->badge($count(fn ($q) => $q->where('stage', OrderStage::MenungguDp)->where('status', PaymentStatus::Pending)))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stage', OrderStage::MenungguDp)->where('status', PaymentStatus::Pending)),
            'berjalan' => Tab::make('Proyek berjalan')
                ->badge($count(fn ($q) => $q->whereIn('stage', $running)))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('stage', $running)),
            'selesai' => Tab::make('Selesai')->modifyQueryUsing(fn (Builder $query) => $query->where('stage', OrderStage::Selesai)),
            'arsip' => Tab::make('Batal / kedaluwarsa')->modifyQueryUsing(fn (Builder $query) => $query->where(fn ($q) => $q
                ->where('stage', OrderStage::Batal)
                ->orWhereIn('status', [PaymentStatus::Expired, PaymentStatus::Failed, PaymentStatus::Cancelled]))),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Ekspor CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->visible(fn () => auth()->user()->isOwner())
                ->action(function (): StreamedResponse {
                    ActivityLog::record('Mengekspor data order (CSV)');

                    return response()->streamDownload(function () {
                        $out = fopen('php://output', 'w');
                        fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
                        fputcsv($out, ['Kode', 'Tanggal', 'Status DP', 'Tahap', 'Mode', 'Nama', 'Email', 'WhatsApp', 'Perusahaan', 'Negara',
                            'Paket', 'Harga paket', 'Harga final', 'DP', 'PPN DP', 'DP + PPN', 'Nilai kontrak', 'Dibayar', 'Sisa'], ';');
                        Order::with('payments')->orderBy('created_at')->chunk(200, function ($orders) use ($out) {
                            foreach ($orders as $o) {
                                fputcsv($out, [$o->code, $o->created_at->format('Y-m-d H:i'), $o->status->getLabel(), $o->stage->getLabel(), $o->env,
                                    $o->customer_name, $o->customer_email, $o->customer_phone, $o->customer_company, $o->customer_country,
                                    $o->package_name, $o->package_price, $o->final_price, $o->dp_amount, $o->dp_ppn, $o->dp_total,
                                    $o->contractTotal(), $o->paidTotal(), $o->outstanding()], ';');
                            }
                        });
                        fclose($out);
                    }, 'order-gaboetnusakode-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }
}
