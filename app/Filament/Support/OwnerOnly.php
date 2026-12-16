<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;

/** Resource ini hanya untuk Owner. */
trait OwnerOnly
{
    protected static function isOwner(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function canViewAny(): bool { return static::isOwner(); }
    public static function canCreate(): bool { return static::isOwner(); }
    public static function canEdit(Model $record): bool { return static::isOwner(); }
    public static function canDelete(Model $record): bool { return static::isOwner(); }
    public static function canDeleteAny(): bool { return static::isOwner(); }
}
