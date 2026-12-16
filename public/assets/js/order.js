/* =========================================================
   Halaman Order & Status (Laravel). Teks Indonesia diambil dari
   HTML; di sini cukup versi Inggris + teks dinamis.
   ========================================================= */
(function () {
  "use strict";
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var cfg = window.SITE_CONFIG || {};
  var page = document.body.dataset.page;
  var BASE = (document.body.dataset.base || "").replace(/\/$/, "");

  var EN = {
    skip: "Skip to content", back: "← Back to packages", secure: "Payments are securely processed by Xendit (licensed by Bank Indonesia)",
    closedT: "Online ordering opens soon", closedLead: "Online payment is being set up. In the meantime, our team handles package orders directly.",
    closedP: "Contact us on WhatsApp to order the Starter or Growth package. We will send you a formal quotation and down-payment instructions by bank transfer.",
    closedWa: "Order via WhatsApp", closedBack: "View packages & pricing",
    eyebrow: "Online Order", title: "Order a package & start your project",
    lead: "Pay the down payment online. Our team will contact you within 1 business day for the kick-off and to agree on the final scope.",
    demoNote: "DEMO MODE — payment is simulated, no real money involved.", testNote: "XENDIT TEST MODE — use test payment details, no real money involved.",
    errTitle: "Please check your details:",
    s1: "Choose a package", s2: "Your details", s3: "Terms", from: "Starting from",
    "pkg.starter": "Company profile website / landing page", "pkg.growth": "Custom web app or mobile app",
    name: "Full name", email: "Email", phone: "WhatsApp / phone", company: "Company (optional)", country: "Business location",
    cID: "Indonesia", cOther: "Outside Indonesia", notes: "Briefly describe what you need (optional)",
    t1: "The down payment is deducted from the total project price. The remaining balance is paid at handover.",
    t2: "Package prices are starting prices. The final price follows the scope agreed at kick-off, before development begins.",
    t3: "If no agreement is reached before work begins, the down payment is refunded in full. Once work has started, only 40% of the down payment can be refunded.",
    t4: "Indonesian companies that withhold PPh 23 or need a tax invoice can contact us for a manual invoice.",
    agree: "I have read and agree to the order terms.",
    sum: "Payment summary", pkg: "Package", price: "Package price (from)", dp: "Down payment", payNow: "Pay now",
    rest: "Remaining before tax, billed at handover:", payBtn: "Continue to payment", card: "Credit card",
    validFor: "Payment link valid for", hours: "hours", idrOnly: "Charged in Indonesian Rupiah (IDR).",
    help: "Need a custom quote?", helpLink: "Free consultation →",
    stEyebrow: "Order Status", hello: "Hi", loading: "Loading status…", progress: "Project progress", finance: "Payments",
    paid: "Paid so far", outstanding: "Outstanding (incl. tax)", finNote: "The outstanding amount follows the final price agreed at kick-off.",
    q: "Questions?", waLink: "Contact us on WhatsApp →", keep: "Bookmark this page to track your order."
  };
  var TXT = {
    id: {
      ppn: "PPN", noPpn: "PPN (klien luar negeri)", errReq: "Lengkapi nama, email yang valid, dan nomor WhatsApp/HP.", errAgree: "Mohon setujui ketentuan pemesanan.",
      sending: "Membuat tagihan…",
      paidT: "Pembayaran DP diterima", paidP: "Terima kasih! Tim kami akan menghubungi Anda dalam 1×24 jam kerja untuk kick-off.",
      runP: "Proyek Anda sedang berjalan. Pantau tahap pengerjaan di bawah ini.",
      fullT: "Pembayaran lunas", fullP: "Terima kasih! Seluruh tagihan proyek sudah lunas. Pantau tahap pengerjaan di bawah ini.",
      waitT: "Menunggu pembayaran", waitP: "Selesaikan pembayaran sebelum", payBtn: "Bayar sekarang", checking: "Status diperbarui otomatis…",
      expT: "Link pembayaran kedaluwarsa", expP: "Silakan buat pesanan baru atau hubungi kami untuk link pembayaran baru.", reorder: "Pesan ulang",
      canT: "Order dibatalkan", canP: "Hubungi kami bila ada pertanyaan tentang pembatalan ini.",
      failT: "Pembayaran belum dapat dibuat", failP: "Terjadi kendala pada gateway pembayaran. Hubungi kami dan kami bantu prosesnya.",
      billT: "Ada tagihan yang perlu dibayar", demo: "MODE DEMO", test: "MODE UJI", err: "Gagal memuat status. Muat ulang halaman."
    },
    en: {
      ppn: "VAT", noPpn: "VAT (international client)", errReq: "Please fill in your name, a valid email and your WhatsApp/phone number.", errAgree: "Please accept the order terms.",
      sending: "Creating invoice…",
      paidT: "Down payment received", paidP: "Thank you! Our team will contact you within 1 business day for the kick-off.",
      runP: "Your project is in progress. Follow the stages below.",
      fullT: "Fully paid", fullP: "Thank you! All project invoices have been paid. Follow the stages below.",
      waitT: "Awaiting payment", waitP: "Please complete the payment before", payBtn: "Pay now", checking: "Status updates automatically…",
      expT: "Payment link expired", expP: "Please place a new order or contact us for a new payment link.", reorder: "Order again",
      canT: "Order cancelled", canP: "Contact us if you have any questions about this cancellation.",
      failT: "Payment could not be created", failP: "Our payment gateway had a problem. Contact us and we will help you complete it.",
      billT: "You have an invoice to pay", demo: "DEMO MODE", test: "TEST MODE", err: "Could not load the status. Please reload the page."
    }
  };

  /* ---------- Bahasa ---------- */
  var nodes = $$("[data-t]"), ID = {}, lang = "id";
  nodes.forEach(function (el) { ID[el.dataset.t] = el.textContent; });
  var rerender = function () {};
  function setLang(next) {
    lang = next === "en" ? "en" : "id";
    nodes.forEach(function (el) { var v = lang === "en" ? EN[el.dataset.t] : ID[el.dataset.t]; if (v) el.textContent = v; });
    document.documentElement.lang = lang;
    $$(".lang-switch__btn").forEach(function (b) { var on = b.dataset.lang === lang; b.classList.toggle("is-active", on); b.setAttribute("aria-pressed", on); });
    var li = $("#langInput"); if (li) li.value = lang;
    try { localStorage.setItem("lang", lang); } catch (e) {}
    rerender();
  }
  $$(".lang-switch__btn").forEach(function (b) { b.addEventListener("click", function () { setLang(b.dataset.lang); }); });
  var stored = null; try { stored = localStorage.getItem("lang"); } catch (e) {}
  var T = function (k) { return TXT[lang][k]; };

  if (cfg.whatsapp) $$(".js-wa").forEach(function (a) { a.href = "https://wa.me/" + cfg.whatsapp; });

  var rp = function (n) { return "Rp " + Math.round(n).toLocaleString("id-ID"); };
  var fmtDate = function (iso) {
    return new Date(iso).toLocaleString(lang === "en" ? "en-GB" : "id-ID", { day: "numeric", month: "long", year: "numeric", hour: "2-digit", minute: "2-digit" });
  };

  /* ---------- Halaman order ---------- */
  if (page === "create") {
    var quotes = JSON.parse($("#quotes").textContent || "{}");
    var form = $("#orderForm"), err = $("#formErr"), btn = $("#payBtn");

    rerender = function () {
      var pkg = (form.querySelector("input[name=package]:checked") || {}).value;
      var q = quotes[pkg] && quotes[pkg][$("#country").value];
      if (!q) return;
      $("#sPkg").textContent = q.name;
      $("#sPrice").textContent = rp(q.price);
      $("#sDpPct").textContent = q.dp_percent + "%";
      $("#sDp").textContent = rp(q.dp);
      $("#sPpnLbl").textContent = q.ppn_percent > 0 ? T("ppn") + " " + q.ppn_percent + "%" : T("noPpn");
      $("#sPpn").textContent = rp(q.ppn);
      $("#sTotal").textContent = rp(q.total);
      $("#sRest").textContent = rp(q.remaining);
    };
    form.addEventListener("change", rerender);
    // Tanda merah hilang begitu kolom diperbaiki.
    form.addEventListener("input", function (e) {
      if (e.target.classList.contains("is-invalid")) { e.target.classList.remove("is-invalid"); e.target.removeAttribute("aria-invalid"); }
    });
    form.addEventListener("change", function (e) {
      if (e.target.name === "agree" && e.target.checked) e.target.closest(".check").classList.remove("is-invalid");
      if (!form.querySelector(".is-invalid")) err.textContent = "";
    });

    form.addEventListener("submit", function (e) {
      var bad = [];
      var name = $("#name"), email = $("#email"), phone = $("#phone"), agree = form.querySelector("[name=agree]");
      if (name.value.trim().length < 2) bad.push(name);
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) bad.push(email);
      if (phone.value.replace(/[^\d]/g, "").length < 8) bad.push(phone);
      [name, email, phone].forEach(function (f) { var b = bad.indexOf(f) > -1; f.classList.toggle("is-invalid", b); f.setAttribute("aria-invalid", b); });
      agree.closest(".check").classList.toggle("is-invalid", !agree.checked);
      if (bad.length || !agree.checked) {
        e.preventDefault();
        err.textContent = bad.length ? T("errReq") : T("errAgree");
        (bad[0] || agree).focus();
        return;
      }
      err.textContent = "";
      btn.disabled = true;
      btn.textContent = T("sending");
    });
    // Tombol kembali normal bila halaman dipulihkan dari cache browser.
    window.addEventListener("pageshow", function () { btn.disabled = false; btn.textContent = lang === "en" ? EN.payBtn : ID.payBtn; });
  }

  /* ---------- Halaman status ---------- */
  if (page === "status") {
    var app = $("#statusApp"), data = null, timer = null, polls = 0;

    rerender = function () {
      if (!data) return;
      var card = $("#statusCard"), inv = data.open_invoice, html = "";
      var envTag = data.env !== "live" ? '<span class="env-tag">' + T(data.env === "demo" ? "demo" : "test") + "</span>" : "";
      if (data.status === "pending" && inv) {
        html = '<div class="status-icon status-icon--wait" aria-hidden="true">⏳</div><h2>' + T("waitT") + "</h2>" + envTag +
          '<div class="status-amt">' + rp(inv.amount) + "</div><p>" + T("waitP") + " " + (inv.expires_at ? fmtDate(inv.expires_at) : "") + ".</p>" +
          '<a class="btn btn--primary btn--lg" href="' + inv.url + '">' + T("payBtn") + '</a><p class="sum-small">' + T("checking") + "</p>";
      } else if (data.status === "paid") {
        var full = !inv && data.outstanding <= 0, early = data.stage === "dp_lunas";
        html = '<div class="status-icon status-icon--ok" aria-hidden="true">✓</div><h2>' + T(full ? "fullT" : "paidT") + "</h2>" + envTag + "<p>" + T(full ? "fullP" : early ? "paidP" : "runP") + "</p>";
        if (inv) html += '<p><b>' + T("billT") + ": " + rp(inv.amount) + '</b></p><a class="btn btn--primary" href="' + inv.url + '">' + T("payBtn") + "</a>";
      } else if (data.status === "expired") {
        html = '<div class="status-icon status-icon--off" aria-hidden="true">⌛</div><h2>' + T("expT") + "</h2><p>" + T("expP") + '</p><a class="btn btn--ghost" href="' + BASE + '/order">' + T("reorder") + "</a>";
      } else if (data.status === "cancelled") {
        html = '<div class="status-icon status-icon--off" aria-hidden="true">✕</div><h2>' + T("canT") + "</h2><p>" + T("canP") + "</p>";
      } else {
        html = '<div class="status-icon status-icon--off" aria-hidden="true">!</div><h2>' + T("failT") + "</h2><p>" + T("failP") + "</p>";
      }
      card.innerHTML = html;

      var idx = data.stages.map(function (s) { return s.value; }).indexOf(data.stage);
      $("#stepper").innerHTML = data.stage === "batal" ? "" : data.stages.map(function (s, i) {
        var cls = i < idx || (i === idx && s.value === "selesai") ? "is-done" : i === idx ? "is-current" : "";
        return '<li class="' + cls + '">' + (lang === "en" ? s.en : s.id) + "</li>";
      }).join("");
      $("#fPaid").textContent = rp(data.paid);
      $("#fOut").textContent = rp(data.outstanding);
    };

    var load = function () {
      fetch(app.dataset.url, { headers: { Accept: "application/json" } })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
        .then(function (d) {
          data = d; rerender();
          clearTimeout(timer);
          // Selama menunggu pembayaran: cek tiap 5 dtk (maks. ±15 menit).
          if (d.status === "pending" && ++polls < 180) timer = setTimeout(load, 5000);
        })
        .catch(function () { $("#statusCard").innerHTML = '<p class="muted">' + T("err") + "</p>"; });
    };
    load();
  }

  setLang(new URLSearchParams(location.search).get("lang") || stored || ((navigator.language || "").toLowerCase().indexOf("id") !== 0 ? "en" : (cfg.defaultLang || "id")));
})();
