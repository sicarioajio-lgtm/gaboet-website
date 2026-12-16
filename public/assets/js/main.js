(function () {
  "use strict";
  var cfg = window.SITE_CONFIG || {};
  var EN = window.I18N_EN || {};
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  document.documentElement.classList.remove("no-js");

  /* ---------- Contact links from config ---------- */
  if (cfg.email) {
    $$('a[href^="mailto:"]').forEach(function (a) {
      a.href = "mailto:" + cfg.email;
      if (a.textContent.indexOf("@") > -1) a.textContent = cfg.email;
    });
  }
  if (cfg.whatsapp) {
    $$(".js-wa").forEach(function (a) { a.href = "https://wa.me/" + cfg.whatsapp; });
  }
  $("#year").textContent = new Date().getFullYear();

  /* ---------- Language ---------- */
  var nodes = $$("[data-i18n]");
  var ID = {};
  nodes.forEach(function (el) { ID[el.dataset.i18n] = el.textContent; });
  var lang = "id";

  function t(key) { return lang === "en" ? (EN[key] || ID[key] || "") : (EN[key + ".id"] || ID[key] || ""); }

  function setLang(next) {
    lang = next === "en" ? "en" : "id";
    nodes.forEach(function (el) {
      var k = el.dataset.i18n;
      var v = lang === "en" ? EN[k] : ID[k];
      if (v) el.textContent = v;
    });
    document.documentElement.lang = lang;
    $$(".lang-switch__btn").forEach(function (b) {
      var on = b.dataset.lang === lang;
      b.classList.toggle("is-active", on);
      b.setAttribute("aria-pressed", on);
    });
    setCurrency(lang === "en" ? "usd" : "idr");
    try { localStorage.setItem("lang", lang); } catch (e) {}
  }

  $$(".lang-switch__btn").forEach(function (b) {
    b.addEventListener("click", function () { setLang(b.dataset.lang); });
  });

  /* ---------- Currency ---------- */
  function setCurrency(cur) {
    $$("[data-idr]").forEach(function (el) { el.textContent = el.dataset[cur]; });
    $$(".currency-switch button").forEach(function (b) {
      var on = b.dataset.cur === cur;
      b.classList.toggle("is-active", on);
      b.setAttribute("aria-pressed", on);
    });
  }
  $$(".currency-switch button").forEach(function (b) {
    b.addEventListener("click", function () { setCurrency(b.dataset.cur); });
  });

  var params = new URLSearchParams(location.search);
  var stored = null;
  try { stored = localStorage.getItem("lang"); } catch (e) {}
  var browserEn = (navigator.language || "").toLowerCase().indexOf("id") !== 0;
  setLang(params.get("lang") || stored || (browserEn ? "en" : cfg.defaultLang || "id"));

  /* ---------- Header & mobile menu ---------- */
  var header = $("#header"), nav = $("#nav"), toggle = $("#menuToggle");
  function onScroll() { header.classList.toggle("is-scrolled", window.scrollY > 20); }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  function closeMenu() {
    nav.classList.remove("is-open");
    header.classList.remove("menu-open");
    toggle.setAttribute("aria-expanded", "false");
  }
  toggle.addEventListener("click", function () {
    var open = !nav.classList.contains("is-open");
    nav.classList.toggle("is-open", open);
    header.classList.toggle("menu-open", open);
    toggle.setAttribute("aria-expanded", String(open));
  });
  $$("#nav a").forEach(function (a) { a.addEventListener("click", closeMenu); });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeMenu(); });

  /* ---------- Active nav link ---------- */
  var links = $$(".nav__list a");
  if ("IntersectionObserver" in window) {
    var secObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) {
          links.forEach(function (l) { l.classList.toggle("is-active", l.getAttribute("href") === "#" + en.target.id); });
        }
      });
    }, { rootMargin: "-45% 0px -50% 0px" });
    links.forEach(function (l) { var s = $(l.getAttribute("href")); if (s) secObs.observe(s); });

    /* ---------- Reveal on scroll ---------- */
    var revObs = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("is-visible"); revObs.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    $$(".reveal").forEach(function (el, i) {
      el.style.transitionDelay = (i % 4) * 80 + "ms";
      revObs.observe(el);
    });
  } else {
    $$(".reveal").forEach(function (el) { el.classList.add("is-visible"); });
  }

  /* ---------- Plan buttons prefill the form ---------- */
  $$("[data-plan]").forEach(function (b) {
    b.addEventListener("click", function () {
      $("#plan").value = b.dataset.plan;
      var msg = $("#message");
      if (!msg.value) msg.value = (lang === "en" ? "I'm interested in the " : "Saya tertarik dengan paket ") + b.dataset.plan + ". ";
    });
  });

  /* ---------- Contact form → WhatsApp / Email ---------- */
  var form = $("#contactForm"), status = $("#formStatus"), via = "wa";
  $$("button[data-via]", form).forEach(function (b) {
    b.addEventListener("click", function () { via = b.dataset.via; });
  });

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    var name = $("#name"), email = $("#email"), msg = $("#message");
    var bad = [];
    if (!name.value.trim()) bad.push(name);
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) bad.push(email);
    if (!msg.value.trim()) bad.push(msg);
    [name, email, msg].forEach(function (f) {
      var isBad = bad.indexOf(f) > -1;
      f.classList.toggle("is-invalid", isBad);
      f.setAttribute("aria-invalid", isBad);
    });
    if (bad.length) {
      status.className = "form-status is-error";
      status.textContent = t("form.err");
      bad[0].focus();
      return;
    }

    var L = lang === "en";
    var lines = [
      (L ? "Hello " : "Halo ") + (cfg.companyName || "") + ",",
      "",
      (L ? "Name: " : "Nama: ") + name.value.trim(),
      "Email: " + email.value.trim(),
      ($("#company").value.trim() ? (L ? "Company: " : "Perusahaan: ") + $("#company").value.trim() : ""),
      (L ? "Service: " : "Layanan: ") + $("#service").value,
      ($("#plan").value ? (L ? "Package: " : "Paket: ") + $("#plan").value : ""),
      (L ? "Budget: " : "Anggaran: ") + $("#budget").value,
      "",
      msg.value.trim()
    ].filter(function (x, i, arr) { return x !== "" || arr[i - 1] !== ""; });
    var text = lines.join("\n");

    status.className = "form-status is-ok";
    status.textContent = t("form.ok");

    if (via === "email") {
      var subject = (L ? "Project inquiry — " : "Permintaan proyek — ") + $("#service").value;
      location.href = "mailto:" + cfg.email + "?subject=" + encodeURIComponent(subject) + "&body=" + encodeURIComponent(text);
    } else {
      window.open("https://wa.me/" + cfg.whatsapp + "?text=" + encodeURIComponent(text), "_blank", "noopener");
    }
  });
})();
