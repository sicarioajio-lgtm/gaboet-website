<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Orders\RelationManagers\InvoicesRelationManager;
use App\Filament\Resources\Orders\RelationManagers\NotesRelationManager;
use App\Filament\Resources\Orders\RelationManagers\PaymentsRelationManager;
use App\Filament\Support\Money;
use App\Models\Order;
use App\Models\Package;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $modelLabel = 'order';

    protected static ?string $pluralModelLabel = 'Order';

    protected static ?string $recordTitleAttribute = 'code';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('stage', OrderStage::DpLunas)->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'DP diterima, menunggu kick-off';
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'customer_name', 'customer_email', 'customer_company'];
    }

    // Order hanya dibuat dari website; tidak bisa dibuat/dihapus dari panel.
    public static function canCreate(): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->copyable()->weight('bold'),
                TextColumn::make('created_at')->label('Masuk')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer_name')->label('Customer')->searchable(['customer_name', 'customer_email', 'customer_company'])
                    ->description(fn (Order $r) => $r->customer_company ?: $r->customer_email),
                TextColumn::make('package_name')->label('Paket')->badge()->color('gray'),
                TextColumn::make('final_price')->label('Harga final')->formatStateUsing(Money::fmt())->sortable()->alignEnd(),
                TextColumn::make('payments_sum_amount')->label('Dibayar')->sum('payments', 'amount')->formatStateUsing(Money::fmt())->default(0)->alignEnd(),
                TextColumn::make('status')->label('Status DP')->badge(),
                TextColumn::make('stage')->label('Tahap')->badge(),
                TextColumn::make('customer_country')->label('Negara')->formatStateUsing(fn ($state) => $state === 'ID' ? 'Indonesia' : 'Luar negeri')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('env')->label('Mode')->badge()->color(fn ($state) => $state === 'live' ? 'success' : 'warning')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Status DP')->options(PaymentStatus::class),
                SelectFilter::make('stage')->label('Tahap')->options(OrderStage::class)->multiple(),
                SelectFilter::make('package_id')->label('Paket')->options(fn () => Package::orderBy('sort')->pluck('name', 'id')),
                SelectFilter::make('env')->label('Mode')->options(['live' => 'Live', 'test' => 'Uji Xendit', 'demo' => 'Demo']),
                Filter::make('created_at')->label('Tanggal masuk')
                    ->schema([DatePicker::make('from')->label('Dari'), DatePicker::make('until')->label('Sampai')])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                        ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v)))
                    ->indicateUsing(fn (array $data) => array_values(array_filter([
                        ($data['from'] ?? null) ? 'Dari ' . $data['from'] : null,
                        ($data['until'] ?? null) ? 'Sampai ' . $data['until'] : null,
                    ]))),
            ])
            ->recordActions([ViewAction::make()->label('Kelola')])
            ->recordUrl(fn (Order $r) => static::getUrl('view', ['record' => $r]))
            ->emptyStateHeading('Belum ada order')
            ->emptyStateDescription('Order dari halaman /order di website akan muncul di sini.');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Order')->columnSpan(1)->schema([
                    TextEntry::make('code')->label('Kode order')->copyable()->weight('bold'),
                    TextEntry::make('status')->label('Status DP')->badge(),
                    TextEntry::make('stage')->label('Tahap proyek')->badge(),
                    TextEntry::make('created_at')->label('Masuk')->dateTime('d M Y H:i'),
                    TextEntry::make('paid_at')->label('DP lunas')->dateTime('d M Y H:i')->placeholder('Belum'),
                    TextEntry::make('env')->label('Mode pembayaran')->badge()
                        ->formatStateUsing(fn ($state) => ['live' => 'Live', 'test' => 'Uji Xendit', 'demo' => 'Demo'][$state] ?? $state)
                        ->color(fn ($state) => $state === 'live' ? 'success' : 'warning'),
                ]),
                Section::make('Customer')->columnSpan(1)->schema([
                    TextEntry::make('customer_name')->label('Nama'),
                    TextEntry::make('customer_email')->label('Email')->copyable()->url(fn (Order $r) => 'mailto:' . $r->customer_email),
                    TextEntry::make('customer_phone')->label('WhatsApp / HP')->copyable()
                        ->url(fn (Order $r) => 'https://wa.me/' . ltrim($r->customer_phone, '+'), true),
                    TextEntry::make('customer_company')->label('Perusahaan')->placeholder('—'),
                    TextEntry::make('customer_country')->label('Lokasi')->formatStateUsing(fn ($state) => $state === 'ID' ? 'Indonesia' : 'Luar negeri'),
                ]),
                Section::make('Keuangan')->columnSpan(1)->schema([
                    TextEntry::make('package_price')->label(fn (Order $r) => "Harga paket {$r->package_name}")->formatStateUsing(Money::fmt()),
                    TextEntry::make('final_price')->label('Harga final (sebelum PPN)')->formatStateUsing(Money::fmt())->weight('bold'),
                    TextEntry::make('dp_total')->label(fn (Order $r) => "DP {$r->dp_percent}% + PPN")->formatStateUsing(Money::fmt()),
                    TextEntry::make('contract')->label(fn (Order $r) => 'Nilai kontrak' . ($r->ppn_percent > 0 ? " (incl. PPN {$r->ppn_percent}%)" : ' (tanpa PPN)'))
                        ->state(fn (Order $r) => $r->contractTotal())->formatStateUsing(Money::fmt()),
                    TextEntry::make('paid')->label('Sudah dibayar')->state(fn (Order $r) => $r->paidTotal())->formatStateUsing(Money::fmt())->color('success'),
                    TextEntry::make('outstanding')->label('Sisa tagihan')->state(fn (Order $r) => $r->outstanding())->formatStateUsing(Money::fmt())
                        ->weight('bold')->color(fn ($state) => $state > 0 ? 'warning' : 'success'),
                ]),
            ]),
            Section::make('Kebutuhan dari customer')->columnSpanFull()->collapsible()->schema([
                TextEntry::make('customer_notes')->hiddenLabel()->placeholder('Customer tidak menulis catatan.')->prose(),
            ]),
        ]);
    }

    public static function getRelations(): array
    {
        return [
            InvoicesRelationManager::class,
            PaymentsRelationManager::class,
            NotesRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
