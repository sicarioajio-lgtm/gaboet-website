/* Kit bersama untuk halaman demo layanan (Portal Internal Gaboet Nusa Kode).
   Pakai: <body data-root="../" data-title="..." data-codes="W-01, W-02" data-desc="...">
          <header id="kit-top"></header><div id="kit-head"></div> ... */
(function () {
  "use strict";
  var body = document.body, root = body.getAttribute("data-root") || "";
  if (!window.KNDAuth || !KNDAuth.hasSession()) { location.replace(root + "index.html"); return; }

  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  var fmt = new Intl.NumberFormat("id-ID");
  var rp = function (n) { return (n < 0 ? "−Rp " : "Rp ") + fmt.format(Math.round(Math.abs(n))); };
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]; }); };
  var param = function (k) { return new URLSearchParams(location.search).get(k); };
  var sleep = function (ms) { return new Promise(function (r) { setTimeout(r, ms); }); };

  // top bar
  var top = $("#kit-top");
  if (top) {
    top.className = "topbar";
    top.innerHTML = '<div class="topbar__in"><a class="logo" href="' + root + 'index.html"><span class="logo__mark">&lt;/&gt;</span><span class="logo__text"><span class="logo__name">GABOET</span><span class="logo__sub">NUSA KODE</span><span class="logo__tag">TECH &amp; INNOVATION</span></span></a>' +
      '<span class="badge-int">Internal</span><nav class="tabs" aria-label="Menu portal">' +
      '<a href="' + root + 'index.html">Simulasi Harga &amp; Nego</a>' +
      '<a href="' + root + 'demo-minimarket.html">Demo Sistem Minimarket</a>' +
      '<a href="' + root + 'galeri-demo.html" aria-current="page">Galeri Demo Layanan</a></nav>' +
      '<div class="topbar__right"><button class="btn btn--ghost btn--sm" id="kitLogout">Keluar</button></div></div>';
    $("#kitLogout").addEventListener("click", function () { KNDAuth.logout(); location.href = root + "index.html"; });
  }
  // demo header
  var head = $("#kit-head");
  if (head) {
    var codes = (body.getAttribute("data-codes") || "").split(",").map(function (s) { return s.trim(); }).filter(Boolean);
    head.className = "demo-head";
    var isGal = /galeri-demo\.html$/.test(location.pathname);
    head.innerHTML = '<div>' + (isGal ? "" : '<a class="back" href="' + root + 'galeri-demo.html">← Galeri demo</a>') +
      '<h1>' + esc(body.getAttribute("data-title") || "") + '</h1><p>' + esc(body.getAttribute("data-desc") || "") + '</p></div>' +
      '<div class="codes">' + codes.map(function (c) { return '<span class="pill pill--info">' + esc(c) + "</span>"; }).join("") +
      '<span class="pill pill--warn">Data contoh</span></div>';
  }

  // toast
  var toastEl = document.createElement("div");
  toastEl.className = "toast hidden"; toastEl.setAttribute("role", "status"); body.appendChild(toastEl);
  function toast(msg) { toastEl.textContent = msg; toastEl.classList.remove("hidden"); clearTimeout(toast._t); toast._t = setTimeout(function () { toastEl.classList.add("hidden"); }, 2600); }

  // tooltip
  var tip = document.createElement("div"); tip.className = "tooltip hidden"; tip.setAttribute("role", "tooltip"); body.appendChild(tip);
  function showTip(e, html) { tip.innerHTML = html; tip.classList.remove("hidden"); tip.style.left = (e.clientX + 14) + "px"; tip.style.top = (e.clientY - 38) + "px"; }
  function hideTip() { tip.classList.add("hidden"); }

  /* Line chart (single series): 2px line, crosshair + tooltip on hover. points = [{x:label, y:number}] */
  function lineChart(el, points, opt) {
    opt = opt || {};
    var W = el.clientWidth || 600, H = opt.height || 200, P = { l: opt.padLeft || 52, r: 12, t: 10, b: 24 };
    var ys = points.map(function (p) { return p.y; });
    var min = opt.min != null ? opt.min : Math.min.apply(null, ys), max = opt.max != null ? opt.max : Math.max.apply(null, ys);
    if (max === min) max = min + 1;
    var N = Math.max(points.length, opt.xLabels ? opt.xLabels.length : 0);
    var X = function (i) { return P.l + i * (W - P.l - P.r) / Math.max(1, N - 1); };
    var Y = function (v) { return P.t + (1 - (v - min) / (max - min)) * (H - P.t - P.b); };
    var d = points.map(function (p, i) { return (i ? "L" : "M") + X(i).toFixed(1) + "," + Y(p.y).toFixed(1); }).join("");
    var grid = "", ticks = 4;
    for (var k = 0; k <= ticks; k++) {
      var v = min + (max - min) * k / ticks, y = Y(v);
      grid += '<line x1="' + P.l + '" x2="' + (W - P.r) + '" y1="' + y + '" y2="' + y + '" stroke="#e5e7ef"/>' +
        '<text x="' + (P.l - 6) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10" fill="#64748b">' + (opt.fmtY ? opt.fmtY(v) : Math.round(v)) + "</text>";
    }
    var step = Math.ceil(N / 8), xl = "", labels = opt.xLabels || points.map(function (p) { return p.x; });
    labels.forEach(function (lb, i) { if (i % step === 0) xl += '<text x="' + X(i) + '" y="' + (H - 6) + '" text-anchor="middle" font-size="10" fill="#64748b">' + esc(lb) + "</text>"; });
    el.innerHTML = '<svg viewBox="0 0 ' + W + " " + H + '" width="100%" height="' + H + '" role="img" aria-label="' + esc(opt.label || "Grafik") + '">' + grid + xl +
      (opt.threshold != null ? '<line x1="' + P.l + '" x2="' + (W - P.r) + '" y1="' + Y(opt.threshold) + '" y2="' + Y(opt.threshold) + '" stroke="#b91c1c" stroke-dasharray="4 4"/>' : "") +
      '<path d="' + d + '" fill="none" stroke="' + (opt.color || "#6366f1") + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>' +
      '<line class="xh" y1="' + P.t + '" y2="' + (H - P.b) + '" stroke="#0f172a" stroke-width="1" opacity="0"/><circle class="dot" r="4" fill="' + (opt.color || "#6366f1") + '" stroke="#fff" stroke-width="2" opacity="0"/></svg>';
    var svg = el.querySelector("svg"), xh = svg.querySelector(".xh"), dot = svg.querySelector(".dot");
    svg.addEventListener("mousemove", function (e) {
      var r = svg.getBoundingClientRect(), mx = (e.clientX - r.left) * W / r.width;
      var i = Math.round((mx - P.l) / ((W - P.l - P.r) / Math.max(1, N - 1)));
      i = Math.max(0, Math.min(points.length - 1, i));
      xh.setAttribute("x1", X(i)); xh.setAttribute("x2", X(i)); xh.setAttribute("opacity", ".25");
      dot.setAttribute("cx", X(i)); dot.setAttribute("cy", Y(points[i].y)); dot.setAttribute("opacity", "1");
      showTip(e, "<b>" + esc(points[i].x) + "</b><br>" + (opt.fmtTip ? opt.fmtTip(points[i].y) : points[i].y));
    });
    svg.addEventListener("mouseleave", function () { xh.setAttribute("opacity", "0"); dot.setAttribute("opacity", "0"); hideTip(); });
  }

  /* Simple tabs: buttons [data-tab] inside .dtabs, panels [data-panel]. Hash opens a tab. */
  function tabs(onChange, def) {
    var btns = $$(".dtabs [data-tab]");
    function open(name) {
      if (!btns.some(function (b) { return b.getAttribute("data-tab") === name; })) name = btns[0].getAttribute("data-tab");
      btns.forEach(function (b) { var on = b.getAttribute("data-tab") === name; b.classList.toggle("is-on", on); b.setAttribute("aria-selected", on); });
      $$("[data-panel]").forEach(function (p) { p.classList.toggle("hidden", p.getAttribute("data-panel") !== name); });
      if (history.replaceState) history.replaceState(null, "", "#" + name);
      if (onChange) onChange(name);
    }
    btns.forEach(function (b) { b.addEventListener("click", function () { open(b.getAttribute("data-tab")); }); });
    open(location.hash.slice(1) || def);
    return open;
  }

  window.Kit = { $: $, $$: $$, fmt: fmt, rp: rp, esc: esc, param: param, sleep: sleep, toast: toast, showTip: showTip, hideTip: hideTip, lineChart: lineChart, tabs: tabs };
})();
