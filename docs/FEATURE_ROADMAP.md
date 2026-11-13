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

## Phase 3B.2 — portfolio CMS and public integration

Based on reviewed main 0f72e12 (merged PR #3). Implemented backend portfolio/category management and approval/version/reference rules first; validated the backend before adding the admin builder and public integration.

Complete: draft/published/archived workflow; manual Admin publication and timestamp scheduling; category management; cover/gallery/social-image selection from the established approved media library; caption/emphasis/order editing with drag and accessible buttons; private saved previews; audit history; real dashboard portfolio counts; CMS-backed paginated listing and active/nonempty category filters; collection detail/related/adjacent pages; responsive approved derivatives and existing lightbox keyboard/zoom/swipe controls; SEO/canonical/Open Graph/ImageGallery metadata and XML sitemap; historical slug redirects and tombstones; no-store revocation on pages and derivative requests. Homepage and existing assets remain unchanged. Public sample portfolio cards are replaced with published collections or an honest empty state.

Next: Phase 3B.3 Wedding Stories CMS with structured editorial blocks and a real published-story resolver added to PublicMediaAccess. Stories remain the existing empty public page. General website settings, notifications and other Phase 3C/D modules remain outside this milestone.


## Phase 3B.3 — Wedding Stories CMS and editorial storytelling

Base verified: PR #4 is merged into main at 854ca46. Work is isolated on `feature/admin-phase-3b3-stories`. Backend/category/publication/reference rules were validated before adding the builder; the builder and public rendering were then validated together with isolated browser fixtures.

Complete: additive story/category/block/attachment/slug tables; optimistic editing and audited CRUD; Editor drafts and Admin privacy/content approval; version-1 structured text, photograph, pair, triple, image/text, film, quote, gallery and divider blocks; drag and keyboard ordering, duplicate/remove, captions, existing approved-media picker, unsaved guard and saved private previews. Publication includes Draft, Scheduled, Published and Archived with MYT input/UTC storage and query-time due visibility. Privacy flags default off. No enquiry or booking records are reused as public copy.

Public `/stories` and `/stories/{slug}` now render approved CMS content, featured cards, active category filters, pagination, editorial compositions, consent-loaded films, existing lightbox, related/adjacent stories, reciprocal portfolio links, canonical/social/BlogPosting metadata and sitemap entries. Real story attachments and owner foreign keys extend PublicMediaAccess without exposing masters or making image approval sufficient for publication. Portfolio and story withdrawal are independent, including shared photographs. Homepage source, photography and booking/enquiry rules are preserved.

Next: Phase 3C services/packages/testimonials/FAQ/blog management, followed by Phase 3D settings, notifications, broader SEO and final administration QA. Owner-provided approved content/legal copy and production infrastructure checks are still required. This branch is for review; no merge or deployment is included.


## Phase 3C.1 — Services and Wedding Packages CMS

Based on updated main b2796d0 after merged PR #5; implemented on `feature/admin-phase-3c1-services-packages`. Backend CRUD/publication/reference/price rules and two independent-process edit races were validated before admin/public integration.

Complete: shared typed offering schema, type-scoped categories and reserved slugs; ordered features/inclusions/deliverables/exclusions; approved cover/supporting photography; Editor drafts, saved private previews and Admin-approved MYT scheduling/publication; decimal MYR/SGD pricing with exact/starting/quotation/hidden modes; reusable Admin-managed add-ons; related services, portfolios and stories; search/filter/pagination, picker, image ordering, validation and unsaved guards. Public listings/details keep the existing heroes, typography, palette and editorial components. Packages have a responsive two/three-item comparison and quotation CTAs; only configured published content is shown.

Contact retains existing required fields, consent, honeypot and throttling. Optional typed service/package selections are preselected from CTAs, revalidated when submitted and stored with server-built historical names/displayed prices. Deletion nulls the optional relationship without changing the snapshot or existing customer fields. No quotation calculation, currency conversion, booking/date confirmation, payment or customer communication is introduced. Media masters, independent portfolio/story publication, homepage/assets and calendar/capacity logic are preserved.

Next: Phase 3C.2 / 3C.3 per the approved roadmap; they are not started here. Broader content/settings/notifications and deployment review remain later work. Owner-approved real offerings, prices, inclusion wording and imagery permissions are still required; this branch is for draft PR review only.


## Phase 3C.2 — Testimonials and Central FAQ Management

Based on main 6d764f9 after merged PR #6, on `feature/admin-phase-3c2-testimonials-faqs`. Backend consent/publication/reference/category/answer/placement rules and two process races passed before admin/public integration (21 tests / 169 assertions at that milestone).

Complete: staff testimonial/FAQ CRUD, searchable/filterable/sortable/paginated lists, Admin drag/keyboard ordering, category management, approved media picker, privacy flags, saved private previews, unsaved guards, audit/version checks, Admin approval and MYT scheduling. Testimonials require recorded client permission; identities/details/photos default private and genuine ratings are optional. Consent withdrawal also withdraws publication without requiring image reapproval, preserving shared-owner delivery rules.

Central versioned Markdown FAQ answers support paragraphs, lists, emphasis and safe index-page links. Immutable anchors, active categories, instant full-catalogue question/answer search, category filters, native keyboard accordions, pagination, loading/error/empty states and no-JavaScript GET fallback extend the existing FAQ design. Service/package placements reuse the same records; withdrawal or deletion of any linked offering hides that FAQ everywhere until its context is safe/reviewed. Testimonial components extend About and related service/package/portfolio/story detail pages without a new public page or carousel. Homepage source/assets, enquiry behaviour, pricing/snapshots and booking logic are preserved.

No invented client reviews, consent, ratings or new answers are imported/seeded into the application. The existing homepage's clearly labelled illustrative section stays untouched; CMS testimonials are integrated only into the interior pages above. Normal metadata and sitemap paths remain; no FAQ rich-result markup is emitted following current Google retirement guidance. Journal/Blog and Phase 3D are not started. Owner-approved live content and production infrastructure/accessibility checks remain release work. No automatic merge or deployment is included.

## Phase 3C.3 — Journal and Blog CMS

Base: freshly fetched main f87ae72 after confirmed merge of PR #7. Feature branch: `feature/admin-phase-3c3-journal`. The route/schema plan was recorded in JOURNAL_ARCHITECTURE.md before implementation. Backend validated first (17 initial tests), then the shared editor/admin experience and public integration.

Complete: additive article/category/block/media/slug/relation entities; transactional versioned CRUD and audit; Editor drafts and Admin review/content/author approval; MYT scheduling; safe media references and independent owner delivery. Reused Stories block validator, rendering, editor controls, film parser and lightbox, plus the existing CommonMark dependency for safe rich text. Journal adds rich text, bullet/numbered lists and typed content links to the nine existing layouts. Categories refuse in-use deletion; future block versions are preserved read-only.

Public `/journal` and `/journal/{slug}` use existing interior typography, spacing, palette, responsive images and restrained motion. Featured/latest cards, public-field search, category filtering, pagination, approved author/bio/date/reading time, related services/packages/portfolio/stories/articles, adjacent navigation, enquiry CTA, canonical/social/BlogPosting metadata, current sitemap and reserved-slug redirects are integrated. Interior footer links Journal; the approved homepage/primary header/assets, enquiries/snapshots/pricing and booking/capacity rules remain intact.

No fabricated content/authors, newsletters, automatic article publishing or unrelated Phase 3D features are introduced. Remaining release work: owner-authored authentic content/permissions and attribution review, production database/cache/HTTPS/crawler verification, physical-device/full accessibility/performance audits. Draft PR is for review; no merge/deployment is included.

## Phase 3D.1 — Website Settings and Structured Page Content

Based on freshly fetched main c8ace80 after PR #8 was confirmed merged (7 November 2026). Feature branch `feature/admin-phase-3d1-site-settings`; inventory/schema plan recorded before implementation in SITE_CONTENT_ARCHITECTURE.md. Settings foundation passed 13 tests before page integration; page/revision/security checks followed before browser mutation QA.

Complete: typed approved settings groups, role policy, safe public contact/social/brand values, Super Admin SEO/verification/robots/GA4/GTM identifiers, version-based caching and audited concurrent edits. Shared private media storage now supports deliberate current brand/page social owners with real FKs, approval, historical deletion protection and next-request revocation. Fixed page keys map existing homepage/About/Experience/Contact/landing/shared CTA slots without a generic builder. Drafts/previews, immutable history, Admin approval, publication, core fallback restoration and reviewed reversion preserve existing routes and content. Legal Privacy/Terms/Cookie documents use safe structured sections, effective dates and published-only routes/footer/sitemap.

Public layouts retain their typography/tokens/assets/components. Specific CMS metadata takes precedence over globals; canonicals are restricted to registered page paths and existing dynamic canonical/sitemap logic stays intact. Analytics is off by default and requires owner-approved Privacy/Cookie policies plus visitor consent; all private/admin previews are excluded. Refusal/withdrawal stop further loading and remove known first-party analytics cookies. Public contact settings do not alter form validation, enquiries, historical offering snapshots or bookings.

Pre-change homepage main/header baselines exist at 375/768/1440px. The integrated no-override result has identical DOM attributes and pixel-identical screenshots; CI includes a source-of-truth structural/copy/asset/motion snapshot. The original footer's empty social links/repeated labels are deliberately corrected, so full-footer identity is not claimed. Existing placeholder contact details remain legacy fallbacks until approved configuration; blank saved optional contact fields hide them.

Remaining: owner-authored authentic settings/legal/editorial review, production engine/cache/crawler/consent/tag configuration, physical devices and complete accessibility/performance audits. Phase 3D.2 notifications/email delivery, payments, redesign and deployment are not included. No automatic merge, force push or environment publication.

## Phase 3D.2 — Transactional communication and notifications

Started from refreshed main `1671558` after confirming PR #9 merged (7 November 2026 MYT), on `feature/admin-phase-3d2-communications`. The event/outbox design was recorded before code in COMMUNICATION_ARCHITECTURE.md. Foundation validated before integrating existing business transactions; workflow checks preceded admin and Chromium QA.

Implemented: private versioned routing, seven fixed controlled templates with immutable approvals/history, encrypted reviewed delivery snapshots, durable deterministic events/outbox, after-commit dedicated queue, transactional worker claims, bounded transient retries, ambiguous-outcome review, safe errors/history, expiry/retention and terminal early redaction. New enquiries, actual booking confirmation/releases, assignments and MYT reminder generations integrate with the existing booking locks and historical offerings. Native concise staff notifications support counts, filters, read/unread and preferences; Editors see only draft/synthetic template tools. Manual customer messages require approved template, actual recipient/purpose/message review and explicit confirmation; no free-target/bulk sending.

Homepage main/header DOM and pixel baselines remain identical at all three recorded widths. Earlier modules, private media and booking rules are preserved. No customer messages, real provider tests, marketing, WhatsApp, quotes/payments, automatic bookings, merge, deployment or environment publication occur here. Remaining: owner-approved wording/routing/contact facts, verified sender domain/provider, separate authorised controlled live test, supervised queue/cron, metadata/privacy retention decisions and deployment-specific database/infrastructure/device/accessibility verification. See COMMUNICATION_OPERATIONS.md and VALIDATION.md.

## Phase 3D.3 — Stabilisation and production-readiness audit

Base freshly fetched `f86c9e8` after verified merge of PR #10; branch `feature/phase-3d3-production-readiness`, 10 November 2026 MYT. A written audit plan/risk register preceded code. Scope is security/privacy/integrity, production-equivalent database checks where feasible, measured lab performance, accessibility/SEO and operational recovery evidence; no redesign or production enablement.

Implemented compatible advisory fixes; uniform/rate-limited reset responses, bounded signup, native session-password invalidation, production-secure cookie defaults and Host enforcement; pre-binding admin capabilities; staged headers with private error/indexing controls; extension validation and safe logging/audits. Profiled template/notification row lookups are batched. Unused Axios bootstrap/TinyMCE references are removed. Footer contrast/interior reflow and meaningful homepage head metadata/pagination canonicals have focused regression evidence.

Added guarded executable MySQL staging fixtures (seventeen independent-process races including deadlock retry; fresh/populated migrations, exact decimal/MYT, FK rollback and real synthetic DB/private-media/key restore), expanded Chromium/Firefox workflows, axe/manual checks and browser lab measurements. Existing photography, CMS visibility/ownership, snapshots, booking singleton/capacity and communication approval/fuse remain preserved.

Phase completion is an audit/remediation deliverable, **not a declaration that launch is safe today**. Remaining gates include the original heavy homepage photo transfer and empty enquiry-strip CTA, actual production major version/infrastructure/recovery configuration, owner-approved content/legal/rights/retention, physical/assistive-device checks and separate authorised sender/provider/Search Console verification. See FINAL_QA_REPORT.md and PRODUCTION_READINESS.md. No merge/deployment, live email, external registration, production configuration or environment publication occurred.


## Phase 3E.1 — Homepage performance and frontend remediation

Implemented for owner review on a fresh branch from merged PR #11. Same-photo responsive provider delivery, explicit crop-aware sizes/intrinsic dimensions, selective priority/lazy loading, unused resource cleanup, Contact enquiry-strip destination and no-JavaScript content fallback are complete. Original fixture/photography/design remain, with an explicit attribute contract and retained photographic/offline comparisons rather than regenerated baselines. Repeated cold/warm lab and full-scroll results, regressions, rights/network limitations and remaining eight demo destinations are recorded in HOMEPAGE_PERFORMANCE.md. Production/recovery/legal/real-content/physical-device/field checks remain owner/operator gates; no automatic merge, deploy or live email.


## Phase 3E.2 — Final navigation/content/user journey readiness

Implemented from merged PR #12 for owner review. The real WhatsApp action is repaired; the owner selected explicitly inactive treatment for the seven unapproved story/package demos. Public CTAs/legal references no longer activate unpublished policies; stored copy and existing publication/consent rules remain. Contextual accessible names and inactive keyboard focus were corrected without redesign. Public graph/withdrawal, enquiry/package snapshot, normal CSRF, Chromium/Firefox responsive and exact photographic/performance checks pass. NAVIGATION_AUDIT.md records every original link and CONTENT_APPROVAL_CHECKLIST.md lists exact factual/rights/price/legal decisions. No new CMS, guessed mappings, production publication, deployment or live email. Authentic targets/content and existing production gates remain owner/operator work.

## Dynamic homepage CMS integration — 11 November 2026

Based on refreshed main `52e385d` after confirmed merge of Phase 3E.2 PR #13. Branch `feature/homepage-dynamic-cms-integration`. A written section inventory preceded backend implementation; the owner separately approved up to three matching collection cards in the existing Selected Work section, which previously contained no grid.

The homepage now reads existing visible/editorially ordered PortfolioCollection, WeddingStory, Offering packages and consented Testimonial records through a bounded, eager-loaded service. Original presentation classes, fixed photography, type/palette/motion, existing package-to-Contact historical selection and all publication/media/permission rules remain. One featured story and three other stories are distinct; three packages/reviews/collections are maximums, not placeholders. Demo clients, reviews and prices are removed. Services/Journal/FAQ have no compatible home placement; no new sections, duplicated CMS or publication authority are introduced.

Original approved/E1/E2 contracts and photographic references remain unchanged. Separate exact empty-state and original populated-class tests explain intentional missing groups and the approved Portfolio addition. Existing contrast findings are explicitly retained for owner accessibility review under the no-colour-change requirement. Detailed verification, actual dynamic image cost and remaining owner/production gates are in HOMEPAGE_CMS_INTEGRATION.md and VALIDATION.md. No actual client content, production publication, live email, merge, deployment or environment publication is included.


## Crew photograph, staff management and navigation — 12 November 2026

Implemented on `feature/admin-users-navigation-crew-image` from fetched main `18fcc99` (merged homepage CMS PR #14 plus subsequent owner layout/indentation commit). Audit/section/permission/navigation inventory preceded code; owner changes and approved homepage remain preserved.

- A: optional About Behind the Camera crew slot through existing private Media Library and immutable Website Content drafts/previews/approval/reversion. Natural-ratio responsive derivatives; current-owner/no-store approval/revocation, shared ownership and historical deletion protection retained. No stock crew or new owner registry.
- B: Super Admin-only staff search/list/filter/pagination/details/create/edit/status/role/setup-revocation and central read-only permission matrix. Native auth/reset tokens and private console handoff, no invitation email. Current-password/review/version guards, independent staff transaction lock, fresh actor check, last-ready-owner/self-lockout controls, security epoch/session/remember revocation and background recipient revalidation. Staff deletion is prohibited; ownership/history remain.
- C: eight real-route, Gate-filtered expandable navigation groups with keyboard/aria/current-page handling and per-user tab persistence; existing admin visual language and mobile layout retained.

Verification, complete file manifest and limitations are in VALIDATION.md. User/role security rollout and recovery are in USER_MANAGEMENT.md; menu hierarchy/extension rules in ADMIN_NAVIGATION.md. Authentic crew publication, production migration/session/major-engine staging checks, physical/assistive-device review, existing homepage contrast/CLS investigation and owner launch gates remain separate. No production deployment, automatic merge, live email, external configuration or environment publication is authorised or performed.


## Phase 3F — Production-equivalent staging and operational verification

Based on freshly reviewed main `32e11b6` after PR #15 merge. Implemented guarded populated staff migration/35 checks and five native preserved logins on MySQL 8.4.13, 22 independent-process MySQL race pairs, authenticated encrypted DB/media/key recovery, actual workspace-local Nginx/FPM workflows and HTTPS database/file-session/onboarding verification. Default live delivery stays disabled; temporary array-only fixture processes test the existing positive delivery gate without changing its contract or contacting providers.

Full PHP/build/static/advisory/Pint/Git checks, existing CMS/customer/booking/communication journeys, 767 responsive browser observations, exact homepage/blank About comparisons and 30 realistic-length synthetic-content lab observations are recorded. Reproduced P2 reset-token/referrer and enlarged-text interior-footer defects are corrected without redesign. Four operational documents plus updated launch/no-go and validation reports provide reproducible setup, backup/key restoration, migration/supervision/scheduler/logging/monitoring/incident/rollback procedures.

Actual host/major/topology, off-host backup/RPO/RTO, supervision/cron/alerts, authentic content/crew/legal/rights, inherited contrast/field performance, physical/assistive devices and separately authorised DNS/provider/search/deployment remain owner/environment requirements. GO for review; production deployment remains NO-GO. No actual customer mutation, production migration/configuration, real email, external registration, merge/deploy or environment publication occurs here.
