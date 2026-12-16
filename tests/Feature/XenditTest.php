<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Alur dengan Xendit sungguhan (API dipalsukan dengan Http::fake). */
class XenditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payment.mode' => 'xendit', 'payment.xendit.secret_key' => 'xnd_development_test', 'payment.xendit.callback_token' => 'cb-secret']);
    }

    private function placeOrder(): Order
    {
        Http::fake(['api.xendit.co/v2/invoices' => Http::response([
            'id' => 'inv_123', 'invoice_url' => 'https://checkout-staging.xendit.co/web/inv_123', 'expiry_date' => now()->addDays(3)->toIso8601String(),
        ])]);
        $this->post('/order', [
            'package' => 'starter', 'name' => 'Sari', 'email' => 'sari@contoh.com', 'phone' => '081234567890',
            'country' => 'ID', 'agree' => '1',
        ])->assertRedirect('https://checkout-staging.xendit.co/web/inv_123');

        return Order::firstOrFail();
    }

    private function webhook(Order $order, string $token = 'cb-secret')
    {
        return $this->postJson('/webhooks/xendit', ['id' => 'inv_123', 'external_id' => $order->code, 'status' => 'PAID'], ['x-callback-token' => $token]);
    }

    public function test_invoice_request_sent_to_xendit_with_server_amount(): void
    {
        $order = $this->placeOrder();
        $this->assertSame('test', $order->env);
        Http::assertSent(fn ($req) => $req->url() === 'https://api.xendit.co/v2/invoices'
            && $req['amount'] === 5_078_250            // 4.575.000 + PPN 503.250
            && $req['currency'] === 'IDR'
            && $req['customer']['mobile_number'] === '+6281234567890'
            && count($req['items']) === 2
            && str_contains($req['success_redirect_url'], '/order/KND-'));
    }

    public function test_webhook_rejects_wrong_token(): void
    {
        $order = $this->placeOrder();
        $this->webhook($order, 'salah')->assertForbidden();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);
    }

    public function test_webhook_verifies_status_with_xendit_before_marking_paid(): void
    {
        $order = $this->placeOrder();

        // Webhook pertama mengaku PAID, tapi Xendit bilang masih PENDING: tidak boleh lunas.
        Http::fake(['api.xendit.co/v2/invoices/inv_123' => Http::sequence()
            ->push(['id' => 'inv_123', 'external_id' => $order->code, 'status' => 'PENDING', 'amount' => 5_078_250])
            ->push([
                'id' => 'inv_123', 'external_id' => $order->code, 'status' => 'PAID', 'amount' => 5_078_250, 'paid_amount' => 5_078_250,
                'payment_method' => 'BANK_TRANSFER', 'payment_channel' => 'BCA', 'paid_at' => now()->toIso8601String(),
            ])]);

        $this->webhook($order)->assertOk();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);

        $this->webhook($order)->assertOk();
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->status);
        $this->assertSame(5_078_250, $order->paidTotal());
        $this->assertSame('BANK_TRANSFER BCA', $order->payments()->first()->method);
    }

    public function test_webhook_rejects_underpayment(): void
    {
        $order = $this->placeOrder();
        Http::fake(['api.xendit.co/v2/invoices/inv_123' => Http::response([
            'id' => 'inv_123', 'external_id' => $order->code, 'status' => 'PAID', 'amount' => 5_078_250, 'paid_amount' => 100,
        ])]);
        $this->webhook($order)->assertStatus(500);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);
    }

    public function test_unknown_invoice_is_acknowledged_but_ignored(): void
    {
        $this->postJson('/webhooks/xendit', ['id' => 'x', 'external_id' => 'TEST-XENDIT'], ['x-callback-token' => 'cb-secret'])
            ->assertOk()->assertJsonPath('ignored', 'invoice tidak dikenal');
    }

    public function test_status_page_syncs_with_xendit_when_webhook_is_missing(): void
    {
        $order = $this->placeOrder();
        Http::fake(['api.xendit.co/v2/invoices/inv_123' => Http::response([
            'id' => 'inv_123', 'external_id' => $order->code, 'status' => 'SETTLED', 'amount' => 5_078_250, 'paid_amount' => 5_078_250,
            'payment_method' => 'QR_CODE', 'payment_channel' => 'QRIS',
        ])]);
        $this->getJson(route('order.status.json', ['code' => $order->code, 't' => $order->token]))
            ->assertOk()->assertJsonPath('status', 'paid');
    }

    public function test_gateway_failure_shows_friendly_error(): void
    {
        Http::fake(['api.xendit.co/*' => Http::response(['message' => 'boom'], 500)]);
        $this->from('/order')->post('/order', [
            'package' => 'starter', 'name' => 'Sari', 'email' => 'sari@contoh.com', 'phone' => '081234567890', 'country' => 'ID', 'agree' => '1',
        ])->assertRedirect('/order')->assertSessionHasErrors('gateway');
        $this->assertSame(PaymentStatus::Failed, Order::first()->status);
    }
}
