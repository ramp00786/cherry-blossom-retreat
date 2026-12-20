import { boot, toast } from "./core.js";
import { initSecureForms } from "./secure.js?v=2";

/* ---------- shell: menu, theme, user menu ---------- */
const burger = document.getElementById("burger");
burger?.addEventListener("click", () => {
  const open = document.body.classList.toggle("nav-open");
  burger.setAttribute("aria-expanded", open);
});
document.addEventListener("click", e => {
  if (document.body.classList.contains("nav-open") && !e.target.closest("#sidebar, #burger")) document.body.classList.remove("nav-open");
});

const themeBtn = document.getElementById("themeToggle");
function setThemeIcon() {
  const dark = document.documentElement.dataset.theme === "dark";
  themeBtn?.replaceChildren(iconEl(dark ? "sun" : "moon"));
}
function iconEl(n) {
  const s = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  s.setAttribute("class", "i"); s.setAttribute("viewBox", "0 0 24 24"); s.innerHTML = boot.icons[n]; return s;
}
themeBtn?.addEventListener("click", () => {
  const next = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
  document.documentElement.dataset.theme = next;
  try { localStorage.setItem("cbr-theme", next); } catch (e) {}
  setThemeIcon();
});
setThemeIcon();

const userBtn = document.getElementById("userBtn"), userMenu = document.getElementById("userMenu");
userBtn?.addEventListener("click", e => {
  e.stopPropagation();
  userMenu.hidden = !userMenu.hidden;
  userBtn.setAttribute("aria-expanded", !userMenu.hidden);
});
document.addEventListener("click", e => { if (userMenu && !userMenu.hidden && !e.target.closest(".user-menu")) { userMenu.hidden = true; userBtn.setAttribute("aria-expanded", "false"); } });
document.addEventListener("keydown", e => { if (e.key === "Escape" && userMenu && !userMenu.hidden) { userMenu.hidden = true; userBtn.focus(); } });

if (boot.toast) toast(boot.toast);
initSecureForms();

/* ---------- per-page modules ---------- */
const page = document.getElementById("sectionForm") ? "editor"
  : document.getElementById("mediaGrid") ? "media"
  : document.getElementById("rvList") ? "reviews"
  : document.querySelector("[data-log]") ? "audit"
  : document.getElementById("codes") ? "codes"
  : document.getElementById("guideBody") ? "guide" : null;

if (page === "editor") import("./editor.js?v=" + boot.v).then(m => m.init());
if (page === "media") import("./media.js?v=" + boot.v).then(m => m.initLibrary());
if (page === "reviews") import("./reviews.js?v=" + boot.v).then(m => m.init());
if (page === "audit" || page === "codes" || page === "guide") import("./pages.js?v=" + boot.v).then(m => m[page]());
