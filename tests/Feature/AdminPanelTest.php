<?php

namespace Tests\Feature;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Orders\RelationManagers\InvoicesRelationManager;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::create(['name' => 'Owner', 'email' => 'owner@test.id', 'password' => 'Rahasia12345', 'role' => 'owner']);
    }

    private function staff(): User
    {
        return User::create(['name' => 'Staf', 'email' => 'staf@test.id', 'password' => 'Rahasia12345', 'role' => 'staff']);
    }

    private function paidOrder(): Order
    {
        $order = app(OrderService::class)->create(Package::where('code', 'starter')->first(), [
            'name' => 'Rina', 'email' => 'rina@contoh.com', 'phone' => '+6281200000000', 'company' => null, 'country' => 'ID', 'notes' => null,
        ], 'id', '127.0.0.1');
        app(OrderService::class)->applyInvoiceStatus($order->invoices()->first(), 'paid', ['method' => 'QR_CODE', 'channel' => 'QRIS', 'source' => 'demo']);

        return $order->fresh();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_inactive_user_cannot_access_panel(): void
    {
        $u = $this->staff();
        $u->update(['is_active' => false]);
        $this->actingAs($u)->get('/admin')->assertForbidden();
    }

    public function test_owner_sees_all_pages(): void
    {
        $this->paidOrder();
        $this->actingAs($this->owner());
        foreach (['/admin', '/admin/orders', '/admin/packages', '/admin/users', '/admin/settings', '/admin/activity-logs', '/admin/profile'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/admin/orders/' . Order::first()->id)->assertOk()->assertSee(Order::first()->code)
            ->assertSee('Indonesia')->assertDontSee('Luar negeri')->assertSee('Demo')->assertSee('Rp 5.078.250');
    }

    public function test_staff_cannot_open_owner_pages(): void
    {
        $this->actingAs($this->staff());
        $this->get('/admin/orders')->assertOk();
        foreach (['/admin/packages', '/admin/users', '/admin/settings', '/admin/activity-logs'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_staff_actions_are_limited(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->staff());
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->assertActionVisible('stage')
            ->assertActionHidden('finalPrice')
            ->assertActionHidden('settlement')
            ->assertActionHidden('manualPayment');
    }

    public function test_list_tabs_filter_orders(): void
    {
        $this->paidOrder();
        $this->actingAs($this->owner());
        Livewire::test(ListOrders::class)->assertCanSeeTableRecords(Order::all());
        Livewire::test(ListOrders::class, ['activeTab' => 'menunggu'])->assertCountTableRecords(0);
        Livewire::test(ListOrders::class, ['activeTab' => 'berjalan'])->assertCountTableRecords(1);
    }

    public function test_full_project_lifecycle(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->owner());
        $page = fn () => Livewire::test(ViewOrder::class, ['record' => $order->id]);

        $page()->callAction('stage', data: ['stage' => 'kickoff', 'note' => 'Meeting kick-off selesai'])->assertHasNoActionErrors();
        $this->assertSame(OrderStage::Kickoff, $order->fresh()->stage);
        $this->assertSame(1, $order->notes()->count());

        // Ruang lingkup disepakati: harga final naik jadi 12 jt.
        $page()->callAction('finalPrice', data: ['final_price' => 12_000_000])->assertHasNoActionErrors();
        $order->refresh();
        // Kontrak = DP 5.078.250 + sisa 7.425.000 + PPN 816.750 = 13.320.000 (= 12 jt × 1,11)
        $this->assertSame(13_320_000, $order->contractTotal());
        $this->assertSame(8_241_750, $order->outstanding());
        $this->assertSame(7_425_000, $order->maxSettlementDpp());

        // Harga final tidak boleh di bawah DP.
        $page()->callAction('finalPrice', data: ['final_price' => 1000])->assertHasActionErrors(['final_price']);

        $page()->callAction('settlement', data: ['dpp' => 7_425_000])->assertHasNoActionErrors();
        $inv = $order->invoices()->where('kind', 'pelunasan')->firstOrFail();
        $this->assertSame("{$order->code}-L1", $inv->external_id);
        $this->assertSame(8_241_750, $inv->amount);

        // Tidak boleh membuat invoice pelunasan kedua selagi yang pertama belum dibayar.
        $this->expectExceptionMessage('Masih ada invoice pelunasan');
        try {
            app(OrderService::class)->createSettlementInvoice($order->fresh(), 1000);
        } finally {
            $this->post("/demo-pay/{$inv->external_id}", ['t' => $order->token, 'action' => 'pay']);
            $order->refresh();
            $this->assertSame(0, $order->outstanding());
            $this->assertSame(13_320_000, $order->paidTotal());
        }
    }

    public function test_manual_dp_payment_marks_order_paid_and_cancels_open_invoice(): void
    {
        $order = app(OrderService::class)->create(Package::where('code', 'growth')->first(), [
            'name' => 'Andi', 'email' => 'andi@contoh.com', 'phone' => '+6281200000001', 'company' => null, 'country' => 'ID', 'notes' => null,
        ], 'id', null);
        $this->actingAs($this->owner());
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction('manualPayment', data: ['kind' => 'dp', 'amount' => 32_190_000, 'method' => 'Transfer BCA', 'reference' => 'TRX-1'])
            ->assertHasNoActionErrors();
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->status);
        $this->assertSame(OrderStage::DpLunas, $order->stage);
        $this->assertSame(PaymentStatus::Cancelled, $order->invoices()->first()->status);
        $this->assertSame('manual', $order->payments()->first()->source);
    }

    public function test_cancel_order(): void
    {
        $order = app(OrderService::class)->create(Package::where('code', 'starter')->first(), [
            'name' => 'Dewi', 'email' => 'dewi@contoh.com', 'phone' => '+6281200000002', 'company' => null, 'country' => 'ID', 'notes' => null,
        ], 'id', null);
        $this->actingAs($this->owner());
        Livewire::test(ViewOrder::class, ['record' => $order->id])->callAction('cancel', data: ['reason' => 'Customer membatalkan'])->assertHasNoActionErrors();
        $order->refresh();
        $this->assertSame(OrderStage::Batal, $order->stage);
        $this->assertSame(PaymentStatus::Cancelled, $order->status);
        $this->assertTrue(ActivityLog::where('action', 'Membatalkan order')->exists());
    }

    public function test_owner_can_cancel_open_invoice_from_table(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->owner());
        $order->update(['final_price' => 20_000_000]);
        $inv = app(OrderService::class)->createSettlementInvoice($order->fresh());
        Livewire::test(InvoicesRelationManager::class, ['ownerRecord' => $order, 'pageClass' => ViewOrder::class])
            ->callTableAction('cancelInvoice', $inv);
        $this->assertSame(PaymentStatus::Cancelled, $inv->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->status); // DP tetap lunas
    }

    public function test_settings_page_saves_values(): void
    {
        $this->actingAs($this->owner());
        Livewire::test(Settings::class)
            ->fillForm(['dp_percent' => 40, 'invoice_hours' => 48, 'ppn_percent' => 11, 'ppn_foreign_clients' => true, 'admin_email' => 'order@gaboet.test'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(40, Setting::get('dp_percent'));
        $this->assertTrue(Setting::get('ppn_foreign_clients'));
        $this->assertSame('order@gaboet.test', Setting::get('admin_email'));
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->owner());
        Livewire::test(Settings::class)
            ->fillForm(['dp_percent' => 5, 'invoice_hours' => 0, 'ppn_percent' => 11])
            ->call('save')
            ->assertHasFormErrors(['dp_percent', 'invoice_hours']);
    }

    public function test_seeder_creates_no_default_accounts(): void
    {
        $this->seed();

        $this->assertSame(0, User::count());
        $this->assertSame(2, Package::count());
    }

    public function test_settings_shows_off_mode_and_settlement_is_hidden(): void
    {
        $order = $this->paidOrder();
        config(['payment.mode' => 'off']);
        $this->actingAs($this->owner());

        $this->get('/admin/settings')->assertOk()->assertSee('NONAKTIF');
        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionHidden('settlement');
    }
}
