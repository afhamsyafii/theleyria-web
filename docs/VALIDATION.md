# Public website validation — 6 November 2026

- `composer test`: 43 passed, 122 assertions. Includes the original 25 tests plus page rendering/metadata/navigation, known/unknown services, valid enquiry persistence and consent, invalid submissions, spam honeypot, rate limiting, no public enquiry endpoint and no unconfigured email sending.
- `npm run build`: passed. `php artisan view:cache` and `git diff --check`: passed.
- Chromium: all eight public routes at 320, 375, 768, 1024, 1440 and 1920px (48 combinations) returned 200, had a single H1 and no horizontal overflow. No page JavaScript exceptions observed. Screenshots reviewed for About desktop and Contact mobile; interior hero and mobile button contrast corrected.
- Browser interactions: mobile dialog opening and navigation; portfolio filtering, lightbox, keyboard next, zoom, Escape; FAQ search, empty state and accordion passed. DOM assertions wait for Alpine updates.
- Real browser contact submission passed using actual CSRF token; success appeared and no email was sent. The single synthetic local record was removed afterward. Automated tests use isolated in-memory SQLite.
- Homepage template is byte-for-byte unchanged in Git; original assets and custom rules are retained. Shared navigation destinations and mobile menu contrast/fallback corrected; optional CDN animation initialization guarded. A pixel baseline comparison of the original homepage was not performed.

Not validated: live email delivery, CMS/admin permissions, real story/collection publishing, production deployment, booking availability conflicts, comprehensive WCAG audit or Core Web Vitals. These capabilities are unfinished. Swipe support is implemented but has not been checked on a physical touch device. External font/image availability remains a deployment dependency inherited from the existing design.

# Phase 3A validation — 6 November 2026

Base verified: origin/main at cd2a5d3 contains merged PR #1 and the prior public-pages commits. Phase 3A is isolated on feature/admin-phase-3a. The homepage template, existing images and shared public header/footer are unchanged relative to that base. Administration CSS is scoped under `.studio-admin`.

- Full suite: **61 tests passed, 263 assertions**. Covers existing public/auth flows plus role boundaries, mass-assignment protection, staff login/logout audit and redirect, retained login rate limiting, enquiry filtering/private headers, notes/assignment/follow-up, output escaping, formula-safe filtered export, manual confirmation/release consistency, duplicate dates/enquiry links, mismatched dates, annual capacity and permissions, console role grants/revocation and password/profile audit without secret values.
- Two independent-process SQLite races passed: competing bookings on the same date and different dates contending for the last annual slot. Each produced exactly one saved confirmation and one validation conflict, with only one confirmed enquiry. Databases are temporary; no production records are used. Tests exposed and verified the fix for SQLite's ignored FOR UPDATE/write-upgrade issue.
- Production asset build, Blade view cache and diff whitespace check passed.
- Chromium admin QA passed **25 route/viewport combinations** across 320, 375, 768, 1024 and 1440px. No page overflow or JavaScript exceptions observed. Reviewed dashboard desktop and calendar mobile screenshots.
- Browser mutation checks used a separate SQLite database and synthetic accounts: guest redirect, staff login, enquiry search/detail, internal note/follow-up/status, tentative reservation, manual confirmation, duplicate-date error and CSV download passed. No customer communications were sent. QA fixtures are not in the application database.
- Public Chromium regression passed **48 page/viewport combinations** at 320, 375, 768, 1024, 1440 and 1920px, including the prior portfolio/lightbox/FAQ/mobile navigation interactions. No JavaScript exceptions or horizontal overflow observed.

Limitations: MySQL/PostgreSQL concurrency, live password-reset email delivery, full WCAG audit, MFA and production deployment were not tested. Portfolio/story/CMS/notification modules remain intentionally deferred to Phases 3B–D; their dashboard counters show a pending-module state rather than fabricated metrics. No default production administrator, live email, payment or automatic booking was created. Homepage source/assets are unchanged; a pixel-baseline comparison was not performed.

# Phase 3B.1 validation — 6 November 2026 (MYT)

Base verified: main at d44007b includes merged Phase 3A PR #2. This milestone is on feature/admin-phase-3b. No portfolio/story CMS was begun; public templates, homepage, images and shared public header/footer are byte-for-byte unchanged relative to main.

- `composer test`: **77 passed / 418 assertions**. Includes all Phase 3A business/auth/booking-concurrency regressions and 16 media tests. Media coverage includes guest/ordinary/Editor permission boundaries; metadata escaping and path-field injection resistance; private master byte/checksum preservation; JPEG orientation correction and EXIF removal; PNG transparency; no upscaling; portrait long-edge bounds and responsive srcset deduplication; WebP output dimensions; malformed/SVG/oversized/excess-count/excess-pixel rejection; all-or-nothing batch cleanup; metadata filtering/pagination; ordered safe selection; media reuse/reference uniqueness; atomic reference-protected deletion; deletion tombstones and erasure retry; no master endpoint or post-logout preview access.
- `npm run build`, `php artisan view:cache`, Pint on changed PHP, and `git diff --check`: passed. The matched Debian GD extension was installed with package verification intact; runtime JPEG/PNG/WebP and EXIF support verified. No new Composer/npm application dependencies were required.
- Chromium media QA: **15 page/viewport combinations** for grid/list/detail at 320, 375, 768, 1024 and 1440px. No horizontal page overflow or JavaScript exceptions observed. Desktop library and mobile metadata screenshots reviewed. The upload used a synthetic JPEG and actual file chooser plus DataTransfer drop; CSRF-protected XHR upload/processing, metadata/approval saving, safe WebP preview, master rejection, reusable picker selection, unsaved-change warning, Admin batch deletion and post-deletion preview rejection passed. Editors had no deletion control.
- Public browser regression: **48 page/viewport combinations** plus gallery/lightbox/FAQ/mobile menu interactions passed at 320, 375, 768, 1024, 1440 and 1920px. The old port-8000 development server was no longer running; the browser runner now supports PUBLIC_TEST_URL and the successful run used the isolated active QA server.
- Phase 3A browser regression: **25 page/viewport combinations** and login/enquiry notes/follow-up/tentative booking/manual confirmation/duplicate rejection/CSV workflow passed on isolated synthetic records. No customer emails were sent.

QA used a separate database, synthetic staff/customer records and private media volume, not the application photography/customer database. No test files were published. Initial tests caught a chained Blade directive compilation issue and a reusable-picker source-ID bug; both were corrected and rerun successfully. A browser unsaved-navigation test also needed to handle its native dialog concurrently rather than waiting for navigation first.

Limits/unresolved scope: GD/WebP output is implemented; AVIF output, RAW/HEIC/GIF/animated-image ingestion, >24MP processing, queued ingestion and automatic orphan-file reconciliation are not. Upload disk/DB crash boundaries require the documented operator reconciliation procedure. File erasure failures remain private and can be retried with media:purge; deletion tombstones persist for audit and need a production retention policy. Original masters have no download endpoint, including for staff. Public derivative serving, collection/story references to real owner tables, categories, gallery ordering, CMS publishing/scheduling/preview/SEO belong to the next milestones and were not claimed as tested. MySQL/PostgreSQL media-lock concurrency, physical mobile devices, real client photographs, comprehensive accessibility/security audits and production deployment were not tested.

Next recommended implementation: Phase 3B.2 Portfolio CMS using the validated media picker/reference service. Add collection/category and ordered-gallery schema, audited content CRUD, approved/published derivative access, individual collection routes and existing-design integration. Only then proceed to Phase 3B.3 structured wedding stories.

CI now provisions GD/EXIF and Node 24 and builds assets before the PHP matrix tests. These workflow prerequisites were reviewed and their commands executed locally; GitHub-hosted matrix results are not claimed here.

## Phase 3B.1 changed-file manifest

- `.github/workflows/tests.yml`
- `AGENTS.md`
- `README.md`
- `app/Console/Commands/PurgeMedia.php`
- `app/Http/Controllers/Admin/MediaController.php`
- `app/Models/MediaAsset.php`
- `app/Models/MediaReference.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/MediaLibrary.php`
- `app/Services/MediaProcessor.php`
- `config/filesystems.php`
- `database/migrations/2026_11_06_200000_create_media_library.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/js/app.js`
- `resources/js/media-library.js`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/media/index.blade.php`
- `resources/views/admin/media/show.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/admin/media-picker.blade.php`
- `routes/admin.php`
- `tests/Browser/media-foundation.cjs`
- `tests/Browser/public-pages.cjs`
- `tests/Feature/MediaLibraryTest.php`
