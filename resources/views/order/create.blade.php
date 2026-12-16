@extends('order.layout')
@section('title', 'Pesan Paket')
@section('page', 'create')

@section('content')
<section class="order-hero">
  <div class="container">
    <span class="eyebrow eyebrow--light" data-t="eyebrow">Pemesanan Online</span>
    <h1 data-t="title">Pesan paket & mulai proyek Anda</h1>
    <p data-t="lead">Bayar DP {{ $dpPercent }}% secara online. Tim kami menghubungi Anda dalam 1×24 jam kerja untuk kick-off dan menyepakati ruang lingkup final.</p>
  </div>
</section>

<div class="container order-grid">
  <form method="POST" action="{{ route('order.store') }}" id="orderForm" class="order-form" novalidate>
    @csrf
    <input type="hidden" name="lang" id="langInput" value="id">
    <div class="hp-field" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    @if ($env === 'demo')
      <div class="order-alert order-alert--demo" data-t="demoNote">MODE DEMO — pembayaran hanya simulasi, tidak ada uang sungguhan.</div>
    @elseif ($env === 'test')
      <div class="order-alert order-alert--demo" data-t="testNote">MODE UJI COBA XENDIT — gunakan data pembayaran uji, tidak ada uang sungguhan.</div>
    @endif

    @if ($errors->any())
      <div class="order-alert order-alert--error" role="alert">
        <b data-t="errTitle">Periksa kembali data Anda:</b>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
    @endif

    <fieldset class="order-card">
      <legend><span class="ostep">1</span> <span data-t="s1">Pilih paket</span></legend>
      <div class="pkg-list">
        @foreach ($packages as $p)
          <label class="pkg">
            <input type="radio" name="package" value="{{ $p->code }}" @checked(old('package', $selected) === $p->code)>
            <span class="pkg__body">
              <span class="pkg__name">{{ $p->name }}</span>
              <span class="pkg__desc" data-t="pkg.{{ $p->code }}">{{ $p->description }}</span>
              <span class="pkg__price"><small data-t="from">Mulai dari</small> Rp {{ number_format($p->price, 0, ',', '.') }}</span>
            </span>
          </label>
        @endforeach
      </div>
    </fieldset>

    <fieldset class="order-card">
      <legend><span class="ostep">2</span> <span data-t="s2">Data Anda</span></legend>
      <div class="field">
        <label for="name" data-t="name">Nama lengkap</label>
        <input id="name" name="name" type="text" autocomplete="name" required maxlength="100" value="{{ old('name') }}" @class(['is-invalid' => $errors->has('name')])>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="email" data-t="email">Email</label>
          <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="{{ old('email') }}" @class(['is-invalid' => $errors->has('email')])>
        </div>
        <div class="field">
          <label for="phone" data-t="phone">WhatsApp / HP</label>
          <input id="phone" name="phone" type="tel" autocomplete="tel" required placeholder="08xx / +62…" maxlength="25" value="{{ old('phone') }}" @class(['is-invalid' => $errors->has('phone')])>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="company" data-t="company">Perusahaan (opsional)</label>
          <input id="company" name="company" type="text" autocomplete="organization" maxlength="120" value="{{ old('company') }}">
        </div>
        <div class="field">
          <label for="country" data-t="country">Lokasi bisnis</label>
          <select id="country" name="country">
            <option value="ID" @selected(old('country', 'ID') === 'ID') data-t="cID">Indonesia</option>
            <option value="OTHER" @selected(old('country') === 'OTHER') data-t="cOther">Luar negeri</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="notes" data-t="notes">Ceritakan singkat kebutuhan Anda (opsional)</label>
        <textarea id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes') }}</textarea>
      </div>
    </fieldset>

    <fieldset class="order-card">
      <legend><span class="ostep">3</span> <span data-t="s3">Ketentuan</span></legend>
      <ul class="terms">
        <li data-t="t1">DP dipotongkan dari total harga proyek. Sisa tagihan dibayar saat serah terima.</li>
        <li data-t="t2">Harga paket adalah harga mulai. Harga final mengikuti ruang lingkup yang disepakati saat kick-off, sebelum pengerjaan dimulai.</li>
        <li data-t="t3">Bila tidak tercapai kesepakatan sebelum pengerjaan dimulai, DP dikembalikan penuh. Bila pengerjaan sudah dimulai, DP hanya dapat dikembalikan 40%.</li>
        <li data-t="t4">Klien badan usaha yang memotong PPh 23 atau membutuhkan faktur pajak dapat menghubungi kami untuk invoice manual.</li>
      </ul>
      <label class="check">
        <input type="checkbox" name="agree" value="1" @checked(old('agree'))>
        <span data-t="agree">Saya telah membaca dan menyetujui ketentuan pemesanan.</span>
      </label>
    </fieldset>
  </form>

  <aside class="order-summary" aria-live="polite">
    <div class="sum-card">
      <h2 data-t="sum">Ringkasan pembayaran</h2>
      <dl>
        <div><dt data-t="pkg">Paket</dt><dd id="sPkg">—</dd></div>
        <div><dt data-t="price">Harga paket (mulai)</dt><dd id="sPrice">—</dd></div>
        <div><dt><span data-t="dp">DP</span> <span id="sDpPct"></span></dt><dd id="sDp">—</dd></div>
        <div><dt id="sPpnLbl">PPN</dt><dd id="sPpn">—</dd></div>
      </dl>
      <div class="sum-total"><span data-t="payNow">Dibayar sekarang</span><strong id="sTotal">—</strong></div>
      <p class="sum-note"><span data-t="rest">Sisa sebelum PPN, ditagih saat serah terima:</span> <b id="sRest">—</b></p>
      <button type="submit" form="orderForm" class="btn btn--primary btn--lg btn--block" id="payBtn" data-t="payBtn">Lanjut ke pembayaran</button>
      <p class="form-status is-error" id="formErr" role="alert"></p>
      <div class="pay-methods" aria-label="Metode pembayaran">
        <span>Virtual Account</span><span>QRIS</span><span>OVO · DANA · ShopeePay</span><span data-t="card">Kartu kredit</span>
      </div>
      <p class="sum-small"><span data-t="validFor">Link pembayaran berlaku</span> {{ $invoiceHours }} <span data-t="hours">jam</span>. <span data-t="idrOnly">Tagihan dalam Rupiah (IDR).</span></p>
    </div>
    <p class="sum-help"><span data-t="help">Butuh penawaran custom?</span> <a href="{{ url('/') }}#kontak" data-t="helpLink">Konsultasi gratis →</a></p>
  </aside>
</div>

<script id="quotes" type="application/json">{!! json_encode($quotes, JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection
