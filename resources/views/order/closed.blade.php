@extends('order.layout')
@section('title', 'Pesan Paket')
@section('page', 'closed')

@section('content')
<section class="order-hero">
  <div class="container">
    <span class="eyebrow eyebrow--light" data-t="eyebrow">Pemesanan Online</span>
    <h1 data-t="closedT">Pemesanan online segera dibuka</h1>
    <p data-t="closedLead">Pembayaran online sedang kami siapkan. Sementara ini pemesanan paket dilayani langsung oleh tim kami.</p>
  </div>
</section>

<div class="container order-closed">
  <div class="order-card">
    <p data-t="closedP">Hubungi kami lewat WhatsApp untuk memesan paket Starter atau Growth. Kami kirimkan penawaran resmi dan instruksi pembayaran DP melalui transfer bank.</p>
    <div class="order-closed__actions">
      <a href="#" class="btn btn--primary btn--lg js-wa" target="_blank" rel="noopener" data-t="closedWa">Pesan via WhatsApp</a>
      <a href="{{ url('/') }}#harga" class="btn btn--ghost" data-t="closedBack">Lihat paket & harga</a>
    </div>
  </div>
</div>
@endsection
