# Navigation audit — Phase 3E.2

**Current homepage follow-up (11 November 2026):** the dynamic CMS milestone supersedes the historical E2 demo-slot treatment below. The seven static story/package controls and three illustrative reviews are removed; eligible records independently populate the existing slots through their normal publication/consent rules. The owner approved up to three matching Selected Work collection cards. No demo-to-record name matching, factual approval or application content seeding occurred. The remaining fixed claims/contact/legal/rights decisions still apply. See [current mapping and verification](HOMEPAGE_CMS_INTEGRATION.md).


## Plan, provenance and owner decision

10 November 2026 MYT. PR #12 merged at 14:52:28 MYT; fetched main `75ee6a6c0878173443f0ae94ad728ea2d5c9aae9`. GitHub has no submitted formal review record; merge is verified. Fresh branch: `feature/phase-3e2-navigation-content`. Read the existing rules, homepage/performance/final-QA/production/validation reports and public routes before implementation.

Audit rendered public anchors/forms/buttons, registered destinations, CMS visibility/withdrawal and configured/cleared contact/legal states. Inventory each original demo separately. Reuse justified existing actions; do not infer real client/package identities from static demo copy. The owner explicitly selected **keep unapproved demos inactive** in this chat. Seven story/package destinations therefore remain owner content decisions, rather than guessed links to unrelated listings or made-up detail records.

Capture the unchanged Phase 3E.1 homepage before modification, retain its original/performance contracts and photographic references, and measure a matching isolated local baseline. Implement only justified destination/availability/accessibility changes, then verify full PHP/build/Blade/Pint/diff, CMS visibility, Chromium/Firefox navigation, enquiry/package flows, photographic comparisons and comparable transfer. No approved copy, imagery, publication state, actual customer data or production configuration is changed. No DNS, live email, merge, deployment or environment publication.

## Original eight demo links

| ID | Location / original label | Evidence and resolution |
| --- | --- | --- |
| H01 | Hero secondary strip: Enquire on Whatsapp | Repaired: uses the existing SiteContent WhatsApp resolver, never a newly invented number. Explicitly unavailable if configuration is cleared. Preserve new-tab security attributes. |
| H02 | Featured “A garden akad in Kluang”: Read the full story | Static illustrative Aisha & Rayyan / 14 March 2026 copy, no verified published story identity. Inactive pending owner content/destination approval. |
| H03 | Story card 01: Pre-wedding by the Mersing coast | Static Mersing / 2 February 2026 demo, no explicit CMS mapping. Inactive pending owner approval. |
| H04 | Story card 02: same repeated heading/date | Different stock photo, no verified matching published story. Inactive pending owner approval. |
| H05 | Story card 03: same repeated heading/date | Different stock photo, no verified matching published story. Inactive pending owner approval. |
| H06 | Package row 1: Essential / RM 1,880 | Static illustrative price/inclusions; not evidence of a published typed package. Inactive pending owner pricing/content/target approval. |
| H07 | Package row 2: repeated Essential / RM 1,880 | Duplicate demo, not a second verified package. Inactive pending owner approval. |
| H08 | Package row 3: repeated Essential / RM 1,880 | Duplicate demo, not a third verified package. Inactive pending owner approval. |

An actual published record with a similar name is insufficient evidence that the static photo, date, wording and price describe it. No automatic name/slug matching or new CMS mapping is introduced. Existing real Portfolio/Stories/offering/Journal navigation continues to use current visibility policies.

Initial read-only local visibility check: zero currently visible Portfolio, Stories, offerings, Testimonials and Journal records. This is the development snapshot, not a production claim. It supplies no real target for the seven demos. The original public routes are registered; old `frontend/welcome` and static service templates are not the active CMS listing routes and are excluded from rendered-route findings.


## Final implementation and scope

**H01 is repaired; H02–H08 are explicitly inactive under the owner’s decision.** No active rendered anchor has an unexpected empty destination in the audited states. Inactive demos keep original text, classes, photos, crops and hover effects, but have **no href**, `role="link"`, `aria-disabled="true"`, `tabindex="0"`, an explanatory native `title`/`aria-description`, a not-allowed cursor and a visible keyboard focus outline. Story cards receive distinct descriptive accessible names. Enter leaves the page unchanged; the seven controls are reachable in actual Tab order. Native tooltip presentation on physical touch/screen-reader platforms remains an owner/manual check; this is not a full accessibility-conformance claim.

No similarly named record automatically activates a demo. Supplying an approved real destination and matching copy/photo/date/price requires a separate explicit source/contract review. Active WhatsApp reuses SiteContent’s existing resolver and preserves `noopener noreferrer`; clearing the number makes the hero action unavailable. The pre-existing closing WhatsApp guard is retained, not redesigned. No outbound WhatsApp message or ownership check was performed.

Additional confirmed corrections: all six configurable homepage CTAs and the shared editorial CTA retain their selected registered path but become inactive when its legal policy is unpublished/unsupported/not yet effective. Legal Markdown uses a dedicated escaped CommonMark link renderer with the same availability rule, preserving its label/formatting and immutable saved source. Publication activates those links without rewriting owner content. The existing sanitizer/path allowlist and server-side legal visibility remain enforced. Journal image/read-more links and offering explore/enquiry actions gain contextual accessible names only. No new CMS, mapping heuristic, route, migration or business rule is added.

## Rendered interactive inventory and validity

[NAVIGATION_QA.json](evidence/NAVIGATION_QA.json) contains every rendered anchor, form action and button label in the three crawled publication states, plus disabled exceptions and resolved destinations. This is a **synthetic regression inventory**, not a claim that those fixture stories/prices/policies are actual business content. The owner source inventory is separately recorded in CONTENT_APPROVAL_CHECKLIST.md.

| Area | Verified behaviour |
| --- | --- |
| Header/mobile/footer | Registered core destinations and Login are reachable; native/fallback menu opens, closes with Escape and reaches Packages. Hidden menu anchors are audited as well as desktop links. |
| Homepage | Eight original entries H01–H08 accounted for; seven owner-approved inactive exceptions are enumerated above. Existing portfolio/story/service/package/contact CTAs retain their exact default routes. |
| Portfolio/Stories | Only published eligible cards/adjacent/related links are emitted. Draft and withdrawn detail URLs return 404; private preview routes remain guest-restricted. |
| Services/Packages | Typed public detail/related/enquiry destinations and published-package preselection work; a submitted isolated enquiry retains its server-generated package snapshot and status new. No booking or live acknowledgement occurs. |
| Testimonials | Only visible real relationships are linked; withdrawn package links disappear while the consent-backed testimonial remains visible. Private identities/notes/consent markers do not enter public HTML. |
| Journal | Published article routes and typed related targets work; withdrawing the target removes contextual link/label while retaining the source article. Cover/read-more accessible names include the public article title. |
| Contact/WhatsApp/social | Form action/consent and meaningful local fragments work. A separate normal local-middleware smoke returns 419 for missing/invalid CSRF tokens and 302 + success feedback for a valid synthetic submission; testing-mode browser success alone is not used as CSRF proof. External URI scheme/WhatsApp-number shape/opener attributes are checked; external account identity, mailbox/phone ownership and live sends are not verified. |
| Legal/consent | Unpublished policies have no active CTA/Markdown/footer destination and return 404. Approved current policies become linked. Existing analytics consent rules remain; no tracking/email was enabled. |

## Regression results

- Baseline **303 PHP tests / 2,517 assertions**; final **314 / 2,759**, all previous suites retained. New navigation/publication-state, escaped-renderer/private-target, unchanged-source and exact contract checks pass. The separate local CSRF smoke also passes.

- Browser: **6,259 link/journey checks**, **140 page/viewport combinations** (70 Chromium + 70 Firefox; ten public routes at 320/375/390/768/1024/1440/1920px), no failures/JavaScript errors/overflow. These are repeated link-level checks, not thousands of distinct test cases. Published graph reaches **22** URL variants, policy publication **23**, withdrawal **13** (58 route observations across states, not 58 distinct pages).

- Retained homepage acceptance: **22 checks** including mobile menu, no-JavaScript visibility, keyboard Contact, valid isolated enquiry, crop-aware source pixels and WebP/JPEG negotiation. Five final console/network/overflow profiles and mobile/desktop automated accessibility scans are recorded in the evidence; incomplete/manual rules remain explicitly limited.

- Full Vite build, Blade compilation/compiled PHP and source PHP syntax, repository-wide Pint and whitespace checks pass. Live delivery remained off. No dependency or private-media ACL changes.

## Visual and performance preservation

Original `homepage-approved.json` and the **entire Phase 3E.1 performance-change contract are unchanged**. A separate `homepage-navigation-changes.json` enumerates exactly eight default navigation-attribute changes, applied after the performance contract. The existing preservation suite compares every remaining node/copy/class/attribute; it does not regenerate or broadly suppress differences. Default policy/CTA helper rendering otherwise retains the original hrefs.

Both the pre-change optimized reference and all earlier references are retained. At 375/768/1440px, **307 main/header nodes** retain geometry and all **six photographic main/header screenshot comparisons are pixel-identical**. The focus-only CSS does not change the resting design. Original offline failed-resource references remain historical and their Phase 3E.1 documented placeholder differences are not rewritten.

| Profile / cache | Before total KB median | After total KB median | Image KB before → after | LCP median ms before → after | Completed before/after |
| --- | ---: | ---: | ---: | ---: | --- |
| 1440px / cold | 515.6 | 518.0 | 93.5 → 93.5 | 648 → 868 | 3/3 → 3/3 |
| 1440px / warm | 363.4 | 365.7 | 40.4 → 40.4 | 204 → 176 | 3/3 → 3/3 |
| 390px / cold | 515.7 | 518.0 | 93.5 → 93.5 | 2472 → 2340 | 3/3 → 3/3 |
| 390px / warm | 363.4 | 365.7 | 40.4 → 40.4 | 1704 → 1764 | 3/3 → 3/3 |

The total increase is about **0.45%** (roughly 2.3KB, explanatory navigation attributes plus an 80-byte focus CSS increase). Image transfer, responsive sources/crops/priority/lazy loading and application JavaScript are unchanged. Three cold/warm pairs per profile use the existing lab method; full ranges/FCP/TTFB/CLS are in the evidence. Timing variability is not a causal LCP improvement/regression or field-CWV claim. All recorded matching loads complete without failed requests/console errors.

## Owner and launch decisions

Approve authentic destinations/content for H02–H08 and the exact items in CONTENT_APPROVAL_CHECKLIST.md before enabling them or replacing approved copy. The WhatsApp number is only reused consistently, not externally verified. Existing production/backup/legal/rights/real-device/Search Console gates in PRODUCTION_READINESS.md remain. No actual studio content, customer data, DNS, production settings, live email, deployment or merge was changed.

Raw reports, photographic references and logs are outside Git under `/workspace/tooling/navigation-content/`. The guarded seed-navigation helper requires testing mode, explicit QA opt-in and the fixed disposable readiness SQLite path. Its publication/withdrawal operations affect only synthetic fixtures, never application/customer data. Firefox uses a private profile with only the supplied environment proxy CA imported; TLS verification is not disabled.
