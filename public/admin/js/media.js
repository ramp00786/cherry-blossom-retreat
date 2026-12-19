/* ---------- media: upload, library page and photo picker ---------- */
import { api, h, icon, toast, modal, confirmBox, busy, fmtBytes, pageData, debounce, boot } from "./core.js";

let cache = null;
let urls = null;
export function setUrls(u) { urls = u; }

export async function loadMedia(force = false) {
  if (cache && !force) return cache;
  const res = await api(urls.list || urls.media, { method: "GET" });
  cache = res.items;
  return cache;
}
export function findMedia(path) { return cache?.find(m => m.path === path) || null; }

const ALLOWED = /\.(jpe?g|png|webp)$/i;

/** Uploads one file with progress; resolves to the new media item. */
export function uploadFile(file, uploadUrl, onProgress) {
  return new Promise((resolve, reject) => {
    if (!ALLOWED.test(file.name) || (file.name.match(/\./g) || []).length !== 1) {
      return reject(new Error("Only JPG, PNG or WebP photos with a simple name (like room.jpg)."));
    }
    const maxKb = pageData().maxKb || 8192;
    if (file.size > maxKb * 1024) return reject(new Error(`“${file.name}” is bigger than ${Math.round(maxKb / 1024)} MB.`));
    const fd = new FormData();
    fd.append("file", file);
    const xhr = new XMLHttpRequest();
    xhr.open("POST", uploadUrl);
    xhr.setRequestHeader("X-CSRF-TOKEN", boot.csrf);
    xhr.setRequestHeader("Accept", "application/json");
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");
    xhr.upload.onprogress = e => e.lengthComputable && onProgress?.(e.loaded / e.total);
    xhr.onload = () => {
      let j = {}; try { j = JSON.parse(xhr.responseText); } catch (e) {}
      if (xhr.status === 401 || xhr.status === 419) { location.href = boot.urls.login + "?expired=1"; return; }
      if (xhr.status >= 200 && xhr.status < 300) { cache?.unshift(j.item); resolve(j.item); }
      else reject(new Error(j.message || (xhr.status === 413 ? "This file is too big for the server." : "Upload failed (" + xhr.status + ").")));
    };
    xhr.onerror = () => reject(new Error("No connection. Please try again."));
    xhr.send(fd);
  });
}

function uploadRow(file, list) {
  const bar = h("span");
  const status = h("span.small.faint", null, "Uploading…");
  const row = h("div.upload-row", null, icon("image"), h("span.grow", null, h("strong.small", null, file.name), " ", status), h("div.progress", null, bar));
  list.prepend(row);
  return {
    progress: p => bar.style.setProperty("width", Math.round(p * 100) + "%"),
    done: () => { status.textContent = "Done"; bar.style.setProperty("width", "100%"); setTimeout(() => row.remove(), 1500); },
    fail: msg => { row.classList.add("alert--danger"); status.textContent = msg; status.classList.remove("faint"); setTimeout(() => row.remove(), 9000); },
  };
}

function wireDrop(zone, input, onFiles) {
  input.addEventListener("change", () => { onFiles([...input.files]); input.value = ""; });
  ["dragenter", "dragover"].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add("is-over"); }));
  ["dragleave", "drop"].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove("is-over"); }));
  zone.addEventListener("drop", e => onFiles([...e.dataTransfer.files]));
}

function card(m, { selected, onClick }) {
  return h("button.mcard" + (selected ? ".is-selected" : ""), { type: "button", onclick: onClick, title: m.alt || m.name },
    h("img.mcard__img", { src: m.thumb, alt: "", loading: "lazy" }),
    m.used.length ? h("span.badge.badge--ok.mcard__badge", null, "In use") : null,
    h("span.mcard__check", null, icon("check", "i i--sm")),
    h("div.mcard__body", null, h("div.mcard__name", null, m.alt || m.name || "Photo"), h("div.mcard__meta", null, `${m.width}×${m.height} · ${fmtBytes(m.size)}`)));
}

function matches(m, q, filter) {
  if (filter === "used" && !m.used.length) return false;
  if (filter === "unused" && m.used.length) return false;
  if (!q) return true;
  return ((m.alt || "") + " " + (m.name || "") + " " + m.path).toLowerCase().includes(q);
}

/* ---------- library page ---------- */
export async function initLibrary() {
  const data = pageData();
  urls = data.urls;
  const grid = document.getElementById("mediaGrid");
  const search = document.getElementById("mediaSearch");
  const filter = document.getElementById("mediaFilter");
  const count = document.getElementById("mediaCount");
  const uploads = document.getElementById("uploads");

  grid.replaceChildren(...Array.from({ length: 8 }, () => h("div.skeleton", { class: "mcard__img" })));
  let items = await loadMedia();

  function render() {
    const q = search.value.trim().toLowerCase();
    const shown = items.filter(m => matches(m, q, filter.value));
    count.textContent = `${shown.length} of ${items.length} photos`;
    grid.replaceChildren(...shown.map(m => card(m, { onClick: () => details(m) })));
    if (!shown.length) grid.replaceChildren(h("div.empty", null, icon("image"), h("p", null, items.length ? "No photos match." : "No photos yet. Upload your first one above.")));
  }
  search.addEventListener("input", debounce(render, 150));
  filter.addEventListener("change", render);

  wireDrop(document.getElementById("dropzone"), document.getElementById("fileInput"), async files => {
    for (const f of files) {
      const row = uploadRow(f, uploads);
      try { await uploadFile(f, urls.upload, row.progress); row.done(); items = cache; render(); }
      catch (e) { row.fail(e.message); toast(e.message, "error"); }
    }
  });

  function details(m) {
    const alt = h("textarea.textarea", { rows: 2, maxlength: 200, value: m.alt || "" });
    const save = h("button.btn.btn--primary", { type: "button" }, icon("save"), "Save description");
    const del = h("button.btn.btn--danger", { type: "button", disabled: m.used.length > 0, title: m.used.length ? "This photo is in use" : "" }, icon("trash"), "Delete");
    const dlg = modal({
      title: "Photo details", size: "md",
      body: h("div.grid.grid--2", null,
        h("img", { src: m.url, alt: m.alt || "", class: "imgfield__thumb", dataset: {} }),
        h("div", null,
          h("dl.kv", null,
            h("dt", null, "Size"), h("dd", null, `${m.width} × ${m.height} px · ${fmtBytes(m.size)}`),
            h("dt", null, "Added"), h("dd", null, m.date || "—"),
            h("dt", null, "File"), h("dd.mono", null, m.path),
            h("dt", null, "Used in"), h("dd", null, m.used.length ? m.used.join(", ") : "Not used anywhere")),
          h("div.field.mt-2", null, h("label.label", null, "Description (alt text)"), alt,
            h("div.help", null, "Describe the photo for Google and for people who can't see it, e.g. “Garden view room with king bed”.")))),
      foot: [h("span.grow", null, del), h("a.btn", { href: m.url, target: "_blank", rel: "noopener noreferrer" }, icon("external"), "Open"), save],
    });
    dlg.panel.querySelector("img").className = "mcard__img";
    save.addEventListener("click", async () => {
      busy(save, true);
      try { const r = await api(urls.update.replace("__ID__", m.id), { data: { alt: alt.value } }); Object.assign(m, r.item); toast(r.message); dlg.close(); render(); }
      catch (e) { toast(e.message, "error"); } finally { busy(save, false); }
    });
    del.addEventListener("click", async () => {
      if (!(await confirmBox({ title: "Delete this photo?", text: "It will be removed from the library. This can't be undone." }))) return;
      try { const r = await api(urls.delete.replace("__ID__", m.id)); items.splice(items.indexOf(m), 1); toast(r.message); dlg.close(); render(); }
      catch (e) { toast(e.message, "error"); }
    });
  }
  render();
}

/* ---------- picker used by image fields ---------- */
export async function pickImage(current, pickUrls) {
  urls = { list: pickUrls.media, upload: pickUrls.upload };
  return new Promise(async resolve => {
    let chosen = current || null;
    const grid = h("div.media-grid");
    const search = h("input.input", { type: "search", placeholder: "Search photos", maxlength: 60 });
    const input = h("input.sr-only", { type: "file", multiple: true, accept: ".jpg,.jpeg,.png,.webp" });
    const zone = h("label.dropzone", null, icon("upload"), h("strong", null, "Upload new photos"), h("span.small", null, "Drop here or click · JPG, PNG, WebP"), input);
    const uploads = h("div.stack-sm.mt-1");
    const useBtn = h("button.btn.btn--pink", { type: "button", disabled: !chosen }, icon("check"), "Use this photo");
    let result = undefined;
    const dlg = modal({
      title: "Choose a photo", size: "lg",
      body: h("div", null, zone, uploads, h("div.toolbar.mt-2", null, h("div.search", null, icon("search"), search)), grid),
      foot: [h("button.btn", { type: "button", onclick: () => dlg.close() }, "Cancel"), useBtn],
      onClose: () => resolve(result),
    });
    useBtn.addEventListener("click", () => { result = chosen; dlg.close(); });
    grid.replaceChildren(h("div.skeleton", { class: "mcard__img" }));
    let items = [];
    try { items = await loadMedia(); } catch (e) { toast(e.message, "error"); }
    function render() {
      const q = search.value.trim().toLowerCase();
      grid.replaceChildren(...items.filter(m => matches(m, q, "")).map(m => {
        const c = card(m, { selected: m.path === chosen, onClick: () => { chosen = m.path; useBtn.disabled = false; render(); } });
        c.addEventListener("dblclick", () => { chosen = m.path; result = chosen; dlg.close(); });
        return c;
      }));
    }
    search.addEventListener("input", debounce(render, 150));
    wireDrop(zone, input, async files => {
      for (const f of files) {
        const row = uploadRow(f, uploads);
        try { const item = await uploadFile(f, urls.upload, row.progress); row.done(); items = cache; chosen = item.path; useBtn.disabled = false; render(); }
        catch (e) { row.fail(e.message); }
      }
    });
    render();
  });
}
