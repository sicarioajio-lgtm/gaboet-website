/* Portal Internal — dekripsi data & sesi login.
   Data harga hanya ada dalam bentuk terenkripsi (data.enc.js). Tanpa password yang benar,
   isinya tidak dapat dibaca, walaupun file website diunduh seluruhnya. */
(function () {
  "use strict";
  var SESSION_KEY = "knd_portal_session";

  function b64ToBytes(b64) {
    var bin = atob(b64), out = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) out[i] = bin.charCodeAt(i);
    return out;
  }
  function bytesToB64(u8) {
    var s = ""; for (var i = 0; i < u8.length; i++) s += String.fromCharCode(u8[i]);
    return btoa(s);
  }

  async function deriveKey(password, enc) {
    var base = await crypto.subtle.importKey("raw", new TextEncoder().encode(password), "PBKDF2", false, ["deriveKey"]);
    return crypto.subtle.deriveKey(
      { name: "PBKDF2", salt: b64ToBytes(enc.salt), iterations: enc.iter, hash: "SHA-256" },
      base, { name: "AES-GCM", length: 256 }, true, ["decrypt"]);
  }

  async function decryptWithKey(key, enc) {
    var plain = await crypto.subtle.decrypt({ name: "AES-GCM", iv: b64ToBytes(enc.iv) }, key, b64ToBytes(enc.ct));
    return JSON.parse(new TextDecoder().decode(plain));
  }

  /* Login: kembalikan data atau lempar error bila password salah. */
  async function login(password) {
    if (!window.KND_ENC) throw new Error("Data portal belum dibuat. Jalankan perbarui-portal.ps1.");
    if (!window.crypto || !crypto.subtle) throw new Error("Browser tidak mendukung enkripsi. Buka lewat HTTPS atau browser terbaru.");
    var key = await deriveKey(password, window.KND_ENC);
    var data;
    try { data = await decryptWithKey(key, window.KND_ENC); }
    catch (e) { throw new Error("Password salah."); }
    // simpan kunci turunan (bukan password) selama tab browser terbuka
    var raw = new Uint8Array(await crypto.subtle.exportKey("raw", key));
    sessionStorage.setItem(SESSION_KEY, JSON.stringify({ k: bytesToB64(raw), salt: window.KND_ENC.salt }));
    return data;
  }

  /* Pulihkan sesi pada tab yang sama tanpa mengetik ulang password. */
  async function restore() {
    var s = sessionStorage.getItem(SESSION_KEY);
    if (!s || !window.KND_ENC) return null;
    try {
      var o = JSON.parse(s);
      if (o.salt !== window.KND_ENC.salt) { logout(); return null; } // data diperbarui -> login ulang
      var key = await crypto.subtle.importKey("raw", b64ToBytes(o.k), { name: "AES-GCM" }, false, ["decrypt"]);
      return await decryptWithKey(key, window.KND_ENC);
    } catch (e) { logout(); return null; }
  }

  function hasSession() { return !!sessionStorage.getItem(SESSION_KEY); }
  function logout() { sessionStorage.removeItem(SESSION_KEY); }

  window.KNDAuth = { login: login, restore: restore, hasSession: hasSession, logout: logout };
})();
