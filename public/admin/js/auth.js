import { initSecureForms, initCaptcha } from "./secure.js";

initSecureForms();
initCaptcha();
// captcha letters are always upper case
const cap = document.getElementById("captcha");
if (cap) cap.addEventListener("input", () => { cap.value = cap.value.toUpperCase().replace(/[^A-Z0-9]/g, ""); });
