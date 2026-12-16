/* Demo Sistem Minimarket — Portal Internal Kode Nusa Digital
   Semua data adalah DATA CONTOH dan hanya disimpan di browser ini (localStorage). */
(function () {
  "use strict";
  var KEY = "knd_pos_demo_v1";
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var fmt = new Intl.NumberFormat("id-ID");
  var rp = function (n) { return "Rp " + fmt.format(Math.round(n)); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };
  var todayStr = function (d) { d = d || new Date(); return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0"); };
  var addDays = function (n) { var d = new Date(); d.setDate(d.getDate() + n); return todayStr(d); };
  var daysTo = function (iso) { var a = new Date(iso + "T00:00:00"), b = new Date(todayStr() + "T00:00:00"); return Math.round((a - b) / 86400000); };

  $("#logoutBtn").addEventListener("click", function () { KNDAuth.logout(); location.href = "index.html"; });

  /* ---------------- Seed data (contoh) ---------------- */
  function seedProducts() {
    var P = [
      // nama, kategori, harga, hargaBeli, stok, min, exp (hari), extra
      ["Beras Premium 5 kg", "Sembako", 78000, 70000, 40, 10, 300, { hargaMember: 76000 }],
      ["Minyak Goreng 2 L", "Sembako", 38500, 34000, 36, 12, 240, { hargaMember: 37000 }],
      ["Gula Pasir 1 kg", "Sembako", 18500, 16500, 50, 15, 365],
      ["Telur Ayam 1 kg", "Sembako", 31000, 27500, 18, 10, 9],
      ["Tepung Terigu 1 kg", "Sembako", 13500, 11800, 30, 10, 200],
      ["Mie Instan Goreng", "Makanan Instan", 3500, 2900, 240, 60, 150, { promo: { beli: 4, gratis: 1 } }],
      ["Mie Instan Kuah Ayam", "Makanan Instan", 3300, 2750, 200, 60, 150],
      ["Air Mineral 600 ml", "Minuman", 4000, 3000, 120, 48, 400],
      ["Air Mineral 1,5 L", "Minuman", 7000, 5500, 60, 24, 400],
      ["Susu UHT Cokelat 1 L", "Minuman", 19500, 17200, 24, 12, 20],
      ["Kopi Sachet Susu isi 10", "Minuman", 15000, 12800, 45, 15, 280],
      ["Teh Celup isi 25", "Minuman", 7500, 6200, 40, 15, 330],
      ["Minuman Isotonik 500 ml", "Minuman", 7500, 6000, 48, 24, 260],
      ["Roti Tawar", "Makanan Ringan", 16000, 13500, 6, 8, 3],
      ["Biskuit Kelapa", "Makanan Ringan", 9500, 7800, 35, 10, 180],
      ["Keripik Kentang 68 g", "Makanan Ringan", 11000, 8900, 30, 10, 150],
      ["Kecap Manis 520 ml", "Bumbu", 22000, 19000, 20, 8, 420],
      ["Saus Sambal 335 ml", "Bumbu", 12500, 10400, 22, 8, 380],
      ["Sabun Mandi Batang", "Perawatan Diri", 4500, 3600, 80, 24, 700],
      ["Sampo 170 ml", "Perawatan Diri", 26000, 22000, 18, 8, 650],
      ["Pasta Gigi 190 g", "Perawatan Diri", 14500, 12200, 25, 10, 600],
      ["Deterjen Bubuk 800 g", "Kebutuhan Rumah", 21000, 18000, 7, 10, 720],
      ["Tisu Wajah 250 lembar", "Kebutuhan Rumah", 13000, 10500, 30, 10, null],
      ["Baterai AA isi 2", "Kebutuhan Rumah", 12000, 9500, 25, 10, null],
      ["Popok Bayi M isi 20", "Bayi", 54000, 47000, 10, 6, 540]
    ];
    return P.map(function (p, i) {
      var o = { id: i + 1, barcode: "20000000" + String(i + 1).padStart(5, "0"), nama: p[0], kategori: p[1], harga: p[2], hargaBeli: p[3], stok: p[4], min: p[5], exp: p[6] == null ? null : addDays(p[6]) };
      if (p[7]) Object.keys(p[7]).forEach(function (k) { o[k] = p[7][k]; });
      return o;
    });
  }

  function mulberry32(a) { return function () { a |= 0; a = a + 0x6D2B79F5 | 0; var t = Math.imul(a ^ a >>> 15, 1 | a); t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t; return ((t ^ t >>> 14) >>> 0) / 4294967296; }; }

  function seedTrx(products, members) {
    var rnd = mulberry32(20261216), trx = [], now = new Date();
    // Data contoh tidak boleh melewati jam sekarang. Sebelum pukul 10.00 dipakai pola penjualan kemarin (07.00–21.59).
    var useYesterday = now.getHours() < 10;
    var lastHour = useYesterday ? 21 : Math.min(21, now.getHours());
    for (var h = 7; h <= lastHour; h++) {
      var n = 2 + Math.floor(rnd() * 5) + (h >= 17 && h <= 19 ? 3 : 0);
      for (var k = 0; k < n; k++) {
        var lines = [], cnt = 1 + Math.floor(rnd() * 4);
        for (var j = 0; j < cnt; j++) {
          var p = products[Math.floor(rnd() * products.length)];
          if (lines.some(function (l) { return l.id === p.id; })) continue;
          lines.push({ id: p.id, qty: 1 + Math.floor(rnd() * (p.harga < 10000 ? 4 : 2)) });
        }
        var member = rnd() < 0.3 ? members[Math.floor(rnd() * members.length)].hp : null;
        var r = rnd(), metode = r < 0.5 ? "Tunai" : r < 0.85 ? "QRIS" : "Debit";
        var d = new Date(); if (useYesterday) d.setDate(d.getDate() - 1);
        d.setHours(h, Math.floor(rnd() * 60), Math.floor(rnd() * 60), 0);
        if (d > now) continue;
        var calc = price(lines, products, member);
        trx.push({ id: "T" + String(trx.length + 1).padStart(4, "0"), time: d.toISOString(), items: calc.items, subtotal: calc.subtotal, diskon: calc.diskon, total: calc.total, metode: metode, member: member, synced: true, contoh: true });
      }
    }
    return trx;
  }

  function freshState() {
    var products = seedProducts();
    var members = [
      { hp: "081200000001", nama: "Ibu Sari", poin: 240 },
      { hp: "081200000002", nama: "Pak Andi", poin: 85 },
      { hp: "081200000003", nama: "Mbak Rina", poin: 1120 }
    ];
    return { date: todayStr(), products: products, members: members, trx: seedTrx(products, members), offline: false };
  }

  var S;
  try { S = JSON.parse(localStorage.getItem(KEY)); } catch (e) { S = null; }
  if (!S || S.date !== todayStr()) S = freshState();
  function save() { localStorage.setItem(KEY, JSON.stringify(S)); }
  save();

  /* ---------------- Pricing logic ---------------- */
  function prod(id) { return S && S.products ? S.products.find(function (p) { return p.id === id; }) : null; }
  function price(lines, products, memberHp) {
    var items = [], subtotal = 0, diskon = 0;
    lines.forEach(function (l) {
      var p = products.find(function (x) { return x.id === l.id; });
      var unit = p.harga, lineDisc = 0, note = "";
      if (memberHp && p.hargaMember) { lineDisc += (p.harga - p.hargaMember) * l.qty; note = "Harga member"; }
      if (p.promo) {
        var free = Math.floor(l.qty / (p.promo.beli + p.promo.gratis)) * p.promo.gratis;
        if (free > 0) { lineDisc += free * (memberHp && p.hargaMember ? p.hargaMember : p.harga); note = "Promo beli " + p.promo.beli + " gratis " + p.promo.gratis + " (" + free + " gratis)"; }
      }
      items.push({ id: p.id, nama: p.nama, qty: l.qty, harga: unit, hargaBeli: p.hargaBeli, diskon: lineDisc, note: note });
      subtotal += unit * l.qty; diskon += lineDisc;
    });
    return { items: items, subtotal: subtotal, diskon: diskon, total: subtotal - diskon };
  }

  /* ---------------- Views ---------------- */
  $("#today").textContent = new Date().toLocaleDateString("id-ID", { weekday: "long", day: "numeric", month: "long", year: "numeric" });
  $$(".subtabs button").forEach(function (b) {
    b.addEventListener("click", function () { show(b.getAttribute("data-view")); });
  });
  function show(v) {
    $$(".subtabs button").forEach(function (b) { var on = b.getAttribute("data-view") === v; b.classList.toggle("is-on", on); b.setAttribute("aria-selected", on); });
    $$(".view").forEach(function (s) { s.classList.toggle("hidden", s.id !== "view-" + v); });
    if (v === "stok") renderStok();
    if (v === "member") renderMembers();
    if (v === "dashboard") renderDashboard();
    if (v === "kasir") $("#scan").focus();
  }
  function toast(msg) {
    var t = $("#toast"); t.textContent = msg; t.classList.remove("hidden");
    clearTimeout(toast._t); toast._t = setTimeout(function () { t.classList.add("hidden"); }, 2600);
  }

  /* ---------------- Kasir ---------------- */
  var cart = [], cat = "", member = null;

  function renderChips() {
    var cats = [];
    S.products.forEach(function (p) { if (cats.indexOf(p.kategori) < 0) cats.push(p.kategori); });
    $("#chips").innerHTML = ['<button class="' + (cat ? "" : "is-on") + '" data-cat="">Semua</button>'].concat(cats.map(function (c) {
      return '<button class="' + (cat === c ? "is-on" : "") + '" data-cat="' + esc(c) + '">' + esc(c) + "</button>";
    })).join("");
  }
  $("#chips").addEventListener("click", function (e) { var b = e.target.closest("[data-cat]"); if (!b) return; cat = b.getAttribute("data-cat"); renderChips(); renderGrid(); });

  function renderGrid() {
    var q = $("#scan").value.trim().toLowerCase();
    $("#pgrid").innerHTML = S.products.filter(function (p) {
      return (!cat || p.kategori === cat) && (!q || p.nama.toLowerCase().indexOf(q) >= 0 || p.barcode.indexOf(q) >= 0);
    }).map(function (p) {
      var tag = p.stok <= 0 ? '<span class="tag low">Habis</span>' : p.promo ? '<span class="tag promo">Promo</span>' : p.stok <= p.min ? '<span class="tag low">Menipis</span>' : "";
      return '<button class="prod' + (tag ? " has-tag" : "") + '" data-id="' + p.id + '"' + (p.stok <= 0 ? " disabled" : "") + '>' + tag + "<b>" + esc(p.nama) + '</b><span class="p num">' + rp(p.harga) + "</span><small>Stok " + p.stok + (p.hargaMember ? " · member " + rp(p.hargaMember) : "") + "</small></button>";
    }).join("") || '<p class="notice">Produk tidak ditemukan.</p>';
  }
  $("#pgrid").addEventListener("click", function (e) { var b = e.target.closest("[data-id]"); if (b) addToCart(+b.getAttribute("data-id")); });

  function addToCart(id, qty) {
    var p = prod(id); qty = qty || 1;
    var line = cart.find(function (l) { return l.id === id; }), have = line ? line.qty : 0;
    if (have + qty > p.stok) { toast("Stok " + p.nama + " tidak cukup (sisa " + p.stok + ")"); return; }
    if (line) line.qty += qty; else cart.push({ id: id, qty: qty });
    renderCart();
  }

  $("#scan").addEventListener("input", renderGrid);
  $("#scan").addEventListener("keydown", function (e) {
    if (e.key !== "Enter") return;
    var q = e.target.value.trim().toLowerCase(); if (!q) return;
    var p = S.products.find(function (x) { return x.barcode === q; }) || S.products.find(function (x) { return x.nama.toLowerCase().indexOf(q) >= 0 && x.stok > 0; });
    if (p) { addToCart(p.id); e.target.value = ""; renderGrid(); } else toast("Barcode/produk tidak ditemukan");
  });
  $("#scanDemo").addEventListener("click", function () {
    var avail = S.products.filter(function (p) { return p.stok > 0; });
    var p = avail[Math.floor(Math.random() * avail.length)];
    $("#scan").value = p.barcode;
    setTimeout(function () { $("#scan").dispatchEvent(new KeyboardEvent("keydown", { key: "Enter" })); }, 250);
  });

  function renderCart() {
    var calc = price(cart, S.products, member && member.hp);
    $("#cartItems").innerHTML = cart.length ? calc.items.map(function (it) {
      return '<div class="cline"><div><b>' + esc(it.nama) + "</b><small>" + rp(it.harga) + " × " + it.qty + "</small>" + (it.note ? '<small class="promo-note">' + esc(it.note) + " −" + rp(it.diskon) + "</small>" : "") + "</div>" +
        '<div class="lt num">' + rp(it.harga * it.qty - it.diskon) + '<div class="qtyctl"><button data-dec="' + it.id + '" aria-label="Kurangi">−</button><span>' + it.qty + '</span><button data-inc="' + it.id + '" aria-label="Tambah">+</button></div></div></div>';
    }).join("") : '<div class="cart-empty">Keranjang kosong.<br>Scan barcode atau klik produk.</div>';
    var pts = Math.floor(calc.total / 10000);
    $("#cartSum").innerHTML = '<div><span>Subtotal (' + cart.reduce(function (a, l) { return a + l.qty; }, 0) + " item)</span><span class=\"num\">" + rp(calc.subtotal) + "</span></div>" +
      (calc.diskon ? '<div class="disc"><span>Hemat (promo/member)</span><span class="num">−' + rp(calc.diskon) + "</span></div>" : "") +
      '<div class="grand"><span>Total</span><span class="num">' + rp(calc.total) + "</span></div>" +
      (member ? '<div class="notice"><span>Poin didapat</span><span>+' + pts + " poin</span></div>" : "");
    $$(".pay").forEach(function (b) { b.disabled = !cart.length; });
    return calc;
  }
  $("#cartItems").addEventListener("click", function (e) {
    var inc = e.target.closest("[data-inc]"), dec = e.target.closest("[data-dec]");
    if (inc) addToCart(+inc.getAttribute("data-inc"));
    if (dec) {
      var id = +dec.getAttribute("data-dec"), l = cart.find(function (x) { return x.id === id; });
      l.qty--; if (l.qty <= 0) cart = cart.filter(function (x) { return x !== l; });
      renderCart();
    }
  });
  $("#clearCart").addEventListener("click", function () { cart = []; member = null; $("#memberHp").value = ""; renderMember(); renderCart(); });

  function renderMember() {
    var box = $("#memberInfo");
    if (!member) { box.classList.add("hidden"); return; }
    box.classList.remove("hidden");
    box.innerHTML = "<span>🤝 <b>" + esc(member.nama) + "</b> · " + fmt.format(member.poin) + ' poin</span><button class="btn btn--ghost btn--sm" id="memberRemove">Lepas</button>';
  }
  $("#memberFind").addEventListener("click", findMember);
  $("#memberHp").addEventListener("keydown", function (e) { if (e.key === "Enter") findMember(); });
  function findMember() {
    var hp = $("#memberHp").value.replace(/\D/g, "");
    var m = S.members.find(function (x) { return x.hp === hp; });
    if (!m) { toast("Member tidak ditemukan — daftarkan di tab Member"); return; }
    member = m; renderMember(); renderCart(); toast("Member: " + m.nama);
  }
  $("#memberInfo").addEventListener("click", function (e) { if (e.target.id === "memberRemove") { member = null; $("#memberHp").value = ""; renderMember(); renderCart(); } });

  /* ---------------- Payment ---------------- */
  var payMethod = null;
  $$(".pay").forEach(function (b) { b.addEventListener("click", function () { openPay(b.getAttribute("data-pay")); }); });

  function qrSvg() {
    var rnd = mulberry32(Date.now() % 100000), n = 25, cells = "";
    for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) {
      var finder = (x < 7 && y < 7) || (x > n - 8 && y < 7) || (x < 7 && y > n - 8);
      if (finder) {
        var fx = x < 7 ? x : x - (n - 7), fy = y < 7 ? y : y - (n - 7);
        var on = fx === 0 || fx === 6 || fy === 0 || fy === 6 || (fx >= 2 && fx <= 4 && fy >= 2 && fy <= 4);
        if (on) cells += '<rect x="' + x + '" y="' + y + '" width="1" height="1"/>';
      } else if (rnd() < 0.48) cells += '<rect x="' + x + '" y="' + y + '" width="1" height="1"/>';
    }
    return '<svg viewBox="0 0 ' + n + " " + n + '" shape-rendering="crispEdges" aria-label="QR simulasi"><rect width="' + n + '" height="' + n + '" fill="#fff"/><g fill="#0f172a">' + cells + "</g></svg>";
  }

  function openPay(method) {
    if (!cart.length) return;
    payMethod = method;
    var calc = renderCart();
    $("#payTitle").textContent = "Pembayaran " + method;
    $("#payTotal").textContent = rp(calc.total);
    var body = "";
    if (method === "Tunai") {
      var opts = [calc.total, Math.ceil(calc.total / 50000) * 50000, Math.ceil(calc.total / 100000) * 100000].filter(function (v, i, a) { return a.indexOf(v) === i; });
      body = '<div class="field"><label for="cash">Uang diterima</label><input class="input num" id="cash" inputmode="numeric" required></div><div class="quick">' +
        opts.map(function (v, i) { return '<button type="button" class="btn btn--ghost btn--sm" data-cash="' + v + '">' + (i === 0 ? "Uang pas" : rp(v)) + "</button>"; }).join("") + '</div><div class="change" id="change"></div>';
    } else if (method === "QRIS") {
      body = '<div class="qr">' + qrSvg() + '</div><p class="notice" style="text-align:center">SIMULASI — pada sistem asli, QR dinamis dibuat oleh penyedia pembayaran dan status lunas terdeteksi otomatis.</p>';
    } else {
      body = '<div class="edc">💳 Gesek / tap kartu di mesin EDC…<br><span class="notice">SIMULASI — anggap transaksi disetujui bank.</span></div>';
    }
    $("#payBody").innerHTML = body;
    $("#payConfirm").textContent = method === "Tunai" ? "Selesaikan transaksi" : "Tandai sudah dibayar";
    $("#payDialog").showModal();
    if (method === "Tunai") { $("#cash").focus(); updateChange(); }
  }
  function cashVal() { var c = $("#cash"); return c ? +c.value.replace(/\D/g, "") : 0; }
  function updateChange() {
    var total = price(cart, S.products, member && member.hp).total, c = cashVal(), el = $("#change");
    if (!el) return;
    el.textContent = c ? (c >= total ? "Kembalian: " + rp(c - total) : "Kurang: " + rp(total - c)) : "";
    el.style.color = c && c < total ? "var(--bad)" : "var(--ok)";
  }
  $("#payBody").addEventListener("input", function (e) {
    if (e.target.id === "cash") { var d = e.target.value.replace(/\D/g, ""); e.target.value = d ? fmt.format(+d) : ""; updateChange(); }
  });
  $("#payBody").addEventListener("click", function (e) {
    var b = e.target.closest("[data-cash]"); if (!b) return;
    $("#cash").value = fmt.format(+b.getAttribute("data-cash")); updateChange();
  });
  $("#payForm").addEventListener("submit", function (e) {
    if (e.submitter && e.submitter.value === "cancel") return;
    var calc = price(cart, S.products, member && member.hp);
    if (payMethod === "Tunai" && cashVal() < calc.total) { e.preventDefault(); toast("Uang diterima kurang dari total"); return; }
    finishTrx(calc, payMethod === "Tunai" ? cashVal() : calc.total);
  });

  function finishTrx(calc, paid) {
    var t = {
      id: "T" + String(S.trx.length + 1).padStart(4, "0"), time: new Date().toISOString(), items: calc.items,
      subtotal: calc.subtotal, diskon: calc.diskon, total: calc.total, metode: payMethod, bayar: paid,
      member: member ? member.hp : null, synced: !S.offline
    };
    S.trx.push(t);
    calc.items.forEach(function (it) { prod(it.id).stok -= it.qty; });
    var pts = 0;
    if (member) { pts = Math.floor(calc.total / 10000); member.poin += pts; }
    save();
    showReceipt(t, pts);
    cart = []; var m = member; member = null; $("#memberHp").value = "";
    renderMember(); renderCart(); renderGrid(); updateAlerts(); updateOffline();
    if (m) toast(m.nama + " mendapat +" + pts + " poin");
  }

  function showReceipt(t, pts) {
    var d = new Date(t.time), m = t.member ? S.members.find(function (x) { return x.hp === t.member; }) : null;
    var rows = t.items.map(function (it) {
      return "<div>" + esc(it.nama) + '</div><div class="row"><span>' + it.qty + " x " + fmt.format(it.harga) + "</span><span>" + fmt.format(it.harga * it.qty) + "</span></div>" +
        (it.diskon ? '<div class="row"><span>  ' + esc(it.note.split(" (")[0]) + "</span><span>-" + fmt.format(it.diskon) + "</span></div>" : "");
    }).join("");
    $("#receiptPaper").innerHTML =
      '<div class="c"><b>TOKO DEMO</b><br>Jl. Contoh No. 1<br>— struk simulasi —</div><hr>' +
      '<div class="row"><span>' + d.toLocaleDateString("id-ID") + " " + d.toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }) + "</span><span>" + t.id + "</span></div><div>Kasir: Demo</div><hr>" +
      rows + "<hr>" +
      '<div class="row"><span>Subtotal</span><span>' + fmt.format(t.subtotal) + "</span></div>" +
      (t.diskon ? '<div class="row"><span>Hemat</span><span>-' + fmt.format(t.diskon) + "</span></div>" : "") +
      '<div class="row"><b>TOTAL</b><b>' + fmt.format(t.total) + "</b></div>" +
      '<div class="row"><span>' + t.metode + "</span><span>" + fmt.format(t.bayar) + "</span></div>" +
      (t.metode === "Tunai" ? '<div class="row"><span>Kembali</span><span>' + fmt.format(t.bayar - t.total) + "</span></div>" : "") +
      (m ? "<hr><div>Member: " + esc(m.nama) + '</div><div class="row"><span>Poin +' + pts + '</span><span>Total ' + fmt.format(m.poin) + "</span></div>" : "") +
      (t.synced ? "" : "<hr><div class=\"c\">[offline — menunggu sinkron]</div>") +
      '<hr><div class="c">Terima kasih atas kunjungan Anda</div>';
    $("#receiptDialog").showModal();
  }
  $("#printReceipt").addEventListener("click", function () { window.print(); });
  $("#closeReceipt").addEventListener("click", function () { $("#receiptDialog").close(); $("#scan").focus(); });

  /* ---------------- Offline simulation ---------------- */
  $("#offlineToggle").checked = !!S.offline;
  $("#offlineToggle").addEventListener("change", function (e) {
    S.offline = e.target.checked;
    if (!S.offline) {
      var pending = S.trx.filter(function (t) { return !t.synced; });
      var b = $("#offlineBanner");
      if (pending.length) {
        b.className = "offline-banner sync"; b.textContent = "Internet tersambung kembali — menyinkronkan " + pending.length + " transaksi ke server…";
        setTimeout(function () { pending.forEach(function (t) { t.synced = true; }); save(); updateOffline(); toast(pending.length + " transaksi offline tersinkron ✓"); }, 1500);
      }
    }
    save(); updateOffline();
  });
  function updateOffline() {
    var pending = S.trx.filter(function (t) { return !t.synced; }).length, b = $("#offlineBanner");
    $("#netDot").classList.toggle("off", !!S.offline);
    if (S.offline) { b.className = "offline-banner"; b.textContent = "Mode offline (simulasi) — kasir tetap berjalan. " + pending + " transaksi menunggu sinkron ke server."; }
    else if (!pending && !b.classList.contains("sync")) b.className = "offline-banner hidden";
    else if (!pending) setTimeout(function () { b.className = "offline-banner hidden"; }, 1200);
  }

  /* ---------------- Stok ---------------- */
  var stokFilter = "all";
  function isLow(p) { return p.stok <= p.min; }
  function isExp(p) { return p.exp && daysTo(p.exp) <= 30; }
  function updateAlerts() {
    var n = S.products.filter(function (p) { return isLow(p) || isExp(p); }).length;
    $("#stokAlert").textContent = n ? n : "";
  }
  $$("[data-sf]").forEach(function (b) {
    b.addEventListener("click", function () { stokFilter = b.getAttribute("data-sf"); $$("[data-sf]").forEach(function (x) { x.classList.toggle("is-on", x === b); }); renderStok(); });
  });
  function renderStok() {
    var low = S.products.filter(isLow), exp = S.products.filter(isExp);
    var nilai = S.products.reduce(function (a, p) { return a + p.stok * p.hargaBeli; }, 0);
    $("#stokKpis").innerHTML =
      '<div class="kpi"><small>Jumlah produk (SKU)</small><b>' + S.products.length + "</b></div>" +
      '<div class="kpi"><small>Nilai persediaan (harga beli)</small><b class="num">' + rp(nilai) + "</b></div>" +
      '<div class="kpi ' + (low.length ? "kpi--bad" : "") + '"><small>⚠ Stok di bawah minimum</small><b>' + low.length + "</b><span>" + (low.map(function (p) { return p.nama; }).slice(0, 2).join(", ") || "Aman") + "</span></div>" +
      '<div class="kpi ' + (exp.length ? "kpi--warn" : "") + '"><small>⏳ Kedaluwarsa ≤ 30 hari</small><b>' + exp.length + "</b><span>" + (exp.map(function (p) { return p.nama; }).slice(0, 2).join(", ") || "Aman") + "</span></div>";
    var list = S.products.filter(function (p) { return stokFilter === "all" || (stokFilter === "low" ? isLow(p) : isExp(p)); });
    $("#stokTable").innerHTML = '<thead><tr><th>Barcode</th><th>Produk</th><th>Kategori</th><th class="r">Stok</th><th class="r">Min.</th><th>Kedaluwarsa</th><th class="r">Harga beli</th><th class="r">Harga jual</th><th class="r">Margin</th><th></th></tr></thead><tbody>' +
      list.map(function (p) {
        var expTxt = "—";
        if (p.exp) {
          var dd = daysTo(p.exp), dt = new Date(p.exp + "T00:00:00").toLocaleDateString("id-ID", { day: "numeric", month: "short", year: "numeric" });
          expTxt = dd <= 7 ? '<span class="pill pill--bad">' + dt + " · " + dd + " hr</span>" : dd <= 30 ? '<span class="pill pill--warn">' + dt + " · " + dd + " hr</span>" : dt;
        }
        return "<tr><td class=\"num\"><small>" + p.barcode + "</small></td><td><b>" + esc(p.nama) + "</b></td><td>" + esc(p.kategori) + '</td><td class="r num">' + (isLow(p) ? '<span class="pill pill--bad">' + p.stok + "</span>" : p.stok) + '</td><td class="r num">' + p.min + "</td><td>" + expTxt +
          '</td><td class="r num">' + rp(p.hargaBeli) + '</td><td class="r num">' + rp(p.harga) + '</td><td class="r num">' + ((p.harga - p.hargaBeli) / p.harga * 100).toFixed(1).replace(".", ",") + "%</td>" +
          '<td style="white-space:nowrap"><button class="btn btn--ghost btn--sm" data-recv="' + p.id + '">+ Terima</button> <button class="btn btn--ghost btn--sm" data-opname="' + p.id + '">Opname</button></td></tr>';
      }).join("") + "</tbody>";
  }
  var stockAction = null;
  $("#stokTable").addEventListener("click", function (e) {
    var r = e.target.closest("[data-recv]"), o = e.target.closest("[data-opname]");
    if (!r && !o) return;
    var p = prod(+(r || o).getAttribute(r ? "data-recv" : "data-opname"));
    stockAction = { type: r ? "recv" : "opname", id: p.id };
    $("#stockTitle").textContent = (r ? "Terima barang — " : "Stock opname — ") + p.nama;
    $("#stockInfo").textContent = "Stok di sistem: " + p.stok;
    $("#stockLabel").textContent = r ? "Jumlah barang diterima dari supplier" : "Jumlah fisik hasil hitung di rak/gudang";
    $("#stockQty").value = r ? "" : p.stok;
    $("#stockDialog").showModal(); $("#stockQty").focus();
  });
  $("#stockForm").addEventListener("submit", function (e) {
    if (e.submitter && e.submitter.value === "cancel") return;
    var p = prod(stockAction.id), v = Math.max(0, Math.round(+$("#stockQty").value || 0));
    if (stockAction.type === "recv") { p.stok += v; toast("Stok " + p.nama + " +" + v); }
    else { var diff = v - p.stok; p.stok = v; toast("Opname " + p.nama + ": selisih " + (diff > 0 ? "+" : "") + diff); }
    save(); renderStok(); renderGrid(); updateAlerts();
  });

  /* ---------------- Member ---------------- */
  function renderMembers() {
    $("#memberTable").innerHTML = '<thead><tr><th>Nama</th><th>No. HP</th><th class="r">Poin</th><th class="r">Transaksi hari ini</th></tr></thead><tbody>' +
      S.members.map(function (m) {
        var n = S.trx.filter(function (t) { return t.member === m.hp; }).length;
        return "<tr><td><b>" + esc(m.nama) + '</b></td><td class="num">' + m.hp.replace(/(\d{4})(\d{4})(\d+)/, "$1-$2-$3") + '</td><td class="r num">' + fmt.format(m.poin) + '</td><td class="r num">' + n + "</td></tr>";
      }).join("") + "</tbody>";
  }
  $("#memberForm").addEventListener("submit", function (e) {
    e.preventDefault();
    var nama = $("#mNama").value.trim(), hp = $("#mHp").value.replace(/\D/g, "");
    if (!nama || hp.length < 10) { $("#memberMsg").textContent = "Isi nama dan nomor HP yang valid (min. 10 digit)."; return; }
    if (S.members.some(function (m) { return m.hp === hp; })) { $("#memberMsg").textContent = "Nomor HP sudah terdaftar."; return; }
    S.members.push({ hp: hp, nama: nama, poin: 0 }); save();
    $("#mNama").value = ""; $("#mHp").value = ""; $("#memberMsg").textContent = "Member " + nama + " tersimpan. Gunakan nomor HP-nya di kasir.";
    renderMembers();
  });

  /* ---------------- Dashboard ---------------- */
  var tip = $("#tooltip");
  function showTip(e, html) { tip.innerHTML = html; tip.classList.remove("hidden"); tip.style.left = (e.clientX + 14) + "px"; tip.style.top = (e.clientY - 34) + "px"; }
  function hideTip() { tip.classList.add("hidden"); }

  function renderDashboard() {
    var T = S.trx, omzet = 0, hpp = 0;
    T.forEach(function (t) { omzet += t.total; t.items.forEach(function (it) { hpp += it.hargaBeli * it.qty; }); });
    var laba = omzet - hpp;
    $("#dashKpis").innerHTML =
      '<div class="kpi"><small>Penjualan (periode demo)</small><b class="num">' + rp(omzet) + "</b></div>" +
      '<div class="kpi"><small>Jumlah transaksi</small><b class="num">' + T.length + "</b></div>" +
      '<div class="kpi"><small>Rata-rata belanja</small><b class="num">' + rp(T.length ? omzet / T.length : 0) + "</b></div>" +
      '<div class="kpi"><small>Laba kotor</small><b class="num">' + rp(laba) + "</b><span>Margin " + (omzet ? (laba / omzet * 100).toFixed(1).replace(".", ",") : "0") + "% dari penjualan</span></div>";

    // per jam 07–22
    var hours = []; for (var h = 7; h <= 22; h++) hours.push({ h: h, v: 0, n: 0 });
    T.forEach(function (t) { var hh = new Date(t.time).getHours(); var o = hours.find(function (x) { return x.h === hh; }); if (o) { o.v += t.total; o.n++; } });
    var maxV = Math.max.apply(null, hours.map(function (x) { return x.v; })) || 1;
    $("#hourChart").innerHTML = hours.map(function (x) {
      return '<div class="hcol" data-h="' + x.h + '" data-v="' + x.v + '" data-n="' + x.n + '"><div class="bar" style="height:' + (x.v / maxV * 100) + '%"></div><span class="lbl">' + String(x.h).padStart(2, "0") + "</span></div>";
    }).join("");
    $("#hourTable").innerHTML = '<table class="tbl" style="margin-top:28px"><thead><tr><th>Jam</th><th class="r">Transaksi</th><th class="r">Penjualan</th></tr></thead><tbody>' +
      hours.map(function (x) { return "<tr><td>" + String(x.h).padStart(2, "0") + ':00</td><td class="r num">' + x.n + '</td><td class="r num">' + rp(x.v) + "</td></tr>"; }).join("") + "</tbody></table>";

    // produk terlaris
    var byP = {};
    T.forEach(function (t) { t.items.forEach(function (it) { byP[it.nama] = (byP[it.nama] || 0) + it.harga * it.qty - it.diskon; }); });
    var top = Object.keys(byP).map(function (k) { return { n: k, v: byP[k] }; }).sort(function (a, b) { return b.v - a.v; }).slice(0, 6);
    var topMax = top.length ? top[0].v : 1;
    $("#topProducts").innerHTML = top.map(function (x) {
      return '<div class="hbar"><span class="n" title="' + esc(x.n) + '">' + esc(x.n) + '</span><div class="track"><div class="fill" style="width:' + (x.v / topMax * 100) + '%"></div></div><span class="v">' + rp(x.v) + "</span></div>";
    }).join("") || '<p class="notice">Belum ada transaksi.</p>';

    // metode pembayaran
    var pm = { Tunai: 0, QRIS: 0, Debit: 0 };
    T.forEach(function (t) { pm[t.metode] += t.total; });
    var pmMax = Math.max(pm.Tunai, pm.QRIS, pm.Debit) || 1;
    $("#payMethods").innerHTML = Object.keys(pm).map(function (k) {
      return '<div class="hbar"><span class="n">' + k + '</span><div class="track"><div class="fill" style="width:' + (pm[k] / pmMax * 100) + '%"></div></div><span class="v">' + rp(pm[k]) + " · " + (omzet ? Math.round(pm[k] / omzet * 100) : 0) + "%</span></div>";
    }).join("");

    // transaksi terakhir
    $("#recentTrx").innerHTML = '<thead><tr><th>No.</th><th>Jam</th><th>Metode</th><th class="r">Total</th><th>Status</th></tr></thead><tbody>' +
      T.slice().sort(function (a, b) { return b.time < a.time ? -1 : 1; }).slice(0, 8).map(function (t) {
        return "<tr><td>" + t.id + '</td><td class="num">' + new Date(t.time).toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }) + "</td><td>" + t.metode + (t.member ? " · member" : "") + '</td><td class="r num">' + rp(t.total) + "</td><td>" +
          (t.synced ? '<span class="pill pill--ok">✓ tersinkron</span>' : '<span class="pill pill--warn">⏳ offline</span>') + "</td></tr>";
      }).join("") + "</tbody>";
  }
  $("#hourChart").addEventListener("mousemove", function (e) {
    var c = e.target.closest(".hcol"); if (!c) { hideTip(); return; }
    var h = String(c.getAttribute("data-h")).padStart(2, "0");
    showTip(e, "<b>" + h + ":00–" + h + ":59</b><br>" + rp(+c.getAttribute("data-v")) + " · " + c.getAttribute("data-n") + " transaksi");
  });
  $("#hourChart").addEventListener("mouseleave", hideTip);
  $("#toggleHourTable").addEventListener("click", function (e) {
    var t = $("#hourTable"), open = t.classList.toggle("hidden") === false;
    e.target.textContent = open ? "Sembunyikan tabel" : "Lihat tabel"; e.target.setAttribute("aria-expanded", open);
  });

  /* ---------------- Reset ---------------- */
  $("#resetBtn").addEventListener("click", function () {
    if (!confirm("Reset demo ke data contoh awal? Transaksi, stok, dan member yang ditambahkan akan hilang.")) return;
    S = freshState(); save(); cart = []; member = null; $("#offlineToggle").checked = false;
    renderChips(); renderGrid(); renderCart(); renderMember(); updateAlerts(); updateOffline(); show("kasir"); toast("Demo direset");
  });

  /* ---------------- Init ---------------- */
  renderChips(); renderGrid(); renderCart(); updateAlerts(); updateOffline();
  $("#scan").focus();
})();
