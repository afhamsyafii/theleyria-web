# Public website validation — 6 November 2026

## Phase 3G — current hosting/release verification, 13 November 2026 (MYT)

**NO-GO for actual production.** Owner: Hostinger Premium, **not purchased**; proposed `theleyria.com` or another available domain. No availability/ownership, real server, DB version, durable private volume, supervised workers, backup service or monitoring evidence. No external account/purchase/provisioning, DNS, deployment, SMTP, live customer data or public content changed. All customer/media/account mutations below are generated isolated fixtures. See the actionable [GO_LIVE_CHECKLIST](GO_LIVE_CHECKLIST.md).

### Provenance and executed results

Fresh branch `feature/phase-3g-hosting-preflight` from merged main `36b9976cf582f8b97c7f29ecfdefea4ea6a654cb` / PR #16 (merged 13 November, 02:16:46 UTC). GitHub exposed no independent submitted review records; owner instructed continuation from approved merged main. [Draft PR #17](https://github.com/afhamsyafii/theleyria/pull/17); do not merge automatically. Provider sources/date/digests: `docs/evidence/phase3g-provider-sources.json`; selected factual matrix: HOSTING_COMPATIBILITY.md.

| Check | Result / scope |
| --- | --- |
| Baseline `composer test` | **373 passed / 3,485 assertions**, 91.43s |
| Final `composer test` | **385 passed / 3,514 assertions**, 95.60s; 12 new meaningful preflight tests/29 assertions; existing tests unchanged |
| PHP CI | **8.2, 8.3, 8.4 passed**, GitHub Actions run `43357769780` on commit `6936abb` (subsequent documentation-only push gets its own check status) |
| Production assets/dependencies | `npm run build`, locked `npm ci --ignore-scripts`, Composer install --no-dev/check-platform-reqs, package discovery passed in clean builds |
| Reproducibility / integrity | Two independent final builds of executable commit `3f59afced75093c225eec574d7befe31b1dc975a`: **SHA-256 `80da7fc8d3a2b55bec3e9c3b926e5f154a6661884c2dec134824eb148de2ebc3`** each; **6,591 inventoried files / 77 production packages**. Lockfiles unchanged; extracted per-file digests match; no-dev/env/SQLite/keys/media/hot/test payload checks pass. Existing-output and in-checkout-output builds refused without mutation. Later commits change excluded tests/docs/AGENTS only. |
| PHP / Blade / formatting | `php artisan view:cache`, source + compiled Blade syntax: **493 PHP files, zero failures**; repository-wide Pint --test, JS syntax, Python compile and `git diff --check` passed |
| Dependency audits | Composer locked: **zero advisories/abandoned**; npm: **zero vulnerabilities** at audit time, not a future vulnerability guarantee |
| Artifact migration / operations | Extracted no-dev release explicitly migrates a second fresh owned schema; status/schedule:list/schedule:run and an empty dedicated worker exit zero. Final artifact private setup issuance file0600/parent0700 succeeds without token output; public-root issuance refused. No production or automatically triggered migration. |
| Read-only preflight | Final artifact CLI metadata: **28 pass / 0 fail / 14 unknown**, exit2, no artifact file size/mtime/path changes and empty stderr. Private local FastCGI: FPM8.4.27 **26 pass / 0 fail / 16 unknown** (no DB opt-in, CLI timeout prerequisite unobserved). Paired CLI/private-FPM: **29 pass / 0 fail / 13 unknown**. Always NO_GO/launch_authorized=false. No public diagnostic route; no provider/send/cache/session write probes. |
| MySQL upgrade | **8.4.13 / 35 checks**; populated pre-security fixtures preserve five native logins, hashes/roles/ownership/audits/readiness/indexes/lock. Unsafe staff down/re-up remains documented, not used as rollback. |
| MySQL concurrency | **22 independent-process pairs** including five staff races/final Super Admin, bookings/capacity, CMS/media/outbox claims/scheduler duplicates and induced deadlock handling |
| MySQL restoration | **59 table digests / 103 FKs / five private files**, encrypted archive/wrong-key/tamper checks, synthetic APP_KEY recovery, exact decimal/MYT/history/rollback checks passed. Real off-host backup not verified. |
| Native HTTPS security | **145 passed (DB72 / file73)** using actual production CSRF/HSTS/Secure/HttpOnly/Lax; login/logout/roles/status/remember/session revocation/current password/private single-use setup/expiry/reissue/reset/no-referrer/audit checks. No reset screenshots/HAR/token output. |
| Homepage CMS contracts | **259 checks / 70 responsive observations**, Chromium+Firefox, seven widths320/375/390/768/1024/1440/1920; empty/one/two/full/withdrawn, publication/privacy/shared-media/noJS/keyboard/package snapshot, two axe scans with zero violations; no JS errors/failures |
| Crew/staff/admin navigation | **399 checks / 210 responsive observations**, Chromium+Firefox/seven widths/four roles, eight axe scans with zero violations; private preview/approval/publication/revocation/history, permission/JSON/menu/keyboard/account lifecycle contracts; no JS errors |
| False-fuse customer journey | **19 checks**, actual portfolio/stories/service/package → selected package/contact → native CSRF enquiry → trusted historical snapshot → private internal notification/assignment → due+deduplicated reminder → BookingManager confirmation → unapproved template unavailable / zero broker failures / no accepted sends / guest denied private enquiry. No new transport acceptance claim. |
| Contrast / visual | Five before → **zero contrast nodes** at375/768/1440. Six exact DOM/geometry +12 RGB region comparisons; Home main changes **3,069 / 3,322 / 3,322 text pixels**, **zero outside registered inline text rectangles**. About main/all headers pixel-identical. Homepage Blade/original assets and approved/E1/E2/navigation/CMS fixtures unchanged. |
| Performance | **30/30 completed initial lab loads**, five cold+warm samples/profile375/390/1440, zero request/console/overflow failures. Mobile cold LCP median **2.308 / 2.324s**, maxima2.320/2.416; maxCLS **0.02233**. Desktop median0.832s. Exact profiles/bytes/FCP/TTFB and caveats: PERFORMANCE_REPORT.md. Not field/physical/target-host evidence. |

The HTTP application ran from extracted artifacts under isolated Nginx1.26.3/FPM8.4.27; fixture preparation and existing browser-suite CLI children ran from the development checkout using its test dependencies and the same guarded disposable DB/media. Final artifact **CLI** migration/preflight/private setup/scheduler/worker were separately executed without dev dependencies. No claim that dev fixture factories are shipped in the release, that cron/Supervisor was installed, or that Hostinger was tested.

First observations are retained: initial development-tree screenshot comparison had 3,886 unexpected About375 text pixels and was **rejected**; both freshly built/extracted committed artifacts then passed all non-target pixels. First Firefox run failed stock-image decoding because its new private profile lacked the supplied proxy CA; imported the managed proxy + generated isolated CA and reran the **unchanged** suite to completion. No disabled TLS/image assertion or baseline update. Artifact rehearsal exposed a new checker absent-env warning bug; corrected suppression handling and added a standalone no-.env/no-write executable regression before final builds. Source/app permissions, historical migrations, PublicMediaAccess and prior assertions were not weakened.

### Reproduction and evidence

Use the runtime/Docker skill's local-daemon and proxy/CA instructions, then the existing STAGING_SETUP.md generated loopback/private-root procedure. Never transplant fixture env into a customer account. MySQL helpers generate random `theleyria_audit_*` schemas on fixed localhost33067; guard requires CLI/local-testing, explicit opt-ins, owned marker/private root and array mail. Tools below contain no production credentials.

```sh
composer test
npm run build
php artisan view:cache
vendor/bin/pint --test
composer audit --locked
npm audit
git diff --check
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-staff-security.php
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-readiness.php
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-backup-restore.php
python3 tools/build-release.py --ref REVIEWED_COMMIT --output /private/new-build-a
python3 tools/build-release.py --ref REVIEWED_COMMIT --output /private/new-build-b
```

For the guarded synthetic runtime only: seed `tests/Staging/seed-homepage-cms.php seed`; capture `hosting-preflight.cjs before` on a freshly built merged-main release with realistic full fixture copy, then `after` on the candidate at identical origin/profile/content and run `compare-hosting-contrast.py REPORT_DIR`. Output directories must be new; before captures refuse overwrite. Set `PHASE3G_REPORT_DIR` and existing generated Playwright/axe/URL vars. Use the existing `homepage-cms.cjs`, then `seed-homepage-cms.php full` and `hosting-journey.cjs` (19 false-fuse checks). Reset **only the owned fixture** with `seed-admin-crew.php reset/seed`, then `admin-crew.cjs`. Preserve Firefox CA trust and use a private concatenated CA bundle for Node HTTPS; never ignore certificate failures.

For lab repeat: synthetic full+realistic fixture, `HOMEPAGE_SAMPLES=5 HOMEPAGE_WIDTHS=375,390,1440 HOMEPAGE_DPR=3 HOMEPAGE_HEIGHT=844 HOMEPAGE_MOBILE_EMULATION=true`, `HOMEPAGE_REPORT_DIR` outside Git, then `homepage-performance.cjs`. Record initial-load scope, cold/warm context, throttling and exact content. For native security restart only the owned FPM with production middleware/HTTPS/secure cookies/array mail/**false fuse**, run `phase3f-security.cjs` for DB then file sessions with PHASE3F_REPORT_DIR; do not screenshot reset pages. Final artifact CLI preflight syntax/procedure: PRODUCTION_PREFLIGHT.md. No positive fuse override occurred in 3G.

Raw local logs/reports and labelled synthetic screenshots are in `/workspace/tooling/phase3g`; curated secret-free evidence/digests are in `docs/evidence/phase3g-*.json`. Private env/key/token/profile trees and owned schemas/containers are cleaned after capture; no secrets enter Git/reports. Release tarballs are local build artifacts, not production deployment/public downloads.

### Unperformed / blocking evidence

Actual hosting purchase/account/control panel/SSH, CLI/web identities/quotas/root aliases, actual DB equivalent/SQL mode/locking, persistent supervisor/restart/installed cron/leadership, real HTTPS/domain/canonical/proxy/CDN behaviour, off-host backup credentials/retention/restore/key escrow/RPO/RTO and monitoring alerts remain **unverified**. No SMTP/provider/inbox test, Google indexing/Search Console/DNS ownership, physical iPhone/Android/Safari or VoiceOver/NVDA UAT/complete WCAG certification/field CWV is claimed. Earlier mobile CLS0.21248 was not reproduced or causally fixed. Real photo rights/crew image/testimonials/packages/contact/business/legal/retention approval remains owner controlled. See the launch gate checklist and backup/deploy/email runbooks, not test counts, for release decisions.

### Changed-file manifest

Executable additions: `app/Support/ProductionPreflight.php`, `tools/production-preflight.php`, `tools/build-release.py`.

Minimal presentation correction: `resources/css/app.css` (scoped text colour/opacity only).

Regression/rehearsal additions: `tests/Unit/ProductionPreflightTest.php`, `tests/Browser/hosting-preflight.cjs`, `tests/Browser/compare-hosting-contrast.py`, `tests/Browser/hosting-journey.cjs`, `tests/Staging/hosting-journey.php`.

Documentation/evidence: `AGENTS.md`, `docs/HOSTING_COMPATIBILITY.md`, `docs/PRODUCTION_PREFLIGHT.md`, `docs/RELEASE_PACKAGE.md`, `docs/GO_LIVE_CHECKLIST.md`, `docs/DEPLOYMENT_RUNBOOK.md`, `docs/BACKUP_RESTORE_RUNBOOK.md`, `docs/PRODUCTION_READINESS.md`, `docs/STAGING_SETUP.md`, `docs/ACCESSIBILITY_AUDIT.md`, `docs/PERFORMANCE_REPORT.md`, `docs/VALIDATION.md`, `docs/evidence/phase3g-provider-sources.json`, `docs/evidence/phase3g-verification.json`.

Earlier validation sections below remain historical; their unresolved findings/counts must not be read as the current result or a production approval.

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

# Phase 3B.2 validation — 6 November 2026 (MYT)

Starting point verified: main 0f72e12 contains merged PR #3. Work is on feature/admin-phase-3b2-portfolio. The initial backend increment passed six tests/49 assertions before gallery UI/public integration; subsequent permission, concurrency and public checks expanded that coverage.

- Final `composer test`: **96 tests passed, 560 assertions**. Includes all prior auth, enquiries, booking-concurrency and media tests, plus portfolio/category CRUD, generated/reserved unique slugs, draft/publication/Editor permissions, approved media and mandatory publication fields, ordered captions/gallery persistence, atomic reference protection/release, stale versions, category active/usage controls, private preview/noindex, scheduled visibility, privacy opt-ins and MYT→UTC conversion, related/adjacent links, featured ordering/pagination, sitemap/SEO, escaped editorial content, malformed inputs and revocation. Existing unapproved attachments may be retained during unpublish/archive/draft repair so withdrawal never requires re-approving an image; republication remains blocked.
- A separate two-process SQLite test races two edits/publication attempts with the same version: exactly one saves and one is rejected as stale. It also rolls back the portfolio migration in its temporary database and verifies prior media records remain while portfolio references/tables are removed. MySQL/PostgreSQL engine concurrency was not run here.
- `npm run build`, Blade view compilation, Pint on changed PHP and `git diff --check`: passed. The latest source/build keeps the established fonts/palette/styles and extends scoped portfolio/admin rules.
- Chromium portfolio workflow: **30 page/viewport combinations** across 320, 375, 768, 1024, 1440 and 1920px, covering admin list/editor/categories and public listing/detail. No horizontal overflow or page JavaScript exceptions. Editor creates a draft using the existing approved-media picker; drag reorder, Up/Down controls and caption persistence, private preview, Admin category creation/deletion, SEO/publication, category filter, hidden location, lightbox arrows/zoom/Escape/synthetic swipe and unpublish/re-publish revocation all passed. Screenshot review used synthetic photographs; hero reveal was allowed to finish before capture.
- Public regression: **48 page/viewport combinations** and navigation/FAQ/real collection lightbox passed. The browser runner now uses CMS collections or checks the honest empty state instead of expecting the removed sample gallery.
- Phase 3A regression: **25 page/viewport combinations** and sign-in/enquiry note/follow-up/status/calendar confirmation/duplicate rejection/CSV passed.
- Media foundation regression: **15 page/viewport combinations**, chooser/drop upload, metadata, picker, unsaved guard and deletion passed with existing portfolio references present. The runner preserves its starting library count rather than expecting an empty library after deleting its own new fixture.

All browser mutation checks used an isolated database/private volume and synthetic Editor/Admin/customer/photo fixtures, not application/client data. No live email, payment, merge or deployment occurred. The homepage template, existing public image assets, enquiry controller and booking rules are unchanged relative to main. BusinessController changes only add portfolio dashboard counts.

Issues found and corrected: streamed Symfony image responses need HeaderBag setters for no-store headers; malformed title/category arrays must be validated before slug generation; stale image approval must not prevent a safe unpublish; shared published-media metadata requires Admin permission; validation failures rehydrate gallery previews from trusted media IDs; native touch emulation needed a valid synthetic event in the browser runner. Full checks above passed after the relevant corrections.

Remaining limits: live client content/permission records, production proxy/CDN honouring no-store, crawlers/social previews and production database engine behaviour require deployment-specific verification. Public images are intentionally uncached and already downloaded copies cannot be recalled. Old slug redirects are temporary/no-store to preserve withdrawal checks. There is no public master endpoint. No physical mobile-device or full WCAG/Core Web Vitals audit was performed. Wedding Stories CMS and general settings/notifications remain later milestones; no Phase 3B.3 publishing module was started. Full gallery editing is limited to 200 images per collection and current media ingestion limits remain unchanged.

## Phase 3B.2 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/BusinessController.php`
- `app/Http/Controllers/Admin/MediaController.php`
- `app/Http/Controllers/Admin/PortfolioCategoryController.php`
- `app/Http/Controllers/Admin/PortfolioController.php`
- `app/Http/Controllers/PublicPortfolioController.php`
- `app/Http/Requests/PortfolioRequest.php`
- `app/Models/MediaAsset.php`
- `app/Models/PortfolioCategory.php`
- `app/Models/PortfolioCollection.php`
- `app/Models/PortfolioImage.php`
- `app/Models/PortfolioSlug.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/PortfolioManager.php`
- `app/Services/PublicMediaAccess.php`
- `database/migrations/2026_11_06_300000_create_portfolio_cms.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/media-library.js`
- `resources/js/portfolio-editor.js`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/media/show.blade.php`
- `resources/views/admin/portfolio/categories.blade.php`
- `resources/views/admin/portfolio/form.blade.php`
- `resources/views/admin/portfolio/index.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/admin/media-picker.blade.php`
- `resources/views/components/admin/portfolio-category-form.blade.php`
- `resources/views/components/site/layout.blade.php`
- `resources/views/components/site/portfolio-card.blade.php`
- `resources/views/components/site/portfolio-lightbox.blade.php`
- `resources/views/frontend/pages/portfolio.blade.php`
- `resources/views/frontend/portfolio/show.blade.php`
- `resources/views/frontend/portfolio/sitemap.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/media-foundation.cjs`
- `tests/Browser/portfolio-cms.cjs`
- `tests/Browser/public-pages.cjs`
- `tests/Feature/PortfolioBackendTest.php`
- `tests/Feature/PortfolioConcurrencyTest.php`
- `tests/Feature/PortfolioPublicTest.php`
- `tests/Support/portfolio-worker.php`


# Phase 3B.3 validation — 6 November 2026 (MYT)

PR #4 was confirmed merged; reviewed main 854ca46 is the base of `feature/admin-phase-3b3-stories`. Backend schema/CRUD/reference rules were tested before the builder and public integration. No unrelated user edits were present at branch creation.

- Final `composer test`: **120 passed / 708 assertions**, including all 96 prior tests. New coverage checks story/category CRUD, all nine structured blocks, block deletion/reorder/duplication, bounded schema and field validation, Editor restrictions/reset approval, Admin publication approval, empty drafts, scheduled visibility, MYT/UTC conversion, stale versions, references and deletion protection, reserved/current/former slugs, privacy/metadata, strict video hosts/identifiers and rejected HTML/CTA payloads, saved private preview, approved derivatives/revocation, shared portfolio media and independent publication, reciprocal links, related stories, pagination/filtering and sitemap/SEO. Arbitrary text is escaped rather than executed as HTML.
- Four independent-process SQLite concurrency tests pass: both existing booking races, portfolio edits and story edits. Competing story edits with the same version produce one saved result and one stale conflict. Its isolated rollback retains media and removes story tables/references. The older portfolio rollback regression now rolls back dependent later migrations first; its preservation assertions remain intact.
- Production Vite build, Blade compilation, Pint on changed PHP and `git diff --check` pass. No Composer/npm dependency was added. The approved homepage template, existing public image assets, enquiry controller and booking service have no diff against the base. Dashboard changes add real story counts.
- Wedding Stories Chromium workflow: **36 route/viewport combinations** across 320, 375, 768, 1024, 1440 and 1920px: admin list/editor/categories, public listing/detail and linked portfolio. All nine blocks are created using the existing approved-media picker. Native block/gallery-image drag, keyboard ordering, duplicate/remove, captions, save/private preview, Admin category create/delete, approval/publication, category filter, privacy choices, reciprocal portfolio link, lightbox arrows/zoom/Escape/synthetic swipe, master denial, withdrawal and re-publication pass. The final runner additionally verifies each editorial photograph's rendered aspect ratio. Films have no active iframe before consent; the post-consent allowed player request is mocked, with no real third-party playback.
- Prior Chromium regressions pass: public **48**, Phase 3A **25**, media **15**, portfolio **30** route/viewport combinations, for **154 total** including stories. Existing navigation/FAQ/gallery, enquiries/notes/follow-up/calendar/duplicate-date/CSV, upload/drop/metadata/picker/unsaved guard/delete and portfolio authoring/publication flows remain functional. No page JavaScript exception or horizontal overflow was reported. Viewport screenshots of the public story and mobile editor were reviewed using synthetic images, not client photographs.

Browser mutations used an isolated SQLite database and private media volume with synthetic accounts/customer records/images. No QA content was seeded into the application's customer/media database. No email, payment, merge or deployment occurred. No live client photos were used or published.

Issues corrected during validation: adjacent Blade directives; supported-schema integer casting; optional attachment defaults; Editor approval reset; native drag handles/payload and stepped pointer testing; distinct sequential lightbox captions for reused images; strict list-shaped block/image arrays; and inherited 4:5 photograph frames overriding natural story image ratios (the corrected frames also reserve the real aspect ratio before lazy loading). Subtitle column length now matches the 500-character validator. A portfolio regression initially used photos also published by a story: continued access was correct shared-owner behaviour. Rerunning with exclusive synthetic photos verified 404 after portfolio withdrawal without weakening policy or assertions.

Limits: production MySQL/PostgreSQL locking, proxy/CDN compliance, real client permission/copy review, canonical/social crawler checks, actual YouTube/Vimeo playback and provider privacy behaviour still need deployment-specific validation. The suite uses Chromium and synthetic touch events, not physical mobile hardware; a full WCAG 2.2 AA audit and Core Web Vitals measurement were not performed. No-store prevents application caching but cannot recall existing third-party/downloaded copies. Hidden structured fields are excluded and their literal values redacted in SEO/JSON-LD; privacy switches cannot recognize personal details typed into free copy, captions, slugs, alt text or images, so Admin publication requires explicit copy/privacy approval. Unsupported future block schemas remain preserved/read-only and hidden publicly until supported. Current editor limits are 50 blocks, 200 photograph placements and 50 images per gallery; existing upload limits remain unchanged. Phase 3C/D content/settings/notifications remain unfinished. No production release is implied.

Operations/schema/deployment documentation and AGENTS/README/roadmap are updated. The changed-file manifest below lists this milestone relative to main; historic validation sections above describe earlier milestones only.

## Phase 3B.3 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/BusinessController.php`
- `app/Http/Controllers/Admin/WeddingStoryCategoryController.php`
- `app/Http/Controllers/Admin/WeddingStoryController.php`
- `app/Http/Controllers/PublicPortfolioController.php`
- `app/Http/Controllers/PublicWeddingStoryController.php`
- `app/Http/Requests/WeddingStoryRequest.php`
- `app/Models/MediaAsset.php`
- `app/Models/WeddingStory.php`
- `app/Models/WeddingStoryBlock.php`
- `app/Models/WeddingStoryCategory.php`
- `app/Models/WeddingStoryMedia.php`
- `app/Models/WeddingStorySlug.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/PublicMediaAccess.php`
- `app/Services/StoryBlockSchema.php`
- `app/Services/StoryManager.php`
- `app/Services/StoryVideo.php`
- `database/migrations/2026_11_06_400000_create_wedding_stories.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/story-editor.js`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/media/show.blade.php`
- `resources/views/admin/stories/categories.blade.php`
- `resources/views/admin/stories/form.blade.php`
- `resources/views/admin/stories/index.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/admin/portfolio-category-form.blade.php`
- `resources/views/components/site/portfolio-lightbox.blade.php`
- `resources/views/components/site/story-block.blade.php`
- `resources/views/components/site/story-card.blade.php`
- `resources/views/components/site/story-film.blade.php`
- `resources/views/components/site/story-image.blade.php`
- `resources/views/frontend/pages/stories.blade.php`
- `resources/views/frontend/portfolio/show.blade.php`
- `resources/views/frontend/portfolio/sitemap.blade.php`
- `resources/views/frontend/stories/show.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/wedding-stories.cjs`
- `tests/Feature/PortfolioConcurrencyTest.php`
- `tests/Feature/WeddingStoryBackendTest.php`
- `tests/Feature/WeddingStoryConcurrencyTest.php`
- `tests/Feature/WeddingStoryPublicTest.php`
- `tests/Support/story-worker.php`


# Phase 3C.1 validation — 6 November 2026 (MYT)

Prerequisite: PR #5 is merged into main b2796d0. This phase is isolated on `feature/admin-phase-3c1-services-packages`, created from freshly fetched main with no unrelated changes. Backend/category/publication/pricing/reference tests and both new process races passed before the admin/public interface was integrated (initial milestone: 11 tests / 137 assertions).

- Final `composer test`: **149 passed / 1,058 assertions**, including all 120 previous tests. New checks cover service/package CRUD, typed categories, ordered features/gallery/reference protection, Editor/ordinary/guest permissions, Admin approval, drafts/private preview, scheduled MYT/UTC visibility, active categories, price format/precision/currency and visibility, add-ons/assignment/deactivation/version protection, associations, current/former/reserved slugs, canonical/Service/exact-price schema and sitemap, public filtering/pagination, malicious input/escaping, approved-image delivery/revocation and independent shared owners.
- Enquiry tests cover CTA preselection, correctly typed currently visible selections, package/service membership, rechecking image approval, client snapshot/price tampering, historical names/displayed price through edits/deletion, hidden/quotation amounts omitted, legacy records/fields, and recovery when an offering is withdrawn while a form is being completed. Submission remains New with no booking or mail. A dedicated validation-round-trip regression checks raw MYT publication input is preserved and converted to UTC only on saving.
- Six independent-process SQLite races pass: the two existing booking races, portfolio and story edits, plus competing service and package edits. Each offering race has one save and one stale conflict. Offering rollback checks retain original media, existing enquiry data, capacity and previous CMS tables while removing the new tables/references. Existing portfolio/story rollback tests already calculate dependent later steps and need no weakening/change.
- Production Vite build, Blade cache/compiled-PHP lint, Pint on changed PHP and `git diff --check` pass. No Composer/npm dependency was added. Homepage template, original `public/img` assets and BookingManager/PortfolioManager/StoryManager have no diff against main. Existing enquiry rules/fields remain; its controller adds optional selection validation and delegates atomic snapshot persistence.
- New Chromium workflow: **78 route/viewport combinations** across 320, 375, 768, 1024, 1440 and 1920px, covering service/package admin lists/editors/categories, add-ons, public listings/details/comparison and preselected Contact. Editor draft creation, approved picker, native gallery drag and keyboard order, ordered inclusion/features, private preview, unsaved warning, Admin category create/delete and add-on creation/assignment, approval/publication, exact/starting/quotation/hidden pricing, explicit independent MYR/SGD amounts, responsive comparisons, lightbox arrows/zoom/Escape, master denial, real CSRF enquiry submission and its historical price after editing, invalid-price feedback/rehydration, withdrawal and re-publication pass. Shared image access remains until every legitimate offering owner is withdrawn; published portfolio/story owners remain intact.
- Prior Chromium regressions pass unchanged: Wedding Stories **36**, public navigation/pages/gallery/FAQ **48**, Phase 3A enquiries/calendar/CSV **25**, Portfolio CMS **30**, Media Library **15** combinations. Together with the new workflow: **232 route/viewport combinations**, zero reported page JavaScript exceptions and zero horizontal overflow. Desktop service/comparison and mobile package-editor screenshots were reviewed with synthetic imagery. Browser runners used isolated SQLite/private storage and synthetic accounts, photographs and enquiries; QA data was not seeded in the application database. The isolated server and fixture files are removed after validation.

The application SQLite database was backed up privately and migrated additively, with no seed/content reset. No production release, merge, customer communication, quotation, payment, date confirmation or booking was performed. The feature branch is intended for a draft PR.

Findings corrected: malformed selection validation now returns a usable Contact form instead of casting an array to text; explicit add-on currency labels and form-specific validation rehydration; adjacent Blade directive compilation; a validation error's original MYT timestamp was initially interpreted as UTC in the offering form, shifting the saved publication time by eight hours. The corrected form and a real-browser retry preserve the entered time and leave re-published content visible. Browser selector fixes reflect existing required-field labels; portfolio withdrawal uses exclusive synthetic media so shared-owner access is not misclassified as a failure.

Operational limits: production MySQL/PostgreSQL decimal/locking behaviour, cache/proxy enforcement, live canonical/social crawler results, approved real business wording/prices/inclusions/image permissions, physical devices, full WCAG 2.2 AA and Core Web Vitals remain deployment-specific checks. Prices are advertised values captured at submission, not a final quotation or currency conversion; optional additions are never totalled automatically. Existing downloaded/third-party cached images cannot be recalled. Static config service definitions no longer implicitly publish offerings: publish approved CMS records using the intended slugs; empty states remain honest. Package comparisons select two/three visible entries from the current listing page; service recommendations show up to six packages. Current content limits: 100 supporting photographs and 40 items per feature group. Broader Phase 3C.2/3C.3 and Phase 3D work has not started.

README, AGENTS, roadmap, schema, admin workflow, deployment and this report are updated. Historic sections above describe earlier milestones; the following manifest covers only this phase relative to its main base.

## Phase 3C.1 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/OfferingCategoryController.php`
- `app/Http/Controllers/Admin/OfferingController.php`
- `app/Http/Controllers/Admin/PackageAddonController.php`
- `app/Http/Controllers/ContactController.php`
- `app/Http/Controllers/EnquiryController.php`
- `app/Http/Controllers/PublicOfferingController.php`
- `app/Http/Controllers/PublicPortfolioController.php`
- `app/Http/Requests/OfferingRequest.php`
- `app/Models/Enquiry.php`
- `app/Models/Offering.php`
- `app/Models/OfferingCategory.php`
- `app/Models/OfferingFeature.php`
- `app/Models/OfferingImage.php`
- `app/Models/OfferingSlug.php`
- `app/Models/PackageAddon.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/MediaLibrary.php`
- `app/Services/OfferingEnquiries.php`
- `app/Services/OfferingManager.php`
- `app/Services/OfferingPrice.php`
- `app/Services/PublicMediaAccess.php`
- `database/migrations/2026_11_06_500000_create_services_packages_cms.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/offering-editor.js`
- `resources/views/admin/enquiry.blade.php`
- `resources/views/admin/media/show.blade.php`
- `resources/views/admin/offerings/addons.blade.php`
- `resources/views/admin/offerings/categories.blade.php`
- `resources/views/admin/offerings/form.blade.php`
- `resources/views/admin/offerings/index.blade.php`
- `resources/views/components/admin/addon-form.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/admin/portfolio-category-form.blade.php`
- `resources/views/components/site/offering-card.blade.php`
- `resources/views/frontend/offerings/index.blade.php`
- `resources/views/frontend/offerings/show.blade.php`
- `resources/views/frontend/pages/contact.blade.php`
- `resources/views/frontend/portfolio/sitemap.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/services-packages.cjs`
- `tests/Feature/OfferingBackendTest.php`
- `tests/Feature/OfferingConcurrencyTest.php`
- `tests/Feature/OfferingEnquiryTest.php`
- `tests/Feature/OfferingPublicTest.php`
- `tests/Feature/PublicWebsiteTest.php`
- `tests/Support/offering-worker.php`


# Phase 3C.2 validation — 6–7 November 2026 (MYT)

PR #6 was confirmed merged into freshly fetched main 6d764f9. Work is isolated on `feature/admin-phase-3c2-testimonials-faqs`, created with no unrelated edits. Backend approval/consent/reference/category/answer/placement/order tests and both new process races passed before admin/public integration (21 tests / 169 assertions at that milestone).

- Final `composer test`: **180 passed / 1,366 assertions**, including all 149 prior tests. New coverage includes testimonial CRUD, role restrictions, genuine optional rating bounds, consent evidence and withdrawal, Editor inability to change consent/retain approval, private-by-default material, media approval/references/deletion protection, stale edits, shared owner access, actual owner/attachment requirements, private metadata exclusion/escaping and related content. It also covers FAQ/category CRUD, stable unique immutable anchors, controlled Markdown/unsafe-node/URL rejection, publication/active/category/time rules, central reuse, placement withdrawal/deleted markers/review, atomic ordering and stale batches, full-catalogue search/filter/pagination/JSON, admin forms and private previews. Raw MYT times survive invalid edits without an eight-hour shift.
- Eight independent-process SQLite races pass: both existing booking cases, portfolio/story edits, service/package edits and new testimonial/FAQ edits. Each community race produces one save and one stale conflict. Additive rollback checks preserve prior offerings, enquiries and historical snapshots, annual capacity, existing CMS tables and media, while removing this phase's tables and real references. No earlier assertions were weakened.
- Vite production build, Blade compilation/compiled-PHP lint, Pint and `git diff --check` pass. No Composer/npm dependency was added; the locked CommonMark 2.10 library is reused. Homepage template, original image assets, BookingManager, enquiry controller/workflow, pricing/snapshot service and existing publishing managers have no diff against main. Other detail-template/controller changes only add eligible related content; Offering gains a central FAQ relationship.
- New Chromium workflow: **78 route/viewport combinations** at 320, 375, 768, 1024, 1440 and 1920px across admin lists/forms/categories/previews and About/FAQ/service/package/story/portfolio pages. Editor drafts and boundaries, private saved previews, unsaved warning, Admin consent/approval/publication, hidden default names/photos, explicit identity/photo/rating display, private evidence exclusion, master denial, native drag/keyboard ordering and persistence, answer formatting, instant answer-text search, categories, no matches, keyboard accordion expand/collapse, central updates on three pages, offering withdrawal, schedules, invalid Markdown recovery, MYT preservation, consent withdrawal/reapproval, shared independent image ownership and category deactivation all pass.
- Existing Chromium regressions pass: public pages/navigation/gallery/FAQ **48**, enquiries/calendar/CSV **25**, media upload/metadata/picker/delete **15**, Portfolio CMS **30**, Wedding Stories **36**, Services/Packages/pricing/historical enquiry **78**. Total with the new suite: **310 route/viewport combinations**, no reported page JavaScript exceptions or horizontal overflow. The public smoke runner now tests actual CMS FAQs or the honest empty state instead of relying on static questions. Desktop testimonials, expanded mobile FAQ and mobile consent-editor screenshots were reviewed after imagery/reveal loading.

All mutation QA used isolated SQLite/private storage, synthetic accounts/customers and explicitly labelled geometric photos/reviews/answers. No synthetic content or account was seeded into the application database. The local application database was privately backed up and migrated additively. Only the isolated QA server/database/scripts/photos are removed afterward; original photography and the backup remain intact. No client email/invitation, booking, payment, merge or deployment was performed.

Design/SEO decisions: the homepage's existing labelled illustrative section is preserved byte-for-byte; real CMS testimonials appear on About and relevant detail pages, without a new page or autoplay carousel. Legacy static FAQ answers are preserved in source but not silently imported/published. Google's official [May 2026 retirement notice](https://developers.google.com/search/updates#faq-deprecation), verified during this milestone, says FAQ rich results stopped appearing on 7 May 2026; the old FAQ documentation redirects to its updates page. FAQPage/Review/aggregate-rating schema is therefore omitted. Normal canonical metadata, crawlable visible answers, stable anchors and the existing `/faq` sitemap entry remain.

Validation findings: no production/customer records were used. Limited Markdown is validated as an AST rather than treated as executable HTML; its derived search text normalizes visible text across emphasis/list markup. Deleted-offering null markers prevent an orphaned contextual FAQ becoming public automatically. Form date handling uses the raw MYT value during validation recovery. Initial screenshots were taken before lazy images/reveal animation settled; loaded viewport captures were reviewed instead. Final PHP formatting verification on 7 November passed after normalizing argument/operator spacing. No unresolved failure remains in the executed checks.

Limits: authenticity and the validity of recorded permission still require owner review; no external consent-source verification is performed. Privacy switches do not semantically redact names in free review/title/answer/alt text. Production database locking/deadlock behaviour, proxy/CDN/header enforcement, live crawler/social checks, physical devices, full WCAG 2.2 AA and Core Web Vitals remain release-specific verification. Already downloaded/external cached copies cannot be recalled. FAQ publication depends conservatively on every linked offering being public; missing-parent markers need explicit Admin review. Public FAQs paginate by 20, related FAQ placements show up to six, About testimonials up to six and detail testimonials up to three. Answers are limited to 12,000 characters/3,000 parsed nodes/depth 10; links are restricted to approved index pages. Admin ordering covers the current unfiltered page, with explicit Display order for global positions. Journal/Blog and Phase 3D are not started.

README, AGENTS, roadmap, schema, admin/deployment guides and this report are updated. Historical validation sections above describe earlier milestones. The following manifest lists only this phase relative to its main base.

## Phase 3C.2 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/CommunityContentController.php`
- `app/Http/Controllers/Admin/FaqCategoryController.php`
- `app/Http/Controllers/Admin/FaqController.php`
- `app/Http/Controllers/Admin/TestimonialController.php`
- `app/Http/Controllers/PublicCommunityController.php`
- `app/Http/Controllers/PublicOfferingController.php`
- `app/Http/Controllers/PublicPortfolioController.php`
- `app/Http/Controllers/PublicWeddingStoryController.php`
- `app/Http/Requests/Concerns/PreparesCommunityInput.php`
- `app/Http/Requests/FaqRequest.php`
- `app/Http/Requests/TestimonialRequest.php`
- `app/Models/Faq.php`
- `app/Models/FaqCategory.php`
- `app/Models/FaqPlacement.php`
- `app/Models/Offering.php`
- `app/Models/Testimonial.php`
- `app/Models/TestimonialMedia.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/CommunityOrdering.php`
- `app/Services/CommunityPublishing.php`
- `app/Services/FaqAnswer.php`
- `app/Services/FaqManager.php`
- `app/Services/MediaLibrary.php`
- `app/Services/PublicMediaAccess.php`
- `app/Services/TestimonialManager.php`
- `database/migrations/2026_11_06_600000_create_testimonials_faqs_cms.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/community-content.js`
- `resources/js/faq-search.js`
- `resources/views/admin/community/categories.blade.php`
- `resources/views/admin/community/faq-form.blade.php`
- `resources/views/admin/community/index.blade.php`
- `resources/views/admin/community/preview.blade.php`
- `resources/views/admin/community/testimonial-form.blade.php`
- `resources/views/admin/media/show.blade.php`
- `resources/views/components/admin/community-history.blade.php`
- `resources/views/components/admin/community-publication.blade.php`
- `resources/views/components/admin/content-field.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/site/faq-item.blade.php`
- `resources/views/components/site/related-faqs.blade.php`
- `resources/views/components/site/testimonial-card.blade.php`
- `resources/views/components/site/testimonials.blade.php`
- `resources/views/frontend/community/faq-results.blade.php`
- `resources/views/frontend/offerings/show.blade.php`
- `resources/views/frontend/pages/about.blade.php`
- `resources/views/frontend/pages/faq.blade.php`
- `resources/views/frontend/portfolio/show.blade.php`
- `resources/views/frontend/stories/show.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/public-pages.cjs`
- `tests/Browser/testimonials-faqs.cjs`
- `tests/Feature/CommunityBackendTest.php`
- `tests/Feature/CommunityConcurrencyTest.php`
- `tests/Feature/CommunityPublicTest.php`
- `tests/Support/community-worker.php`

# Phase 3C.3 validation — 7 November 2026 (MYT)

PR #7 was confirmed merged, and main was fetched at f87ae72 before creating `feature/admin-phase-3c3-journal`. The schema/route/reuse plan was recorded in JOURNAL_ARCHITECTURE.md before implementation. Backend validation passed first (17 tests / 91 assertions), followed by shared-editor/admin and public integration. Work is divided into backend, editor/public, regression fix and documentation commits. No merge or deployment is included.

- Final `composer test`: **209 passed / 1,609 assertions**, including all 180 earlier tests. Journal coverage includes CRUD, categories/in-use deletion, media owner registration/deletion protection, Editor/Admin/guest/ordinary-user boundaries, approval resets, separate author approval, draft/archived/due-schedule visibility, MYT/UTC conversion and validation recovery, invalid/unsafe/malformed blocks/URLs/Markdown, future-schema preservation, heading-only shared text, content limits/reading estimates, stale edits, slugs/tombstones/redirects, public-field search/filter/pagination, related article/service/package visibility and wrong-kind/self references, author/private-note/search privacy, canonical/Open Graph/BlogPosting/sitemap, private previews, real attachment/owner/FK requirements, independent shared media and next-request revocation/private masters.
- **Nine independent-process SQLite race cases** pass: existing two bookings, portfolio, story, service, package, testimonial, FAQ and new Journal edits. The Journal race yields one save and one stale conflict. Its migration rollback preserves earlier media/files, CMS tables, FAQ/testimonial rows, offering, enquiry/historical snapshot and annual capacity while removing Journal tables/references.
- Journal Chromium mutation suite: **48 route/viewport combinations** at 320, 375, 768, 1024, 1440 and 1920px across article list/create/edit/categories, public listing/detail/search/category. It exercises all twelve block controls, real mouse block drag, keyboard block/image ordering, duplicate/remove, independent rich-text defaults, approved media picker, saved draft preview, unsaved navigation warning, author privacy/approval, content approval, publication/withdrawal, typed related selections, related-service withdrawal, safe formatting/lists, search/empty results, category filtering, schedules/MYT roundtrip, renamed-slug redirects/sitemap, lightbox arrows/zoom/Escape, consent-loaded film request and sole/shared image revocation. Supplementary Chromium checks verify Journal mobile menus and photograph proportions against original width/height attributes.
- All earlier Chromium suites pass: Wedding Stories **36**, Services/Packages **78**, Testimonials/FAQs **78**, public website/navigation **48**, enquiries/calendar/CSV **25**, Portfolio **30**, Media Library **15**. Combined with Journal: **358 route/viewport combinations**, with no reported JavaScript errors or horizontal overflow. No baseline assertions were weakened.
- `npm run build` passes (Vite 7.3.6 / Node 24). `php artisan view:cache` succeeds; all **159 compiled Blade PHP files** also pass `php -l`. Repository-wide `vendor/bin/pint --test` and `git diff --check` pass. A first formatting pass exposed three additional Journal spacing fixes; the final full-repository pass is clean.

Shared architecture: the original nine Stories layouts retain their block schema/rendering and editor DOM/control names. The JavaScript object factory and Blade controls are extracted into reusable editorial components; Journal adds rich text, lists and typed links. FAQ retains its original allowed paths/syntax through the extracted SafeEditorialText service. The shared text validator had a qualified-sibling bug that rejected heading-only sections; `required_without:data.heading` corrects it with a regression covering both editors. Journal uses existing private media storage, responsive derivatives, lightbox and film allowlist, with no dependency additions.

Browser regression uncovered an existing upload-feedback issue once the synthetic library grew: authenticated thumbnail/picker GETs could consume the JSON upload's session flash before the HTML reload. PrivateAdminResponse now preserves pending feedback for successful non-HTML GET/HEAD responses. A regression verifies upload → thumbnail → picker → HTML shows the message once, then consumes it. Upload/storage, permissions and booking rules are unchanged; the Media runner passes after the fix. Journal test waits were corrected to await the film request/search navigation. An environment restart interrupted one browser run; the isolated server was resumed and the Journal run completed successfully.

All mutation tests used a separate SQLite database/private media volume under `/workspace/tooling/journal-qa` and synthetic staff/geometry-labelled images. Initial categories: QA Weddings, QA Stories, QA Services, QA Packages, QA Central Questions, QA Timeline Questions and QA Journal, plus QA Linked Collection and QA Couple enquiry #1. Run Stories → Services/Packages → Testimonials/FAQs → Journal with two fresh exclusive approved photos before each new module, then separate exclusive photos before Portfolio; Media creates/deletes its own upload. This isolates sole-owner withdrawal from intentionally shared image delivery. Browser runners accept their documented TEST_URL/PASSWORD/module/executable variables; never point them at real customers. Local artifacts/logs and paired backup remain outside Git; isolated accounts/content/photos/database are removed after validation.

The local application SQLite database was backed up privately before its additive Journal migration. Earlier row counts remain unchanged; Journal article/category tables remain empty. No articles, authors, prices, clients, reviews or photography were seeded into the application. Desktop Journal/mobile article/editor screenshots were reviewed. Homepage template, primary header, original `public/img` assets, enquiries/snapshot/pricing and booking/capacity implementations have no changes from the base.

Operational limits: owner review must establish authentic copy, authorship, image/client permissions and free-copy/alt-text privacy. Approval flags cannot semantically scrub information manually placed in public prose. Journal Markdown supports safe index links; detail links use typed related blocks. Search is database LIKE over current public title/excerpt/body/category, excluding author/private aids/link labels; pagination is nine articles. At most 50 blocks, 200 image placements, 100,000 derived text characters and 20 related selections; rich text uses 3,000-node/depth-10 limits. Reading estimates use 200 Unicode words/minute. Inactive/deleted related targets disappear independently; existing unavailable references may be retained or removed. Unsupported future formats require an editor upgrade. No newsletter or Phase 3D functionality is included.

SQLite/Chromium validation does not establish production MySQL/PostgreSQL lock/deadlock behavior, proxy/CDN cache compliance, HTTPS crawler/social results, physical touch devices, full WCAG 2.2 AA or Core Web Vitals. Film tests intercept the allowed player request; real playback remains a production check. External cached/downloaded copies cannot be recalled. Production deployment and live content approval remain owner-controlled work.

## Phase 3C.3 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/JournalCategoryController.php`
- `app/Http/Controllers/Admin/JournalController.php`
- `app/Http/Controllers/PublicJournalController.php`
- `app/Http/Controllers/PublicPortfolioController.php`
- `app/Http/Middleware/PrivateAdminResponse.php`
- `app/Http/Requests/JournalRequest.php`
- `app/Models/JournalArticle.php`
- `app/Models/JournalBlock.php`
- `app/Models/JournalCategory.php`
- `app/Models/JournalMedia.php`
- `app/Models/JournalRelation.php`
- `app/Models/JournalSlug.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/FaqAnswer.php`
- `app/Services/JournalBlockSchema.php`
- `app/Services/JournalManager.php`
- `app/Services/JournalTargets.php`
- `app/Services/MediaLibrary.php`
- `app/Services/PublicMediaAccess.php`
- `app/Services/SafeEditorialText.php`
- `app/Services/StoryBlockSchema.php`
- `database/migrations/2026_11_07_700000_create_journal_cms.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/JOURNAL_ARCHITECTURE.md`
- `docs/VALIDATION.md`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/editorial-editor.js`
- `resources/js/journal-editor.js`
- `resources/js/story-editor.js`
- `resources/views/admin/journal/categories.blade.php`
- `resources/views/admin/journal/form.blade.php`
- `resources/views/admin/journal/index.blade.php`
- `resources/views/admin/stories/form.blade.php`
- `resources/views/components/admin/editorial-blocks.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/site/footer.blade.php`
- `resources/views/components/site/journal-block.blade.php`
- `resources/views/components/site/journal-card.blade.php`
- `resources/views/components/site/layout.blade.php`
- `resources/views/frontend/journal/index.blade.php`
- `resources/views/frontend/journal/show.blade.php`
- `resources/views/frontend/portfolio/sitemap.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/journal-cms.cjs`
- `tests/Feature/JournalBackendTest.php`
- `tests/Feature/JournalConcurrencyTest.php`
- `tests/Feature/JournalPublicTest.php`
- `tests/Feature/MediaLibraryTest.php`
- `tests/Support/journal-worker.php`

# Phase 3D.1 validation — 7 November 2026 (MYT)

PR #8 was confirmed merged and main fetched at c8ace80 before creating `feature/admin-phase-3d1-site-settings`. The content inventory/schema/reuse plan was recorded in SITE_CONTENT_ARCHITECTURE.md before implementation. Baseline `composer test` passed **209 tests / 1,609 assertions**. Settings foundation then passed **13 tests / 47 assertions** before page authoring/public integration; workflow/security and independent-process tests followed.

- Final `composer test`: **240 passed / 1,892 assertions**, preserving all earlier regressions. Coverage adds typed approved settings/group keys, role boundaries, invalid URLs/credential queries/tokens/tracking IDs/script snippets, versioned cache refresh, stale edits, explicit brand use/real references/dimensions/deletion protection/revocation/private masters, fixed-key page drafts, publication/reversion/fallbacks, immutable bodies/history, unsupported future versions, safe legal sections/dates/approval/visibility, saved private previews, public/private separation, SEO inheritance, contact consistency/clearing, legal footer/sitemap/contact-notice links, no analytics on private previews and policy/consent gating.
- **Twelve independent-process SQLite race cases** pass: the nine previous booking/CMS cases plus settings, page drafts and legal drafts. Each new race yields one saved update and one stale conflict. Additive rollback verifies previous media/files/registry ownership, Journal, earlier CMS tables, offering, enquiry/historical snapshot and annual capacity remain intact while this phase's tables/references are removed.
- New website settings/content Chromium mutation suite: **72 route/viewport combinations**, at 320/375/768/1024/1440/1920px, across General/Branding/Contact/Social/Integrations, content index, homepage editor, legal editor and public homepage/About/Contact/legal. Interactions cover Editor restrictions and draft previews, unsaved navigation warning, Admin publication, later draft privacy, revision reversion, cross-tab stale conflicts, public contact/social updates, real brand picker/master denial/withdrawal, reviewed legal publication and sitemap, specific/global SEO, Search Console token, analytics refusal/opt-in/withdrawal, known first-party cookie cleanup, core fallback restoration and current-only page social images. No page JavaScript errors or horizontal overflow were reported.
- Every earlier Chromium suite passes: Stories **36**, Services/Packages **78**, Testimonials/FAQs **78**, Journal **48**, Portfolio **30**, Media Library **15**, public website/navigation **48**, enquiries/calendar/CSV **25**. Combined with the new suite: **430 mutation/regression route/viewport combinations**. Dynamic CMS, enquiries/snapshots/pricing and booking/capacity implementations were preserved.
- Production Vite build passes (Node 24 / Vite 7.3.6); Blade compilation and PHP syntax checks pass for **168 compiled views**. Repository-wide Pint and `git diff --check` pass. No new Composer/npm dependencies or production credentials were introduced.

## Homepage preservation results

A genuine pre-change baseline was captured from the approved homepage before editing templates, at **375, 768 and 1440px**. The capture records main/header DOM attributes and caches external font/image/vendor responses outside Git. Comparisons replay the same resources, suppress transient animation only within the test and compare the no-override layout. All three DOM comparisons pass and **all six main/header PNG pairs are pixel-identical**, including unchanged dimensions: main 375×12164 / 768×11079 / 1440×9194 and header height 81 at each width.

The committed `tests/Fixtures/homepage-approved.json` is derived from that pre-change browser capture, not the modified template. `HomepagePreservationTest` checks element structure, copy, classes, asset URLs, attributes and motion hooks in ordinary PHP CI. It normalizes class ordering, AOS/runtime menu additions, local origins and HTML/SVG parser casing; the browser comparison retains the complete runtime attributes. Do not regenerate the fixture merely to accept a layout change. Existing images/files/tokens and motion behavior remain unchanged. Homepage changes are registered escaped values and approved route attributes in existing elements; demo wedding/pricing/testimonial material stays outside this editor.

Full-footer pixel identity is intentionally not claimed: the original homepage footer had four empty hrefs and repeated incorrect labels. Unconfigured socials now disappear and configured icons preserve their existing classes, with correct platform labels. Approved contact values/clearing and published legal links also use controlled footer slots. The new interior footer contact component was corrected to use the existing beige palette on ink; supplementary browser measurement is **13.36:1 contrast**, with desktop/mobile legal checks passing. This specific check is not a complete WCAG audit. Settled legal-desktop/mobile and settings/content-editor mobile screenshots were reviewed.

## Workflow, privacy and test execution notes

Settings are empty until approved; the singleton cache uses a fresh version read plus driver/host/port/database-scoped keys. Reads are memoized for one request, media ACL stays fresh, and invalid edits are transactional. Untouched contact fields retain the original legacy values, including unverified phone/hours. Approved blank optional contact details hide them; other blank fixed copy uses original fallbacks. Contact settings never configure mail delivery or affect enquiry storage/consent/spam checks/selection snapshots. Once a real Privacy Policy is published, the existing enquiry notice links to it without changing form fields or consent semantics.

The editor maps fourteen fixed page/component identities to source slots. Core routes cannot be disabled; restore clears only their override and retains history. Saved revision bodies are immutable, private until approved, and reversion selects a previous reviewed body. Legal pages require owner-supplied title/sections/effective date and approval, have published-only fixed URLs, and no ordinary hide toggle after publication. No legal terms, business facts or staff identities are auto-published. Shared CTA exposes only actual component fields, not unsupported page SEO/social slots.

Brand and page social assets use private-library derivatives, actual attachments and matching real owner FKs/registry. All selected assets need client approval/alt text and explicit public approval at the owning workflow. Draft and historical references still protect deletion, while only current eligible owners grant delivery. Logo ratio 1:3–2:1 protects the fixed header; custom favicon is square. Old public owner resolvers and independent shared delivery stay intact. Original masters remain unavailable publicly.

Super Admin alone controls indexing/verification/analytics IDs. Public IDs are not credentials; secret/snippet fields are rejected and audits store key names/version/IDs only. Analytics remains disabled until explicitly enabled with approved Privacy/Cookie policies and visitor opt-in; every admin/private preview is excluded. Essential-only refusal, a consent signature for policy/ID revisions, withdrawal/reload and known accessible first-party analytics cookie cleanup are validated. Browser tests intercept the synthetic GA4 script, so no real analytics is sent. Existing design CDN/font/image/vendor requests remain unchanged and are not universally consent-blocked.

All mutations ran on isolated `/workspace/tooling/site-settings-qa/database.sqlite` and private files with synthetic accounts/geometric labelled test photos. Earlier suites used their documented categories/related content and exclusive images before each sole-owner withdrawal. New settings/legal/page test data were reset separately between harness runs. An initial multi-tab harness setup was corrected to use an explicit Playwright context. The homepage snapshot caught an unclosed Blade conditional during optional-contact editing; it was corrected and all compiled PHP, snapshots and final tests passed before handoff. No earlier assertion was weakened.

The application SQLite database was privately backed up before its additive migration; earlier table row counts remain unchanged. Only empty settings and fixed page keys are initialized: zero actual content/legal revisions or brand attachments are seeded. Isolated test database/accounts/content/photos/helper scripts are removed after validation; screenshots/logs and the private backup remain outside Git. Environment configuration was neither reapplied nor published. Work is reviewable in logical feature-branch commits; no merge/deployment/force push.

Remaining release checks: owner authenticity/legal/privacy/permission review, production MySQL/PostgreSQL lock/deadlock/rollback behavior, cache/CDN/HTTPS/crawlers, real Google/GTM configuration and consent obligations, physical touch/browser/favicon/apple icon behavior, full WCAG and Core Web Vitals. Legacy external design dependencies need owner privacy review. Nonessential scripts already loaded and third-party/HttpOnly storage cannot be universally removed by this client; no production tag audit is claimed. There is no new quantified pre/post performance baseline beyond bounded request-scoped access and responsive checks. Email/notifications (Phase 3D.2), payments, redesign and deployment remain unfinished by scope.

## Phase 3D.1 changed-file manifest

- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/WebsiteContentController.php`
- `app/Http/Controllers/Admin/WebsiteSettingController.php`
- `app/Http/Controllers/PublicLegalController.php`
- `app/Http/Middleware/SitePublicResponse.php`
- `app/Models/ContentPage.php`
- `app/Models/ContentRevision.php`
- `app/Models/SiteAsset.php`
- `app/Models/SiteSetting.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/MediaLibrary.php`
- `app/Services/PagePublishing.php`
- `app/Services/PublicMediaAccess.php`
- `app/Services/SiteAssets.php`
- `app/Services/SiteContent.php`
- `app/Services/WebsiteSettings.php`
- `bootstrap/app.php`
- `config/website-content.php`
- `config/website-settings.php`
- `database/migrations/2026_11_07_800000_create_site_content_cms.php`
- `docs/ADMIN_GUIDE.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/SITE_CONTENT_ARCHITECTURE.md`
- `docs/VALIDATION.md`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/js/tracking-consent.js`
- `resources/views/admin/website/cta-preview.blade.php`
- `resources/views/admin/website/page-form.blade.php`
- `resources/views/admin/website/pages.blade.php`
- `resources/views/admin/website/settings.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/footer.blade.php`
- `resources/views/components/front-layout.blade.php`
- `resources/views/components/header.blade.php`
- `resources/views/components/site/contact-details.blade.php`
- `resources/views/components/site/cta.blade.php`
- `resources/views/components/site/footer.blade.php`
- `resources/views/components/site/layout.blade.php`
- `resources/views/components/site/social-links.blade.php`
- `resources/views/components/site/tracking-consent.blade.php`
- `resources/views/components/site/verification.blade.php`
- `resources/views/frontend/home.blade.php`
- `resources/views/frontend/journal/index.blade.php`
- `resources/views/frontend/offerings/index.blade.php`
- `resources/views/frontend/pages/about.blade.php`
- `resources/views/frontend/pages/contact.blade.php`
- `resources/views/frontend/pages/experience.blade.php`
- `resources/views/frontend/pages/faq.blade.php`
- `resources/views/frontend/pages/legal.blade.php`
- `resources/views/frontend/pages/portfolio.blade.php`
- `resources/views/frontend/pages/stories.blade.php`
- `resources/views/frontend/portfolio/sitemap.blade.php`
- `routes/admin.php`
- `routes/web.php`
- `tests/Browser/homepage-preservation.cjs`
- `tests/Browser/site-settings-content.cjs`
- `tests/Feature/HomepagePreservationTest.php`
- `tests/Feature/SiteContentConcurrencyTest.php`
- `tests/Feature/WebsiteContentTest.php`
- `tests/Feature/WebsiteSettingsTest.php`
- `tests/Fixtures/homepage-approved.json`
- `tests/Support/site-content-worker.php`

## Phase 3D.2 validation — 7 November 2026 MYT

Base: refreshed `origin/main` at `167155830781a95bb8d6cd58f486f29f763f1b3f`, after PR #9 was confirmed merged. Branch: `feature/admin-phase-3d2-communications`. The event/delivery design preceded implementation. Foundation passed 20 tests/70 assertions before integration; workflow and administration checks followed. The unchanged baseline was 240 tests/1,892 assertions.

Final local PHP 8.4 validation: **285 tests, 2,199 assertions passed**. This includes 45 communication cases and all prior public/enquiry/calendar/media/Portfolio/Stories/offering/community/Journal/settings/legal/consent/homepage tests. All sixteen independent-process SQLite races pass: the twelve existing cases plus competing delivery claims, duplicate manual confirmations, reminder deduplication and cancel-versus-confirm transitions. The new rollback checks preserve prior settings versions/content revisions, customer records and capacity; earlier migration/media/snapshot preservation tests remain green.

Communication tests cover disabled/unapproved defaults, safe variable lists and Markdown, script/private-token/header rejection, escaped client substitutions and readable plaintext/trusted absolute links, immutable encrypted snapshots, private routing/secrets/role boundaries, CSRF-backed manual review/nonce/version handling, actual booking/release eligibility, stale generation cancellation, MYT boundaries/browser numeric-string normalization, current staff email preferences, native notification ownership/read state, durable broker failure recovery, after-commit/rollback, two-worker claims, bounded transient rejection, permanent/ambiguous failures, provider-review retry restrictions, accepted-state protections, retention and explicit terminal redaction. Queued/failed jobs carry IDs, audits contain references/keys and provider errors are safe categories. A broker-outage test proves a valid enquiry/outbox snapshot survives and can be queued after recovery.

**490 standard Chromium page/viewport combinations passed**, with no overflow failures or JavaScript errors:

| Suite | Combinations |
| --- | ---: |
| Public pages | 48 |
| Enquiries/calendar/business | 25 |
| Private Media Library | 15 |
| Portfolio | 30 |
| Wedding Stories | 36 |
| Services/packages | 78 |
| Testimonials/central FAQs | 78 |
| Journal | 48 |
| Website Settings/page/legal/consent | 72 |
| Communications | 60 |

Two additional focused 320/375px checks verify stacked, usable notification preference controls after visual review. Communication browser interactions cover Editor drafts/synthetic-only rendering and denied business access, Admin approval/denied routing, Super Admin settings, template conflict handling, fixed-recipient synthetic preview/cancel, valid public enquiry acknowledgement/studio records, a real database queue worker using **array mail only**, exact manual snapshot/confirmation, simulated acceptance, accepted retry prevention, unconfirmed-booking rejection, cancellation after real release, assignee preferences, overdue indicators/reminders, deduplication and notification read/unread/all-read. Desktop and mobile communication/template/notification screenshots were inspected. The form test found and fixed string lead-day arithmetic; backend regression coverage was added.

The homepage's main/header DOM matches the published baseline at **375/768/1440px**, and all six corresponding screenshots are **pixel-identical**. The source homepage and approved fixture are unchanged. An intermediate mismatch was traced to the synthetic Website Settings suite's intentional brand/WhatsApp overrides; only that isolated QA database's overrides were cleared before the final no-override comparison. No homepage correction/redesign was needed.

`npm run build`, global Pint (including `--test`), `php artisan view:cache`, syntax checks of compiled Blade and app/config/migrations/routes/tests, and `git diff --check` pass. All browser mutations used an isolated SQLite database/private volume with synthetic photography/accounts/customers. A separate backup preceded the additive migration of the **local draft** database; every prior table's row count remained unchanged, routing remains disabled and no approved template was seeded. Actual environment/provider credentials were not changed.

Artifacts remain private outside Git under `/workspace/tooling/communications-qa/` and `/workspace/tooling/communications-*.log`; the prior published homepage cache/baselines remain under `/workspace/tooling/site-settings-qa/baseline/`. Test helpers/fixtures and the isolated server/database are removed after QA; screenshots/verification logs and the private pre-migration backup remain outside Git.

**Email evidence:** Laravel Mail/Notification/Queue fakes, explicit array simulation and an independent-process marker transport only. No live SMTP/provider/real receiving-mailbox test, customer email, production configuration change, merge, deployment or environment publication occurred. Acceptance is labelled as transport acceptance; no delivery webhook/inbox guarantee or exactly-once external guarantee exists. Owner-approved wording/routing, domain/provider verification, supervised queue/cron, applicable metadata/privacy retention decisions and production-engine/infrastructure/physical-device/accessibility/performance checks remain operational release work. See COMMUNICATION_OPERATIONS.md.

### Phase 3D.2 changed-file manifest

- `.env.example`
- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/BusinessController.php`
- `app/Http/Controllers/Admin/CommunicationController.php`
- `app/Http/Controllers/EnquiryController.php`
- `app/Jobs/DeliverCommunication.php`
- `app/Mail/CommunicationMessage.php`
- `app/Models/CalendarEntry.php`
- `app/Models/CommunicationAttempt.php`
- `app/Models/CommunicationDelivery.php`
- `app/Models/CommunicationEvent.php`
- `app/Models/CommunicationSetting.php`
- `app/Models/EmailTemplate.php`
- `app/Models/EmailTemplateRevision.php`
- `app/Models/Enquiry.php`
- `app/Models/NotificationPreference.php`
- `app/Notifications/StaffActivity.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/BookingManager.php`
- `app/Services/Communications/CommunicationSettings.php`
- `app/Services/Communications/DeliveryMaintenance.php`
- `app/Services/Communications/DeliveryManager.php`
- `app/Services/Communications/DeliveryRunner.php`
- `app/Services/Communications/DeliveryTransport.php`
- `app/Services/Communications/MessageContext.php`
- `app/Services/Communications/SafeDeliveryFailure.php`
- `app/Services/Communications/StaffNotifications.php`
- `app/Services/Communications/TemplateManager.php`
- `app/Services/Communications/TemplateRenderer.php`
- `app/Services/Communications/WorkflowCommunications.php`
- `app/Services/OfferingEnquiries.php`
- `config/communication-templates.php`
- `config/communications.php`
- `config/mail.php`
- `database/migrations/2026_11_07_900000_create_communications.php`
- `docs/ADMIN_GUIDE.md`
- `docs/COMMUNICATION_ARCHITECTURE.md`
- `docs/COMMUNICATION_OPERATIONS.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/VALIDATION.md`
- `resources/css/admin.css`
- `resources/views/admin/booking.blade.php`
- `resources/views/admin/communications/compose.blade.php`
- `resources/views/admin/communications/delivery.blade.php`
- `resources/views/admin/communications/index.blade.php`
- `resources/views/admin/communications/nav.blade.php`
- `resources/views/admin/communications/notifications.blade.php`
- `resources/views/admin/communications/settings.blade.php`
- `resources/views/admin/communications/template.blade.php`
- `resources/views/admin/communications/templates.blade.php`
- `resources/views/admin/enquiry.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/emails/communication-text.blade.php`
- `resources/views/emails/communication.blade.php`
- `resources/views/frontend/pages/contact.blade.php`
- `routes/admin.php`
- `routes/console.php`
- `tests/Browser/communications.cjs`
- `tests/Feature/CommunicationAdminTest.php`
- `tests/Feature/CommunicationConcurrencyTest.php`
- `tests/Feature/CommunicationFoundationTest.php`
- `tests/Feature/CommunicationWorkflowsTest.php`
- `tests/Support/communication-worker.php`

## Phase 3D.3 final validation — 10 November 2026 MYT

See FINAL_QA_REPORT.md for the executive result and unresolved launch gates; SECURITY_AUDIT.md, PERFORMANCE_REPORT.md, ACCESSIBILITY_AUDIT.md, SEO_AUDIT.md and PRODUCTION_READINESS.md carry specialised evidence/runbooks. This is a stabilisation audit based on verified merged PR #10 and refreshed main `f86c9e8`, not a deployment or blanket production-readiness claim.

- Baseline **285 tests / 2,199 assertions**. Final **300 / 2,312**, preserving every prior suite and all sixteen independent-process SQLite races. New focused checks reproduce/cover reset enumeration/rate limits, password-session invalidation, production Host/HSTS/staged/private headers, extension validation, early cross-ID/JSON capabilities, safe audit/upload logging, bounded signup, profiled history/notification queries, pagination/homepage metadata and missing local stylesheet references.
- Disposable official **MySQL 8.4.13**: **seventeen independent-process pairs** pass, including all existing content/booking/settings/communication fixture types plus induced deadlock/retry. Fresh migrations and populated earlier-schema upgrade pass. Actual restore verifies **58 tables / 103 FKs**, matching full-table SHA-256 digests, a saved pre-upgrade CMS revision, unique date/enquiry indexes, exact DECIMAL/MYT/history, FK transaction rollback, five private master/derivative checksums and encrypted snapshot access with a restored synthetic key. Latest migration down preserves prior fixture rows. The actual production major/configuration and backups remain unknown/unverified.
- **573 Chromium** standard page/viewport combinations pass: public 56, business 30, media 18, Portfolio 35, Stories 42, offerings 91, community 91, Journal 56, settings/legal/consent 84, communications 70. Existing workflows retain all assertions and add 390px. **112 Firefox** public/admin combinations also pass at 320/375/390/768/1024/1440/1920px. No overflow or page-JavaScript failures in those suites. Physical iPhone/Android/Safari/assistive-technology tests were not performed.
- The complete single package/customer/business journey passes **16 checks**, including trusted BookingManager confirmation, assigned reminders/deduplication, historical selections, actual database worker with array mail and private delivery history. Seven admin screens and thirteen public pages have zero final automated axe A/AA violations. Additional keyboard Story/Journal Up/Down and restoration pass without saving. Contact 200% text reflow was reproduced and corrected; footer contrast changed minimally. Incomplete/manual-review limitations remain explicit.
- Browser CDP lab captures LCP/CLS/FCP/TTFB, transfer/image/script bytes on 26 route/profile samples, plus ten trusted menu-interaction candidates (48–104ms). These are not field CWV/percentiles. Heavy original homepage photographs and incomplete constrained loading remain a P1 launch gate. Source photography/URLs were not replaced; unused Axios/TinyMCE/dead stylesheet references and measured N+1 queries were removed. Do not infer production provider/queue throughput or full WCAG compliance.
- Final locked Composer/npm audits report zero known advisories. Compatible dependencies were patched after the initial audit found sixteen PHP advisories/eight npm package entries. Existing PHP 8.4 CI leg now repeats the advisory checks. Build, global Pint/`--test`, view caching, compiled Blade/source PHP syntax and Git diff checks pass.
- Original homepage template and fixture are unchanged; pre-existing published main/header DOM and all six screenshot comparisons at **375/768/1440px are identical**. No baseline regeneration. The explicit footer opacity/reflow/head-metadata corrections and unresolved empty enquiry CTA are documented, not concealed by the main/header result.

All mutations used disposable synthetic databases/private files, fake/array/marker transports and opt-in guarded scripts. Master modes observed 0600/directories 0700. Actual application data/photography and email-off approval defaults remain preserved. No production migration, live SMTP/customer email, DNS/provider change, automatic merge/deployment or environment publication occurred. Owner/infrastructure/real-content/legal/retention/mobile/Search Console/provider/backup evidence remains required as detailed in PRODUCTION_READINESS.md.

The first draft CI exposed Symfony 8 dependencies selected by the local PHP 8.4 resolver. Resolution is now pinned to the declared PHP 8.2 minimum through Composer platform configuration; patched Symfony 7.4 replacements, the full suite and advisory checks are revalidated. CI retains PHP 8.2/8.3/8.4, with fail-fast disabled so every result remains visible.

### Phase 3D.3 changed-file manifest

- `.github/workflows/tests.yml`
- `AGENTS.md`
- `README.md`
- `app/Http/Controllers/Admin/BusinessController.php`
- `app/Http/Controllers/Admin/CommunicationController.php`
- `app/Http/Controllers/Admin/MediaController.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Http/Middleware/AdminAuthorization.php`
- `app/Http/Middleware/BrowserSecurity.php`
- `app/Models/EmailTemplateRevision.php`
- `app/Support/SecurityHeaders.php`
- `bootstrap/app.php`
- `composer.json`
- `composer.lock`
- `config/session.php`
- `docs/ACCESSIBILITY_AUDIT.md`
- `docs/COMMUNICATION_OPERATIONS.md`
- `docs/DEPLOYMENT.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/FINAL_QA_REPORT.md`
- `docs/PERFORMANCE_REPORT.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/SECURITY_AUDIT.md`
- `docs/SEO_AUDIT.md`
- `docs/VALIDATION.md`
- `docs/evidence/READINESS_LAB.json`
- `package-lock.json`
- `package.json`
- `resources/css/app.css`
- `resources/js/app.js`
- `resources/views/admin/communications/notifications.blade.php`
- `resources/views/admin/communications/template.blade.php`
- `resources/views/components/footer.blade.php`
- `resources/views/components/front-layout.blade.php`
- `resources/views/components/site/layout.blade.php`
- `routes/admin.php`
- `routes/auth.php`
- `tests/Browser/admin-phase3a.cjs`
- `tests/Browser/communications.cjs`
- `tests/Browser/journal-cms.cjs`
- `tests/Browser/media-foundation.cjs`
- `tests/Browser/portfolio-cms.cjs`
- `tests/Browser/public-pages.cjs`
- `tests/Browser/readiness-audit.cjs`
- `tests/Browser/readiness-firefox.cjs`
- `tests/Browser/readiness-interactions.cjs`
- `tests/Browser/readiness-journeys.cjs`
- `tests/Browser/readiness-keyboard-editors.cjs`
- `tests/Browser/services-packages.cjs`
- `tests/Browser/site-settings-content.cjs`
- `tests/Browser/testimonials-faqs.cjs`
- `tests/Browser/wedding-stories.cjs`
- `tests/Feature/ReadinessQueryTest.php`
- `tests/Feature/ReadinessSecurityTest.php`
- `tests/Feature/ReadinessSeoTest.php`
- `tests/Staging/mysql-backup-restore.php`
- `tests/Staging/mysql-readiness.php`
- `tests/Staging/mysql-restore-fixture.php`
- `tests/Staging/seed-browser.php`
- `tests/Support/booking-worker.php`
- `tests/Support/communication-worker.php`
- `tests/Support/community-worker.php`
- `tests/Support/journal-worker.php`
- `tests/Support/mysql-audit-connection.php`
- `tests/Support/mysql-deadlock-worker.php`
- `tests/Support/offering-worker.php`
- `tests/Support/portfolio-worker.php`
- `tests/Support/site-content-worker.php`
- `tests/Support/story-worker.php`


## Phase 3E.1 — Homepage performance and frontend remediation

Base: verified merged PR #11 / fetched main `70bc2ecdd6ba9fe06f8c1630da4fe0162bfb34ca`; fresh `feature/phase-3e1-homepage-performance`. GitHub supplies no submitted formal review record; merge is confirmed. The audit plan and repeated unchanged baseline preceded implementation. Full implementation, source inventory/rights evidence, raw-method limitations, before/after tables and visual comparison scope are in HOMEPAGE_PERFORMANCE.md.

- Baseline **300 tests / 2,312 assertions**; final **303 / 2,517**, all earlier suites retained. New checks cover same-photo bounded/noncropping variants, selective priority, intrinsic dimensions, unknown/private-source fallback, master denial and the Contact enquiry CTA. Preservation checks pin the original fixture hash and apply only the explicit thirteen-image/single-anchor contract; no original fixture regeneration or blanket attribute suppression.
- Production Vite build, Blade compilation, compiled/source PHP syntax, repository-wide Pint / `--test`, browser script/Python parsing and Git whitespace checks pass. Dependency locks, public original files, application CSS/JS, migrations, bookings, delivery fuse and private-media ACL/no-store code are unchanged.
- **326 representative Chromium page/viewport checks**: Stories 42, offerings 91, Portfolio 35, Media 18, settings/legal/consent 84 and public navigation 56. The last 140 settings/public cases were repeated after asset cleanup without inflating unique coverage. Enabled social icons are additionally checked for their retained Font Awesome styling. **22 homepage acceptance checks** pass, including a real isolated enquiry, keyboard/mobile Contact, original motion/menu, no-JavaScript rendering, every visible crop's pixel density at mobile DPR1/2/3 and desktop DPR1, and real WebP/JPEG negotiation.
- Firefox 159 passes five additional homepage viewports with real image decoding, native/fallback menu and keyboard Contact; no final genuine resource failures/JS errors/overflow. The supplied proxy CA was trusted only in a private QA profile, without disabling TLS verification. Initial certificate failures are retained as environment diagnosis, not application regressions.
- Five final Chromium console/network/overflow profiles pass. Final automated accessibility scans at 375/1440px show zero violations; incomplete colour/ARIA checks, physical mobile, Safari and assistive technology remain manual review limits. This does not claim full WCAG conformance.
- Repeated lab baseline/final each contain **30 cold/warm observations** across 1440/768/390/375/320px. Final desktop initial transfer is **515,896 bytes median vs 15,091,073 (96.6% lower)**. Cold LCP medians are **508/2484/2276/2340/2300ms**; individual outliers remain in ranges. All fifteen final cold and fifteen warm loads complete. Ten additional full-scroll observations account for deferred photographs: desktop **1,105,151 bytes (92.7% lower than original)**. No scrolled LCP, single sample or local timing is represented as field CWV.
- Failed evidence is retained: one incomplete series lost its local QA server; a complete 320px profile included external 503/font failures and was repeated in its entirety after connectivity recovered. All six original profile rows remain in HOMEPAGE_LAB.json. Valid slow observations are not discarded. Page-exception counts in navigation series are supplemented by a separate actual console-error audit at all five widths.
- Loaded-photo references at 375/768/1440px retain thirteen decoded original photographs; **307 main/header nodes per width**, unchanged screenshot dimensions and maximum **0.015625px** visible geometry difference. RGB differences from resampling/compression/transparent-header backdrop are reported. Original offline header PNGs remain identical; original offline main PNGs differ because their failed-photo state now reserves intrinsic dimensions. Both reference sets are retained, never regenerated. New `compare-homepage-visuals.py` reproduces the checks and reports the differences.

No live email, production/customer data mutation, infrastructure/DNS/provider change, merge, deployment or environment publication. No MySQL/restore test was repeated in this frontend-only phase; earlier Phase 3D.3 staging evidence is not production verification. Rights/authentic/legal content, actual infrastructure/recovery, field/device checks, eight remaining original demo destinations and owner review stay open in PRODUCTION_READINESS.md. Synthetic QA credentials/keys/data are not committed; reports and retained photographs/screenshots stay outside Git except public-URL metadata and nonsecret aggregates.

### Phase 3E.1 changed-file manifest

- `AGENTS.md`
- `app/Support/HomepageImages.php`
- `docs/FEATURE_ROADMAP.md`
- `docs/FINAL_QA_REPORT.md`
- `docs/HOMEPAGE_PERFORMANCE.md`
- `docs/PERFORMANCE_REPORT.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/VALIDATION.md`
- `docs/evidence/HOMEPAGE_ACCESSIBILITY.json`
- `docs/evidence/HOMEPAGE_ASSET_REVIEW.json`
- `docs/evidence/HOMEPAGE_IMAGE_INVENTORY.json`
- `docs/evidence/HOMEPAGE_LAB.json`
- `docs/evidence/HOMEPAGE_VISUAL_REVIEW.json`
- `resources/views/components/front-layout.blade.php`
- `resources/views/components/site/home-image.blade.php`
- `resources/views/frontend/home.blade.php`
- `tests/Browser/compare-homepage-visuals.py`
- `tests/Browser/homepage-contract.cjs`
- `tests/Browser/homepage-frontend.cjs`
- `tests/Browser/homepage-performance.cjs`
- `tests/Browser/homepage-preservation.cjs`
- `tests/Browser/homepage-visual-review.cjs`
- `tests/Browser/site-settings-content.cjs`
- `tests/Feature/HomepagePerformanceTest.php`
- `tests/Feature/HomepagePreservationTest.php`
- `tests/Fixtures/homepage-performance-changes.json`


## Phase 3E.2 — Final navigation, content and user journeys

Base: PR #12 verified merged, current fetched main `75ee6a6c0878173443f0ae94ad728ea2d5c9aae9`; branch `feature/phase-3e2-navigation-content`. GitHub has no submitted formal review record. The owner explicitly selected **keep unapproved demo destinations inactive**. See NAVIGATION_AUDIT.md for the full eight-link matrix, public interactive inventory and technical results; CONTENT_APPROVAL_CHECKLIST.md separates exact factual/rights/price/legal decisions from code defects.

- Baseline **303 tests / 2,517 assertions**; final **314 / 2,759**. All previous suites retained. New cases verify no active empty destinations, real/cleared WhatsApp handling, legal CTA/Markdown availability and immutable wording, escaped renderer/private-target rejection, draft/withdrawn CMS targets/previews and testimonial relationships. No route, migration, approval/permission, booking or private-media rule was weakened.
- H01 uses the existing WhatsApp resolver. H02–H08 have no href and explicit disabled/focus/unavailable metadata under the owner decision. No guessed record matching, invented destination or redirect to an unrelated listing. All six configured home CTAs/shared CTA/policy Markdown keep selected paths but deactivate unpublished policies. Contextual Journal/offering names are accessibility attributes only; source copy/classes/photos/hover behaviour remain.
- Browser graph: **6,259 link/journey checks**, not distinct test cases. Three synthetic publication states reach **22/23/13 URL variants** (58 route observations). Publication/withdrawal/draft/private behaviour, related-label omission, valid package preselection/enquiry/historical snapshot, menu/Escape, real Tab/Enter order and all seven inactive controls pass.
- **140 responsive page/viewport checks**: ten public routes × seven widths (320/375/390/768/1024/1440/1920) × Chromium/Firefox. No overflow/failure/page-JavaScript errors. Firefox uses a private QA profile trusting the supplied proxy CA, with TLS verification enabled. These are automated browser checks, not physical iPhone/Android/Safari or screen-reader certification.
- The retained homepage runner adds **22 checks** (Contact/enquiry/no-JavaScript visibility, original motion/menu, source-pixel density/DPR and WebP/JPEG). Five final console/network/overflow profiles pass; two automated mobile/desktop accessibility scans show zero violations with incomplete/manual rules retained.
- CSRF is independently checked on a separate **APP_ENV=local**, isolated loopback server, since testing-mode form success alone does not prove enforcement. Missing token **419**, invalid token **419**, valid synthetic form **302** plus success feedback. Mail fuse remains off and no date is confirmed.
- Homepage original fixture and **entire Phase 3E.1 performance contract are byte-for-byte unchanged**. A separate exact eight-anchor navigation contract is applied after the performance contract; no wholesale baseline regeneration. All six optimized photographic comparisons at 375/768/1440px are **pixel-identical**, 307 main/header nodes retain geometry. Original failed-resource references remain historical with their earlier documented differences.
- Matching lab before/after: three cold/warm pairs at 1440px and 390px, **12 observations each**. Cold desktop **515,646 → 517,964 bytes**, cold mobile **515,687 → 517,966**; about **+0.45%**, explanatory attributes plus 80-byte focus CSS. Image bytes and application JavaScript are unchanged. All loads complete; no failed requests/console errors. Medians/ranges/FCP/TTFB/CLS and actual methods are retained in NAVIGATION_QA.json, without field CWV/causal timing claims.
- Full production Vite build, Blade compilation/compiled PHP syntax, repository source PHP syntax, repository-wide Pint/`--test`, browser script parsing and Git whitespace checks pass. Source fallback catalogue contains exact registered text/settings/homepage snippets, not actual customer records or approval guarantees.

All mutation used guarded synthetic readiness fixtures and disabled delivery. Real application data, approved copy, original/private photographs, provider/DNS/production settings and live email remain unchanged. Owner approval is still required for seven actual destinations, authentic content/rights/contact/legal wording and existing infrastructure/recovery/field/device/Search Console gates. No new CMS, production publication/deployment or automatic merge.

### Phase 3E.2 changed-file manifest

- `AGENTS.md`
- `app/Services/SafeEditorialText.php`
- `app/Services/SiteContent.php`
- `app/Support/PublicPageLinkRenderer.php`
- `docs/CONTENT_APPROVAL_CHECKLIST.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/FINAL_QA_REPORT.md`
- `docs/HOMEPAGE_PERFORMANCE.md`
- `docs/NAVIGATION_AUDIT.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/VALIDATION.md`
- `docs/evidence/CONTENT_REVIEW_INVENTORY.json`
- `docs/evidence/NAVIGATION_QA.json`
- `resources/css/app.css`
- `resources/views/components/site/cta.blade.php`
- `resources/views/components/site/journal-card.blade.php`
- `resources/views/components/site/offering-card.blade.php`
- `resources/views/frontend/home.blade.php`
- `resources/views/frontend/pages/legal.blade.php`
- `tests/Browser/homepage-contract.cjs`
- `tests/Browser/navigation-csrf.cjs`
- `tests/Browser/navigation-readiness.cjs`
- `tests/Feature/HomepagePreservationTest.php`
- `tests/Feature/NavigationReadinessTest.php`
- `tests/Fixtures/homepage-navigation-changes.json`
- `tests/Staging/seed-navigation.php`

## Dynamic homepage CMS validation — 11 November 2026 (MYT)

Base `52e385d`, merged PR #13 verified before creating `feature/homepage-dynamic-cms-integration`. Pre-change inventory/owner-approved Selected Work addition preceded implementation; approved loaded-photo references were captured before edits. Full mapping, methods, owner workflow, visual differences, exact datasets and limitations: [HOMEPAGE_CMS_INTEGRATION.md](HOMEPAGE_CMS_INTEGRATION.md), [evidence](evidence/HOMEPAGE_CMS_QA.json).

- Baseline `composer test`: **314 tests / 2,759 assertions**. Final **335 tests / 2,937 assertions**, retaining all prior regression coverage and adding public selection/order/capacity/scheduling/privacy/pricing/withdrawal/media/snapshot/query/presentation checks. Homepage service is bounded at **12 queries** for one or eight published records per module. Original approved/performance/navigation fixtures and source image helper/CSS/JS are unchanged; explicit CMS empty-state and populated component contracts handle intentional differences.
- Build, Blade compilation, **181 compiled view PHP / 240 source PHP syntax checks**, repository Pint/`--test`, JavaScript/Python syntax and `git diff --check` pass. The restored environment needed `npm ci` for a missing Vite dependency; lockfiles/dependencies were not changed. CSS96.14KB; same JavaScript hash/70.52KB.
- **70** Chromium/Firefox state/viewport observations, **259** functional/regression checks, no overflow/JS errors/broken visible images/private markers/active empty links. Zero/one/two/full/withdrawn groups tested at all seven requested widths. Native keyboard/menu, no-JS navigation, exact published destinations, pricing secrecy and actual enquiry-count/snapshot checks pass. Retained frontend suite **22 checks** passes (fixed-photo density/negotiated WebP/JPEG, motion/menu, Contact). Separate normal local middleware CSRF: missing419 / invalid419 / valid302 with success feedback. No live email or automatic booking.
- Seven exact empty-state Chromium DOM comparisons pass. Three header photographic comparisons are pixel-identical; 21 retained-section relative-geometry comparisons have zero difference. Main document height/content necessarily changes, and rounded-crop/subpixel photographic differences are reported unmasked. No old fixture or reference was regenerated.
- Accessibility scans completed, **not zero violations**: untouched original six inherited contrast nodes per width versus populated five, no new class/computed-contrast finding at375/1440. Preserve palette; unresolved P2 review. Incomplete ARIA/contrast, physical devices and manual screen readers remain unverified.
- Native-lazy lab: 36 initial observations +4 full-scroll +6 diagnostic traces, all complete/no network or console failures. Populated cold initial medians0.526MB desktop/0.512MB mobile; full-scroll1.222/1.165MB. One mobile CLS0.21248 remains unresolved, absent in extra traces; mobile cold LCP2324–2592ms primary and2656–3268ms diagnostic. No field/p75/INP/CWV or production equivalence claim.
- Existing CMS/admin/booking/communications/legal/security paths pass the PHP suite. Existing broad admin-editor/browser/MySQL/restore audits were not rerun as new production evidence; this milestone's browser focus is the homepage and its actual package enquiry/publication/media journeys. No real owner content, actual infrastructure, external WhatsApp/contact ownership, production backup, live provider or Search Console approval was inferred.

Earlier diagnostic artifacts remain outside Git and are not counted as final passes; exact reasons for harness corrections are recorded in the integration report. Synthetic DB/media/accounts/key/profile are isolated, mail array/fuseoff, and removed after verification. No actual client content, merge, deployment, DNS/provider change or environment publication is authorised/performed.

### Dynamic homepage changed-file manifest

- `AGENTS.md`
- `app/Http/Controllers/Admin/WebsiteContentController.php`
- `app/Http/Controllers/PublicHomepageController.php`
- `app/Services/HomepageContentService.php`
- `app/Support/HomepageCmsImages.php`
- `config/website-content.php`
- `docs/ACCESSIBILITY_AUDIT.md`
- `docs/ADMIN_GUIDE.md`
- `docs/CONTENT_APPROVAL_CHECKLIST.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/FINAL_QA_REPORT.md`
- `docs/HOMEPAGE_CMS_INTEGRATION.md`
- `docs/HOMEPAGE_PERFORMANCE.md`
- `docs/NAVIGATION_AUDIT.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/VALIDATION.md`
- `docs/evidence/HOMEPAGE_CMS_QA.json`
- `resources/views/components/site/home-cms-image.blade.php`
- `resources/views/components/site/home-content-card.blade.php`
- `resources/views/frontend/home.blade.php`
- `routes/web.php`
- `tests/Browser/compare-homepage-cms.py`
- `tests/Browser/homepage-cms.cjs`
- `tests/Browser/homepage-contract.cjs`
- `tests/Browser/homepage-frontend.cjs`
- `tests/Browser/homepage-performance.cjs`
- `tests/Browser/navigation-readiness.cjs`
- `tests/Feature/HomepageCmsTest.php`
- `tests/Feature/HomepagePerformanceTest.php`
- `tests/Feature/HomepagePreservationTest.php`
- `tests/Feature/NavigationReadinessTest.php`
- `tests/Fixtures/homepage-cms-accessibility-baseline.json`
- `tests/Fixtures/homepage-cms-changes.json`
- `tests/Staging/seed-homepage-cms.php`
- `tests/Unit/HomepageCmsImagesTest.php`


# Crew image, staff management and navigation — 12 November 2026

Base: fetched main `18fcc996bb59490ab2997cb40031449dbb5efd84`; merged homepage CMS PR #14 and subsequent owner layout/indentation commit verified before a fresh `feature/admin-users-navigation-crew-image`. No later remediation PR was listed. The written pre-code inventory/plan remains at the beginning of USER_MANAGEMENT.md. All three requested features are implemented; rollout/authentic content approval remain separate.

## Verification performed

| Check | Result |
| --- | --- |
| Before-change `composer test` | **335 passed / 2,937 assertions** |
| Full regression `composer test` | **370 passed / 3,464 assertions**, 99.98s, PHP 8.4/SQLite |
| Final crew/staff rerun after crew-only aspect rule and defensive role-form fallback | **21 passed / 241 assertions** |
| Staff independent-process races | Five passing pairs: competing last-owner demotions; same-version edit; actor demotion; actor deactivation; native one-time reset consumption |
| Existing integrity races | Existing booking/capacity, CMS and communication race tests retained and pass in the full suite |
| Schema upgrade/recovery | Fresh/populated earlier user schema migration and SQLite down preserve passwords/roles/audit ownership; removed fields/indexes checked. Communications rollback still removes its actual tables plus later dependencies while preserving prior content/business rows |
| Build | Vite passes: CSS 96.90KB / gzip 17.37KB; JS unchanged 70.52KB / gzip 24.80KB; no new application dependency |
| Blade/PHP/style | `php artisan view:cache`, **445 source/compiled PHP syntax checks**, repository-wide Pint test, browser JS syntax and `git diff --check` pass |
| Dependency advisory checks | `composer audit --locked`: no advisories; `npm audit --audit-level=moderate`: zero vulnerabilities |
| Browser | **399 checks**, **210 page/viewport combinations**, Chromium and Firefox; all responses 200, no page horizontal overflow or JavaScript exceptions |
| Accessibility | Eight axe WCAG 2/2.1/2.2 A/AA-tagged scans, zero reported violations on tested Users/list/create/matrix and crew About at 375/1440; About incomplete/manual-review items retained |
| Homepage/blank About preservation | Six exact DOM comparisons and **12 RGB pixel-identical main/header comparisons** at 375/768/1440 against immutable before-change captures |

Machine-readable evidence: [evidence/ADMIN_CREW_QA.json](evidence/ADMIN_CREW_QA.json). Raw local logs/screenshots/captures live under `/workspace/tooling/admin-crew`; these are session artifacts, not a permanent external evidence service. No credentials, reset URLs, keys, token files, authentication HTML or fixture database/media are committed.

### Coverage and browser method

Four crew tests cover blank rendering, private drafts/preview, actual revision references, approval/publication/replacement/removal/reversion, historical reference-protected deletion, current revocation, independent visible shared owner, unsupported upload and public master denial. Existing Website Content/Homepage/PublicMedia regressions remain intact. The browser chooses the actual approved picker ID, waits for its existing async selection, saves/previews/approves/replaces/reverts/removes through real CSRF-protected forms, and separately revokes/reapproves only synthetic media through the guarded fixture. Native ratio/derivative/srcset/lazy/async output is checked at all seven widths. Original masters remain inaccessible. Synthetic coloured graphics represent QA fixtures, never the studio crew.

Staff tests cover all three non-owner roles (including ordinary public accounts), cross-ID/JSON/pre-binding denials, protected creation/no email/no credential output, current password/review/uniqueness/version, former staff list/history, pending/inactive generic login rejection, actual successful login time, session/remember/epoch revocation, self/last-ready-owner protection, profile guards, native file permissions/expiry/one-time use, inactive reset state, pending public-reset handoff preservation, background eligibility and transactional audit rollback. Five races use two independently booted PHP processes and barriers against disposable databases; outcomes are invariant-checked, not a sequential mock. Original assertions were retained; the console grant regression now establishes a legitimate backup owner before exercising permitted last-owner revocation.

Chromium completes web creation, confirmation focus/Escape, private console file handoff, native password setup/login, Editor direct-URL denial, existing-session deactivation rejection and reactivation/promotion. Token URLs/passwords are never reported. Both browsers then check Super Admin (six screens), Admin (four), Editor (three) and anonymous public (two) at **320, 375, 390, 768, 1024, 1440, 1920px**: 15 screens × seven widths × two browsers = 210. All permitted menu destinations resolve; role-hidden links and forbidden direct-ID JSON remain denied. Native disclosure keyboard operation, current-group expansion and persistence are verified. Users list/create/matrix screenshots and crew mobile/desktop were visually inspected.

Visual captures use the pre-change owner base, actual decoded photographs/fonts, reduced motion and identical capture tooling. Main/header DOM arrays include all element attributes/text; CSS changes are limited to scoped admin navigation and the new `.crew-lineup` selector. No Home template/assets or approved/E1/E2/CMS fixtures changed. Blank About/Home match exactly; a published crew image deliberately adds one photograph below the existing third-section copy, with no other public structure change. No photographic baseline was regenerated.

### Findings corrected during integration

- Explicit readiness is needed in native `attemptWhen`; Laravel excludes credential keys containing “password” from provider filtering. Pending accounts now fail before native successful login events.
- Public pending/inactive reset requests cannot issue mail or replace private handoff tokens. Every repeated require-setup action also invalidates previous links.
- Staff/former profile deletion/email paths are guarded; sessions/remember/epochs and background eligibility respond to lifecycle changes without rewriting history.
- SQLite index removal must precede dropping indexed security columns. Legacy persisted sessions are checked separately from fresh explicitly supplied non-session identities, retaining original role regressions.
- Fresh session identity loading added a template-author query; reuse of the already-fresh actor and batched other creators preserves the original query budget instead of weakening its assertion.
- Existing gallery CSS cropped the new crew slot at 4:5. A crew-only natural-ratio rule fixes that confirmed browser defect. Picker group labelling now preserves its visible button's accessible name and existing social-picker wording.

Early failed/interrupted browser and full-suite runs exposed these defects and harness timing/ordering assumptions. Counts above refer only to completed successful runs after correction. Existing public homepage contrast findings and intermittent lab CLS/LCP concerns were not changed or concealed.

## Reproducing isolated browser QA

Install Playwright (Chromium/Firefox), axe-core Playwright and required PHP extensions outside application dependencies as appropriate for the environment. Use generated credentials and **a new disposable** SQLite database under a directory named `admin-crew`, never an application/customer path. The fixture refuses other basename/environment/media-root/mail/fuse combinations. An example shell setup (choose unused loopback port/private paths):

```sh
# Local disposable shell only; never copy generated credentials into Git/CI output.
umask 077
mkdir -p /tmp/admin-crew
export APP_ENV=local APP_DEBUG=false APP_URL=http://127.0.0.1:8015
export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
export QA_PASSWORD="$(php -r 'echo bin2hex(random_bytes(24));')"
export THELEYRIA_QA=1 DB_CONNECTION=sqlite DB_DATABASE=/tmp/admin-crew/admin-crew.sqlite DB_URL=
export MEDIA_STORAGE_ROOT=/tmp/admin-crew/media MAIL_MAILER=array
export COMMUNICATION_LIVE_DELIVERY=false COMMUNICATION_TEST_TRANSPORT=false
export QUEUE_CONNECTION=database CACHE_STORE=array SESSION_DRIVER=database SESSION_COOKIE=isolated_admin_crew
export PUBLIC_TEST_URL="$APP_URL" ADMIN_CREW_REPORT_DIR=/tmp/admin-crew/browser
# Set PLAYWRIGHT_MODULE / AXE_MODULE to installed module entry points; CHROMIUM_PATH,
# PLAYWRIGHT_BROWSERS_PATH and FIREFOX_QA_PROFILE to your browser setup as necessary.
touch "$DB_DATABASE"
npm run build
php tests/Staging/seed-admin-crew.php reset
php tests/Staging/seed-admin-crew.php seed
php artisan serve --host=127.0.0.1 --port=8015 --no-reload
# In a second shell with the same isolated environment:
node tests/Browser/admin-crew.cjs
```

Never print/capture the generated environment values. Keep TLS validation enabled for external design resources; this environment's Firefox profile trusted the supplied session CA using the platform instructions. `FIREFOX_QA_PROFILE` must be private and disposable. Seed/reset deletes only the selected guarded QA database's schema/media/handoff; do not run the fixture merely to inspect real records. After evidence collection stop only this server and remove generated accounts/database/private media/environment/Firefox profile/setup files. This milestone's ephemeral fixtures were cleaned separately from retained reports.

## Limits and remaining owner work

No actual crew imagery was supplied or published. Owner must approve genuine crew rights/alt and the entire About revision. New migration has been run only in disposable fixtures, **not the application/customer database or production**. Production database major/infrastructure remain unspecified; no new MySQL staff/concurrency run, production session/cache/proxy test, live provider send, physical iPhone/Android or assistive-technology certification is claimed. Earlier MySQL/readiness reports are historical, not proof of these new security paths.

Axe is partial evidence: public About includes incomplete contrast/ARIA review items; existing Home contrast and lab performance gates remain. No new Lighthouse/field performance claim is made for this functional milestone. MFA, staff hard-delete, arbitrary permission editor, invitation delivery automation and global audit viewer were not added. Already-started requests/provider acceptance and previously downloaded photos cannot be recalled. Private-path/HTTPS/log/backup handling and non-destructive security recovery require the operator procedure in USER_MANAGEMENT.md/PRODUCTION_READINESS.md.

All mutations used generated accounts, synthetic editorial graphics and isolated databases/private storage with array/fake/marker mail. No customer data, original photography, actual crew publication, live mail, DNS/provider configuration, automatic merge, production migration/deployment or environment publication occurred.

## Crew/staff/navigation complete changed-file manifest

Manifest below is generated against the owner-approved base, including new files. Each feature/security change and documentation/evidence file is included; original homepage/visual fixtures/assets remain excluded because they are unchanged.

- `AGENTS.md`
- `app/Console/Commands/ManageStaff.php`
- `app/Console/Commands/StaffSetupLink.php`
- `app/Http/Controllers/Admin/BusinessController.php`
- `app/Http/Controllers/Admin/CommunicationController.php`
- `app/Http/Controllers/Admin/StaffUserController.php`
- `app/Http/Controllers/Admin/WebsiteContentController.php`
- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Http/Controllers/Auth/PasswordController.php`
- `app/Http/Controllers/Auth/PasswordResetLinkController.php`
- `app/Http/Controllers/ProfileController.php`
- `app/Http/Middleware/EnsureActiveSession.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Requests/ProfileUpdateRequest.php`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/AdminNavigation.php`
- `app/Services/Communications/DeliveryRunner.php`
- `app/Services/Communications/StaffNotifications.php`
- `app/Services/Communications/WorkflowCommunications.php`
- `app/Services/PagePublishing.php`
- `app/Services/SiteContent.php`
- `app/Services/StaffAccounts.php`
- `app/Support/StaffPermissions.php`
- `bootstrap/app.php`
- `config/admin-navigation.php`
- `config/website-content.php`
- `database/migrations/2026_11_12_100000_add_staff_account_security.php`
- `docs/ADMIN_GUIDE.md`
- `docs/ADMIN_NAVIGATION.md`
- `docs/COMMUNICATION_OPERATIONS.md`
- `docs/DATABASE_SCHEMA.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/SECURITY_AUDIT.md`
- `docs/USER_MANAGEMENT.md`
- `docs/VALIDATION.md`
- `docs/evidence/ADMIN_CREW_QA.json`
- `resources/css/admin.css`
- `resources/css/app.css`
- `resources/views/admin/enquiry.blade.php`
- `resources/views/admin/users/form.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/permissions.blade.php`
- `resources/views/admin/users/show.blade.php`
- `resources/views/admin/website/page-form.blade.php`
- `resources/views/components/admin/layout.blade.php`
- `resources/views/components/admin/navigation.blade.php`
- `resources/views/frontend/pages/about.blade.php`
- `resources/views/profile/edit.blade.php`
- `resources/views/profile/partials/update-profile-information-form.blade.php`
- `routes/admin.php`
- `tests/Browser/admin-crew.cjs`
- `tests/Feature/AdminBusinessTest.php`
- `tests/Feature/AdminNavigationTest.php`
- `tests/Feature/CommunicationConcurrencyTest.php`
- `tests/Feature/CrewImageTest.php`
- `tests/Feature/StaffConcurrencyTest.php`
- `tests/Feature/StaffManagementTest.php`
- `tests/Feature/StaffMigrationTest.php`
- `tests/Staging/seed-admin-crew.php`
- `tests/Support/staff-worker.php`

# Phase 3F staging and operational verification — 13 November 2026

Base: freshly fetched/reviewed main `32e11b6f77edb824617d50b356965f17b50c5aeb`, PR #15 confirmed merged 12 November. Branch `feature/phase-3f-staging-verification`. Complete documentation/route/auth/storage/queue/migration inventory and an ordered risk/evidence plan were recorded in STAGING_SETUP.md before code changes. Earlier phase reports remain historical; results below are newly executed isolated equivalents.

**Application/staging work is ready for draft review. Production remains NO-GO** pending actual host/database major/topology, protected off-host restoration, operational services/monitoring and owner content/legal/rights/accessibility decisions. Local choices are explicitly distinguished from intended production facts. No actual customer/staff/crew content, real mail/provider, DNS, actual production migration/configuration, deployment, automatic merge or environment publication is involved.

## Executed results

| Check | Result / exact scope |
| --- | --- |
| Baseline | `composer test`: **370 passed / 3,464 assertions**, 93.40s |
| Full final PHP | **373 passed / 3,485 assertions**, 93.47s; all prior auth/CMS/media/enquiry/booking/communication/permission/SQLite integrity tests retained; three new reproduced reset regressions |
| Populated staff MySQL migration | **35 checks** on MySQL **8.4.13**, original user/hash/role/history/readiness/indexes/lock, **five original native account logins**, full security-state import and explicit unsafe down/re-up demonstration |
| MySQL races | **22 independent-process pairs**, all passed: existing seventeen plus five staff (last ready owner, same version, actor demotion/deactivation, native one-time reset). Actual deadlock/retry retained |
| Recovery | **59 tables / 103 FKs / five private media files**, all-table row SHA-256 and original/derivative hashes match after actual dump/import/file restoration; authenticated encrypted DB/media archive rejects wrong keys/tampering; synthetic APP_KEY restores encrypted snapshot and wrong APP_KEY fails; decimal/MYT/snapshot/FK rollback/index checks pass |
| HTTPS/native auth | **145 checks**: database **72**, file **73**, real Nginx/FPM production middleware, native valid/missing/invalid CSRF, Secure/HttpOnly/Lax/HSTS, login/logout, current-password, role/status/self/public-ID boundaries, session/remember revocation, private native setup/reissue/expiry/single use/permission/invalid status, audit secret absence and Firefox no-referrer observation |
| Legacy Chromium workflows | **487 page/viewport observations** across eight retained CMS/media/settings/communication suites, zero remaining functional/JS/ordinary-width overflow failures |
| Crew/staff/navigation | **399 checks / 210 page/viewport observations**, Chromium + Firefox at all seven widths; private preview, approval/publication/replacement/reversion/revocation/removal, original denial, natural ratio and permission/menu/keyboard/persistence checks pass on MySQL |
| Homepage CMS | **259 checks / 70 responsive observations**, two browsers × seven widths × five publication states; exact original/E1/E2/CMS contracts, pricing/enquiry snapshots, visibility/privacy, keyboard/no-JS and inherited contrast comparison pass |
| Total responsive | **767 observations**; 320/375/390/768/1024/1440/1920 represented; suite-specific retained subsets are recorded in machine evidence rather than claiming every suite uses every width |
| Customer acceptance | **16/16**: published work → package selection → actual CSRF enquiry/historical snapshot → internal notice → assignment/reminder dedup → real BookingManager confirmation → reviewed communication → native array-only worker → private history; keyboard/menu and 200% text reflow included |
| Queue/scheduler | Actual database communications worker; **12 accepted simulated array records**, no broker jobs/failed jobs remain; default fuse negative control returns live_delivery_disabled. schedule:list confirms three registrations; real schedule:run executes dispatch. Duplicate reminders/claims and retention/failure states retain PHP/MySQL coverage; actual production supervisor/cron not installed/proven |
| Build/static/advisories | Vite passes: CSS **96.96KB / gzip 17.38KB**, unchanged JS **70.52KB / gzip 24.80KB**; view:cache; **265 source PHP + 186 compiled Blade** syntax checks; all **26 browser JS** syntax checks and runtime Python AST; repository Pint test and diff check pass. Composer locked audit and npm audit report zero vulnerabilities |
| Generator reproducibility | Final fresh generated environment, CA/server certificate chain and Nginx/FPM configuration smoke tests pass; only that smoke schema/private tree is immediately deleted |
| Visual preservation | **Six exact DOM comparisons / twelve RGB pixel-identical main/header captures** for Home/blank About at 375/768/1440 against retained pre-change photographic references. Only loopback test-port origin normalised; no references regenerated. Homepage source, original/performance/navigation/CMS fixtures and lockfiles remain byte-identical to base |

Machine reports: [PHASE3F_STAGING_QA.json](evidence/PHASE3F_STAGING_QA.json) and [PHASE3F_PERFORMANCE.json](evidence/PHASE3F_PERFORMANCE.json). Raw redacted logs/selected synthetic screenshots and compare outputs are retained outside Git at `/workspace/tooling/phase3f`; they are session artifacts, not an external evidence archive. No reset screenshots, HAR/traces, raw authentication HTML, keys, environment values, native URLs/tokens, private fixture database/media or browser profile are committed.

### Runtime and safety method

Local equivalent uses **Nginx 1.26.3 / real PHP-FPM 8.4.27 / MySQL 8.4.13 InnoDB**, a private media/session tree outside public/, database cache/queue and an explicitly trusted private CA/server chain. Packages were verified repository downloads extracted under the workspace; no external host/system service was installed. MySQL targets only newly generated owned audit schemas on fixed loopback 33067; fixture markers/paths/permissions/array-mail guards preserve prior SQLite restrictions. Native HTTPS account clients use production middleware and real cookies/CSRF; CLI-only synthetic state helpers stay behind their stricter owned local guard. Redis/S3/clusters/managed snapshots remain unselected/unverified.

The **default/application delivery fuse stays off**, and its blocked state was verified. Existing DeliveryTransport was not changed or bypassed. Positive acceptance runs only in a separate temporary generated APP_ENV=local process with both mailers forced to array, explicit simulation on and a process-only positive fuse to traverse the existing contract. It has no provider credentials; local test mode refuses non-array transports. The worker is native queue:work on the dedicated communications queue. That process is stopped and false defaults restored before production-middleware security probes. No real email or inbox/provider acceptance is inferred. Restored real customer jobs are never processed.

Eight legacy suite results: Stories **42**, Services/Packages **91**, Testimonials/FAQs **91**, Journal **56**, Portfolio **35**, Media **18**, Website Settings **84**, Communications **70**. All use generated accounts and synthetic private graphics/content. Existing shared-owner policy stays intact; new exclusive images are added for sole-owner withdrawal checks. Upload chooser/drop and media metadata/reference/private derivative checks exercise actual FPM upload processing. Seven customer/admin axe screens and eight crew/Users/matrix scans have zero reported violations on tested states; incomplete About/contrast/ARIA items remain manual review. The homepage separately reports its inherited violations below.

### Confirmed corrections and diagnostic attempts

- **P2 reset input:** array token reached password_verify and caused 500. A bounded string token rule returns validation errors without changing credentials.
- **P2 reset privacy:** same-origin assets could receive a bearer-token referrer. Reset/request routes now use no-referrer, including validation responses. Native HTTPS/Firefox observes no outgoing reset-path referrer; URL/token values were absent from the 48 QA logs scanned before cleanup. Proxy/web-server failure/APM log redaction remains an operator responsibility.
- **P2 reset enumeration:** native invalid submissions revealed known versus unknown email addresses through different broker messages. Unknown-account feedback now uses the same invalid-token response. A third focused regression and real HTTPS/CSRF checks reproduce/correct it without changing credentials; no constant-time claim is made.
- **P2 enlarged text:** configured long business names overflowed interior footer grid min-content width at 320px/200%. A scoped `.public-page footer .grid > *` shrink/wrap rule fixes it; the complete customer journey is rerun **16/16**. Home styling is outside that selector.
- Legacy browser harnesses used old Sign out/context-free quotation names and clicked the now-collapsed Media menu without opening its group. Selectors now follow the actual approved accessible labels/disclosure; application permissions were not weakened. Fixture handoff/unsafe-directory tests explicitly set modes rather than assuming the inherited private umask.
- Early HTTPS diagnostics exposed a missing PEM newline and Firefox rejection of the initial self-signed local certificate arrangement. A private CA with a constrained server leaf resolves it; CA trust stays enabled, with no insecure/ignore-TLS workaround. The final generator is independently smoke-tested.
- One lab series was interrupted to correct its hardcoded DPR1/height report label; its partial samples remain outside Git. The complete accepted series below records actual profile parameters. Early false-fuse communication blocking and enlarged-text failure remain documented; final counts refer to corrected complete runs, not selected fast samples or weakened tests.

## Homepage contrast and mobile lab recheck

Thirty completed observations: **five independent contexts × cold/fully primed warm × three widths**. Native lazy loading is retained. Desktop 1440×1000/DPR1 is unshaped; mobile 390/375×844/DPR3 uses mobile/touch emulation, requested 4× CPU, 200,000 bytes/s download and 150ms latency. Existing fixed photography plus generated patterned CMS derivatives and **labelled realistic-length synthetic titles/excerpts/package descriptions/reviews** are used. These are realistic copy lengths, not approved actual weddings or a representative production photo library. Load deadline 25s +1.5s observation; shared host and external assets remain uncontrolled. All 30 complete, zero failed requests/JS errors. H1 remains LCP.

| Profile/cache | LCP median (range), ms | Max observed CLS | Median total bytes |
| --- | --- | --- | ---: |
| Desktop 1440 cold | **488 (460–608)** | 0.000406 | 437,592 |
| Desktop 1440 warm | **168 (132–172)** | 0 | 76,698 |
| Mobile 390 cold | **2,424 (2,404–2,508)** | **0.020715** | 1,387,620 |
| Mobile 390 warm | **376 (320–548)** | 0 | 76,698 |
| Mobile 375 cold | **2,452 (2,396–2,504)** | **0.022327** | 1,358,062 |
| Mobile 375 warm | **360 (344–568)** | 0 | 76,698 |

The prior **0.21248 CLS outlier was not reproduced**, and no causal fix is claimed. Repeated smaller shifts involve the existing hero text container. Some cold LCP samples still exceed 2.5s. DPR3 mobile initial image transfer is about **1.014–1.044MB**, a meaningful cost; unlike prior DPR1 figures, this series requests denser responsive photography. Do not infer a percentage performance improvement from different profiles/server/cache/content or call these field p75/CWV/INP passes. Actual photo quality/payload, hosting/compression/proxy/cache and physical devices need verification. Native no-store media policy remains; no untested caching/ACL relaxation or image recompression was introduced.

Forced-visible populated homepage scans at 375/1440 retain **five known contrast nodes each** (4.4:1 dark captions and 4.11:1 grey-on-sand vs 4.5:1). There are no new signature matches, but these remain **open P2 accessibility findings**. Approved palette/layout/fonts/motion are unchanged. Automated scans and selected keyboard checks are partial evidence, not full WCAG conformance. Owner should approve minimal contrast remediation separately and retain the historical CLS/LCP gate until actual staging/devices/field evidence resolves it.

## Release go/no-go and limitations

Application regression/staging compatibility is **GO for draft review**. Production deployment is **NO-GO** until actual production engine/major/topology, HTTPS/canonical/proxy/CDN/headers, private durable mount/permissions, selected session/cache/broker, independently recoverable off-host backups/keys/RPO/RTO, worker supervision/cron/leader/monitoring, genuine crew/content/legal/pricing/contact/rights and responsible owner approvals are established. Physical iPhone/Android/Safari/assistive technology, field CWV/INP and actual provider/DNS/Search Console/inbox evidence are not available. Production can remain mail-disabled; no external send or service registration is required to claim this milestone complete.

Security downgrade is a **stop condition**: MySQL down/re-up preserves users but discards inactive/setup/epoch evidence and reactivates defaults. Complete backup recovery retains disabled state. Use forward repair/maintenance and explicit recovery/state reconciliation; never an automatic migrate:rollback/older-auth deploy. Already-running requests/accepted provider calls and previously downloaded photographs cannot be recalled. The final runbooks specify these boundaries rather than treating rollback as universally reversible.

Reproduce with [STAGING_SETUP.md](STAGING_SETUP.md); exact staff tests in [STAFF_SECURITY_STAGING.md](STAFF_SECURITY_STAGING.md); procedures in [BACKUP_RESTORE_RUNBOOK.md](BACKUP_RESTORE_RUNBOOK.md) and [DEPLOYMENT_RUNBOOK.md](DEPLOYMENT_RUNBOOK.md); consolidated launch checklist in [PRODUCTION_READINESS.md](PRODUCTION_READINESS.md#phase-3f-release-decision--13-november-2026). All generated secrets/accounts/schemas/private media/session/handoff/browser-profile resources are removed after evidence collection; only owned staging processes/container are stopped. Existing application data/photography/configuration remain untouched.

## Phase 3F complete changed-file manifest

Generated against reviewed main `32e11b6`, including new files. Homepage source/immutable fixtures/assets and dependency locks are absent because they are unchanged.

- `AGENTS.md`
- `app/Http/Controllers/Auth/NewPasswordController.php`
- `app/Support/SecurityHeaders.php`
- `config/session.php`
- `docs/ACCESSIBILITY_AUDIT.md`
- `docs/BACKUP_RESTORE_RUNBOOK.md`
- `docs/DEPLOYMENT_RUNBOOK.md`
- `docs/FEATURE_ROADMAP.md`
- `docs/PRODUCTION_READINESS.md`
- `docs/SECURITY_AUDIT.md`
- `docs/STAFF_SECURITY_STAGING.md`
- `docs/STAGING_SETUP.md`
- `docs/VALIDATION.md`
- `docs/evidence/PHASE3F_PERFORMANCE.json`
- `docs/evidence/PHASE3F_STAGING_QA.json`
- `resources/css/app.css`
- `tests/Browser/communications.cjs`
- `tests/Browser/homepage-performance.cjs`
- `tests/Browser/journal-cms.cjs`
- `tests/Browser/media-foundation.cjs`
- `tests/Browser/phase3f-security.cjs`
- `tests/Browser/phase3f-visual.cjs`
- `tests/Browser/portfolio-cms.cjs`
- `tests/Browser/readiness-journeys.cjs`
- `tests/Browser/services-packages.cjs`
- `tests/Browser/site-settings-content.cjs`
- `tests/Browser/testimonials-faqs.cjs`
- `tests/Browser/wedding-stories.cjs`
- `tests/Feature/OnboardingSecurityTest.php`
- `tests/Staging/mysql-backup-restore.php`
- `tests/Staging/mysql-readiness.php`
- `tests/Staging/mysql-restore-fixture.php`
- `tests/Staging/mysql-staff-security.php`
- `tests/Staging/phase3f-operations.php`
- `tests/Staging/phase3f-runtime.py`
- `tests/Staging/phase3f-staff.php`
- `tests/Staging/seed-admin-crew.php`
- `tests/Staging/seed-browser.php`
- `tests/Staging/seed-homepage-cms.php`
- `tests/Support/mysql-prior-login.php`
- `tests/Support/phase3f-guard.php`
