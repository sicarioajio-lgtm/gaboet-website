<?php

namespace App\Services;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Seluruh alur bisnis order: buat order, invoice, pembayaran, pembatalan. */
class OrderService
{
    public function __construct(private XenditGateway $xendit) {}

    /* ------------------------------------------------------------------
     | Order baru dari website
     * ------------------------------------------------------------------ */

    public function create(Package $package, array $customer, string $lang, ?string $ip): Order
    {
        $q = Pricing::quote($package, $customer['country']);

        $order = Order::create([
            'code' => $this->newCode(),
            'token' => Str::random(40),
            'status' => PaymentStatus::Pending,
            'stage' => OrderStage::MenungguDp,
            'env' => XenditGateway::environment(),
            'lang' => $lang === 'en' ? 'en' : 'id',
            'customer_name' => $customer['name'],
            'customer_email' => $customer['email'],
            'customer_phone' => $customer['phone'],
            'customer_company' => $customer['company'] ?: null,
            'customer_country' => $customer['country'],
            'customer_notes' => $customer['notes'] ?: null,
            'package_id' => $package->id,
            'package_name' => $package->name,
            'package_price' => $package->price,
            'dp_percent' => $q['dp_percent'],
            'dp_amount' => $q['dp'],
            'ppn_percent' => $q['ppn_percent'],
            'dp_ppn' => $q['ppn'],
            'dp_total' => $q['total'],
            'final_price' => $package->price,
            'ip' => $ip,
        ]);

        ActivityLog::record('Order baru masuk', $order, "{$package->name} — {$order->customer_name}", 'customer');

        try {
            $this->createInvoice($order, 'dp', $q['dp'], $q['ppn'], "DP {$q['dp_percent']}% paket {$package->name}");
        } catch (Throwable $e) {
            $order->update(['status' => PaymentStatus::Failed]);
            ActivityLog::record('Gagal membuat invoice DP', $order, $e->getMessage(), 'sistem');
            throw $e;
        }

        return $order;
    }

    private function newCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O dan 1/I agar mudah dibaca
        do {
            $rand = '';
            for ($i = 0; $i < 6; $i++) {
                $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $code = 'GNK-' . now()->format('Ymd') . '-' . $rand;
        } while (Order::where('code', $code)->exists());

        return $code;
    }

    /* ------------------------------------------------------------------
     | Invoice
     * ------------------------------------------------------------------ */

    public function createInvoice(Order $order, string $kind, int $dpp, int $ppn, string $label): Invoice
    {
        if (XenditGateway::isOff()) {
            throw new RuntimeException('Pembayaran online sedang nonaktif (PAYMENT_MODE=off). Catat pembayaran transfer lewat "Catat pembayaran manual".');
        }
        $seq = $order->invoices()->where('kind', 'pelunasan')->count() + 1;
        $externalId = $kind === 'dp' ? $order->code : "{$order->code}-L{$seq}";
        $hours = (int) Setting::get('invoice_hours');

        $invoice = new Invoice([
            'kind' => $kind,
            'external_id' => $externalId,
            'label' => $label,
            'dpp' => $dpp,
            'ppn' => $ppn,
            'amount' => $dpp + $ppn,
            'status' => PaymentStatus::Pending,
            'expires_at' => now()->addHours($hours),
        ]);

        if (XenditGateway::isDemo()) {
            $invoice->gateway_id = 'demo_' . Str::lower(Str::random(12));
            $invoice->url = route('demo-pay.show', ['invoice' => $externalId, 't' => $order->token]);
        } else {
            $items = [['name' => $label, 'quantity' => 1, 'price' => $dpp]];
            if ($ppn > 0) {
                $items[] = ['name' => 'PPN ' . rtrim(rtrim(number_format($order->ppn_percent, 2, '.', ''), '0'), '.') . '%', 'quantity' => 1, 'price' => $ppn];
            }
            $customer = ['given_names' => $order->customer_name, 'email' => $order->customer_email];
            if (preg_match('/^\+[1-9]\d{7,14}$/', $order->customer_phone)) {
                $customer['mobile_number'] = $order->customer_phone;
            }

            $x = $this->xendit->createInvoice([
                'external_id' => $externalId,
                'amount' => $dpp + $ppn,
                'currency' => 'IDR',
                'payer_email' => $order->customer_email,
                'description' => config('payment.company') . " — {$label} ({$order->code})",
                'invoice_duration' => $hours * 3600,
                'customer' => $customer,
                'items' => $items,
                'success_redirect_url' => $order->statusUrl(),
                'failure_redirect_url' => $order->statusUrl(),
            ]);
            $invoice->gateway_id = $x['id'];
            $invoice->url = $x['invoice_url'];
            if (! empty($x['expiry_date'])) {
                $invoice->expires_at = $x['expiry_date'];
            }
        }

        $order->invoices()->save($invoice);

        return $invoice;
    }

    /** Invoice pelunasan untuk sisa tagihan (atau nominal tertentu sebelum PPN). */
    public function createSettlementInvoice(Order $order, ?int $dpp = null): Invoice
    {
        $open = $order->invoices()->where('status', PaymentStatus::Pending)->where('kind', 'pelunasan')->exists();
        if ($open) {
            throw new RuntimeException('Masih ada invoice pelunasan yang belum dibayar. Batalkan dulu bila ingin membuat yang baru.');
        }

        $maxDpp = $order->maxSettlementDpp();
        $dpp ??= $maxDpp;
        if ($dpp <= 0 || $dpp > $maxDpp) {
            throw new RuntimeException('Nominal tidak valid. Maksimum sisa (sebelum PPN): ' . Pricing::rupiah($maxDpp));
        }

        $invoice = $this->createInvoice($order, 'pelunasan', $dpp, Pricing::ppn($dpp, $order->ppn_percent), "Pelunasan paket {$order->package_name}");
        ActivityLog::record('Membuat invoice pelunasan', $order, Pricing::rupiah($invoice->amount));

        return $invoice;
    }

    /**
     * Terapkan hasil pembayaran sebuah invoice. Idempoten: invoice yang sudah
     * lunas tidak diubah lagi, dan email hanya dikirim sekali.
     */
    public function applyInvoiceStatus(Invoice $invoice, string $status, array $info = []): void
    {
        $paidNow = DB::transaction(function () use ($invoice, $status, $info) {
            $inv = Invoice::whereKey($invoice->id)->lockForUpdate()->first();
            if ($inv->status !== PaymentStatus::Pending) {
                return false;
            }
            $order = $inv->order;

            if ($status === 'paid') {
                $method = trim(($info['method'] ?? '') . ' ' . ($info['channel'] ?? '')) ?: 'Xendit';
                $inv->update(['status' => PaymentStatus::Paid, 'paid_at' => $info['paid_at'] ?? now(), 'method' => $method]);
                $order->payments()->create([
                    'invoice_id' => $inv->id,
                    'kind' => $inv->kind,
                    'amount' => (int) ($info['amount'] ?? $inv->amount),
                    'method' => $method,
                    'paid_at' => $inv->paid_at,
                    'reference' => $inv->external_id,
                    'source' => $info['source'] ?? 'xendit',
                ]);
                if ($inv->kind === 'dp') {
                    $order->status = PaymentStatus::Paid;
                    $order->paid_at = $inv->paid_at;
                    if ($order->stage === OrderStage::MenungguDp) {
                        $order->stage = OrderStage::DpLunas;
                    }
                    $order->save();
                }
                ActivityLog::record($inv->kind === 'dp' ? 'DP diterima' : 'Pelunasan diterima', $order, Pricing::rupiah($inv->amount) . " via {$method} ({$info['source']})", 'sistem');

                return true;
            }

            if (in_array($status, ['expired', 'cancelled'], true)) {
                $inv->update(['status' => PaymentStatus::from($status)]);
                if ($inv->kind === 'dp' && $order->status === PaymentStatus::Pending) {
                    $order->update(['status' => PaymentStatus::from($status)]);
                }
                ActivityLog::record("Invoice {$inv->external_id} " . PaymentStatus::from($status)->getLabel(), $order, null, 'sistem');
            }

            return false;
        });

        if ($paidNow) {
            $this->notifyPaid($invoice->fresh());
        }
    }

    /** Cocokkan status invoice dengan Xendit (sumber kebenaran). */
    public function syncInvoice(Invoice $invoice, string $source): void
    {
        if (XenditGateway::isDemo() || $invoice->status !== PaymentStatus::Pending || str_starts_with((string) $invoice->gateway_id, 'demo_')) {
            return;
        }
        $x = $this->xendit->getInvoice($invoice->gateway_id);
        if (($x['external_id'] ?? null) !== $invoice->external_id) {
            throw new RuntimeException('Invoice Xendit tidak cocok dengan order.');
        }
        $status = XenditGateway::mapStatus($x['status'] ?? null);
        if ($status === 'pending') {
            return;
        }
        if ($status === 'paid' && (int) ($x['paid_amount'] ?? $x['amount'] ?? 0) < $invoice->amount) {
            throw new RuntimeException('Nominal pembayaran di Xendit lebih kecil dari tagihan.');
        }
        $this->applyInvoiceStatus($invoice, $status, [
            'paid_at' => $x['paid_at'] ?? null,
            'method' => $x['payment_method'] ?? '',
            'channel' => $x['payment_channel'] ?? '',
            'amount' => $x['paid_amount'] ?? $x['amount'] ?? null,
            'source' => $source,
        ]);
    }

    public function syncOrder(Order $order, string $source): void
    {
        foreach ($order->invoices()->where('status', PaymentStatus::Pending)->get() as $inv) {
            $this->syncInvoice($inv, $source);
        }
        $order->forceFill(['last_synced_at' => now()])->save();
    }

    /* ------------------------------------------------------------------
     | Aksi admin
     * ------------------------------------------------------------------ */

    /** Pembayaran di luar Xendit (mis. transfer langsung ke rekening). */
    public function recordManualPayment(Order $order, string $kind, int $amount, string $method, ?string $reference, ?string $note): Payment
    {
        return DB::transaction(function () use ($order, $kind, $amount, $method, $reference, $note) {
            $payment = $order->payments()->create([
                'kind' => $kind, 'amount' => $amount, 'method' => $method, 'paid_at' => now(),
                'reference' => $reference, 'note' => $note, 'source' => 'manual', 'recorded_by' => auth()->id(),
            ]);

            if ($kind === 'dp' && $order->status !== PaymentStatus::Paid) {
                $dpInvoice = $order->invoices()->where('kind', 'dp')->where('status', PaymentStatus::Pending)->first();
                if ($dpInvoice) {
                    $this->expireAtGateway($dpInvoice);
                    $dpInvoice->update(['status' => PaymentStatus::Cancelled]);
                }
                $order->status = PaymentStatus::Paid;
                $order->paid_at = now();
                if ($order->stage === OrderStage::MenungguDp) {
                    $order->stage = OrderStage::DpLunas;
                }
                $order->save();
            }

            ActivityLog::record('Mencatat pembayaran manual', $order, ucfirst($kind) . ' ' . Pricing::rupiah($amount) . " via {$method}");

            return $payment;
        });
    }

    public function cancel(Order $order, string $reason): void
    {
        foreach ($order->invoices()->where('status', PaymentStatus::Pending)->get() as $inv) {
            $this->expireAtGateway($inv);
            $inv->update(['status' => PaymentStatus::Cancelled]);
        }
        if ($order->status === PaymentStatus::Pending) {
            $order->status = PaymentStatus::Cancelled;
        }
        $order->stage = OrderStage::Batal;
        $order->save();
        ActivityLog::record('Membatalkan order', $order, $reason);
    }

    public function cancelInvoice(Invoice $invoice): void
    {
        if ($invoice->status !== PaymentStatus::Pending) {
            throw new RuntimeException('Hanya invoice yang belum dibayar yang bisa dibatalkan.');
        }
        $this->expireAtGateway($invoice);
        $invoice->update(['status' => PaymentStatus::Cancelled]);
        if ($invoice->kind === 'dp' && $invoice->order->status === PaymentStatus::Pending) {
            $invoice->order->update(['status' => PaymentStatus::Cancelled]);
        }
        ActivityLog::record("Membatalkan invoice {$invoice->external_id}", $invoice->order);
    }

    private function expireAtGateway(Invoice $invoice): void
    {
        if (XenditGateway::isDemo() || str_starts_with((string) $invoice->gateway_id, 'demo_')) {
            return;
        }
        try {
            $this->xendit->expireInvoice($invoice->gateway_id);
        } catch (Throwable $e) {
            Log::warning('Gagal expire invoice Xendit', ['invoice' => $invoice->external_id, 'error' => $e->getMessage()]);
        }
    }

    /* ------------------------------------------------------------------
     | Notifikasi email (memakai pengaturan MAIL_* di .env)
     * ------------------------------------------------------------------ */

    private function notifyPaid(Invoice $invoice): void
    {
        $order = $invoice->order;
        $company = config('payment.company');
        $paid = Pricing::rupiah($invoice->amount);
        $jenis = $invoice->kind === 'dp' ? 'DP' : 'Pelunasan';
        $en = $order->lang === 'en';

        $send = function (?string $to, string $subject, string $body) {
            if (! $to) {
                return;
            }
            try {
                Mail::raw($body, fn ($m) => $m->to($to)->subject($subject));
            } catch (Throwable $e) {
                Log::warning('Email notifikasi gagal', ['to' => $to, 'error' => $e->getMessage()]);
            }
        };

        $send(Setting::get('admin_email'), "[{$jenis} diterima] {$order->code} — {$order->package_name} — {$order->customer_name}",
            "{$jenis} diterima: {$paid} via {$invoice->method}\n\n"
            . "Order   : {$order->code}\nPaket   : {$order->package_name}\n"
            . "Nama    : {$order->customer_name}\nEmail   : {$order->customer_email}\nWA/HP   : {$order->customer_phone}\n"
            . 'Perusahaan: ' . ($order->customer_company ?: '-') . "\n\nKebutuhan:\n" . ($order->customer_notes ?: '-')
            . "\n\nKelola di panel admin: " . url('/admin/orders/' . $order->id));

        if ($invoice->kind === 'dp') {
            $body = $en
                ? "Hi {$order->customer_name},\n\nThank you — we have received your down payment ({$paid}).\n\nOrder: {$order->code}\nPackage: {$order->package_name}\n\nOur team will contact you within 1 business day to schedule the kick-off and confirm the final scope.\n\nTrack your order: {$order->statusUrl()}\n\n— {$company}"
                : "Halo {$order->customer_name},\n\nTerima kasih — pembayaran DP Anda ({$paid}) sudah kami terima.\n\nOrder: {$order->code}\nPaket: {$order->package_name}\n\nTim kami akan menghubungi Anda dalam 1×24 jam kerja untuk menjadwalkan kick-off dan menyepakati ruang lingkup final.\n\nPantau order Anda: {$order->statusUrl()}\n\n— {$company}";
            $send($order->customer_email, ($en ? 'Down payment received — ' : 'DP diterima — ') . $order->code, $body);
        } else {
            $body = $en
                ? "Hi {$order->customer_name},\n\nWe have received your payment of {$paid} for order {$order->code}. Thank you!\n\nTrack your order: {$order->statusUrl()}\n\n— {$company}"
                : "Halo {$order->customer_name},\n\nPembayaran sebesar {$paid} untuk order {$order->code} sudah kami terima. Terima kasih!\n\nPantau order Anda: {$order->statusUrl()}\n\n— {$company}";
            $send($order->customer_email, ($en ? 'Payment received — ' : 'Pembayaran diterima — ') . $order->code, $body);
        }
    }
}
