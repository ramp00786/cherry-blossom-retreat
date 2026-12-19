/* ---------- shared helpers for every admin page ---------- */
export const boot = JSON.parse(document.getElementById("boot")?.textContent || "{}");
export const pageData = () => JSON.parse(document.getElementById("page-data")?.textContent || "{}");

/** Element builder: h("div.card", {onclick}, child, "text") — text is always set as text, never HTML. */
export function h(tag, attrs, ...kids) {
  const [name, ...cls] = tag.split(".");
  const el = document.createElement(name || "div");
  if (cls.length) el.className = cls.join(" ");
  if (attrs) for (const [k, v] of Object.entries(attrs)) {
    if (v == null || v === false) continue;
    if (k.startsWith("on") && typeof v === "function") el.addEventListener(k.slice(2), v);
    else if (k === "class") el.className += (el.className ? " " : "") + v;
    else if (k === "dataset") Object.assign(el.dataset, v);
    else if (k in el && typeof v !== "string" || k === "value") el[k] = v;
    else el.setAttribute(k, v === true ? "" : v);
  }
  for (const kid of kids.flat(Infinity)) {
    if (kid == null || kid === false) continue;
    el.append(kid instanceof Node ? kid : document.createTextNode(String(kid)));
  }
  return el;
}

/** Admin UI icon from the trusted, code-defined icon set. */
export function icon(name, cls = "i") {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.setAttribute("class", cls);
  svg.setAttribute("viewBox", "0 0 24 24");
  svg.setAttribute("aria-hidden", "true");
  svg.innerHTML = boot.icons?.[name] || boot.icons?.info || ""; // trusted markup from config
  return svg;
}

/** Amenity icon (trusted markup passed by the server from config). */
export function svgFrom(inner, cls = "") {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  svg.setAttribute("viewBox", "0 0 24 24");
  if (cls) svg.setAttribute("class", cls);
  svg.innerHTML = inner;
  return svg;
}

/* ---------- fetch with CSRF + session handling ---------- */
export class HttpError extends Error {
  constructor(status, body) { super(body?.message || "Something went wrong."); this.status = status; this.body = body; }
}
export async function api(url, { method = "POST", data, form } = {}) {
  const headers = { "X-CSRF-TOKEN": boot.csrf, "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" };
  let body;
  if (form) body = form;
  else if (data !== undefined) { headers["Content-Type"] = "application/json"; body = JSON.stringify(data); }
  let res;
  try {
    res = await fetch(url, { method, headers, body, credentials: "same-origin", cache: "no-store" });
  } catch (e) {
    throw new HttpError(0, { message: "No internet connection. Your changes are still here; try again." });
  }
  let json = null;
  try { json = await res.json(); } catch (e) { /* non-JSON */ }
  if (res.status === 401 || res.status === 419) {
    session.expired();
    throw new HttpError(res.status, { message: "Your session has ended. Please sign in again." });
  }
  if (res.status === 429) throw new HttpError(429, { message: "Too many requests. Please wait a minute and try again." });
  if (res.status === 413) throw new HttpError(413, { message: "This file is too big for the server." });
  if (!res.ok) throw new HttpError(res.status, json || { message: "The server had a problem (" + res.status + "). Please try again." });
  session.touch();
  return json || {};
}

/* ---------- toasts ---------- */
export function toast(message, type = "ok", { action, onAction, timeout = 4200 } = {}) {
  const box = document.getElementById("toasts");
  const el = h("div.toast.toast--" + type, { role: type === "error" ? "alert" : "status" },
    icon(type === "error" ? "alert" : type === "info" ? "info" : "check"),
    h("span.toast__msg", null, message),
    action ? h("button.toast__action", { type: "button", onclick: () => { onAction?.(); close(); } }, action) : null,
    h("button.icon-btn.icon-btn--sm", { type: "button", "aria-label": "Close", onclick: () => close() }, icon("x", "i i--sm")));
  box.append(el);
  requestAnimationFrame(() => el.classList.add("is-in"));
  let t = setTimeout(close, action ? timeout + 3000 : timeout);
  el.addEventListener("mouseenter", () => clearTimeout(t));
  el.addEventListener("mouseleave", () => { t = setTimeout(close, 2000); });
  function close() { el.classList.remove("is-in"); setTimeout(() => el.remove(), 300); }
  return close;
}

/* ---------- modal / drawer ---------- */
let openModals = 0;
export function modal({ title, body, foot, size = "", drawer = false, onClose, label }) {
  const prevFocus = document.activeElement;
  const closeBtn = h("button.icon-btn", { type: "button", "aria-label": "Close" }, icon("x"));
  const panel = h(drawer ? "div.drawer" : "div.modal" + (size ? ".modal--" + size : ""),
    { role: "dialog", "aria-modal": "true", "aria-label": label || title },
    h("div.modal__head", null, h("h3", null, title), closeBtn),
    h("div.modal__body", null, body),
    foot ? h("div.modal__foot", null, foot) : null);
  if (drawer) panel.querySelector(".modal__body").classList.add("grow");
  const overlay = h("div.overlay" + (drawer ? ".drawer-overlay" : ""), null, panel);
  document.body.append(overlay);
  openModals++;
  document.body.style.setProperty("overflow", "hidden");
  requestAnimationFrame(() => overlay.classList.add("is-in"));
  const focusables = () => [...panel.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])')].filter(e => !e.disabled && e.offsetParent !== null);
  setTimeout(() => (panel.querySelector("[autofocus]") || focusables()[1] || closeBtn).focus(), 50);

  function onKey(e) {
    if (e.key === "Escape") { e.stopPropagation(); close(); }
    if (e.key === "Tab") {
      const f = focusables(); if (!f.length) return;
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    }
  }
  overlay.addEventListener("keydown", onKey);
  overlay.addEventListener("mousedown", e => { if (e.target === overlay) close(); });
  closeBtn.addEventListener("click", () => close());
  let closed = false;
  function close(result) {
    if (closed) return; closed = true;
    overlay.classList.remove("is-in");
    setTimeout(() => { overlay.remove(); if (--openModals === 0) document.body.style.removeProperty("overflow"); }, 250);
    prevFocus?.focus?.();
    onClose?.(result);
  }
  return { close, panel, overlay };
}

/** Promise-based confirm dialog. */
export function confirmBox({ title, text, ok = "Delete", danger = true, icon: ic = "trash" }) {
  return new Promise(resolve => {
    let answer = false;
    const okBtn = h("button.btn" + (danger ? ".btn--danger-solid" : ".btn--primary"), { type: "button", autofocus: true, onclick: () => { answer = true; m.close(); } }, ok);
    const m = modal({
      title, label: title,
      body: h("div", null, h("div.confirm-icon" + (danger ? "" : ".confirm-icon--warn"), null, icon(ic, "i i--lg")), h("p.muted", null, text)),
      foot: [h("button.btn", { type: "button", onclick: () => m.close() }, "Cancel"), okBtn],
      onClose: () => resolve(answer),
    });
  });
}

/** Button busy state. */
export function busy(btn, on, label = "Saving…") {
  if (!btn) return;
  if (on) { btn.dataset.html = btn.innerHTML; btn.disabled = true; btn.replaceChildren(h("span.spinner"), " " + label); }
  else if (btn.dataset.html !== undefined) { btn.innerHTML = btn.dataset.html; delete btn.dataset.html; btn.disabled = false; }
}

/* ---------- session countdown (idle timeout = SESSION_LIFETIME) ---------- */
export const session = (() => {
  const pill = document.getElementById("sessionPill");
  const out = document.getElementById("sessionLeft");
  const total = boot.lifetime || 900;
  let deadline = Date.now() + total * 1000;
  let warned = null, ended = false, lastPing = Date.now();

  function fmt(s) { const m = Math.floor(s / 60); return m + ":" + String(s % 60).padStart(2, "0"); }
  function tick() {
    if (ended || !out) return;
    const left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    out.textContent = fmt(left);
    pill?.classList.toggle("is-low", left <= 120);
    if (left <= 120 && !warned) warn();
    if (left === 0) expired();
  }
  function warn() {
    warned = modal({
      title: "Still there?", label: "Session ending",
      body: h("div", null, h("div.confirm-icon.confirm-icon--warn", null, icon("clock", "i i--lg")),
        h("p.muted", null, "For safety you'll be signed out in under 2 minutes because nothing happened for a while. Unsaved changes would be lost.")),
      foot: [h("button.btn", { type: "button", onclick: () => logout() }, "Sign out"),
             h("button.btn.btn--primary", { type: "button", autofocus: true, onclick: () => { warned.close(); ping(); } }, "Stay signed in")],
      onClose: () => { warned = null; },
    });
  }
  async function ping() {
    try { await api(boot.urls.ping); toast("You're still signed in.", "info", { timeout: 2000 }); } catch (e) { /* handled in api */ }
  }
  function touch() { deadline = Date.now() + total * 1000; lastPing = Date.now(); if (warned) { warned.close(); warned = null; } tick(); }
  function expired() {
    if (ended) return; ended = true;
    window.dispatchEvent(new Event("cbr:expired"));
    location.href = boot.urls.login + "?expired=1";
  }
  function logout() {
    const f = h("form", { method: "post", action: boot.urls.logout }, h("input", { type: "hidden", name: "_token", value: boot.csrf }));
    document.body.append(f); f.submit();
  }
  // Activity while editing keeps the session alive (at most one ping per 3 minutes).
  ["keydown", "pointerdown"].forEach(ev => document.addEventListener(ev, () => {
    if (!ended && Date.now() - lastPing > 180000 && deadline - Date.now() > 120000) { lastPing = Date.now(); api(boot.urls.ping).catch(() => {}); }
  }, { passive: true }));
  if (out) { tick(); setInterval(tick, 1000); }
  return { touch, expired };
})();

/* ---------- misc ---------- */
export const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
export const clone = o => JSON.parse(JSON.stringify(o));
export const fmtBytes = b => b > 1048576 ? (b / 1048576).toFixed(1) + " MB" : Math.round(b / 1024) + " KB";
export function download(name, text) {
  const a = h("a", { href: URL.createObjectURL(new Blob([text], { type: "text/plain" })), download: name });
  document.body.append(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 500);
}
