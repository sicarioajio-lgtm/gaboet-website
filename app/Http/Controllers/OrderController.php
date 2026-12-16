<?php

namespace App\Http\Controllers;

use App\Enums\OrderStage;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Package;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\Pricing;
use App\Services\XenditGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class OrderController extends Controller
{
    /** Halaman order: pilih paket, isi data, bayar DP. */
    public function create(Request $request): View
    {
        if (XenditGateway::isOff()) {
            return view('order.closed');
        }

        $packages = Package::where('is_active', true)->orderBy('sort')->get();
        $quotes = $packages->mapWithKeys(fn ($p) => [$p->code => [
            'ID' => Pricing::quote($p, 'ID'),
            'OTHER' => Pricing::quote($p, 'OTHER'),
        ]]);

        return view('order.create', [
            'packages' => $packages,
            'quotes' => $quotes,
            'selected' => $request->query('paket', $packages->first()?->code),
            'dpPercent' => (int) Setting::get('dp_percent'),
            'invoiceHours' => (int) Setting::get('invoice_hours'),
            'env' => XenditGateway::environment(),
        ]);
    }

    public function store(Request $request, OrderService $orders): RedirectResponse
    {
        if (XenditGateway::isOff()) {
            return redirect()->route('order.create');
        }

        $en = $request->input('lang') === 'en';

        // Honeypot: kolom tersembunyi yang hanya diisi bot.
        if (filled($request->input('website'))) {
            abort(422);
        }

        $phone = preg_replace('/[^\d+]/', '', (string) $request->input('phone'));
        if (str_starts_with($phone, '0')) {
            $phone = '+62' . substr($phone, 1);
        } elseif (str_starts_with($phone, '62')) {
            $phone = '+' . $phone;
        }
        $request->merge(['phone' => $phone]);

        $data = $request->validate([
            'package' => ['required', 'string', 'exists:packages,code'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['required', 'regex:/^\+?\d{8,15}$/'],
            'company' => ['nullable', 'string', 'max:120'],
            'country' => ['required', 'in:ID,OTHER'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'agree' => ['accepted'],
        ], $en ? [
            'phone.regex' => 'Please enter a valid phone/WhatsApp number.',
            'agree.accepted' => 'Please accept the order terms.',
        ] : [
            'required' => 'Kolom ini wajib diisi.',
            'email' => 'Alamat email tidak valid.',
            'min' => 'Terlalu pendek.',
            'max' => 'Terlalu panjang.',
            'phone.regex' => 'Nomor WhatsApp/HP tidak valid.',
            'agree.accepted' => 'Mohon setujui ketentuan pemesanan.',
            'exists' => 'Paket tidak tersedia.',
        ]);

        $package = Package::where('code', $data['package'])->where('is_active', true)->firstOrFail();

        try {
            $order = $orders->create($package, [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'company' => $data['company'] ?? null,
                'country' => $data['country'],
                'notes' => $data['notes'] ?? null,
            ], $en ? 'en' : 'id', $request->ip());
        } catch (Throwable $e) {
            Log::error('Order gagal dibuat', ['error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['gateway' => $en
                ? 'The payment gateway is unavailable right now. Please try again or contact us on WhatsApp.'
                : 'Gateway pembayaran sedang bermasalah. Silakan coba lagi atau hubungi kami via WhatsApp.']);
        }

        return redirect()->away($order->invoices()->first()->url);
    }

    /** Halaman status order untuk customer (butuh token rahasia dari link). */
    public function status(Request $request, string $code): View
    {
        return view('order.status', ['order' => $this->findForCustomer($request, $code)]);
    }

    public function statusJson(Request $request, string $code, OrderService $orders): JsonResponse
    {
        $order = $this->findForCustomer($request, $code);

        // Bila webhook belum masuk, tanyakan langsung ke Xendit (maks. 1x per 20 detik).
        $hasPending = $order->invoices()->where('status', PaymentStatus::Pending)->exists();
        if ($hasPending && ! XenditGateway::isDemo() && (! $order->last_synced_at || $order->last_synced_at->lt(now()->subSeconds(20)))) {
            try {
                $orders->syncOrder($order, 'status-page');
            } catch (Throwable $e) {
                Log::info('Sinkron status gagal', ['order' => $order->code, 'error' => $e->getMessage()]);
            }
            $order->refresh();
        }

        return response()->json(self::publicPayload($order));
    }

    public static function publicPayload(Order $order): array
    {
        $open = $order->invoices()->where('status', PaymentStatus::Pending)->latest('id')->first();
        $stages = array_values(array_filter(OrderStage::cases(), fn ($s) => $s !== OrderStage::Batal));

        return [
            'code' => $order->code,
            'created_at' => $order->created_at->toIso8601String(),
            'status' => $order->status->value,
            'stage' => $order->stage->value,
            'stages' => array_map(fn ($s) => ['value' => $s->value, 'id' => $s->getLabel(), 'en' => $s->labelEn()], $stages),
            'env' => $order->env,
            'name' => $order->customer_name,
            'package' => $order->package_name,
            'dp_percent' => $order->dp_percent,
            'dp_total' => $order->dp_total,
            'paid' => $order->paidTotal(),
            'outstanding' => $order->outstanding(),
            'open_invoice' => $open ? [
                'label' => $open->label,
                'amount' => $open->amount,
                'url' => $open->url,
                'expires_at' => $open->expires_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function findForCustomer(Request $request, string $code): Order
    {
        $order = Order::where('code', $code)->first();
        $token = (string) $request->query('t', '');
        abort_unless($order && $token !== '' && hash_equals($order->token, $token), 404);

        return $order;
    }
}
