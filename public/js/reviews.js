/*
 * Guest reviews wall. The reviews come from the admin panel
 * (Content → Guest Reviews) and are printed into the page as JSON.
 * Each review: { n: name, s: source, r: rating, d: "Mon YYYY", t: "text" }
 */
(function () {
  const dataEl = document.getElementById("reviews-data");
  const wall = document.getElementById("reviewWall");
  if (!dataEl || !wall) return;

  let REVIEWS = [];
  try { REVIEWS = JSON.parse(dataEl.textContent) || []; } catch (e) { REVIEWS = []; }

  const SRC = {
    google: { label: "Google", logo: "G", max: 5 },
    mmt: { label: "MakeMyTrip", logo: "my", max: 5 },
    agoda: { label: "Agoda", logo: "a", max: 10 }
  };

  const esc = s => String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const initials = n => n.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join("").toUpperCase();
  const stars = (r, max) => {
    const five = Math.round((r / max) * 5);
    return "★★★★★".slice(0, five) + "☆☆☆☆☆".slice(0, 5 - five);
  };

  const card = rv => {
    const src = SRC[rv.s] || SRC.google;
    const r = Number(rv.r) || 0;
    const score = rv.s === "agoda" ? `${r.toFixed(1)}/10` : `${r}/5`;
    return `<article class="rv rv--${esc(rv.s)}">
      <header class="rv__head">
        <span class="rv__avatar" aria-hidden="true">${esc(initials(rv.n))}</span>
        <span class="rv__who"><strong>${esc(rv.n)}</strong><small>${esc(rv.d)}</small></span>
        <span class="rv__src rv__src--${esc(rv.s)}" title="${src.label}">${src.logo}</span>
      </header>
      <p class="rv__stars" aria-label="Rated ${score} on ${src.label}">${stars(r, src.max)} <b>${score}</b></p>
      <p class="rv__text">${esc(rv.t)}</p>
      <p class="rv__via">via ${src.label}</p>
    </article>`;
  };

  if (!REVIEWS.length) { wall.hidden = true; return; }

  // Split into columns (2 on wide screens via CSS, the 2nd column hidden on mobile so all go into col 1 there)
  const twoCols = window.matchMedia("(min-width: 1100px)").matches;
  const cols = twoCols ? [[], []] : [[]];
  REVIEWS.forEach((rv, i) => cols[i % cols.length].push(rv));

  wall.innerHTML = cols.map((list, i) => {
    const html = list.map(card).join("");
    // content duplicated once → animate translateY(0 → -50%) for a seamless bottom-to-top loop
    return `<div class="rv-col rv-col--${i + 1}" data-dur="${list.length * (twoCols ? 7 : 5.5)}"><div class="rv-col__track">${html}<div aria-hidden="true" class="rv-col__dup">${html}</div></div></div>`;
  }).join("");
  // animation speed set through the CSSOM (inline style attributes are blocked by the CSP)
  wall.querySelectorAll(".rv-col[data-dur]").forEach(col => col.style.setProperty("--dur", col.dataset.dur + "s"));
  wall.classList.add("is-ready");

  // Pause on hover / touch-hold, resume on leave
  wall.addEventListener("touchstart", () => wall.classList.add("is-paused"), { passive: true });
  wall.addEventListener("touchend", () => wall.classList.remove("is-paused"));
})();
