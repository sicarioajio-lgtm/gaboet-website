<?php

namespace App\Models;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'stage' => OrderStage::class,
            'ppn_percent' => 'float',
            'paid_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function package(): BelongsTo { return $this->belongsTo(Package::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function payments(): HasMany { return $this->hasMany(Payment::class); }
    public function notes(): HasMany { return $this->hasMany(OrderNote::class)->latest(); }
    public function activities(): HasMany { return $this->hasMany(ActivityLog::class)->latest('created_at'); }

    /** Link status untuk customer (berisi token rahasia). */
    public function statusUrl(): string
    {
        return route('order.status', ['code' => $this->code, 't' => $this->token]);
    }

    public function isDomestic(): bool { return $this->customer_country === 'ID'; }

    /** Sisa harga (sebelum PPN) yang belum ditagih lewat DP. */
    public function remainingDpp(): int { return max(0, $this->final_price - $this->dp_amount); }

    /** Nilai kontrak termasuk PPN, mengikuti harga final. */
    public function contractTotal(): int
    {
        $rest = $this->remainingDpp();
        return $this->dp_total + $rest + (int) round($rest * $this->ppn_percent / 100);
    }

    public function paidTotal(): int
    {
        return (int) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));
    }

    public function outstanding(): int { return max(0, $this->contractTotal() - $this->paidTotal()); }

    /** Nominal terbesar (sebelum PPN) yang masih bisa ditagih agar total tidak melebihi sisa tagihan. */
    public function maxSettlementDpp(): int
    {
        $out = $this->outstanding();
        $pct = (float) $this->ppn_percent;
        $dpp = (int) floor($out * 100 / (100 + $pct));
        while ($dpp > 0 && $dpp + (int) round($dpp * $pct / 100) > $out) {
            $dpp--;
        }
        while ($dpp + 1 + (int) round(($dpp + 1) * $pct / 100) <= $out) {
            $dpp++;
        }

        return $dpp;
    }
}
