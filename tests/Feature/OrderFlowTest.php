<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $over = []): array
    {
        return array_merge([
            'package' => 'growth', 'name' => 'Budi Santoso', 'email' => 'budi@contoh.co.id', 'phone' => '0812 3456 7890',
            'company' => 'PT Maju', 'country' => 'ID', 'notes' => 'Butuh aplikasi kasir', 'agree' => '1', 'lang' => 'id',
        ], $over);
    }

    public function test_order_page_shows_active_packages(): void
    {
        $this->get('/order?paket=growth')->assertOk()->assertSee('Growth')->assertSee('Starter')->assertSee('MODE DEMO');
    }

    public function test_homepage_is_served(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_domestic_order_computes_dp_and_ppn_on_server(): void
    {
        $res = $this->post('/order', $this->form());
        $order = Order::firstOrFail();

        $res->assertRedirect($order->invoices()->first()->url);
        $this->assertSame(29_000_000, $order->dp_amount);       // 50% × 58 jt
        $this->assertSame(3_190_000, $order->dp_ppn);           // 11% × DP
        $this->assertSame(32_190_000, $order->dp_total);
        $this->assertSame('+6281234567890', $order->customer_phone);
        $this->assertSame(PaymentStatus::Pending, $order->status);
        $this->assertSame(OrderStage::MenungguDp, $order->stage);
        $this->assertMatchesRegularExpression('/^GNK-\d{8}-[A-HJ-NP-Z2-9]{6}$/', $order->code);
        $this->assertStringStartsWith('GNK-' . now()->format('Ymd') . '-', $order->code);
        $this->assertSame(32_190_000, $order->invoices()->first()->amount);
    }

    public function test_foreign_client_has_no_ppn_by_default(): void
    {
        $this->post('/order', $this->form(['package' => 'starter', 'country' => 'OTHER']));
        $order = Order::firstOrFail();
        $this->assertSame(4_575_000, $order->dp_total);
        $this->assertEquals(0, $order->ppn_percent);
    }

    public function test_settings_change_dp_percentage_for_new_orders(): void
    {
        Setting::put(['dp_percent' => 40]);
        $this->post('/order', $this->form(['package' => 'starter']));
        $this->assertSame(3_660_000, Order::first()->dp_amount);
    }

    public function test_client_cannot_tamper_with_price(): void
    {
        $this->post('/order', $this->form(['dp_total' => 1000, 'amount' => 1000, 'package_price' => 1000]));
        $this->assertSame(32_190_000, Order::first()->dp_total);
    }

    public function test_validation_and_terms_required(): void
    {
        $this->post('/order', $this->form(['email' => 'bukan-email', 'agree' => null]))
            ->assertSessionHasErrors(['email', 'agree']);
        $this->assertSame(0, Order::count());
    }

    public function test_inactive_package_cannot_be_ordered(): void
    {
        Package::where('code', 'growth')->update(['is_active' => false]);
        $this->post('/order', $this->form())->assertNotFound();
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->post('/order', $this->form(['website' => 'http://spam']))->assertStatus(422);
        $this->assertSame(0, Order::count());
    }

    public function test_demo_payment_marks_order_paid_and_sends_emails(): void
    {
        Mail::fake();
        Setting::put(['admin_email' => 'admin@gaboet.test']);
        $this->post('/order', $this->form());
        $order = Order::first();
        $inv = $order->invoices()->first();

        $this->get("/demo-pay/{$inv->external_id}?t={$order->token}")->assertOk()->assertSee('Rp 32.190.000');
        $this->post("/demo-pay/{$inv->external_id}", ['t' => $order->token, 'action' => 'pay', 'method' => 'QRIS'])
            ->assertRedirect($order->statusUrl());

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->status);
        $this->assertSame(OrderStage::DpLunas, $order->stage);
        $this->assertSame(32_190_000, $order->paidTotal());
        $this->assertSame('QR_CODE QRIS', $order->payments()->first()->method);

        // Idempoten: bayar dua kali tidak membuat pembayaran ganda.
        $this->post("/demo-pay/{$inv->external_id}", ['t' => $order->token, 'action' => 'pay']);
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_status_page_requires_valid_token(): void
    {
        $this->post('/order', $this->form());
        $order = Order::first();

        $this->get("/order/{$order->code}?t=salah")->assertNotFound();
        $this->get("/order/{$order->code}")->assertNotFound();
        $this->get($order->statusUrl())->assertOk()->assertSee($order->code);
        $this->getJson(route('order.status.json', ['code' => $order->code, 't' => $order->token]))
            ->assertOk()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('open_invoice.amount', 32_190_000)
            ->assertJsonMissingPath('token');
    }

    public function test_expired_invoice_updates_status(): void
    {
        $this->post('/order', $this->form());
        $order = Order::first();
        $inv = $order->invoices()->first();
        $this->post("/demo-pay/{$inv->external_id}", ['t' => $order->token, 'action' => 'expire']);
        $this->assertSame(PaymentStatus::Expired, $order->fresh()->status);
    }

    public function test_demo_pay_is_disabled_in_live_mode(): void
    {
        $this->post('/order', $this->form());
        $order = Order::first();
        $inv = $order->invoices()->first();
        config(['payment.mode' => 'xendit']);
        $this->get("/demo-pay/{$inv->external_id}?t={$order->token}")->assertNotFound();
    }

    public function test_off_mode_closes_online_ordering(): void
    {
        // Order dibuat saat mode demo, lalu website dinyalakan dengan PAYMENT_MODE=off.
        $this->post('/order', $this->form());
        $order = Order::first();
        $inv = $order->invoices()->first();
        config(['payment.mode' => 'off']);

        $this->get('/order?paket=growth')->assertOk()
            ->assertSee('Pemesanan online segera dibuka')->assertSee('js-wa', false)
            ->assertDontSee('orderForm', false)->assertDontSee('MODE DEMO')->assertDontSee('diproses aman oleh Xendit');
        $this->post('/order', $this->form(['email' => 'lain@contoh.com']))->assertRedirect(route('order.create'));
        $this->assertSame(1, Order::count());
        // Link bayar simulasi tidak boleh bisa dipakai saat website publik.
        $this->get("/demo-pay/{$inv->external_id}?t={$order->token}")->assertNotFound();
        $this->post("/demo-pay/{$inv->external_id}?t={$order->token}", ['method' => 'QRIS'])->assertNotFound();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->status);
    }

    public function test_order_rate_limit(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->post('/order', $this->form());
        }
        $this->post('/order', $this->form())->assertStatus(429);
    }
}
