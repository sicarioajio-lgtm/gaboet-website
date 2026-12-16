/* Simulasi Harga & Negosiasi — Portal Internal Kode Nusa Digital */
(function () {
  "use strict";
  var $ = function (s) { return document.querySelector(s); };
  var fmt = new Intl.NumberFormat("id-ID");
  var rp = function (n) { return (n < 0 ? "−Rp " : "Rp ") + fmt.format(Math.round(Math.abs(n))); };
  var pct = function (n) { return (n * 100).toLocaleString("id-ID", { maximumFractionDigits: 1 }) + "%"; };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };

  var DATA = null, lines = [], mode = "nominal";

  /* ---------------- Login ---------------- */
  async function start(data) {
    DATA = data;
    $("#loginView").classList.add("hidden");
    $("#appView").classList.remove("hidden");
    $("#dataInfo").textContent = "Data harga: " + data.dibuat;
    buildFilters();
    renderCatalog();
    try { lines = JSON.parse(sessionStorage.getItem("knd_sim_lines") || "[]").filter(function (l) { return byCode(l.kode); }); } catch (e) { lines = []; }
    render();
  }

  $("#loginForm").addEventListener("submit", async function (e) {
    e.preventDefault();
    var btn = $("#loginBtn"), err = $("#loginErr");
    btn.disabled = true; btn.textContent = "Membuka data…"; err.textContent = "";
    try { await start(await KNDAuth.login($("#pw").value)); }
    catch (ex) { err.textContent = ex.message; $("#pw").select(); }
    finally { btn.disabled = false; btn.textContent = "Masuk"; $("#pw").value = ""; }
  });
  $("#logoutBtn").addEventListener("click", function () {
    KNDAuth.logout(); sessionStorage.removeItem("knd_sim_lines"); location.reload();
  });
  KNDAuth.restore().then(function (d) { if (d) start(d); });

  /* ---------------- Catalog ---------------- */
  function byCode(k) { return DATA.items.find(function (i) { return i.kode === k; }); }

  function buildFilters() {
    var cats = [];
    DATA.items.forEach(function (i) { if (cats.indexOf(i.kategori) < 0) cats.push(i.kategori); });
    $("#catFilter").innerHTML = '<option value="">Semua kategori</option>' + cats.map(function (c) { return '<option>' + esc(c) + '</option>'; }).join("");
    $("#catFilter").addEventListener("change", renderCatalog);
    $("#search").addEventListener("input", renderCatalog);
  }

  function demoLink(kode) {
    var d = (window.KND_DEMOS || []).filter(function (x) { return x.kode === kode; })[0];
    return d ? '<a class="demo-link" href="' + esc(d.url) + '" target="_blank" rel="noopener" title="' + esc(d.coba) + '">▶ Lihat demo</a>' : "";
  }
  function renderCatalog() {
    var q = $("#search").value.trim().toLowerCase(), cat = $("#catFilter").value, html = "", last = null;
    DATA.items.forEach(function (i) {
      if (cat && i.kategori !== cat) return;
      if (q && (i.kode + " " + i.nama + " " + i.lingkup).toLowerCase().indexOf(q) < 0) return;
      if (i.kategori !== last) { html += '<div class="cat-title">' + esc(i.kategori) + '</div>'; last = i.kategori; }
      html += '<div class="item"><div><b>' + esc(i.kode) + " · " + esc(i.nama) + '</b><small>' + esc(i.satuan) + " · " + esc(i.timeline) +
        '</small><div class="price num">' + rp(i.publikasi) + '</div>' + demoLink(i.kode) + '</div>' +
        '<button class="btn btn--sm" data-add="' + esc(i.kode) + '" aria-label="Tambah ' + esc(i.nama) + '">+ Tambah</button></div>';
    });
    $("#catalog").innerHTML = html || '<p class="notice">Tidak ada paket yang cocok.</p>';
  }

  $("#catalog").addEventListener("click", function (e) {
    var b = e.target.closest("[data-add]"); if (!b) return;
    var k = b.getAttribute("data-add"), ex = lines.find(function (l) { return l.kode === k; });
    if (ex) ex.qty += 1; else lines.push({ kode: k, qty: defaultQty(byCode(k)) });
    render();
  });
  function defaultQty(i) { return /bulan/.test(i.satuan) ? 12 : 1; }

  /* ---------------- Lines ---------------- */
  function totals() {
    var t = { pub: 0, aman: 0, min: 0, hpp: 0, usd: 0 };
    lines.forEach(function (l) {
      var i = byCode(l.kode);
      t.pub += i.publikasi * l.qty; t.aman += i.aman * l.qty; t.min += i.minimum * l.qty; t.hpp += i.hpp * l.qty; t.usd += i.usd * l.qty;
    });
    return t;
  }

  function renderLines() {
    $("#lineCount").textContent = lines.length ? "(" + lines.length + " item)" : "";
    if (!lines.length) { $("#linesWrap").innerHTML = '<div class="empty">Belum ada paket. Klik <b>+ Tambah</b> pada katalog di kiri.</div>'; return; }
    var rows = lines.map(function (l, idx) {
      var i = byCode(l.kode), flag = "";
      if (/NAIKKAN/.test(i.cek)) flag = ' <span class="pill pill--bad" title="Harga publikasi di bawah modal + markup minimum">di bawah modal</span>';
      else if (/saran/.test(i.cek)) flag = ' <span class="pill pill--warn" title="Ruang diskon tidak penuh">ruang nego sempit</span>';
      return '<tr><td><b>' + esc(i.kode) + "</b> · " + esc(i.nama) + flag + '<br><small class="notice">' + esc(i.lingkup) + '</small></td>' +
        '<td><input class="input qty num" type="number" min="1" step="1" value="' + l.qty + '" data-qty="' + idx + '" aria-label="Jumlah ' + esc(i.satuan) + '"><br><small class="notice">' + esc(i.satuan) + '</small></td>' +
        '<td class="r num">' + rp(i.publikasi) + '</td><td class="r num"><b>' + rp(i.publikasi * l.qty) + '</b></td>' +
        '<td><button class="btn btn--danger btn--sm" data-del="' + idx + '" aria-label="Hapus">✕</button></td></tr>';
    }).join("");
    var t = totals();
    $("#linesWrap").innerHTML = '<table class="tbl lines"><thead><tr><th>Paket</th><th>Jumlah</th><th class="r">Harga satuan</th><th class="r">Subtotal</th><th></th></tr></thead><tbody>' +
      rows + '<tr><td colspan="3"><b>Total harga publikasi</b> <small class="notice">(belum PPN · ≈ $' + fmt.format(t.usd) + ' untuk klien internasional)</small></td><td class="r num"><b>' + rp(t.pub) + '</b></td><td></td></tr></tbody></table>';
  }

  $("#linesWrap").addEventListener("input", function (e) {
    var q = e.target.getAttribute("data-qty"); if (q === null) return;
    lines[+q].qty = Math.max(1, Math.round(+e.target.value || 1));
    renderNego(); saveLines();
    var cells = e.target.closest("tr").querySelectorAll("td");
    cells[3].innerHTML = "<b>" + rp(byCode(lines[+q].kode).publikasi * lines[+q].qty) + "</b>";
  });
  $("#linesWrap").addEventListener("change", function (e) { if (e.target.hasAttribute("data-qty")) render(); });
  $("#linesWrap").addEventListener("click", function (e) {
    var d = e.target.closest("[data-del]"); if (!d) return;
    lines.splice(+d.getAttribute("data-del"), 1); render();
  });
  function saveLines() { sessionStorage.setItem("knd_sim_lines", JSON.stringify(lines)); }

  /* ---------------- Negotiation ---------------- */
  document.querySelectorAll(".seg button").forEach(function (b) {
    b.addEventListener("click", function () {
      mode = b.getAttribute("data-mode");
      document.querySelectorAll(".seg button").forEach(function (x) { x.classList.toggle("is-on", x === b); });
      $("#nominalField").classList.toggle("hidden", mode !== "nominal");
      $("#percentField").classList.toggle("hidden", mode !== "percent");
      renderNego();
    });
  });
  $("#offer").addEventListener("input", function (e) {
    var digits = e.target.value.replace(/\D/g, "");
    e.target.value = digits ? fmt.format(+digits) : "";
    renderNego();
  });
  ["#disc", "#inclPPN", "#badan"].forEach(function (s) { $(s).addEventListener("input", renderNego); $(s).addEventListener("change", renderNego); });
  $("#useAman").addEventListener("click", function () { fillBase(totals().aman); });
  $("#useMin").addEventListener("click", function () { fillBase(totals().min); });
  function fillBase(v) {
    if (!lines.length) return;
    mode = "nominal";
    document.querySelectorAll(".seg button").forEach(function (x) { x.classList.toggle("is-on", x.getAttribute("data-mode") === "nominal"); });
    $("#nominalField").classList.remove("hidden"); $("#percentField").classList.add("hidden");
    $("#inclPPN").checked = false;
    $("#offer").value = fmt.format(Math.round(v));
    renderNego();
  }

  function offerBase(t) {
    var ppn = DATA.asumsi.ppn;
    if (mode === "percent") {
      var d = parseFloat($("#disc").value);
      if (isNaN(d)) return null;
      return t.pub * (1 - Math.min(Math.max(d, 0), 100) / 100);
    }
    var v = +$("#offer").value.replace(/\D/g, "");
    if (!v) return null;
    return $("#inclPPN").checked ? v / (1 + ppn) : v;
  }

  function setStatus(cls, icon, title, sub) {
    var s = $("#status");
    s.className = "status status--" + cls;
    s.innerHTML = '<span class="status__icon" aria-hidden="true">' + icon + '</span><span>' + title + '<small>' + sub + '</small></span>';
  }

  function renderNego() {
    var t = totals(), base = lines.length ? offerBase(t) : null, a = DATA.asumsi;
    // reference table
    $("#refs").innerHTML = lines.length ? [
      ["Harga publikasi", t.pub, ""], ["Harga nego aman (sales)", t.aman, "pill--ok"], ["Batas minimum (manajemen)", t.min, "pill--warn"], ["Modal / HPP", t.hpp, "pill--bad"]
    ].map(function (r) { return '<tr><td>' + (r[2] ? '<span class="pill ' + r[2] + '">●</span> ' : "") + r[0] + '</td><td class="r num"><b>' + rp(r[1]) + '</b></td></tr>'; }).join("") +
      '<tr><td>Diskon maksimum efektif</td><td class="r num">' + pct(t.pub ? 1 - t.min / t.pub : 0) + '</td></tr>'
      : '<tr><td class="notice">Belum ada paket.</td></tr>';

    // zone bar
    var lo = t.min * 0.85, hi = Math.max(t.pub, base || 0) * 1.03, span = hi - lo;
    var pos = function (v) { return Math.max(0, Math.min(100, (v - lo) / span * 100)); };
    var bar = $("#zoneBar").children;
    if (lines.length && span > 0) {
      bar[0].style.width = pos(t.min) + "%"; bar[1].style.width = (pos(t.aman) - pos(t.min)) + "%"; bar[2].style.width = (100 - pos(t.aman)) + "%";
      $("#zoneLabels").innerHTML = '<span style="left:' + pos(t.min) + '%">Minimum<br>' + rp(t.min) + '</span><span style="left:' + pos(t.pub) + '%">Publikasi<br>' + rp(t.pub) + '</span>';
    } else { bar[0].style.width = "33%"; bar[1].style.width = "33%"; bar[2].style.width = "34%"; $("#zoneLabels").innerHTML = ""; }
    var mk = $("#zoneMarker");
    if (base != null && lines.length) { mk.classList.remove("hidden"); mk.style.left = pos(base) + "%"; } else mk.classList.add("hidden");

    if (base == null || !lines.length) {
      setStatus("idle", "…", lines.length ? "Masukkan tawaran customer" : "Tambahkan paket & masukkan tawaran", "Status persetujuan akan muncul di sini.");
      ["#tBase", "#tDisc", "#tMargin", "#tGap"].forEach(function (s) { $(s).textContent = "—"; });
      $("#invoice").innerHTML = lines.length ? invoiceRows(t.pub, a) : '<tr><td class="notice">Belum ada paket.</td></tr>';
      return;
    }
    if (base >= t.aman - 0.5) setStatus("ok", "✓", "HIJAU — boleh disetujui sales", "Tawaran di atas harga nego aman.");
    else if (base >= t.min - 0.5) setStatus("warn", "!", "KUNING — perlu persetujuan manajemen", "Minta imbal balik: DP lebih besar, kontrak maintenance, atau testimoni.");
    else setStatus("bad", "✕", "MERAH — tolak atau kurangi ruang lingkup", "Kurang " + rp(t.min - base) + " dari batas minimum.");

    $("#tBase").textContent = rp(base);
    $("#tDisc").textContent = pct(t.pub ? 1 - base / t.pub : 0);
    $("#tMargin").textContent = pct((base - t.hpp) / base);
    $("#tGap").textContent = (base - t.min >= 0 ? "+" : "") + rp(base - t.min);
    $("#invoice").innerHTML = invoiceRows(base, a);
  }

  function invoiceRows(base, a) {
    var ppn = Math.round(base * a.ppn), total = Math.round(base) + ppn;
    var pph = $("#badan").checked ? Math.round(base * a.pph23) : 0;
    return '<tr><td>Harga (DPP harga jual)</td><td class="r num">' + rp(base) + '</td></tr>' +
      '<tr><td>PPN ' + pct(a.ppn) + (a.pkp !== "YA" ? " (belum PKP)" : " (12% × 11/12)") + '</td><td class="r num">' + rp(ppn) + '</td></tr>' +
      '<tr class="total"><td>Total invoice ke customer</td><td class="r num">' + rp(total) + '</td></tr>' +
      '<tr><td>PPh 23 dipotong klien (' + pct(a.pph23) + ')</td><td class="r num">' + (pph ? rp(-pph) : "—") + '</td></tr>' +
      '<tr class="cash"><td>Uang masuk ke rekening</td><td class="r num">' + rp(total - pph) + '</td></tr>';
  }

  /* ---------------- Customer-safe text ---------------- */
  $("#copyBtn").addEventListener("click", async function () {
    if (!lines.length) return;
    var t = totals(), base = offerBase(t); if (base == null) base = t.pub;
    var ppn = Math.round(base * DATA.asumsi.ppn), disc = t.pub - base;
    var txt = ["Penawaran Kode Nusa Digital", ""];
    lines.forEach(function (l) {
      var i = byCode(l.kode);
      txt.push("• " + i.nama + " (" + l.qty + " " + i.satuan.replace(/^per /, "") + "): " + rp(i.publikasi * l.qty));
    });
    txt.push("", "Subtotal: " + rp(t.pub));
    if (disc > 0.5) txt.push("Diskon khusus: " + rp(-disc));
    txt.push("Harga: " + rp(base), "PPN " + pct(DATA.asumsi.ppn) + ": " + rp(ppn), "Total: " + rp(Math.round(base) + ppn), "", "Penawaran berlaku 30 hari.");
    try { await navigator.clipboard.writeText(txt.join("\n")); $("#copyMsg").textContent = "Tersalin ✓ (tanpa data modal/batas minimum)"; }
    catch (e) { window.prompt("Salin teks berikut:", txt.join("\n")); }
    setTimeout(function () { $("#copyMsg").textContent = ""; }, 4000);
  });

  function render() { renderLines(); renderNego(); saveLines(); }
})();
