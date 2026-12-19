/* Google Analytics (GA4). The Measurement ID is set in the admin panel. */
(function () {
  var id = document.currentScript && document.currentScript.getAttribute("data-ga-id");
  if (!id || !/^G-[A-Z0-9]{4,15}$/.test(id)) return;
  window.dataLayer = window.dataLayer || [];
  window.gtag = function () { window.dataLayer.push(arguments); };
  window.gtag("js", new Date());
  window.gtag("config", id);
})();
