<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Resources\Packages\Pages\ManagePackages;
use App\Filament\Support\Money;
use App\Filament\Support\OwnerOnly;
use App\Models\ActivityLog;
use App\Models\Package;
use App\Services\Pricing;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PackageResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Package::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'paket';

    protected static ?string $pluralModelLabel = 'Paket & Harga';

    protected static ?int $navigationSort = 10;

    public static function canDelete(Model $record): bool
    {
        return static::isOwner() && ! $record->orders()->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama paket')->required()->maxLength(80),
            TextInput::make('code')->label('Kode (untuk link)')->required()->alphaDash()->maxLength(30)->unique(ignoreRecord: true)
                ->helperText('Dipakai di link order, mis. /order?paket=starter. Jangan diubah bila link sudah dibagikan.'),
            TextInput::make('price')->label('Harga mulai (Rp, sebelum PPN)')->numeric()->required()->minValue(100000)->prefix('Rp')
                ->helperText('Mengubah harga di sini langsung berlaku untuk order online baru. Ingat juga perbarui angka di halaman depan website.'),
            TextInput::make('description')->label('Deskripsi singkat')->maxLength(255),
            TextInput::make('sort')->label('Urutan')->numeric()->default(0),
            Toggle::make('is_active')->label('Aktif (bisa dipesan online)')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Paket')->weight('bold')->description(fn (Package $r) => $r->description),
                TextColumn::make('code')->label('Link order')->formatStateUsing(fn ($state) => "/order?paket={$state}")->copyable()
                    ->copyableState(fn (Package $r) => url('/order?paket=' . $r->code))->color('gray'),
                TextColumn::make('price')->label('Harga mulai')->formatStateUsing(Money::fmt())->alignEnd(),
                TextColumn::make('dp')->label('DP saat order (incl. PPN)')->alignEnd()
                    ->state(fn (Package $r) => Pricing::quote($r, 'ID')['total'])->formatStateUsing(Money::fmt()),
                TextColumn::make('orders_count')->label('Order')->counts('orders')->alignCenter(),
                ToggleColumn::make('is_active')->label('Aktif')
                    ->afterStateUpdated(fn (Package $r, $state) => ActivityLog::record(($state ? 'Mengaktifkan' : 'Menonaktifkan') . " paket {$r->name}")),
            ])
            ->recordActions([
                EditAction::make()->after(fn (Package $r) => ActivityLog::record("Mengubah paket {$r->name}", null, 'Harga ' . Pricing::rupiah($r->price))),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePackages::route('/')];
    }
}
