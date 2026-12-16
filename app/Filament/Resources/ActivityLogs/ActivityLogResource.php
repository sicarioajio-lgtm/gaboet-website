<?php

namespace App\Filament\Resources\ActivityLogs;

use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\OwnerOnly;
use App\Models\ActivityLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ActivityLogResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = ActivityLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'aktivitas';

    protected static ?string $pluralModelLabel = 'Log aktivitas';

    protected static ?int $navigationSort = 13;

    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }
    public static function canDeleteAny(): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('actor')->label('Oleh')->badge()->color(fn ($state) => in_array($state, ['sistem', 'customer'], true) ? 'gray' : 'primary')->searchable(),
                TextColumn::make('action')->label('Aktivitas')->searchable(),
                TextColumn::make('order.code')->label('Order')->placeholder('—')
                    ->url(fn (ActivityLog $r) => $r->order_id ? OrderResource::getUrl('view', ['record' => $r->order_id]) : null),
                TextColumn::make('detail')->label('Detail')->placeholder('—')->wrap()->limit(120)->searchable(),
            ])
            ->filters([
                SelectFilter::make('actor')->label('Oleh')->options(fn () => ActivityLog::query()->distinct()->orderBy('actor')->pluck('actor', 'actor')),
            ])
            ->paginated([25, 50, 100]);
    }

    public static function getPages(): array
    {
        return ['index' => ListActivityLogs::route('/')];
    }
}
