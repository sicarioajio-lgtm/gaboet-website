<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\Pricing;
use App\Services\XenditGateway;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Throwable;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return "Order {$this->record->code}";
    }

    public function getSubheading(): ?string
    {
        return "{$this->record->customer_name} · Paket {$this->record->package_name}";
    }

    private function refreshPage(): void
    {
        $this->record->refresh();
        $this->dispatch('$refresh');
        $this->dispatch('order-updated'); // relation manager ikut diperbarui
    }

    private function fail(Throwable $e): void
    {
        Notification::make()->danger()->title('Gagal')->body($e->getMessage())->persistent()->send();
    }

    protected function getHeaderActions(): array
    {
        /** @var Order $order */
        $order = $this->record;
        $isOwner = fn () => auth()->user()->isOwner();
        $active = fn () => $this->record->stage !== OrderStage::Batal;

        return [
            Action::make('stage')
                ->label('Ubah tahap')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->visible($active)
                ->fillForm(fn () => ['stage' => $this->record->stage])
                ->schema([
                    Select::make('stage')->label('Tahap proyek')->required()
                        ->options(collect(OrderStage::cases())->reject(fn ($state) => $state === OrderStage::Batal)->mapWithKeys(fn ($state) => [$state->value => $state->getLabel()])),
                    Textarea::make('note')->label('Catatan (opsional, masuk ke catatan internal)')->rows(2),
                ])
                ->action(function (array $data) {
                    $from = $this->record->stage->getLabel();
                    $this->record->update(['stage' => $data['stage']]);
                    $to = $this->record->fresh()->stage->getLabel();
                    if (filled($data['note'] ?? null)) {
                        $this->record->notes()->create(['user_id' => auth()->id(), 'body' => $data['note']]);
                    }
                    ActivityLog::record('Mengubah tahap', $this->record, "{$from} → {$to}");
                    Notification::make()->success()->title("Tahap diubah ke \"{$to}\"")->send();
                    $this->refreshPage();
                }),

            Action::make('finalPrice')
                ->label('Harga final')
                ->icon('heroicon-o-calculator')
                ->color('gray')
                ->visible(fn () => $isOwner() && $active())
                ->modalDescription('Isi harga final (sebelum PPN) sesuai ruang lingkup yang disepakati saat kick-off. Sisa tagihan dihitung ulang otomatis.')
                ->fillForm(fn () => ['final_price' => $this->record->final_price])
                ->schema([
                    TextInput::make('final_price')->label('Harga final (Rp, sebelum PPN)')->numeric()->required()->prefix('Rp')
                        ->minValue(fn () => $this->record->dp_amount)
                        ->helperText(fn () => 'Minimal sama dengan DP: ' . Pricing::rupiah($this->record->dp_amount)),
                ])
                ->action(function (array $data) {
                    $old = $this->record->final_price;
                    $this->record->update(['final_price' => (int) $data['final_price']]);
                    ActivityLog::record('Mengubah harga final', $this->record, Pricing::rupiah($old) . ' → ' . Pricing::rupiah((int) $data['final_price']));
                    Notification::make()->success()->title('Harga final disimpan')->send();
                    $this->refreshPage();
                }),

            Action::make('settlement')
                ->label('Buat invoice pelunasan')
                ->icon('heroicon-o-document-plus')
                ->color('success')
                ->visible(fn () => $isOwner() && $active() && ! XenditGateway::isOff() && $this->record->status === PaymentStatus::Paid && $this->record->outstanding() > 0
                    && ! $this->record->invoices()->where('kind', 'pelunasan')->where('status', PaymentStatus::Pending)->exists())
                ->modalDescription(fn () => 'Invoice dikirim lewat ' . (XenditGateway::isDemo() ? 'simulasi (mode demo)' : 'Xendit') . '. PPN ditambahkan otomatis sesuai order. Bagikan link pembayarannya ke customer.')
                ->fillForm(fn () => ['dpp' => $this->maxSettlementDpp()])
                ->schema([
                    TextInput::make('dpp')->label('Nominal sebelum PPN (Rp)')->numeric()->required()->prefix('Rp')->minValue(1)
                        ->maxValue(fn () => $this->maxSettlementDpp())
                        ->helperText(fn () => 'Maksimum: ' . Pricing::rupiah($this->maxSettlementDpp()) . ' (sisa tagihan setelah semua pembayaran).'),
                ])
                ->action(function (array $data, OrderService $orders) {
                    try {
                        $inv = $orders->createSettlementInvoice($this->record, (int) $data['dpp']);
                        Notification::make()->success()->title('Invoice pelunasan dibuat')
                            ->body('Total ' . Pricing::rupiah($inv->amount) . '. Salin link pembayaran dari tabel Invoice, atau bagikan link status order ke customer.')
                            ->persistent()->send();
                    } catch (Throwable $e) {
                        $this->fail($e);
                    }
                    $this->refreshPage();
                }),

            Action::make('manualPayment')
                ->label('Catat pembayaran')
                ->icon('heroicon-o-banknotes')
                ->color('gray')
                ->visible(fn () => $isOwner() && $active())
                ->modalDescription('Untuk pembayaran di luar Xendit, misalnya transfer langsung ke rekening perusahaan. Pembayaran via Xendit tercatat otomatis.')
                ->fillForm(fn () => ['kind' => $this->record->status === PaymentStatus::Paid ? 'pelunasan' : 'dp'])
                ->schema([
                    Select::make('kind')->label('Jenis')->required()->options(['dp' => 'DP', 'pelunasan' => 'Pelunasan', 'lainnya' => 'Lainnya']),
                    TextInput::make('amount')->label('Nominal diterima (Rp, termasuk PPN)')->numeric()->required()->minValue(1)->prefix('Rp'),
                    TextInput::make('method')->label('Metode')->required()->default('Transfer bank')->maxLength(60),
                    TextInput::make('reference')->label('No. referensi / bukti')->maxLength(100),
                    Textarea::make('note')->label('Keterangan')->rows(2)->maxLength(255),
                ])
                ->action(function (array $data, OrderService $orders) {
                    $orders->recordManualPayment($this->record, $data['kind'], (int) $data['amount'], $data['method'], $data['reference'] ?? null, $data['note'] ?? null);
                    Notification::make()->success()->title('Pembayaran dicatat')->send();
                    $this->refreshPage();
                }),

            ActionGroup::make([
                Action::make('statusLink')
                    ->label('Buka halaman status customer')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn () => $this->record->statusUrl(), true),
                Action::make('copyLink')
                    ->label('Tampilkan link status customer')
                    ->icon('heroicon-o-link')
                    ->modalHeading('Link status order untuk customer')
                    ->modalDescription('Link ini rahasia (berisi token). Bagikan hanya ke customer yang bersangkutan.')
                    ->schema([TextInput::make('url')->hiddenLabel()->readOnly()->extraInputAttributes(['onclick' => 'this.select()'])])
                    ->fillForm(fn () => ['url' => $this->record->statusUrl()])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('whatsapp')
                    ->label('Chat customer via WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->url(fn () => 'https://wa.me/' . ltrim($this->record->customer_phone, '+') . '?text=' . rawurlencode(
                        "Halo {$this->record->customer_name}, kami dari " . config('payment.company') . " terkait order {$this->record->code}. "
                    ), true),
                Action::make('sync')
                    ->label('Sinkronkan dengan Xendit')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn () => ! XenditGateway::isDemo())
                    ->action(function (OrderService $orders) {
                        try {
                            $orders->syncOrder($this->record, 'admin');
                            Notification::make()->success()->title('Status sudah dicocokkan dengan Xendit')->send();
                        } catch (Throwable $e) {
                            $this->fail($e);
                        }
                        $this->refreshPage();
                    }),
                Action::make('cancel')
                    ->label('Batalkan order')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn () => $isOwner() && $active())
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan order ini?')
                    ->modalDescription('Invoice yang belum dibayar ikut dibatalkan. Pengembalian dana (bila ada) dilakukan manual di luar sistem.')
                    ->schema([Textarea::make('reason')->label('Alasan')->required()->rows(2)])
                    ->action(function (array $data, OrderService $orders) {
                        $orders->cancel($this->record, $data['reason']);
                        Notification::make()->success()->title('Order dibatalkan')->send();
                        $this->refreshPage();
                    }),
            ])->label('Lainnya')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ];
    }

    private function maxSettlementDpp(): int
    {
        return $this->record->maxSettlementDpp();
    }
}
