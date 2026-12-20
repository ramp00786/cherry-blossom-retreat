# Security implementation

How the admin panel and site follow the checklist in
`ramp00786/security-points-for-website` (C-DAC / VAPT style).

## Authentication

| Point | Implementation |
|---|---|
| Password sent encrypted | `public/admin/js/secure.js` encrypts `password\|nonce` with RSA-OAEP-SHA256 (WebCrypto). The visible input has no `name`, so plain text is never posted. Key: `app/Security/RsaKeys.php` (2048-bit, `storage/app/private/keys`). Nonces are single-use, 10-minute TTL (`SecurePassword`) – a captured request can't be replayed. |
| CAPTCHA | Self-hosted GD image (`app/Security/Captcha.php`), single-use, 5-minute expiry, hash bound to `APP_KEY`. |
| Generic error | “Invalid username or password.” for unknown user and wrong password; a real bcrypt check runs for unknown users too (same timing). |
| Lockout | 5 wrong passwords → locked 15 minutes, message shows the remaining minutes. Plus IP rate limit 10 sign-in posts/minute. |
| Password policy | 10–64 chars, all character classes, not username/name, no common or site words, not one of the last 5 (`PasswordPolicy`). |
| First login | Seeded admin has `must_change_password`; every admin page redirects to the change form until done. |
| Forgot password | No e-mail: 8 one-time recovery codes (bcrypt-hashed), shown once. Reset needs username + code + CAPTCHA, then a 10-minute reset window. |
| No registration | No register route; one admin created by the seeder. |
| Autocomplete | `autocomplete="off"` on forms, `new-password` on password boxes, `maxlength` set. |

## Session

| Point | Implementation |
|---|---|
| Idle timeout | 15 minutes (`SESSION_LIFETIME`), countdown + “Still there?” warning in the admin; expiry redirects to sign-in. |
| Single session | `admins.session_id`; a new sign-in deletes other sessions of the admin, and an old session is signed out on its next request. |
| Fixation | Session id regenerated at sign-in and password change; all sessions removed on password reset. |
| Cookies | `cbr_sid`: HttpOnly, SameSite=Strict, Secure in production, encrypted payload, database driver. The public site sets **no** cookies. |
| No cache | `Cache-Control: no-store` etc. on every admin response (`NoCache`), so Back after sign-out shows nothing. |
| CSRF | Token on every POST (forms and `X-CSRF-TOKEN` header for fetch); 419 → friendly “session expired”. |

## Input and output

| Point | Implementation |
|---|---|
| Server-side whitelist | `app/Cms/Schema.php` validates every section save against `config/cms.php`: unknown keys dropped, types/lengths/patterns/options/min-max enforced, `<` `>` rejected, control characters stripped. |
| Links | Only `#anchor`, `https://host`, `tel:`, `mailto:` (no `javascript:`/`data:`). External links get `target=_blank rel="noopener noreferrer"`. |
| XSS | Blade escapes all output; `*italic*` / `**bold**` are rendered after escaping (`Inline`). JSON for scripts uses `JSON_HEX_*` in `type="application/json"` blocks. |
| SQL injection | Eloquent / bound parameters only. |
| Reviews / media alt | Laravel validation with regex whitelists and length limits. |

## File upload

Extension whitelist (jpg/jpeg/png/webp), exactly one dot in the name, `finfo`
MIME + `getimagesize` must agree, size ≤ 8 MB, 200–9000 px. Every image is
**re-encoded with GD** (metadata and any payload dropped), resized to ≤ 2000 px,
saved under a random UUID name in `public/uploads/YYYY/MM/`.
`public/uploads/.htaccess` disables script handlers and denies non-image files.
Photos in use can't be deleted; deletes only touch files inside `uploads/`.

## HTTP hardening

| Point | Implementation |
|---|---|
| Headers | `SecurityHeaders`: CSP without `unsafe-inline` (separate site/admin policies), `X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP, CORP, HSTS on HTTPS; `X-Powered-By` removed (also in `.htaccess`). |
| Host header | `HostGuard`: only `TRUSTED_HOSTS` / `APP_URL` host, otherwise 400. In production URLs are generated from `APP_URL`, never from the request (with `APP_ENV=local` they follow the address in use). No redirects to the Referer. |
| Methods | Only GET and POST (`AllowedMethods` + `.htaccess`); OPTIONS/PUT/DELETE/TRACE/HEAD → 405. |
| Errors | `APP_DEBUG=false` in production; custom pages for 400–503 (`resources/views/errors`) and `public/errors/generic.html` for Apache-level errors. No stack traces or versions shown. |
| Sensitive files | `.htaccess` denies dotfiles, backups, `.env`, `.sql`, `.log`, `.md`, `.json`, archives; directory listing off; only `index.php` may run; the app lives outside `public_html`. |
| BREACH | gzip disabled for `/dx4ze9` (`no-gzip` in `.htaccess`). |
| Libraries / fonts | All self-hosted (`public/vendor`, `public/fonts`); only Google Analytics is external. |
| Admin path | Custom path `/dx4ze9`, `noindex`, not linked from the site. |
| Information | No e-mail addresses in plain HTML (contact e-mail is assembled by JS); no developer comments or test files in the package. |

## Audit log

`audit_logs` records sign-ins, failures, lockouts, recovery, password changes,
every content save/restore (old and new value), uploads, deletes and review
changes, with user, IP, browser and time. The model throws on update/delete and
the viewer (`/dx4ze9/audit`) is read-only. Secrets are scrubbed before
logging.

## Testing notes

`CAPTCHA_TEST_BYPASS=true` skips the CAPTCHA **only** when `APP_ENV=local`; it
is not in the production `.env`.
