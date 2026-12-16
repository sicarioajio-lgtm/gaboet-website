<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Pengaturan bisnis yang bisa diubah Owner lewat panel admin. */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public const DEFAULTS = [
        'dp_percent' => 50,               // uang muka saat order online
        'ppn_percent' => 11,              // PPN efektif (12% × DPP 11/12)
        'ppn_foreign_clients' => false,   // website: PPN hanya untuk klien Indonesia
        'invoice_hours' => 72,            // batas waktu bayar invoice
        'admin_email' => null,            // penerima notifikasi pembayaran
    ];

    public static function get(string $key): mixed
    {
        $all = Cache::rememberForever('settings', fn () => static::query()->pluck('value', 'key')->all());
        return array_key_exists($key, $all) ? $all[$key] : (static::DEFAULTS[$key] ?? null);
    }

    public static function put(array $values): void
    {
        foreach ($values as $k => $v) {
            static::updateOrCreate(['key' => $k], ['value' => $v]);
        }
        Cache::forget('settings');
    }
}
