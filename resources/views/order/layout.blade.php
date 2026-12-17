<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title') — Gaboet Nusa Kode</title>
  <meta name="robots" content="@yield('robots', 'index,follow')">
  <meta name="theme-color" content="#0b1020">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="{{ asset('assets/img/favicon.svg') }}" type="image/svg+xml">
  <link rel="icon" href="{{ asset('assets/img/favicon-32.png') }}" type="image/png" sizes="32x32">
  <link rel="apple-touch-icon" href="{{ asset('assets/img/apple-touch-icon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Montserrat:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('assets/css/style.css').'?v=2' }}">
  <link rel="stylesheet" href="{{ asset('assets/css/order.css') }}">
</head>
<body class="order-page" data-page="@yield('page')" data-base="{{ url('/') }}">
  <a class="skip-link" href="#main" data-t="skip">Lewati ke konten</a>
  <header class="header is-scrolled">
    <div class="container header__inner">
      <a href="{{ url('/') }}" class="logo" aria-label="Gaboet Nusa Kode — Beranda">
        <span class="logo__mark" aria-hidden="true">&lt;/&gt;</span>
        <span class="logo__text"><span class="logo__name">GABOET</span><span class="logo__sub">NUSA KODE</span><span class="logo__tag">TECH &amp; INNOVATION</span></span>
      </a>
      <div class="header__actions order-head">
        <a href="{{ url('/') }}#harga" class="order-back" data-t="back">← Kembali ke paket</a>
        <div class="lang-switch" role="group" aria-label="Bahasa / Language">
          <button type="button" class="lang-switch__btn is-active" data-lang="id" aria-pressed="true">ID</button>
          <button type="button" class="lang-switch__btn" data-lang="en" aria-pressed="false">EN</button>
        </div>
      </div>
    </div>
  </header>

  <main id="main" class="order-main">
    @yield('content')
  </main>

  <footer class="order-foot">
    <div class="container">
      <span>© {{ date('Y') }} Gaboet Nusa Kode</span>
      @unless (\App\Services\XenditGateway::isOff())
      <span class="order-foot__secure">🔒 <span data-t="secure">Pembayaran diproses aman oleh Xendit (berlisensi Bank Indonesia)</span></span>
      @endunless
    </div>
  </footer>

  <script src="{{ asset('assets/js/config.js') }}"></script>
  <script src="{{ asset('assets/js/order.js') }}"></script>
</body>
</html>
