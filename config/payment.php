<?php

/*
 | Pengaturan payment gateway. Nilai rahasia diisi di file .env (bukan di sini).
 |
 | PAYMENT_MODE=demo    simulasi tanpa Xendit (uji coba, JANGAN dipakai saat online)
 | PAYMENT_MODE=xendit  pembayaran sungguhan lewat Xendit
 | PAYMENT_MODE=off     order online ditutup; pengunjung diarahkan ke WhatsApp
 |                      (pakai ini saat website sudah online tapi Xendit belum aktif)
 */
return [
    'mode' => env('PAYMENT_MODE', 'demo'),

    'xendit' => [
        // Dashboard Xendit → Settings → API Keys → Secret key (izin Money-in: Write)
        //   xnd_development_...  = uji coba,  xnd_production_... = live
        'secret_key' => env('XENDIT_SECRET_KEY'),
        // Dashboard Xendit → Settings → Webhooks → Verification token
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'base_url' => 'https://api.xendit.co',
    ],

    'company' => env('COMPANY_NAME', 'Gaboet Nusa Kode'),
];
