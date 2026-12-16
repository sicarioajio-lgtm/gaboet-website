<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Support\OwnerOnly;
use App\Models\ActivityLog;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

class UserResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?int $navigationSort = 12;

    public static function canDelete(Model $record): bool
    {
        return static::isOwner() && $record->id !== auth()->id();
    }

    public static function form(Schema $schema): Schema
    {
        $self = fn (?User $record) => $record?->id === auth()->id();

        return $schema->components([
            TextInput::make('name')->label('Nama')->required()->maxLength(100),
            TextInput::make('email')->label('Email (untuk login)')->email()->required()->maxLength(150)->unique(ignoreRecord: true),
            Select::make('role')->label('Peran')->options(User::ROLES)->required()->default('staff')
                ->disabled($self)->helperText('Staf: lihat order, ubah tahap, tambah catatan. Owner: semua, termasuk harga, pembayaran, pengguna & pengaturan.'),
            Toggle::make('is_active')->label('Aktif (boleh login)')->default(true)->disabled($self),
            TextInput::make('password')->label(fn (?User $record) => $record ? 'Password baru (kosongkan bila tidak diganti)' : 'Password')
                ->password()->revealable()
                ->required(fn (?User $record) => $record === null)
                ->rule(Password::min(10)->letters()->numbers())
                ->dehydrated(fn ($state) => filled($state)),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->weight('bold')->description(fn (User $r) => $r->email)->searchable(['name', 'email']),
                TextColumn::make('role')->label('Peran')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'owner' ? 'Owner' : 'Staf')
                    ->color(fn ($state) => $state === 'owner' ? 'primary' : 'gray'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('last_login_at')->label('Login terakhir')->dateTime('d M Y H:i')->placeholder('Belum pernah'),
            ])
            ->recordActions([
                EditAction::make()->after(fn (User $r) => ActivityLog::record("Mengubah pengguna {$r->name}")),
                DeleteAction::make()->after(fn (User $r) => ActivityLog::record("Menghapus pengguna {$r->name}")),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUsers::route('/')];
    }
}
