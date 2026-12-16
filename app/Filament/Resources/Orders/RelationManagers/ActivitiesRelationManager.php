<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

class ActivitiesRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'activities';

    protected static ?string $title = 'Riwayat';

    #[On('order-updated')]
    public function refreshList(): void {}

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i:s'),
                TextColumn::make('actor')->label('Oleh')->badge()->color('gray'),
                TextColumn::make('action')->label('Aktivitas'),
                TextColumn::make('detail')->label('Detail')->placeholder('—')->wrap(),
            ])
            ->paginated([10, 25, 50]);
    }
}
