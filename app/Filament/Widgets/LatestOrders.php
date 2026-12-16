<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\Money;
use App\Models\Order;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Order terbaru';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->columns([
                TextColumn::make('code')->label('Kode')->weight('bold'),
                TextColumn::make('created_at')->label('Masuk')->since(),
                TextColumn::make('customer_name')->label('Customer'),
                TextColumn::make('package_name')->label('Paket')->badge()->color('gray'),
                TextColumn::make('dp_total')->label('DP + PPN')->formatStateUsing(Money::fmt())->alignEnd(),
                TextColumn::make('status')->label('Status DP')->badge(),
                TextColumn::make('stage')->label('Tahap')->badge(),
            ])
            ->recordUrl(fn (Order $r) => OrderResource::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('Belum ada order');
    }
}
