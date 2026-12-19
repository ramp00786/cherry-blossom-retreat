# CLAUDE.md

Guidance for Claude (and humans) working on this repository. The full history
of client requests and decisions is in [MEMORY.md](MEMORY.md); read it before
changing content.

## Project

Single-page marketing website for **Cherry Blossom Retreat**, a homestay in
Kollam, Kerala, with an admin panel (since Dec 2026). Laravel 12 + MySQL,
rendered by PHP on cPanel; no Node build step.

- Live: https://cherryblossomretreat.com (admin: `/dx4ze9`)
- Repo: https://github.com/ramp00786/cherry-blossom-retreat
- The old static copy on GitHub Pages is no longer updated.
- The user talks in Hinglish (Hindi in Latin script). Reply in Hinglish; keep
  code, comments and commit messages in English.

## Stack and files

| Path | What it is |
|---|---|
| `config/cms.php` | **Content schema**: every section, its fields, limits and groups. The admin forms and server validation are generated from it |
| `database/content/defaults.php` | Original site content (seeded into `section_contents`) |
| `app/Cms/` | `Schema` (whitelist validation), `Content` (cached content, revisions), `Inline` (`*italic*`/`**bold**`) |
| `app/Security/` | RSA login encryption, CAPTCHA, password policy, recovery codes, audit log |
| `app/Http/Middleware/` | Security headers/CSP, Host guard, GET/POST only, no-cache, admin auth (single session) |
| `resources/views/site/index.blade.php` | Public page markup (all values from the database) |
| `resources/views/admin/` | Admin panel views; JS/CSS in `public/admin/` (ES modules, no inline scripts: CSP) |
| `public/css/style.css` | Site styles. Mobile fixes live in `@media (max-width: 768px)` blocks near the end |
| `public/js/hero.js`, `main.js`, `reviews.js` | three.js hero, GSAP/Lenis animations, review wall (reads `#reviews-data` JSON) |
| `public/vendor/` | three.js r160, GSAP 3.12.5 + ScrollTrigger + ScrollToPlugin, Lenis 1.1.13. Vendored on purpose: no CDN dependency |
| `public/images/` | Built-in site photos (`images/README.md` lists sources/licences). Admin uploads go to `public/uploads/` |
| `docs/USER-GUIDE.md` | Owner's guide, also shown in the admin. Update it when admin features change |
| `docs/DEPLOY.md` | cPanel deployment (no SSH), password reset, local setup |

## Run and check

```bash
php artisan serve --host=127.0.0.1 --port=8765   # open http://127.0.0.1:8765 (not localhost)
```

Before shipping, check the public page at **1440×900** and **iPhone 13**:

- no console errors and no 4xx for local files
- `document.querySelectorAll('.img-missing').length === 0` (an image failed to load)
- `document.documentElement.scrollWidth - innerWidth === 0` (no horizontal overflow)
- screenshots of the sections you touched look right

For the admin, also try saving a section with bad input (`<`, too long,
`javascript:` links): the server must answer 422. CSP forbids inline
`<script>` and `style=""` attributes in markup on both site and admin.

## Rules from the client (do not break)

1. **Desktop design is approved. Do not change it** unless the client asks.
   Mobile-only fixes go inside `@media (max-width: 768px)`; JS behaviour that
   differs by screen uses `gsap.matchMedia()` with `(min-width: 769px)` /
   `(max-width: 768px)`.
2. **Phone numbers:** show both `+91 90373 73688` (primary/business, also
   WhatsApp) and `+91 96000 19704`. They are edited in Admin → Contact (defaults in `database/content/defaults.php`).
3. **Address:** `Souparnika, Kairali Nagar-135 A, Elavanthi, Killikollur PO,
   Apsara Junction, Kollam-691004`.
4. **Distances the client gave:** Kollam Railway Station 3.2 km; Ashtamudi Lake
   4.2 km (~10 min drive).
5. **Booking slogan:** "A Quiet Sanctuary in the Heart of Kerala".
6. **Signboard photos stay as they are** (gallery "Find Our Sign" and the two
   owner photos with dancers), even though their signs show other numbers.
7. Use only real facts and real reviews (from the listings or the client).
   Do not invent ratings, reviews, amenities or prices.
8. Images: use the property's own photos, the client's photos, or freely
   licensed ones (CC0 / CC BY / CC BY-SA from Wikimedia Commons). Never copy
   stock images (Shutterstock, Adobe Stock, Freepik, Pngtree...). Credit
   CC BY / CC BY-SA photos in the footer and in `images/README.md`.

## Deploying

See `docs/DEPLOY.md`: `php scripts/build-deploy.php` builds the cPanel ZIP and
a fresh SQL dump in `../_deploy/`. Never re-import the SQL on a live site (it
would wipe the owner's edits).

After changing a CSS or JS file in `public/`, bump its `?v=N` query in the
Blade view that loads it (admin assets use the file's modification time).

## Conventions

- Match the existing code style: two-space indent, section banner comments
  (`/* ---------- name ---------- */`), CSS variables from `:root`.
- New images: resize/compress with Pillow (≈1400–2000px wide, JPEG q≈72–84,
  progressive), add them to `images/README.md`.
- Commit messages: short imperative subject, body explaining what and why.
