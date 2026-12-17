# Gaboet Nusa Kode — Website, Order Online & Panel Admin

Aplikasi **Laravel 13** + **Filament 5** (panel admin) dengan payment gateway **Xendit**.

| Alamat | Isi |
|---|---|
| `/` | Website perusahaan (statis, `public/index.html`) |
| `/order` | Pesan paket Starter / Growth + bayar DP online |
| `/order/{kode}?t=…` | Halaman status order untuk customer (link rahasia) |
| `/admin` | Panel admin manajemen (login) |
| `/internal/` | Portal internal tim: simulasi harga & galeri demo (statis, terenkripsi) |
| `/company-profile/` | Company profile (HTML + PDF) |
| `/webhooks/xendit` | Penerima notifikasi pembayaran dari Xendit |

## Menjalankan di komputer ini

```bash
composer install          # sekali saja (bila folder vendor belum ada)
php artisan migrate       # membuat/memperbarui tabel database
php artisan admin:owner   # membuat akun Owner panel admin
php artisan serve         # buka http://localhost:8000
php artisan test          # menjalankan 37 pengujian otomatis
```

Lokasi utama proyek: `D:\Software\wamp64\www\gaboet`. Saat WAMP berjalan, situs bisa dibuka
langsung di **http://localhost/gaboet/** (admin: `/gaboet/admin`). Root `.htaccess` dan
`index.php` meneruskan semua request ke folder `public/`, dan memblokir `.env`, `vendor/`, `database/`, `storage/`.
`APP_URL` di `.env` = `http://localhost/gaboet`. Bila memakai `php artisan serve`, ubah `APP_URL`
ke `http://localhost:8000` lalu jalankan `php artisan config:clear`.

Database lokal: SQLite (`database/database.sqlite`). Di mode demo (`PAYMENT_MODE=demo`)
pembayaran hanya disimulasikan — tidak ada uang sungguhan.

## Alur order

1. Customer memilih paket di `/order`, mengisi data, menyetujui ketentuan.
2. Server menghitung **DP (default 50%) + PPN 11%** — angka dari browser tidak dipercaya.
   Klien luar negeri tanpa PPN (bisa diubah di Pengaturan).
3. Customer diarahkan ke halaman pembayaran Xendit (VA, QRIS, e-wallet, kartu kredit).
4. Xendit mengirim webhook → server **mengecek ulang ke API Xendit** sebelum menandai lunas.
   Bila webhook terlambat, halaman status customer juga mengecek ke Xendit.
5. Order masuk panel admin; email notifikasi ke admin & customer (bila MAIL_* diisi).

## Panel admin (`/admin`)

- **Dasbor** — pemasukan bulan ini, order masuk, menunggu pembayaran, proyek berjalan & piutang,
  grafik pemasukan 6 bulan, order terbaru.
- **Order** — tab (Menunggu DP / Berjalan / Selesai / Batal), pencarian, filter, ekspor CSV.
  Di detail order: ubah tahap proyek, harga final, invoice pelunasan (Xendit), catat pembayaran
  manual (transfer langsung), link status & WhatsApp customer, sinkron Xendit, batalkan order,
  catatan internal, riwayat.
- **Paket & Harga**, **Pembayaran & pajak** (DP %, PPN, batas waktu invoice, email notifikasi),
  **Pengguna** (Owner / Staf), **Log aktivitas**.

Peran: **Owner** = semua akses. **Staf** = lihat order, ubah tahap, tambah catatan.

## Mengaktifkan Xendit

1. Daftar & verifikasi akun di dashboard.xendit.co (butuh dokumen usaha: NIB/NPWP/rekening).
2. Settings → API Keys → buat **Secret key** dengan izin *Money-in: Write*.
3. Settings → Webhooks → isi URL **Invoices paid** dengan `https://DOMAIN-ANDA/webhooks/xendit`,
   salin **Verification token**.
4. Isi di file `.env` server:
   ```
   PAYMENT_MODE=xendit
   XENDIT_SECRET_KEY=xnd_development_...   # uji dulu; ganti xnd_production_... saat live
   XENDIT_CALLBACK_TOKEN=...
   ```
5. Uji satu order dengan kunci development, lalu ganti ke kunci production.

## Upload ke hosting (cPanel)

> **Hostinger:** ikuti `PANDUAN-HOSTINGER.txt` (langkah demi langkah, termasuk isi `.env`).
>
> Selama akun Xendit belum aktif, website online WAJIB memakai `PAYMENT_MODE=off`:
> halaman order menampilkan "Pemesanan online segera dibuka" + tombol WhatsApp. Jangan pakai
> `demo` di website publik, karena siapa pun bisa membuat order "lunas" palsu.

Butuh PHP 8.3+ (ekstensi pdo_sqlite atau pdo_mysql, curl, intl, mbstring) & Composer/SSH bila ada.

1. Upload seluruh folder proyek **di luar** `public_html` (mis. `/home/user/gaboet`).
2. Arahkan document root domain ke folder `public/` proyek
   (atau salin isi `public/` ke `public_html` dan sesuaikan path di `public_html/index.php`).
3. Di server: `composer install --no-dev --optimize-autoloader` (tidak perlu bila memakai
   ZIP *gaboet-siap-upload-hosting.zip*, karena folder `vendor` sudah disertakan), salin `.env.example` → `.env`,
   isi `APP_URL=https://domain-anda`, `APP_ENV=production`, `APP_DEBUG=false`, database (MySQL
   dianjurkan), `MAIL_*`, dan Xendit; lalu `php artisan key:generate`, `php artisan migrate --force`,
   `php artisan admin:owner`, `php artisan optimize`.
4. Pastikan HTTPS aktif (wajib untuk pembayaran).

**Jangan** upload/commit file `.env` (berisi kunci rahasia) dan folder *D:\Gaboet Nusa Kode\INTERNAL*.

## Email notifikasi (Gmail)

Email notifikasi order/pembayaran dikirim atas nama `gaboetnusakode@gmail.com`. Karena alamatnya Gmail,
kirim lewat server Gmail (bukan SMTP hosting), supaya tidak ditolak atau masuk spam:

1. Di akun Google tersebut aktifkan **Verifikasi 2 Langkah**, lalu buat **App Password**
   (Google Account → Security → App passwords). Hasilnya 16 huruf.
2. Isi `.env` di server:
   ```
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_SCHEME=null
   MAIL_USERNAME=gaboetnusakode@gmail.com
   MAIL_PASSWORD=<app password 16 huruf, tanpa spasi>
   MAIL_FROM_ADDRESS="gaboetnusakode@gmail.com"
   ```
3. Di panel admin → **Pengaturan**, isi *Email notifikasi admin* dengan alamat yang ingin menerima
   pemberitahuan pembayaran (mis. alamat Gmail ini juga).

App Password bersifat rahasia — simpan hanya di `.env`, jangan di-commit atau dikirim lewat chat.

## Yang perlu diganti sebelum online

1. **Kontak** — WhatsApp sudah diisi `6282119565897` (0821-1956-5897) di `public/assets/js/config.js`,
   `public/index.html`, dan company profile. Email kontak: `gaboetnusakode@gmail.com`.
   Agar email notifikasi bisa terkirim dari alamat Gmail ini, pakai SMTP Gmail dengan *App Password*
   (lihat bagian "Email notifikasi (Gmail)").
2. **Domain** — sudah diisi `https://services.gaboet.com/` (online sejak 17-12-2026) (`public/index.html`, `public/sitemap.xml`, `public/robots.txt`).
3. **Harga di halaman depan** — teks harga di `public/index.html` tidak otomatis mengikuti
   menu *Paket & Harga* di admin; ubah keduanya bila harga berubah. Teks "DP 50%" di FAQ juga.
4. **Ketentuan order** — sudah diputuskan (16-12-2026): DP kembali penuh bila tidak ada kesepakatan
   sebelum pengerjaan dimulai; bila pengerjaan sudah dimulai hanya 40% DP yang dikembalikan
   (`resources/views/order/create.blade.php`, FAQ di `public/index.html`).

## Struktur penting

```
app/Services/        Pricing (DP & PPN), XenditGateway, OrderService (alur bisnis)
app/Http/Controllers OrderController, XenditWebhookController, DemoPayController
app/Filament/        panel admin (resources, halaman Pengaturan, widget dasbor)
app/Models, app/Enums  Order, Invoice, Payment, Package, Setting, OrderStage, PaymentStatus
resources/views/order/ halaman order, status, simulasi bayar
public/              website statis, portal internal, company profile, assets
tests/Feature/       pengujian otomatis (alur order, Xendit, panel admin)
```

## Portal internal (`public/internal/`)

Simulasi Harga & Nego (data terenkripsi, butuh password tim), Demo Sistem Minimarket, dan
Galeri Demo Layanan (34 demo). Tidak ditautkan dari website publik dan tidak diindeks Google.
Cara memperbarui data & mengganti password: lihat
`D:\Gaboet Nusa Kode\INTERNAL\portal-tools\README.md`.
