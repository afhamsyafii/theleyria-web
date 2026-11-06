# Public website increment

## Implemented

- About, Portfolio, Wedding Stories, Services, Packages, Experience, FAQ and Contact routes.
- Shared interior layout, hero, enquiry CTA and footer; existing homepage header/footer destinations connected.
- Two service detail pages for the photography/film offering already present on the homepage.
- Labelled portfolio visual studies, filtering, fullscreen lightbox, keyboard previous/next, zoom, Escape and swipe controls.
- Searchable FAQ categories and native accordions.
- Contact form with accessible errors, validation, consent, CSRF, honeypot, throttling, private database persistence and `new` status.
- Page-specific metadata and canonical links.

## Content awaiting owner input

Founder biography/portraits, approved real collections and wedding stories, actual prices and inclusions, approved booking/delivery terms and legal policies. Stories currently has an empty state; Packages is quotation-only. Portfolio imagery is explicitly a design preview reused from the homepage.

## Next increments

1. Secure CMS and roles; editable structured content, FAQs, services, packages and workflow steps.
2. Approved portfolio collections and individual collection pages; real story detail pages, publishing and media management.
3. Studio enquiry dashboard/status management, configurable notifications and customer email confirmations; verify delivery before enabling live sending.
4. Availability/calendar conflict checks, journal, real testimonials, approved legal pages.
5. Sitemap, structured data, responsive image pipeline, full accessibility/performance and production security review.

This increment is reviewable public UI and an enquiry storage workflow, not a release-ready CMS or booking system. No automatic date reservation or payment flow exists.

## Phase 3A — administration increment

Implemented on `feature/admin-phase-3a`, based on reviewed `origin/main` merge `cd2a5d3` (PR #1). Added role-protected admin dashboard, real enquiry counts, upcoming weddings, activity summary, private enquiry search/filter/detail/status/notes/assignment/follow-up, audited CSV export, monthly availability cards, manual linked booking confirmations, annual capacity and conflict protection. Existing login/reset/profile is reused; roles are provisioned through `staff:grant`, not public registration. Super Admin/Admin manage business records; Editor has only aggregate overview access until content tools arrive.

Phase 3B remains next: media library, approved portfolio collection publishing and wedding story CMS. Phase 3C covers services/packages/testimonials/FAQ/blog; Phase 3D covers settings/structured content/notifications/SEO and final admin QA. No automatic merge or deployment was performed. See ADMIN_GUIDE.md and VALIDATION.md for operation and tested limits.

## Phase 3B.1 — media foundation

Based on reviewed main d44007b (merged Phase 3A PR #2), implemented on feature/admin-phase-3b. Adds private master/derivative storage, bounded GD/WebP processing, an authorised searchable grid/list library, metadata and approval recording, batch uploads/progress/previews, reusable selection dialog, reference registry and safe deletion/retry. Editor content permissions do not include private business records or media deletion.

This is the first independently validated Phase 3B milestone. Portfolio and story publishing are deliberately not included. Next: Phase 3B.2 collection schema/CRUD, category filtering and public collection detail integration, using this media picker/reference service and an explicit approved/published derivative access policy. Phase 3B.3 then adds structured wedding-story blocks, private previews and publishing. Homepage, public templates and imagery remain unchanged.
