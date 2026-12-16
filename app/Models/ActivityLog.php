<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'actor', 'action', 'order_id', 'detail'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }

    /** Catat aktivitas. Tanpa $actor: pengguna yang sedang login, atau "sistem". */
    public static function record(string $action, ?Order $order = null, ?string $detail = null, ?string $actor = null): void
    {
        $user = auth()->user();
        static::create([
            'user_id' => $actor ? null : $user?->id,
            'actor' => $actor ?? $user?->name ?? 'sistem',
            'action' => $action,
            'order_id' => $order?->id,
            'detail' => $detail,
        ]);
    }
}
