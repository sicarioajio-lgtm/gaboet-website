<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Klien kecil untuk Xendit Invoice API (v2). */
class XenditGateway
{
    public static function isDemo(): bool
    {
        return config('payment.mode') !== 'xendit';
    }

    /** PAYMENT_MODE=off: order online ditutup sementara (mis. akun Xendit belum aktif). */
    public static function isOff(): bool
    {
        return config('payment.mode') === 'off';
    }

    /** off | demo | test | live — ditampilkan di panel admin. */
    public static function environment(): string
    {
        if (static::isOff()) {
            return 'off';
        }
        if (static::isDemo()) {
            return 'demo';
        }
        return str_starts_with((string) config('payment.xendit.secret_key'), 'xnd_production_') ? 'live' : 'test';
    }

    public function createInvoice(array $payload): array
    {
        return $this->request('post', '/v2/invoices', $payload);
    }

    public function getInvoice(string $id): array
    {
        return $this->request('get', '/v2/invoices/' . rawurlencode($id));
    }

    public function expireInvoice(string $id): array
    {
        return $this->request('post', '/invoices/' . rawurlencode($id) . '/expire!');
    }

    public static function mapStatus(?string $status): string
    {
        return match (strtoupper((string) $status)) {
            'PAID', 'SETTLED' => 'paid',
            'EXPIRED' => 'expired',
            default => 'pending',
        };
    }

    private function request(string $method, string $path, array $data = []): array
    {
        $key = (string) config('payment.xendit.secret_key');
        if ($key === '') {
            throw new RuntimeException('XENDIT_SECRET_KEY belum diisi di file .env.');
        }

        $res = Http::withBasicAuth($key, '')
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(30)
            ->{$method}(config('payment.xendit.base_url') . $path, $method === 'get' ? null : $data);

        if ($res->failed()) {
            throw new RuntimeException('Xendit ' . $res->status() . ': ' . ($res->json('message') ?? $res->json('error_code') ?? substr($res->body(), 0, 200)));
        }

        return $res->json() ?? [];
    }
}
