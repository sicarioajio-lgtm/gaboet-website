# Kode Nusa Digital — Website Perusahaan IT

Website statis (HTML + CSS + JavaScript murni). Tanpa instalasi, tanpa build, tanpa database.
Seluruh folder ini bisa dipindahkan, di-zip, disalin ke flashdisk, atau di-upload ke hosting mana pun.

## Cara membuka
Klik dua kali `index.html`, atau buka di browser.

## Struktur
```
kodenusa-website/
├── index.html            ← halaman utama (teks Bahasa Indonesia)
├── assets/css/style.css  ← tampilan (warna merek di bagian :root)
├── assets/js/config.js   ← NAMA, WHATSAPP, EMAIL — ubah di sini
├── assets/js/i18n.js     ← terjemahan Bahasa Inggris
├── assets/js/main.js     ← interaksi (menu, bahasa, form, animasi)
└── assets/img/           ← favicon & gambar pratinjau media sosial
```

## Yang perlu diganti sebelum online
1. **Kontak** — `assets/js/config.js`: nomor WhatsApp & email. Ganti juga
   `6280000000000` dan `hello@example.com` di `index.html` (cari & ganti semua).
2. **Nama merek** — saat ini "Kode Nusa Digital". Untuk mengganti, cari & ganti `Kode Nusa Digital`
   di `index.html`, `i18n.js`, `config.js`, `og-image.svg`.
3. **Domain** — ganti `https://www.example.com/` di `<head>` index.html.
4. **Harga** — atribut `data-idr` / `data-usd` di bagian Paket.
5. **Warna** — variabel `--brand`, `--brand-2`, `--brand-3` di `style.css`.

## Fitur
- Dua bahasa (ID / EN): otomatis English untuk pengunjung luar negeri,
  bisa dipaksa dengan `?lang=en` atau `?lang=id`.
- Harga IDR / USD.
- Form kontak langsung terkirim ke WhatsApp atau email (tanpa server).
- Responsif (HP, tablet, desktop), aksesibel (keyboard, skip link,
  mode kurangi animasi), SEO (meta, Open Graph, hreflang, Schema.org).

## Portal internal (`/internal/`)
Halaman khusus tim: Simulasi Harga & Nego (data terenkripsi, butuh password tim) dan
Demo Sistem Minimarket, serta Galeri Demo Layanan (`internal/galeri-demo.html`, halaman di
`internal/demo/`): satu demo interaktif untuk tiap item katalog (34 item), dibuka juga
lewat tautan "▶ Lihat demo" di katalog simulasi harga. Demo hanya memakai data contoh dan
tidak memuat harga internal. Peta kode item → demo ada di `internal/assets/demos.js`.
Tidak ditautkan dari website publik dan tidak diindeks Google.
Cara memperbarui data & mengganti password: lihat
`Documents\Kode Nusa Digital - INTERNAL\portal-tools\README.md`.

## Hosting gratis yang cocok
Netlify (drag & drop folder), Vercel, GitHub Pages, Cloudflare Pages,
atau hosting cPanel biasa (upload isi folder ke `public_html`).
