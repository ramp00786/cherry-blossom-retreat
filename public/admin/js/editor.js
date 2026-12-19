/* =====================================================================
   Section editor: builds the form from the section schema (config/cms.php)
   ===================================================================== */
import { api, h, icon, svgFrom, toast, modal, confirmBox, busy, pageData, clone } from "./core.js";
import { pickImage, loadMedia, findMedia, setUrls } from "./media.js";

let P, data, saved, root, fieldEls, openItems, errors;

export async function init() {
  P = pageData();
  data = clone(P.data);
  saved = clone(P.data);
  root = document.getElementById("formRoot");
  openItems = new WeakSet();
  errors = {};
  setUrls({ list: P.urls.media, upload: P.urls.upload });
  try { await loadMedia(); } catch (e) { /* thumbnails fall back to the path */ }
  render();
  initSaveBar();
  initPreview();
  initHistory();
}

/* ---------- helpers ---------- */
const isEmpty = v => v === null || v === undefined || v === "" || (Array.isArray(v) && v.length === 0);
const plain = s => String(s ?? "").replace(/\*\*(.+?)\*\*/g, "$1").replace(/\*(.+?)\*/g, "$1");
const dirty = () => JSON.stringify(data) !== JSON.stringify(saved);

function changed() {
  document.getElementById("savebar").classList.toggle("is-shown", dirty());
  document.body.classList.toggle("has-savebar", dirty());
}

function defaultFor(def) {
  switch (def.type) {
    case "repeater": return [];
    case "tags": return [];
    case "toggle": return false;
    case "number": return def.min ?? 0;
    case "select": return Object.keys(def.options)[0];
    case "symbol": return P.symbols[0];
    case "icon": return Object.keys(P.icons)[0];
    case "link": return "#top";
    case "image": return null;
    default: return "";
  }
}
function newItem(def) {
  const item = {};
  for (const [k, f] of Object.entries(def.fields)) item[k] = f.optional ? null : defaultFor(f);
  return item;
}

/* ---------- render ---------- */
function render() {
  fieldEls = new Map();
  const groups = new Map();
  for (const [key, def] of Object.entries(P.fields)) {
    const g = def.group || "Content";
    if (!groups.has(g)) groups.set(g, []);
    groups.get(g).push([key, def]);
  }
  const cards = [];
  if (P.canHide) {
    const sw = h("input", { type: "checkbox", checked: data._visible !== false, onchange: e => { data._visible = e.target.checked; render(); changed(); } });
    cards.push(h("div.card.fgroup", null, h("div.card__body.row.row--between", null,
      h("div", null, h("strong", null, "Show this section on the website"),
        h("div.small.muted", null, data._visible === false ? "Hidden: visitors don't see it. Your content is kept, so you can switch it back on any time." : "Visible to everyone.")),
      h("label.switch", { title: "Show / hide section" }, sw, h("span")))));
  }
  let n = 0;
  for (const [title, list] of groups) {
    n++;
    const body = h("div.card__body");
    for (const [key, def] of list) body.append(fieldBlock(def, data, key, key));
    cards.push(h("section.card.fgroup", null,
      h("div.card__head", null, h("h2.fgroup__title", null, h("span.fgroup__num", null, n), title)), body));
  }
  const scrollY = window.scrollY;
  root.replaceChildren(...cards);
  window.scrollTo(0, scrollY);
  showErrors(false);
}

/** One field incl. label, help, error, optional add/remove. */
function fieldBlock(def, obj, key, path) {
  const wrap = h("div.field", { dataset: { path } });
  fieldEls.set(path, wrap);
  const value = obj[key];

  if (def.optional && def.type !== "repeater" && value == null) {
    wrap.append(h("button.optional-empty", { type: "button", onclick: () => { obj[key] = defaultFor(def); rerender(); changed(); focusPath(path); } },
      icon("plus"), h("span", null, "Add “" + def.label + "”"), h("span.label__opt", null, "optional · not shown on the website now")));
    return wrap;
  }

  const counter = def.max && ["text", "textarea"].includes(def.type) ? h("span.counter") : null;
  const label = h("label.label", { for: "f-" + path }, def.label,
    def.optional ? h("span.label__opt", null, "optional") : null, counter,
    def.optional && def.type !== "repeater" ? h("button.icon-btn.icon-btn--sm.icon-btn--danger.field-remove", {
      type: "button", title: "Remove (hide on website)", "aria-label": "Remove " + def.label,
      onclick: () => { const old = obj[key]; obj[key] = null; rerender(); changed();
        toast("“" + def.label + "” removed.", "info", { action: "Undo", onAction: () => { obj[key] = old; rerender(); changed(); } }); }
    }, icon("trash", "i i--sm")) : null);
  wrap.append(label, control(def, obj, key, path, counter));
  const help = [def.help, def.pattern_hint, def.inline ? "Tip: *word* = italic, **word** = bold." : null].filter(Boolean).join(" ");
  if (help) wrap.append(h("div.help", null, help));
  return wrap;
}

let rerenderQueued = false;
function rerender() { if (rerenderQueued) return; rerenderQueued = true; queueMicrotask(() => { rerenderQueued = false; render(); }); }
function focusPath(path) { setTimeout(() => fieldEls.get(path)?.querySelector("input, textarea, select, button.pick-btn")?.focus(), 30); }

function updateCounter(counter, len, max) {
  if (!counter) return;
  counter.textContent = len + " / " + max;
  counter.classList.toggle("is-near", len > max * 0.9 && len <= max);
  counter.classList.toggle("is-over", len > max);
}

function clearError(path) {
  if (!errors[path]) return;
  delete errors[path];
  const w = fieldEls.get(path);
  w?.classList.remove("is-invalid");
  w?.querySelector(":scope > .error-text")?.remove();
}

/* ---------- controls by type ---------- */
function control(def, obj, key, path, counter) {
  const id = "f-" + path;
  const set = v => { obj[key] = v; clearError(path); changed(); };

  switch (def.type) {
    case "text":
    case "textarea": {
      const el = def.type === "text"
        ? h("input.input", { id, value: obj[key] ?? "", maxlength: def.max ? def.max + 20 : null, spellcheck: true })
        : h("textarea.textarea", { id, rows: def.rows || 3, value: obj[key] ?? "", maxlength: def.max ? def.max + 50 : null });
      updateCounter(counter, (obj[key] ?? "").length, def.max);
      el.addEventListener("input", () => {
        set(el.value); updateCounter(counter, el.value.length, def.max);
        if (path.split(".").length === 3) refreshItemTitle(path);
      });
      if (def.pattern) el.addEventListener("blur", () => {
        const re = toRegex(def.pattern);
        if (re && el.value && !re.test(el.value)) setError(path, def.pattern_hint || "This doesn't look right.");
      });
      return el;
    }
    case "number": {
      const el = h("input.input", { id, type: "number", value: obj[key] ?? "", min: def.min, max: def.max, step: def.step || 1, inputmode: "decimal" });
      el.addEventListener("input", () => set(el.value === "" ? null : Number(el.value)));
      return el;
    }
    case "toggle": {
      const cb = h("input", { id, type: "checkbox", checked: !!obj[key], onchange: e => { set(e.target.checked); } });
      return h("label.check", null, h("span.switch", null, cb, h("span")), h("span.small.muted", null, "On / off"));
    }
    case "select": {
      if (def.swatches) {
        const box = h("div.swatches", { role: "radiogroup", "aria-label": def.label });
        for (const [v, lab] of Object.entries(def.options)) {
          box.append(h("button.swatch" + (obj[key] === v ? ".is-on" : ""), { type: "button", role: "radio", "aria-checked": obj[key] === v ? "true" : "false",
            onclick: () => { set(v); box.querySelectorAll(".swatch").forEach(b => { b.classList.toggle("is-on", b.dataset.v === v); b.setAttribute("aria-checked", b.dataset.v === v); }); },
            dataset: { v } }, h("i.sw-" + v), lab));
        }
        return box;
      }
      const el = h("select.select", { id });
      for (const [v, lab] of Object.entries(def.options)) el.append(h("option", { value: v, selected: obj[key] === v }, lab));
      el.addEventListener("change", () => { set(el.value); if (path.split(".").length === 3) refreshItemTitle(path); });
      return el;
    }
    case "link": return linkControl(def, obj, key, path, set);
    case "image": return imageControl(def, obj, key, path, set);
    case "symbol": return symbolControl(def, obj, key, path, set);
    case "icon": return iconControl(def, obj, key, path, set);
    case "tags": return tagsControl(def, obj, key, path, set);
    case "repeater": return repeater(def, obj, key, path);
  }
  return h("div.faint", null, "Unsupported field");
}

function toRegex(p) {
  const m = /^\/(.*)\/([a-z]*)$/.exec(p);
  try { return m ? new RegExp(m[1], m[2].replace(/[^imsu]/g, "")) : null; } catch (e) { return null; }
}

function linkControl(def, obj, key, path, set) {
  const v = obj[key] ?? "";
  const isAnchor = Object.prototype.hasOwnProperty.call(P.anchors, v);
  const sel = h("select.select", { "aria-label": "Link type" });
  for (const [a, lab] of Object.entries(P.anchors)) sel.append(h("option", { value: a, selected: v === a }, "Section: " + lab));
  sel.append(h("option", { value: "__custom", selected: !isAnchor }, "Web address / phone / e-mail…"));
  const input = h("input.input", { id: "f-" + path, value: isAnchor ? "" : v, placeholder: "https://…  or  tel:+91…  or  mailto:…", maxlength: def.max || 300, hidden: isAnchor });
  sel.addEventListener("change", () => {
    if (sel.value === "__custom") { input.hidden = false; input.focus(); set(input.value); }
    else { input.hidden = true; set(sel.value); }
  });
  input.addEventListener("input", () => set(input.value.trim()));
  input.addEventListener("blur", () => {
    const s = input.value.trim();
    if (s && !/^(https:\/\/[^\s<>"]+|tel:\+?[0-9 ()-]{6,20}|mailto:[^\s<>"]+@[^\s<>"]+)$/i.test(s))
      setError(path, "Use a full web address starting with https://, or tel:… for a phone, or mailto:… for e-mail.");
  });
  return h("div.linkfield", null, sel, input);
}

function imageControl(def, obj, key, path, set) {
  const p = obj[key];
  const m = p ? findMedia(p) : null;
  const box = h("div.imgfield");
  box.append(
    p ? h("img.imgfield__thumb", { src: m ? m.thumb : "/" + p, alt: "" }) : h("div.imgfield__empty", null, icon("image")),
    h("div.imgfield__info", null, h("strong", null, p ? (m?.alt || m?.name || p.split("/").pop()) : "No photo chosen"),
      p && m ? `${m.width}×${m.height}px` : "Click “Choose” to pick from the library or upload"),
    h("div.row", null,
      h("button.btn.btn--sm", { type: "button", id: "f-" + path, onclick: async () => {
        const chosen = await pickImage(p, P.urls);
        if (chosen && chosen !== p) { set(chosen); rerender(); }
      } }, icon("image", "i i--sm"), p ? "Change" : "Choose")));
  return box;
}

function symbolControl(def, obj, key, path, set) {
  const btn = h("button.pick-btn", { type: "button", id: "f-" + path },
    h("span.pick-btn__preview", null, obj[key] || "?"), "Change symbol");
  btn.addEventListener("click", () => {
    const grid = h("div.sym-grid");
    const dlg = modal({ title: "Choose a symbol", body: grid });
    for (const s of P.symbols) grid.append(h("button.sym" + (s === obj[key] ? ".is-on" : ""), { type: "button", title: s,
      onclick: () => { set(s); btn.querySelector(".pick-btn__preview").textContent = s; dlg.close(); } }, s));
  });
  return btn;
}

function iconControl(def, obj, key, path, set) {
  const cur = P.icons[obj[key]];
  const prev = h("span.pick-btn__preview");
  const lab = h("span", null, cur ? cur.label : "Choose icon");
  const paint = () => { const c = P.icons[obj[key]]; prev.replaceChildren(c ? svgFrom(c.svg, "i") : "?"); lab.textContent = c ? c.label : "Choose icon"; };
  paint();
  const btn = h("button.pick-btn", { type: "button", id: "f-" + path }, prev, lab);
  btn.addEventListener("click", () => {
    const search = h("input.input", { type: "search", placeholder: "Search icons (wifi, car, tea…)", autofocus: true });
    const grid = h("div.icon-grid.mt-2");
    const dlg = modal({ title: "Choose an icon", size: "md", body: h("div", null, search, grid) });
    const draw = () => {
      const q = search.value.trim().toLowerCase();
      grid.replaceChildren(...Object.entries(P.icons).filter(([k, i]) => !q || (k + " " + i.label).toLowerCase().includes(q)).map(([k, i]) =>
        h("button.icon-opt" + (k === obj[key] ? ".is-on" : ""), { type: "button", onclick: () => { set(k); paint(); refreshItemTitle(path); dlg.close(); } }, svgFrom(i.svg), i.label)));
    };
    search.addEventListener("input", draw);
    draw();
  });
  return btn;
}

function tagsControl(def, obj, key, path, set) {
  if (!Array.isArray(obj[key])) obj[key] = [];
  const list = obj[key];
  const input = h("input", { id: "f-" + path, maxlength: def.max || 30, placeholder: "Type and press Enter" });
  const box = h("div.tags", { onclick: () => input.focus() });
  const draw = () => {
    box.replaceChildren(...list.map((t, i) => h("span.tag", null, t, h("button", { type: "button", "aria-label": "Remove " + t,
      onclick: e => { e.stopPropagation(); list.splice(i, 1); set(list); draw(); input.focus(); } }, icon("x", "i i--sm")))), input);
    input.hidden = list.length >= (def.max_items || 10);
  };
  const add = () => {
    const v = input.value.replace(/[<>]/g, "").trim();
    if (!v) return;
    if (list.length >= (def.max_items || 10)) return toast("At most " + (def.max_items || 10) + " tags.", "error");
    if (!list.includes(v)) list.push(v);
    input.value = ""; set(list); draw(); input.focus();
  };
  input.addEventListener("keydown", e => {
    if (e.key === "Enter" || e.key === ",") { e.preventDefault(); add(); }
    if (e.key === "Backspace" && !input.value && list.length) { list.pop(); set(list); draw(); input.focus(); }
  });
  input.addEventListener("blur", add);
  draw();
  return box;
}

/* ---------- repeater ---------- */
function itemTitle(def, item, i) {
  const lab = plain(item[def.item_label]) || (def.item_name || String(def.label).replace(/s$/, "")) + " " + (i + 1);
  return lab.length > 70 ? lab.slice(0, 70) + "…" : lab;
}
function refreshItemTitle(path) {
  const [key, idx] = path.split(".");
  const def = P.fields[key];
  const el = root.querySelector(`.rep__item[data-path="${key}.${idx}"]`);
  if (!def || !el) return;
  const item = data[key][+idx];
  el.querySelector(".rep__title strong").textContent = itemTitle(def, item, +idx);
  const t = el.querySelector(".rep__thumb-icon");
  const iconKey = Object.entries(def.fields).find(([, f]) => f.type === "icon")?.[0];
  if (t && iconKey && P.icons[item[iconKey]]) t.replaceChildren(svgFrom(P.icons[item[iconKey]].svg, "i"));
}

function repeater(def, obj, key, path) {
  if (!Array.isArray(obj[key])) obj[key] = [];
  const items = obj[key];
  const max = def.max ?? 50, min = def.min ?? 0;
  const list = h("div.rep__list");
  const imgKey = Object.entries(def.fields).find(([, f]) => f.type === "image")?.[0];
  const iconKey = Object.entries(def.fields).find(([, f]) => f.type === "icon")?.[0];

  items.forEach((item, i) => {
    const ipath = path + "." + i;
    const isOpen = openItems.has(item);
    const thumb = imgKey && item[imgKey] ? h("img.rep__thumb", { src: findMedia(item[imgKey])?.thumb || "/" + item[imgKey], alt: "" })
      : iconKey && P.icons[item[iconKey]] ? h("span.rep__thumb-icon", null, svgFrom(P.icons[item[iconKey]].svg, "i")) : null;
    const el = h("div.rep__item" + (isOpen ? ".is-open" : "") + (item._hidden ? ".is-hidden-item" : ""), { dataset: { path: ipath } });
    const toggle = () => { openItems.has(item) ? openItems.delete(item) : openItems.add(item); el.classList.toggle("is-open"); };
    const grip = h("span.rep__grip", { title: "Drag to move", "aria-hidden": "true" }, icon("grip"));
    const head = h("div.rep__head", null,
      grip, thumb,
      h("div.rep__title", { role: "button", tabindex: 0, "aria-expanded": isOpen ? "true" : "false", onclick: toggle,
        onkeydown: e => { if (e.key === "Enter" || e.key === " ") { e.preventDefault(); toggle(); } } },
        h("strong", null, itemTitle(def, item, i)),
        h("small", null, item._hidden ? "Hidden on the website" : "#" + (i + 1))),
      h("div.rep__actions", null,
        h("button.icon-btn.icon-btn--sm", { type: "button", title: "Move up", "aria-label": "Move up", disabled: i === 0, onclick: () => move(i, i - 1) }, icon("up", "i i--sm")),
        h("button.icon-btn.icon-btn--sm", { type: "button", title: "Move down", "aria-label": "Move down", disabled: i === items.length - 1, onclick: () => move(i, i + 1) }, icon("down", "i i--sm")),
        h("button.icon-btn.icon-btn--sm", { type: "button", title: item._hidden ? "Show on website" : "Hide on website", "aria-label": item._hidden ? "Show" : "Hide",
          onclick: () => { if (item._hidden) delete item._hidden; else item._hidden = true; rerender(); changed(); } }, icon(item._hidden ? "eyeoff" : "eye", "i i--sm")),
        h("button.icon-btn.icon-btn--sm", { type: "button", title: "Duplicate", "aria-label": "Duplicate", disabled: items.length >= max,
          onclick: () => { const c = clone(item); items.splice(i + 1, 0, c); openItems.add(c); rerender(); changed(); } }, icon("copy", "i i--sm")),
        h("button.icon-btn.icon-btn--sm.icon-btn--danger", { type: "button", title: "Delete", "aria-label": "Delete", disabled: items.length <= min,
          onclick: () => { const [gone] = items.splice(i, 1); rerender(); changed();
            toast("“" + itemTitle(def, gone, i) + "” deleted.", "info", { action: "Undo", onAction: () => { items.splice(i, 0, gone); rerender(); changed(); } }); } }, icon("trash", "i i--sm")),
        h("button.icon-btn.icon-btn--sm.rep__chev", { type: "button", "aria-label": "Open / close", onclick: toggle }, icon("chevron", "i i--sm"))));
    const body = h("div.rep__body");
    for (const [k, f] of Object.entries(def.fields)) body.append(fieldBlock(f, item, k, ipath + "." + k));
    el.append(head, body);
    fieldEls.set(ipath, el);
    dragify(el, grip, i, items);
    list.append(el);
  });

  function move(from, to) {
    if (to < 0 || to >= items.length) return;
    items.splice(to, 0, items.splice(from, 1)[0]);
    rerender(); changed();
  }

  const addBtn = h("button.btn.btn--sm", { type: "button", disabled: items.length >= max, onclick: () => {
    const it = newItem(def); items.push(it); openItems.add(it); rerender(); changed();
    setTimeout(() => focusPath(path + "." + (items.length - 1) + "." + Object.keys(def.fields)[0]), 40);
  } }, icon("plus", "i i--sm"), "Add " + (def.item_name || String(def.label).replace(/s$/, "") || "item").toLowerCase());

  return h("div.rep", null,
    items.length ? list : h("div.rep__empty", null, "Nothing here yet. Use “Add” below."),
    h("div.rep__foot", null, addBtn,
      items.length > 1 ? h("button.btn.btn--sm.btn--ghost", { type: "button", onclick: () => {
        const allOpen = items.every(it => openItems.has(it));
        items.forEach(it => allOpen ? openItems.delete(it) : openItems.add(it)); rerender();
      } }, "Open / close all") : null,
      h("span.rep__count", null, items.length + " of max " + max)));
}

/* drag & drop reorder by the grip handle (pointer events: works with mouse and touch) */
function dragify(el, grip, index, items) {
  grip.addEventListener("pointerdown", e => {
    e.preventDefault();
    const list = el.parentElement;
    const siblings = [...list.children];
    el.classList.add("is-dragging");
    let target = index, after = false;
    const onMove = ev => {
      siblings.forEach(s => s.classList.remove("is-drop-before", "is-drop-after"));
      const over = siblings.find(s => { const r = s.getBoundingClientRect(); return ev.clientY >= r.top && ev.clientY <= r.bottom; });
      if (!over || over === el) { target = index; return; }
      const r = over.getBoundingClientRect();
      after = ev.clientY > r.top + r.height / 2;
      over.classList.add(after ? "is-drop-after" : "is-drop-before");
      target = siblings.indexOf(over);
    };
    const onUp = () => {
      document.removeEventListener("pointermove", onMove);
      document.removeEventListener("pointerup", onUp);
      siblings.forEach(s => s.classList.remove("is-drop-before", "is-drop-after", "is-dragging"));
      if (target === index) return;
      let to = target + (after ? 1 : 0);
      if (to > index) to--;
      if (to === index) return;
      items.splice(to, 0, items.splice(index, 1)[0]);
      rerender(); changed();
    };
    document.addEventListener("pointermove", onMove);
    document.addEventListener("pointerup", onUp);
  });
}

/* ---------- errors ---------- */
function setError(path, msg) {
  errors[path] = msg;
  showErrors(false);
}
function showErrors(scroll) {
  let first = null;
  for (const [path, msg] of Object.entries(errors)) {
    // open every repeater item on the way to the field
    const parts = path.split(".");
    for (let i = 2; i <= parts.length; i += 2) {
      const ip = parts.slice(0, i).join(".");
      const itemEl = fieldEls.get(ip);
      if (itemEl?.classList.contains("rep__item")) { itemEl.classList.add("is-open", "has-error"); const [k, idx] = ip.split("."); const it = data[k]?.[+idx]; if (it) openItems.add(it); }
    }
    let w = fieldEls.get(path);
    for (let p = parts.length; !w && p > 0; p--) w = fieldEls.get(parts.slice(0, p).join("."));
    if (!w) continue;
    w.classList.add("is-invalid");
    w.querySelector(":scope > .error-text")?.remove();
    w.append(h("div.error-text", { role: "alert" }, icon("alert", "i i--sm"), Array.isArray(msg) ? msg[0] : msg));
    first ??= w;
  }
  if (scroll && first) {
    first.scrollIntoView({ behavior: "smooth", block: "center" });
    setTimeout(() => first.querySelector("input, textarea, select, button")?.focus({ preventScroll: true }), 400);
  }
}

/* ---------- save bar ---------- */
function initSaveBar() {
  const saveBtn = document.getElementById("saveBtn");
  const discardBtn = document.getElementById("discardBtn");
  async function save() {
    if (!dirty() || saveBtn.disabled) return;
    busy(saveBtn, true);
    try {
      const res = await api(P.urls.save, { data: { data } });
      saved = clone(res.data); data = clone(res.data); errors = {};
      render(); changed();
      document.getElementById("lastSaved").textContent = "Last saved " + res.saved_at + " by you";
      toast(res.message);
      reloadPreview();
    } catch (e) {
      if (e.status === 422 && e.body?.errors) { errors = e.body.errors; render(); showErrors(true); }
      toast(e.message, "error");
    } finally { busy(saveBtn, false); }
  }
  saveBtn.addEventListener("click", save);
  discardBtn.addEventListener("click", async () => {
    if (!(await confirmBox({ title: "Discard your changes?", text: "Everything you changed since the last save will be lost.", ok: "Discard", icon: "refresh" }))) return;
    data = clone(saved); errors = {}; render(); changed();
  });
  document.addEventListener("keydown", e => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "s") { e.preventDefault(); save(); }
  });
  let leaving = false;
  window.addEventListener("cbr:expired", () => { leaving = true; });
  window.addEventListener("beforeunload", e => { if (dirty() && !leaving) { e.preventDefault(); e.returnValue = ""; } });
}

/* ---------- live preview ---------- */
let reloadPreview = () => {};
function initPreview() {
  const editor = document.getElementById("editor");
  const stage = document.getElementById("previewStage");
  const frame = document.getElementById("previewFrame");
  const loading = document.getElementById("previewLoading");
  let device = "desktop";
  const anchor = P.previewUrl.split("#")[1];

  const fit = () => {
    // Render a real device viewport (so 100vh sections look right) and scale it to fit.
    const [w, vh] = device === "mobile" ? [390, 844] : [1440, 900];
    const scale = Math.min(1, stage.clientWidth / w, stage.clientHeight / vh);
    frame.style.setProperty("transform", `scale(${scale})`);
    frame.style.setProperty("left", Math.max(0, (stage.clientWidth - w * scale) / 2) + "px");
    frame.style.setProperty("top", Math.max(0, (stage.clientHeight - vh * scale) / 2) + "px");
    frame.style.setProperty("height", vh + "px");
  };
  const load = () => {
    loading.classList.remove("is-done");
    // No #hash in the src: fragment navigation would also scroll this (parent) page.
    frame.src = P.previewUrl.split("#")[0] + "?preview=" + Date.now();
  };
  frame.addEventListener("load", () => {
    try {
      const doc = frame.contentDocument;
      const target = doc.getElementById(anchor);
      if (target) frame.contentWindow.scrollTo(0, target.getBoundingClientRect().top + frame.contentWindow.scrollY - 70);
    } catch (e) {}
    setTimeout(() => loading.classList.add("is-done"), 250);
  });
  reloadPreview = () => { if (!editor.classList.contains("is-preview-off")) load(); };

  document.querySelectorAll("[data-device]").forEach(b => b.addEventListener("click", () => {
    device = b.dataset.device;
    document.querySelectorAll("[data-device]").forEach(x => x.classList.toggle("is-on", x === b));
    frame.classList.toggle("is-mobile", device === "mobile");
    fit(); load();
  }));
  document.querySelectorAll("[data-preview-toggle]").forEach(b => b.addEventListener("click", () => {
    const on = b.dataset.previewToggle === "on";
    editor.classList.toggle("is-preview-off", !on);
    document.querySelectorAll("[data-preview-toggle]").forEach(x => x.classList.toggle("is-on", x === b));
    try { localStorage.setItem("cbr-preview", on ? "on" : "off"); } catch (e) {}
    if (on) { fit(); load(); }
  }));
  document.getElementById("previewReload").addEventListener("click", load);
  new ResizeObserver(fit).observe(stage);

  let pref = "on"; try { pref = localStorage.getItem("cbr-preview") || "on"; } catch (e) {}
  if (pref === "off") document.querySelector('[data-preview-toggle="off"]').click();
  else { fit(); load(); }
}

/* ---------- history drawer ---------- */
function initHistory() {
  document.getElementById("historyBtn").addEventListener("click", async () => {
    const body = h("div", null, h("div.skeleton.sk-42"), h("div.skeleton.sk-42.mt-1"), h("div.skeleton.sk-42.mt-1"));
    const dlg = modal({ title: "History of " + P.title, drawer: true, body });
    try {
      const res = await api(P.urls.history, { method: "GET" });
      const wrap = dlg.panel.querySelector(".modal__body");
      wrap.classList.add("p-0");
      if (!res.items.length) { body.replaceChildren(h("div.empty", null, icon("history"), h("p", null, "No saved versions yet. Each time you press Save, a copy is kept here."))); return; }
      body.replaceChildren(
        h("p.small.muted.px", null, "The last 30 saves are kept. Restoring a version makes it live straight away (your current version stays in the history)."),
        ...res.items.map((r, i) => h("div.history-item", null,
          h("div.grow", null, h("strong.small", null, r.when), h("div.small.faint", null, r.ago + " · " + r.by + (r.note ? " · " + r.note : ""))),
          i === 0 ? h("span.badge", null, "Live now") :
            h("button.btn.btn--sm", { type: "button", onclick: async ev => {
              if (dirty() && !(await confirmBox({ title: "Lose unsaved changes?", text: "You have unsaved changes. Restoring an old version will replace them.", ok: "Continue", danger: false, icon: "alert" }))) return;
              if (!(await confirmBox({ title: "Restore this version?", text: "The website will show the version from " + r.when + ".", ok: "Restore", danger: false, icon: "history" }))) return;
              busy(ev.target.closest("button"), true, "Restoring…");
              try {
                const out = await api(P.urls.restore.replace(/\/0$/, "/" + r.id));
                saved = clone(out.data); data = clone(out.data); errors = {}; render(); changed();
                toast(out.message); dlg.close(); reloadPreview();
              } catch (e) { toast(e.message, "error"); busy(ev.target.closest("button"), false); }
            } }, icon("history", "i i--sm"), "Restore"))));
    } catch (e) { toast(e.message, "error"); dlg.close(); }
  });
}
