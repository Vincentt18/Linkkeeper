# Linkkeeper

Linkkeeper is a PHP 8.2+ and MySQL bookmark manager. The `public` directory is the document root; application configuration, database schema, and implementation files remain outside it. The small `public/api` entry points forward requests to the API implementation.

## Setup

1. Create a MySQL 8 database by importing `schema.sql`.
2. Copy `.env.example` to `.env`, replace its example values, and set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, and `APP_URL`. The app loads `.env` when present; variables already set in the PHP process or hosting provider take precedence. For production, prefer the host's secret manager and do not commit `.env`.
3. Use a dedicated MySQL user with only the permissions the app needs, and set `APP_URL` to the canonical public URL (for example `https://links.example.com`). Do not deploy example values or commit real credentials; missing required configuration causes the app to fail closed.
4. Run `composer install --no-dev --optimize-autoloader` and configure PHP with PDO MySQL, cURL, JSON, mbstring, and OpenSSL extensions. Configure `mail()` or a host mail transport for password-reset delivery.
5. Point the web server document root to `public`. For local development, from the project directory run:

   ```powershell
   php -S 127.0.0.1:8000 -t public
   ```

## HTTPS and reverse proxies

Use `public` as the web server document root, serve the site over HTTPS, and redirect HTTP requests to HTTPS at the web server or trusted proxy. Configure PHP/web-server HTTPS detection so `$_SERVER['HTTPS']` is set for HTTPS requests. If TLS terminates at a trusted reverse proxy and PHP cannot see that setting, set the optional `APP_HTTPS=on` in the PHP process environment. The app deliberately does not trust `X-Forwarded-Proto` from request headers; only enable `APP_HTTPS` when the origin is reachable exclusively through the trusted TLS-terminating proxy. This enables Secure session cookies and HSTS.

Use your host's managed certificate renewal or configure and monitor automated ACME renewal. Restrict direct access to the origin where possible. HSTS currently includes subdomains, so ensure every subdomain supports HTTPS before enabling the policy; browsers cache it for one year.

The frontend uses locally built Tailwind, GSAP, ScrollTrigger, and Inter assets, and the application sends a Content Security Policy and other security headers. Motion respects the browser's reduced-motion preference. Remote favicon images are allowed because link metadata may point to a public site's icon; invalid or unreachable favicon URLs are discarded without blocking link saves or imports, and server-side page metadata fetches are SSRF-protected.

## Optional seed data

`schema.sql` creates the tables only. For optional sample data, replace the password-hash placeholders in `seed.sql` with hashes you generate locally, then import it. Generate each hash separately with `php -r '$a=defined("PASSWORD_ARGON2ID") ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT; echo password_hash(readline("Password: "), $a), PHP_EOL;'`. Do not use a shared demo password or import sample accounts into a public production instance.

## Existing installations

Before deploying this version to a database created from an older schema, apply `migrations/20261208_security_and_roundtrip.sql`, `migrations/20261209_favicons_and_link_checks.sql`, and `migrations/20261209_google_auth.sql` once, in order. Existing sessions will need to sign in again after the new `session_version` column is added. Password changes and resets then revoke other sessions, and deleted accounts fail the next session check.

Registration is rate-limited per IP and returns the same response for new and existing email addresses; new users sign in after registration. Login attempts are limited per IP, per IP/email pair, and by a looser per-email limit. Successful logins clear the pair and email counters but keep the IP counter. Password-reset requests are rate-limited per IP and normalized email and return the same success response whether or not an account exists. A reset token is random, stored as a SHA-256 hash, and expires after one hour.

The workspace search covers titles, URLs, descriptions, and tags. Link results are paginated (24 per page by default), while sidebar totals use aggregate counts. Select links for bulk favorite, delete, or availability-check actions; checks use SSRF-protected HTTP requests and update the warning badge. Auto-fetched public favicons are stored with links and shown on their cards; unavailable images fall back to the globe icon. Imports skip an existing link with the same exact URL and collection, and the dashboard prunes unreferenced tags when it loads or refreshes collections.

## Frontend assets

Install Node.js, run `npm ci`, then `npm run build` after changing files under `src/js`, `src/styles.css`, or Tailwind-scanned PHP templates. Tailwind, GSAP, ScrollTrigger, and the Inter font are bundled or copied into `public/assets`; the web pages do not load executable or styling assets from a CDN. Set `APP_URL` to the canonical application URL to generate the browser bookmarklet in Settings.

## Google sign-in

Configure the Google OAuth consent screen and create an OAuth client ID for a Web application. Add `APP_URL/google-callback.php` as an authorized redirect URI, then set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` in the PHP process environment or `.env` file. Google sign-in appears on the login and registration pages when both values are configured. New users are created from verified Google email addresses; a verified address matching an existing account is linked automatically. Each Google account is then identified by Google's stable subject ID.

## Tests

Create a separate MySQL test database from `schema.sql`, set `TEST_DB_NAME` (and optional `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_USER`, `TEST_DB_PASS`) and run `php tests/run.php`. The test runner writes only temporary rows inside a transaction and rolls them back.
