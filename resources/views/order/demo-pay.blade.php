<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title>Simulasi Pembayaran — {{ $invoice->external_id }}</title>
<style>
  body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#eef1f7;color:#0f172a;display:grid;place-items:center;min-height:100vh;padding:20px;box-sizing:border-box}
  .card{background:#fff;border-radius:18px;box-shadow:0 20px 50px -20px rgba(15,23,42,.35);max-width:440px;width:100%;overflow:hidden}
  .demo{background:#fef3c7;color:#92400e;font-size:.82rem;font-weight:600;padding:10px 20px}
  .in{padding:24px} h1{font-size:1.1rem;margin:0 0 4px} .muted{color:#64748b;font-size:.88rem;margin:0}
  .amt{font-size:2rem;font-weight:800;margin:18px 0 4px}
  .m{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:18px 0}
  .m label{border:1.5px solid #e5e7ef;border-radius:10px;padding:10px;font-size:.9rem;cursor:pointer;display:flex;gap:8px;align-items:center}
  .m input:checked+span{font-weight:700;color:#4f46e5}
  button{width:100%;border:0;border-radius:999px;padding:13px;font:inherit;font-weight:700;cursor:pointer;margin-top:8px}
  .pay{background:linear-gradient(120deg,#6366f1,#a855f7);color:#fff} .exp{background:#f1f5f9;color:#475569}
  .done{padding:14px;border-radius:10px;background:#f1f5f9;margin-top:14px} a{color:#4f46e5}
</style></head><body>
<div class="card">
  <div class="demo">MODE DEMO — tidak ada uang sungguhan. Di mode live, customer melihat halaman pembayaran Xendit.</div>
  <div class="in">
    <h1>{{ $invoice->label }}</h1>
    <p class="muted">Order {{ $invoice->order->code }} · {{ $invoice->order->customer_name }}</p>
    <div class="amt">Rp {{ number_format($invoice->amount, 0, ',', '.') }}</div>
    <p class="muted">Rp {{ number_format($invoice->dpp, 0, ',', '.') }}@if ($invoice->ppn) + PPN Rp {{ number_format($invoice->ppn, 0, ',', '.') }}@endif</p>
    @if ($invoice->status === \App\Enums\PaymentStatus::Pending)
      <form method="post" action="{{ route('demo-pay.pay', ['invoice' => $invoice->external_id]) }}">
        @csrf
        <input type="hidden" name="t" value="{{ request('t') }}">
        <div class="m">
          @foreach ($methods as $i => $m)
            <label><input type="radio" name="method" value="{{ $m }}" @checked($i === 0)><span>{{ $m }}</span></label>
          @endforeach
        </div>
        <button class="pay" name="action" value="pay">Simulasikan pembayaran berhasil</button>
        <button class="exp" name="action" value="expire">Simulasikan invoice kedaluwarsa</button>
      </form>
    @else
      <div class="done">Invoice ini sudah berstatus <b>{{ $invoice->status->getLabel() }}</b>. <a href="{{ $invoice->order->statusUrl() }}">Lihat status order →</a></div>
    @endif
  </div>
</div>
</body></html>
