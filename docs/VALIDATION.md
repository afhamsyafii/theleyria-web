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
