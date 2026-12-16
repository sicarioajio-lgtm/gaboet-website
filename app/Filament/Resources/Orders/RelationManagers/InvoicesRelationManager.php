<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\PaymentStatus;
use App\Filament\Support\Money;
use App\Models\Invoice;
use App\Services\OrderService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;
use Throwable;

class InvoicesRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice';

    #[On('order-updated')]
    public function refreshList(): void {}

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('external_id')->label('No. invoice')->copyable()->weight('bold'),
                TextColumn::make('label')->label('Keterangan'),
                TextColumn::make('amount')->label('Total')->formatStateUsing(Money::fmt())->alignEnd()
                    ->description(fn (Invoice $r) => $r->ppn ? 'incl. PPN ' . Money::fmt()($r->ppn) : 'tanpa PPN'),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('expires_at')->label('Berlaku s.d.')->dateTime('d M Y H:i'),
                TextColumn::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i')->placeholder('—')
                    ->description(fn (Invoice $r) => $r->method),
            ])
            ->recordActions([
                Action::make('open')->label('Link bayar')->icon('heroicon-o-arrow-top-right-on-square')
                    ->visible(fn (Invoice $r) => $r->status === PaymentStatus::Pending)
                    ->url(fn (Invoice $r) => $r->url, true),
                Action::make('cancelInvoice')->label('Batalkan')->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn (Invoice $r) => $r->status === PaymentStatus::Pending && auth()->user()->isOwner())
                    ->requiresConfirmation()
                    ->modalDescription('Link pembayaran invoice ini tidak bisa dipakai lagi.')
                    ->action(function (Invoice $r, OrderService $orders) {
                        try {
                            $orders->cancelInvoice($r);
                            Notification::make()->success()->title('Invoice dibatalkan')->send();
                        } catch (Throwable $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                        $this->dispatch('order-updated');
                    }),
            ])
            ->emptyStateHeading('Belum ada invoice');
    }
}
