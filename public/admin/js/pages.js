/* ---------- small pages: audit log details, recovery codes, guide ---------- */
import { api, h, icon, toast, modal, download } from "./core.js";

export function audit() {
  const open = async row => {
    try {
      const d = await api(row.dataset.log, { method: "GET" });
      const pretty = v => v == null ? "—" : JSON.stringify(v, null, 2);
      modal({
        title: d.action, size: "md",
        body: h("div", null,
          h("dl.kv", null,
            h("dt", null, "When"), h("dd", null, d.when),
            h("dt", null, "Result"), h("dd", null, h("span.badge" + (d.status === "success" ? ".badge--ok" : ".badge--danger"), null, d.status)),
            h("dt", null, "By"), h("dd", null, d.user || "—"),
            h("dt", null, "Area / item"), h("dd", null, d.module + (d.record ? " / " + d.record : "")),
            h("dt", null, "IP address"), h("dd.mono", null, d.ip || "—"),
            h("dt", null, "Browser"), h("dd.small", null, d.agent || "—")),
          (d.old || d.new) ? h("div.diff.mt-3", null,
            h("div", null, h("h4", null, "Before"), h("pre", null, pretty(d.old))),
            h("div", null, h("h4", null, "After"), h("pre", null, pretty(d.new)))) : null),
      });
    } catch (e) { toast(e.message, "error"); }
  };
  document.querySelectorAll("[data-log]").forEach(row => {
    row.addEventListener("click", () => open(row));
    row.addEventListener("keydown", e => { if (e.key === "Enter") open(row); });
  });
}

export function codes() {
  const list = [...document.querySelectorAll(".code-chip")].map(c => c.textContent.trim());
  const text = () => "Cherry Blossom Retreat – admin recovery codes\nUsername: " + document.querySelector("[data-download-codes]").dataset.user +
    "\nCreated: " + new Date().toLocaleString() + "\nEach code works once.\n\n" + list.join("\n") + "\n";
  document.querySelector("[data-copy-codes]").addEventListener("click", async () => {
    try { await navigator.clipboard.writeText(list.join("\n")); toast("Codes copied."); } catch (e) { toast("Copy didn't work here. Please download or write them down.", "error"); }
  });
  document.querySelector("[data-download-codes]").addEventListener("click", () => download("cbr-recovery-codes.txt", text()));
  document.querySelector("[data-print]").addEventListener("click", () => window.print());
  const check = document.getElementById("savedCheck"), done = document.getElementById("codesDone");
  check.addEventListener("change", () => done.setAttribute("aria-disabled", check.checked ? "false" : "true"));
  let leaving = false;
  done.addEventListener("click", () => { leaving = true; });
  window.addEventListener("beforeunload", e => { if (!check.checked && !leaving) { e.preventDefault(); e.returnValue = ""; } });
}

export function guide() {
  const links = [...document.querySelectorAll(".guide__toc a")];
  const heads = links.map(a => document.getElementById(a.hash.slice(1))).filter(Boolean);
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => { if (en.isIntersecting) links.forEach(a => a.classList.toggle("is-active", a.hash === "#" + en.target.id)); });
  }, { rootMargin: "-80px 0px -70% 0px" });
  heads.forEach(x => io.observe(x));
  // external links in the guide open safely in a new tab
  document.querySelectorAll("#guideBody a[href^='http']").forEach(a => { a.target = "_blank"; a.rel = "noopener noreferrer"; });
}
