/*
 * Password forms: encrypts every password box as RSA-OAEP-SHA256("password|nonce")
 * with the server's public key before submit (checklist A1.1). The visible
 * inputs have no name attribute, so the plain password is never sent.
 */
const b64ToBuf = b64 => Uint8Array.from(atob(b64), c => c.charCodeAt(0)).buffer;
const bufToB64 = buf => btoa(String.fromCharCode(...new Uint8Array(buf)));

async function importKey(spki) {
  return crypto.subtle.importKey("spki", b64ToBuf(spki), { name: "RSA-OAEP", hash: "SHA-256" }, false, ["encrypt"]);
}

export function initSecureForms(root = document) {
  root.querySelectorAll("form.js-secure-form").forEach(form => {
    const spki = form.dataset.rsa;
    const secrets = [...form.querySelectorAll("[data-secret]")];
    let busy = false;

    // Back button: never bring back a filled or already submitted form.
    window.addEventListener("pageshow", e => { if (e.persisted && secrets.length) location.reload(); });

    form.addEventListener("submit", async e => {
      if (!secrets.length) return;          // nothing to encrypt (e.g. recovery form)
      if (form.dataset.ready === "1") return; // second pass: values already encrypted
      e.preventDefault();
      if (busy) return;
      if (!window.crypto || !crypto.subtle) {
        showFormError(form, "This page needs a secure (https) connection to send passwords safely.");
        return;
      }
      for (const wrap of secrets) {
        const plain = wrap.querySelector('input[type="password"], input[type="text"]:not([name])');
        if (plain.required && !plain.value) { plain.focus(); showFormError(form, "Please type your password."); return; }
        if (plain.value.length > 64) { plain.focus(); showFormError(form, "Passwords can be at most 64 characters."); return; }
      }
      busy = true;
      const btn = form.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.dataset.label = btn.textContent; btn.innerHTML = '<span class="spinner"></span> Please wait…'; }
      try {
        const key = await importKey(spki);
        for (const wrap of secrets) {
          const plain = wrap.querySelector("input:not([type=hidden])");
          const hidden = wrap.querySelector("input[type=hidden]");
          const data = new TextEncoder().encode(plain.value + "|" + wrap.dataset.nonce);
          hidden.value = bufToB64(await crypto.subtle.encrypt({ name: "RSA-OAEP" }, key, data));
        }
        form.dataset.ready = "1";
        form.submit();
      } catch (err) {
        busy = false;
        if (btn) { btn.disabled = false; btn.textContent = btn.dataset.label; }
        showFormError(form, "Something went wrong while protecting your password. Please reload the page and try again.");
      }
    });
  });

  // show / hide password
  root.querySelectorAll("[data-reveal]").forEach(btn => {
    btn.addEventListener("click", () => {
      const input = btn.parentElement.querySelector("input:not([type=hidden])");
      const show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
      btn.classList.toggle("is-on", show);
    });
  });

  // strength meter + live rules
  root.querySelectorAll("input[data-strength]").forEach(input => {
    const field = input.closest(".field");
    const meter = field.querySelector(".strength");
    const rules = field.querySelector("[data-rules]");
    const min = parseInt((rules?.querySelector('[data-rule="len"]')?.textContent || "10"), 10) || 10;
    input.addEventListener("input", () => {
      const v = input.value;
      const ok = {
        len: v.length >= min && v.length <= 64, lower: /[a-z]/.test(v), upper: /[A-Z]/.test(v),
        digit: /[0-9]/.test(v), symbol: /[^A-Za-z0-9]/.test(v)
      };
      if (rules) Object.entries(ok).forEach(([k, pass]) => rules.querySelector(`[data-rule="${k}"]`)?.classList.toggle("is-ok", pass));
      let score = Object.values(ok).filter(Boolean).length;
      if (v.length >= 14 && score === 5) score = 6;
      meter.className = "strength " + (v ? "s" + Math.max(1, Math.min(4, score - 1)) : "");
    });
  });
}

export function initCaptcha() {
  const img = document.getElementById("captchaImg");
  const btn = document.getElementById("captchaRefresh");
  if (!img || !btn) return;
  const base = img.src.split("?")[0];
  btn.addEventListener("click", () => {
    img.src = base + "?t=" + Date.now();
    const input = document.getElementById("captcha");
    if (input) { input.value = ""; input.focus(); }
  });
}

function showFormError(form, msg) {
  let box = form.querySelector(".js-form-error");
  if (!box) {
    box = document.createElement("div");
    box.className = "alert alert--danger mb js-form-error";
    box.setAttribute("role", "alert");
    form.prepend(box);
  }
  box.textContent = msg;
}
