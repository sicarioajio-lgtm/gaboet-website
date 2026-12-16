@extends('order.layout')
@section('title', 'Status Order ' . $order->code)
@section('page', 'status')
@section('robots', 'noindex,nofollow')

@section('content')
<section class="order-hero order-hero--slim">
  <div class="container">
    <span class="eyebrow eyebrow--light" data-t="stEyebrow">Status Order</span>
    <h1>{{ $order->code }}</h1>
    <p><span data-t="hello">Halo</span> {{ $order->customer_name }} — <span data-t="pkg">Paket</span> {{ $order->package_name }}</p>
  </div>
</section>

<div class="container status-wrap" id="statusApp"
     data-url="{{ route('order.status.json', ['code' => $order->code, 't' => request('t')]) }}">
  <noscript><p>Aktifkan JavaScript untuk melihat status.</p></noscript>
  <div class="order-card status-card" id="statusCard"><p class="muted" data-t="loading">Memuat status…</p></div>

  <div class="order-card">
    <h2 class="card-title" data-t="progress">Progres proyek</h2>
    <ol class="stepper" id="stepper"></ol>
  </div>

  <div class="order-card">
    <h2 class="card-title" data-t="finance">Pembayaran</h2>
    <dl class="fin">
      <div><dt data-t="paid">Sudah dibayar</dt><dd id="fPaid">—</dd></div>
      <div><dt data-t="outstanding">Sisa tagihan (termasuk PPN)</dt><dd id="fOut">—</dd></div>
    </dl>
    <p class="sum-small" data-t="finNote">Sisa tagihan mengikuti harga final yang disepakati saat kick-off.</p>
  </div>

  <p class="sum-help"><span data-t="q">Ada pertanyaan?</span> <a href="#" class="js-wa" target="_blank" rel="noopener" data-t="waLink">Hubungi kami via WhatsApp →</a> · <span data-t="keep">Simpan link halaman ini untuk memantau order Anda.</span></p>
</div>
@endsection
