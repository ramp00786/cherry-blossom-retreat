/* Applies the saved light/dark choice before the page paints (no inline script needed). */
(function () {
  try {
    var t = localStorage.getItem("cbr-theme");
    if (!t) t = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
    document.documentElement.setAttribute("data-theme", t);
  } catch (e) { document.documentElement.setAttribute("data-theme", "light"); }
})();
