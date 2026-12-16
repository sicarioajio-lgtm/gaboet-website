<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Models\ActivityLog;
use App\Models\OrderNote;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NotesRelationManager extends RelationManager
{
    protected static bool $isLazy = false;

    protected static string $relationship = 'notes';

    protected static ?string $title = 'Catatan internal';

    protected static ?string $modelLabel = 'catatan';

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $n = $ownerRecord->notes()->count();

        return $n ? (string) $n : null;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')->label('Catatan')->required()->rows(4)->maxLength(5000)->columnSpanFull()
                ->helperText('Hanya terlihat oleh tim. Contoh: hasil meeting kick-off, permintaan revisi, kendala.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('body')->label('Catatan')->wrap(),
                TextColumn::make('user.name')->label('Oleh')->placeholder('sistem'),
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah catatan')
                    ->mutateDataUsing(fn (array $data) => $data + ['user_id' => auth()->id()])
                    ->after(fn () => ActivityLog::record('Menambah catatan', $this->getOwnerRecord())),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->visible(fn (OrderNote $r) => $r->user_id === auth()->id() || auth()->user()->isOwner()),
            ])
            ->emptyStateHeading('Belum ada catatan');
    }
}
