# Development and deployment notes

This feature branch has not been deployed. Publish/merge/deployment remain owner-controlled.

In the managed environment activate `export PATH=/workspace/tooling/bin:$PATH`. The retained runtime is PHP 8.4 with Composer. Run `composer install --prefer-dist --no-interaction`, `npm ci`, `php artisan migrate`, `npm run build` and `composer test`. If GitHub archive API access is denied, the environment's `/workspace/tooling/cache-composer.py` helper and `COMPOSER_CACHE_DIR=/workspace/tooling/composer-cache` use the exact locked archives through codeload.

Start locally with `php artisan serve --no-reload` (required for this workspace-local PHP runtime). Run `npm run dev` for hot reload, or remove a stale ignored `public/hot` file after verifying no Vite server is running to use built assets. The previous snapshot retained a stale hot file; no source change is needed for it.

Before production: approve content and legal policy, configure database and backups, set APP_ENV=production/APP_DEBUG=false and a secure APP_KEY, HTTPS and correct APP_URL, deploy only public/ as document root, run additive migrations with backups, configure workers if needed, set retention and access policy for enquiry data. Implement and verify the CMS/notifications before relying on this as the complete business workflow. No SMTP credentials are hardcoded or live email sent.

Optional browser regression: with Playwright available outside the application and Chromium installed, start the app on port 8000 and run `PLAYWRIGHT_MODULE=/path/to/playwright CHROMIUM_PATH=/path/to/chromium node tests/Browser/public-pages.cjs`. This checks eight pages at 320, 375, 768, 1024, 1440 and 1920px, mobile navigation, portfolio filtering/lightbox and FAQ search. The browser tooling is not an application dependency.

## Phase 3A application update

Apply additive migrations using `php artisan migrate --force` after backup and release review. Existing users receive no role automatically. Provision the owner from a trusted console using `php artisan staff:grant owner@example.com --role=super-admin --create` (hidden password prompt) or grant an existing verified owner-controlled account without `--create`. The command has no hardcoded credentials and sends no email. No production account is provisioned during development.

Keep session cookies secure over HTTPS and configure the mail transport for password resets. This phase reuses Breeze's session regeneration, password hashing, CSRF and per-email/IP login limiter. It does not claim MFA or verified live password-reset delivery. Configure personal-data backup/retention procedures and restrict CSV access. Application audit records must also be protected through database permissions/backups.

Concurrency tests execute independent PHP processes against temporary SQLite files. For MySQL/PostgreSQL production, run equivalent concurrency acceptance checks against the selected engine before deployment; this environment validates SQLite only.

Optional admin browser regression: use a freshly migrated **isolated** QA database, synthetic Super Admin and enquiry reference #1 dated 2027-06-12. Start a separate server on port 8001, set `ADMIN_TEST_EMAIL`, `ADMIN_TEST_PASSWORD` and optionally `ADMIN_TEST_URL`, `PLAYWRIGHT_MODULE`, `CHROMIUM_PATH`, then run `node tests/Browser/admin-phase3a.cjs`. It mutates synthetic notes/statuses/bookings and downloads CSV. Never point it at real customer records. Credentials stay in the local process environment; scripts do not print them.
