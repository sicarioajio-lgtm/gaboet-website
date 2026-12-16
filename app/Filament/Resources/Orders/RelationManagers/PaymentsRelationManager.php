<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Filament\Support\Money;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class PaymentsRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran masuk';

    #[On('order-updated')]
    public function refreshList(): void {}

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('paid_at')->label('Tanggal')->dateTime('d M Y H:i'),
                TextColumn::make('kind')->label('Jenis')->badge()
                    ->formatStateUsing(fn ($state) => ['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'lainnya' => 'Lainnya'][$state] ?? $state)
                    ->color(fn ($state) => $state === 'dp' ? 'info' : 'success'),
                TextColumn::make('amount')->label('Nominal')->formatStateUsing(Money::fmt())->alignEnd()->weight('bold'),
                TextColumn::make('method')->label('Metode'),
                TextColumn::make('source')->label('Sumber')->badge()->color('gray')
                    ->formatStateUsing(fn ($state) => ['xendit' => 'Xendit', 'webhook' => 'Xendit', 'status-page' => 'Xendit', 'admin' => 'Xendit', 'demo' => 'Demo', 'manual' => 'Manual'][$state] ?? $state),
                TextColumn::make('reference')->label('Referensi')->placeholder('—'),
                TextColumn::make('recorder.name')->label('Dicatat oleh')->placeholder('sistem'),
                TextColumn::make('note')->label('Keterangan')->placeholder('—')->wrap(),
            ])
            ->emptyStateHeading('Belum ada pembayaran');
    }
}
