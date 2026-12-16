<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Services\OrderService;
use App\Services\XenditGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman SIMULASI pembayaran — hanya aktif bila PAYMENT_MODE=demo. */
class DemoPayController extends Controller
{
    public const METHODS = [
        'VA BCA' => ['BANK_TRANSFER', 'BCA'],
        'QRIS' => ['QR_CODE', 'QRIS'],
        'OVO' => ['EWALLET', 'OVO'],
        'Kartu kredit' => ['CREDIT_CARD', 'VISA'],
    ];

    public function show(Request $request, string $invoice): View
    {
        return view('order.demo-pay', ['invoice' => $this->find($request, $invoice), 'methods' => array_keys(self::METHODS)]);
    }

    public function pay(Request $request, string $invoice, OrderService $orders): RedirectResponse
    {
        $inv = $this->find($request, $invoice);
        if ($inv->status === PaymentStatus::Pending) {
            if ($request->input('action') === 'pay') {
                [$method, $channel] = self::METHODS[$request->input('method')] ?? self::METHODS['VA BCA'];
                $orders->applyInvoiceStatus($inv, 'paid', ['method' => $method, 'channel' => $channel, 'source' => 'demo']);
            } elseif ($request->input('action') === 'expire') {
                $orders->applyInvoiceStatus($inv, 'expired', ['source' => 'demo']);
            }
        }

        return redirect()->to($inv->order->statusUrl());
    }

    private function find(Request $request, string $externalId): Invoice
    {
        abort_unless(XenditGateway::isDemo() && ! XenditGateway::isOff(), 404);
        $inv = Invoice::with('order')->where('external_id', $externalId)->first();
        $token = (string) $request->input('t', '');
        abort_unless($inv && $token !== '' && hash_equals($inv->order->token, $token), 404);

        return $inv;
    }
}
