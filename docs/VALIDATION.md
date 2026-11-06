# Public website validation — 6 November 2026

- `composer test`: 43 passed, 122 assertions. Includes the original 25 tests plus page rendering/metadata/navigation, known/unknown services, valid enquiry persistence and consent, invalid submissions, spam honeypot, rate limiting, no public enquiry endpoint and no unconfigured email sending.
- `npm run build`: passed. `php artisan view:cache` and `git diff --check`: passed.
- Chromium: all eight public routes at 320, 375, 768, 1024, 1440 and 1920px (48 combinations) returned 200, had a single H1 and no horizontal overflow. No page JavaScript exceptions observed. Screenshots reviewed for About desktop and Contact mobile; interior hero and mobile button contrast corrected.
- Browser interactions: mobile dialog opening and navigation; portfolio filtering, lightbox, keyboard next, zoom, Escape; FAQ search, empty state and accordion passed. DOM assertions wait for Alpine updates.
- Real browser contact submission passed using actual CSRF token; success appeared and no email was sent. The single synthetic local record was removed afterward. Automated tests use isolated in-memory SQLite.
- Homepage template is byte-for-byte unchanged in Git; original assets and custom rules are retained. Shared navigation destinations and mobile menu contrast/fallback corrected; optional CDN animation initialization guarded. A pixel baseline comparison of the original homepage was not performed.

Not validated: live email delivery, CMS/admin permissions, real story/collection publishing, production deployment, booking availability conflicts, comprehensive WCAG audit or Core Web Vitals. These capabilities are unfinished. Swipe support is implemented but has not been checked on a physical touch device. External font/image availability remains a deployment dependency inherited from the existing design.
