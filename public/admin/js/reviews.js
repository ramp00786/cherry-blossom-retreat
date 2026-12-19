/* ---------- guest reviews: list, add/edit modal, show/hide, reorder ---------- */
import { api, h, icon, toast, modal, confirmBox, busy, pageData, debounce } from "./core.js";

const MONTHS = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
let P, items, listEl;

export function init() {
  P = pageData();
  items = P.items;
  listEl = document.getElementById("rvList");
  document.getElementById("addReview").addEventListener("click", () => edit(null));
  document.getElementById("rvSearch").addEventListener("input", debounce(render, 150));
  document.getElementById("rvSource").addEventListener("change", render);
  render();
}

const filtering = () => document.getElementById("rvSearch").value.trim() || document.getElementById("rvSource").value;

function stars(r, src) {
  const out5 = P.sources[src].max === 10 ? r / 2 : r;
  return "★".repeat(Math.round(out5)) + "☆".repeat(5 - Math.round(out5));
}

function render() {
  const q = document.getElementById("rvSearch").value.trim().toLowerCase();
  const src = document.getElementById("rvSource").value;
  const shown = items.filter(r => (!src || r.source === src) && (!q || (r.name + " " + r.body).toLowerCase().includes(q)));
  const visible = items.filter(r => r.is_visible).length;
  document.getElementById("rvCount").textContent = `${shown.length} shown here · ${visible} of ${items.length} on the website`;
  if (!shown.length) { listEl.replaceChildren(h("div.empty", null, icon("chat"), h("p", null, items.length ? "No reviews match." : "No reviews yet."))); return; }
  listEl.replaceChildren(...shown.map(r => row(r)));
}

function row(r) {
  const initials = r.name.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0].toUpperCase()).join("");
  const grip = h("span.rep__grip", { title: filtering() ? "Clear the search to re-order" : "Drag to move" }, icon("grip"));
  const sw = h("input", { type: "checkbox", checked: r.is_visible, "aria-label": "Show on website", onchange: async e => {
    const old = r.is_visible; r.is_visible = e.target.checked; el.classList.toggle("is-off", !r.is_visible);
    try { await save(r, { ...r, is_visible: r.is_visible }); toast(r.is_visible ? "Review is on the website." : "Review hidden from the website."); render(); }
    catch (err) { r.is_visible = old; e.target.checked = old; el.classList.toggle("is-off", !old); toast(err.message, "error"); }
  } });
  const el = h("div.rv-row" + (r.is_visible ? "" : ".is-off"), { dataset: { id: r.id } },
    grip, h("span.rv-avatar", null, initials || "?"),
    h("div.rv-main", null,
      h("div.rv-main__top", null, h("strong", null, r.name), h("span.src-badge.src-badge--" + r.source, null, P.sources[r.source].label),
        h("span.stars-txt", { title: r.rating + " / " + P.sources[r.source].max }, stars(r.rating, r.source)),
        h("span.small.faint", null, r.rating + "/" + P.sources[r.source].max + " · " + r.review_date)),
      h("div.rv-text", null, r.body)),
    h("div.row", null,
      h("label.switch", { title: "Show on website" }, sw, h("span")),
      h("button.icon-btn", { type: "button", title: "Edit", "aria-label": "Edit", onclick: () => edit(r) }, icon("pencil")),
      h("button.icon-btn.icon-btn--danger", { type: "button", title: "Delete", "aria-label": "Delete", onclick: () => remove(r) }, icon("trash"))));
  dragify(el, grip, r);
  return el;
}

async function save(r, payload) {
  const res = await api(P.urls.update.replace("__ID__", r.id), { data: payload });
  Object.assign(r, res.item);
  return res;
}

async function remove(r) {
  if (!(await confirmBox({ title: "Delete this review?", text: `The review by ${r.name} will be removed for good. To take it off the website for now, use the switch instead.` }))) return;
  try { const res = await api(P.urls.delete.replace("__ID__", r.id)); items.splice(items.indexOf(r), 1); toast(res.message); render(); }
  catch (e) { toast(e.message, "error"); }
}

function edit(r) {
  const isNew = !r;
  const v = r ? { ...r } : { name: "", source: "google", rating: 5, review_date: MONTHS[new Date().getMonth()] + " " + new Date().getFullYear(), body: "", is_visible: true };
  const [mon, yr] = v.review_date.split(" ");
  const errs = {};
  const field = (key, label, control, help) => {
    const w = h("div.field", { dataset: { k: key } }, h("label.label", { for: "rv-" + key }, label), control, help ? h("div.help", null, help) : null);
    errs[key] = w; return w;
  };
  const name = h("input.input", { id: "rv-name", value: v.name, maxlength: 80, autofocus: true });
  const source = h("select.select", { id: "rv-source" });
  for (const [k, s] of Object.entries(P.sources)) source.append(h("option", { value: k, selected: v.source === k }, s.label));
  const rating = h("input.input", { id: "rv-rating", type: "number", step: 0.1, min: 1, value: v.rating });
  const ratingHelp = h("span");
  const setMax = () => { const m = P.sources[source.value].max; rating.max = m; ratingHelp.textContent = `${P.sources[source.value].label} rates out of ${m}.`; };
  source.addEventListener("change", () => { const m = P.sources[source.value].max; if (+rating.value > m) rating.value = m; setMax(); });
  setMax();
  const month = h("select.select", { id: "rv-review_date", "aria-label": "Month" }, MONTHS.map(m => h("option", { value: m, selected: m === mon }, m)));
  const thisYear = new Date().getFullYear();
  const year = h("select.select", { "aria-label": "Year" }, Array.from({ length: 10 }, (_, i) => thisYear - i).map(y => h("option", { value: y, selected: String(y) === yr }, y)));
  const body = h("textarea.textarea", { id: "rv-body", rows: 6, maxlength: 1500, value: v.body });
  const count = h("span.counter", null, v.body.length + " / 1500");
  body.addEventListener("input", () => { count.textContent = body.value.length + " / 1500"; });
  const vis = h("input", { type: "checkbox", checked: v.is_visible });
  const top = h("input", { type: "checkbox", checked: true });
  const saveBtn = h("button.btn.btn--primary", { type: "button" }, icon("save"), isNew ? "Add review" : "Save");

  const dlg = modal({
    title: isNew ? "Add a review" : "Edit review", size: "md",
    body: h("div", null,
      isNew ? h("div.alert.alert--info.mb", null, icon("info"), h("p", null, "Copy the guest's words exactly from the review site. Please only add real reviews.")) : null,
      h("div.grid.grid--2", null, field("name", "Guest name", name), field("source", "Review site", source)),
      h("div.grid.grid--2.mt-2", null,
        field("rating", "Rating", rating, ratingHelp),
        field("review_date", "Month of review", h("div.row", null, month, year))),
      h("div.mt-2", null, field("body", h("span.row.grow", null, "Review text", count), body)),
      h("div.row.mt-2", null,
        h("label.check", null, h("span.switch", null, vis, h("span")), "Show on the website"),
        isNew ? h("label.check", null, top, "Put it at the top of the list") : null)),
    foot: [h("button.btn", { type: "button", onclick: () => dlg.close() }, "Cancel"), saveBtn],
  });

  saveBtn.addEventListener("click", async () => {
    Object.values(errs).forEach(w => { w.classList.remove("is-invalid"); w.querySelector(".error-text")?.remove(); });
    const payload = { name: name.value.trim(), source: source.value, rating: Number(rating.value), review_date: month.value + " " + year.value,
                      body: body.value.trim(), is_visible: vis.checked, to_top: isNew && top.checked };
    busy(saveBtn, true);
    try {
      if (isNew) {
        const res = await api(P.urls.store, { data: payload });
        payload.to_top ? items.unshift(res.item) : items.push(res.item);
        toast(res.message);
      } else { const res = await save(r, payload); toast(res.message); }
      dlg.close(); render();
    } catch (e) {
      if (e.status === 422 && e.body?.errors) {
        for (const [k, m] of Object.entries(e.body.errors)) {
          const w = errs[k]; if (!w) continue;
          w.classList.add("is-invalid"); w.append(h("div.error-text", null, icon("alert", "i i--sm"), m[0]));
        }
      }
      toast(e.message, "error");
    } finally { busy(saveBtn, false); }
  });
}

/* drag to reorder (only when the list isn't filtered, so the order is unambiguous) */
function dragify(el, grip, r) {
  grip.addEventListener("pointerdown", e => {
    if (filtering()) { toast("Clear the search and filter first, then drag to re-order.", "info"); return; }
    e.preventDefault();
    const rows = [...listEl.children];
    el.classList.add("is-dragging");
    let over = null, after = false;
    const onMove = ev => {
      rows.forEach(x => x.classList.remove("is-drop-before", "is-drop-after"));
      over = rows.find(x => { const b = x.getBoundingClientRect(); return ev.clientY >= b.top && ev.clientY <= b.bottom; });
      if (!over || over === el) { over = null; return; }
      const b = over.getBoundingClientRect(); after = ev.clientY > b.top + b.height / 2;
      over.classList.add(after ? "is-drop-after" : "is-drop-before");
      // auto-scroll near the edges
      if (ev.clientY < 90) window.scrollBy(0, -12); else if (ev.clientY > innerHeight - 60) window.scrollBy(0, 12);
    };
    const onUp = async () => {
      document.removeEventListener("pointermove", onMove);
      document.removeEventListener("pointerup", onUp);
      rows.forEach(x => x.classList.remove("is-drop-before", "is-drop-after", "is-dragging"));
      if (!over) return;
      const target = items.find(x => x.id === over.dataset.id);
      const before = items.slice();
      items.splice(items.indexOf(r), 1);
      items.splice(items.indexOf(target) + (after ? 1 : 0), 0, r);
      render();
      try { const res = await api(P.urls.order, { data: { ids: items.map(x => x.id) } }); toast(res.message); }
      catch (err) { items = before; render(); toast(err.message, "error"); }
    };
    document.addEventListener("pointermove", onMove);
    document.addEventListener("pointerup", onUp);
  });
}
