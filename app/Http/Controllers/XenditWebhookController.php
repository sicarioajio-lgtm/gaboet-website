<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

/**
 * Webhook Xendit "Invoices paid / expired".
 * URL untuk dashboard Xendit:  https://DOMAIN-ANDA/webhooks/xendit
 *
 * Keamanan berlapis:
 * 1. Header x-callback-token harus sama dengan XENDIT_CALLBACK_TOKEN.
 * 2. Status tidak diambil dari isi webhook, melainkan dicek ulang ke API Xendit.
 */
class XenditWebhookController extends Controller
{
    public function __invoke(Request $request, OrderService $orders): JsonResponse
    {
        $expected = (string) config('payment.xendit.callback_token');
        if ($expected === '' || ! hash_equals($expected, (string) $request->header('x-callback-token'))) {
            return response()->json(['ok' => false, 'error' => 'invalid token'], 403);
        }

        $invoice = Invoice::where('external_id', (string) $request->input('external_id'))->first();
        if (! $invoice) {
            return response()->json(['ok' => true, 'ignored' => 'invoice tidak dikenal']);
        }
        if ((string) $request->input('id') !== (string) $invoice->gateway_id) {
            return response()->json(['ok' => true, 'ignored' => 'id invoice tidak cocok']);
        }

        try {
            $orders->syncInvoice($invoice, 'webhook');
        } catch (Throwable $e) {
            ActivityLog::record('Webhook gagal diverifikasi', $invoice->order, $e->getMessage(), 'sistem');

            return response()->json(['ok' => false, 'error' => 'verification failed'], 500); // Xendit akan mencoba ulang
        }

        return response()->json(['ok' => true, 'status' => $invoice->fresh()->status->value]);
    }
}
