# Dynamic homepage CMS integration

## Pre-change audit and plan — 11 November 2026 (MYT)

Base: fetched `origin/main` at `52e385d`; PR #13 (Phase 3E.2) merged 10 November 2026 at 16:25 MYT. Fresh branch: `feature/homepage-dynamic-cms-integration`. No changes to application/customer records, production, mail fuse, booking rules, schema or media ownership are authorised here. Synthetic fixtures use an isolated SQLite database/private volume only.

The owner explicitly approved adding **up to three matching collection cards** to Selected Work, which currently has no cards. This is a bounded addition inside an existing section, using the existing homepage story-card classes, not an extra section or a generic interior component.

| Existing placement / capacity | Source → authoritative fields | Eligibility / order | Integration and empty state |
| --- | --- | --- | --- |
| Hero, at-a-glance, philosophy | SiteContent / Website Content; existing fixed stock imagery | Existing approved revision and settings rules | Unchanged; editorial imagery is not attached to a client record. |
| Featured wedding story / 1, plus existing secondary photograph | WeddingStory: title, excerpt, couple_names, location, event_date, cover; real detail route | visible(), editorialOrder(); first eligible story; metadata only through corresponding show_* flags | Replace demo prose/images/link together. Use a distinct attached secondary photo only if present. Collapse empty section; no fabricated couple/services/quote. |
| Selected Work / **0 before, up to 3 approved now** | PortfolioCollection: title, description, category, cover, location; real detail route | visible(), editorialOrder(); three distinct collections | Add matching existing three-card grid before existing Portfolio CTA. No grid when empty. Location only with show_location. |
| Wedding Stories / 3 | WeddingStory: title, excerpt, location/date, cover; real detail route | Same four-record bounded query as featured placement; remaining three, no repeated record | Existing card classes, numbering, hover/overlay, sizes and grid retained. Empty group omitted, heading and index CTA retained. |
| Investment / 3 rows (not three columns) | Offering where kind=package: name, excerpt, description, price_mode/base_price/currency via priceLabel(), publicUrl() | visible(), editorialOrder(), limit 3 | Existing row markup retained. All four pricing modes use OfferingPrice; hidden/quotation amounts never rendered. Existing detail page supplies preselected enquiry workflow. No demo prices/rows when empty. |
| Coverage / 6 editorial places | Existing SiteContent copy | Existing fixed content rules | Geographical/editorial content, not service cards. Do not force Services into this grid. |
| Kind words / 3 alternating image/quote positions | Testimonial: review, public identity/detail flags, optional genuine rating; cover/clientPhoto only when opted in | visible(), editorialOrder(), limit 3 | Existing quote/figcaption/grid classes retained. No stock image associated with a client. Omit photo node when neither photo is permitted; keep its grid position. No fabricated quote/identity/rating when empty. |
| Closing CTA, header/footer | Existing SiteContent/settings/registered destinations | Existing availability and WhatsApp guards | Unchanged. |
| Services / Journal / FAQ | Offering kind=service / JournalArticle / Faq | Existing interior controllers/scopes | No compatible existing homepage placement. Leave existing routes intact; future extra sections require owner approval. |

## Architecture and verification sequence

1. Establish full PHP baseline and capture original loaded-photo main/header screenshots before integration. Keep the three original fixtures byte-for-byte.
2. Add HomepageContentService using existing visible/editorial scopes, bounded eager loading and explicit public presentation arrays. No new publication authority, persistent cache, JavaScript API, tables or raw models in public JSON.
3. Add backend tests for eligibility/order/capacity/privacy/pricing before Blade integration; reuse publication managers for fixtures.
4. Integrate existing markup incrementally. The only structural differences are the owner-approved Selected Work grid, safe empty groups, optional privacy fields/photo nodes and removal of demonstration content.
5. Add a separate, exact empty-state DOM contract after the immutable E1/E2 contracts, plus populated card contracts against the original component classes. Do not replace baselines or ignore whole sections to pass comparisons.
6. Run full regression/build/Blade/PHP/Pint/diff checks; Chromium/Firefox at all seven required widths; keyboard, no-JS, publication/withdrawal, derivative ACL, pricing/enquiry, axe and cold/warm/full-scroll laboratory observations. Compare original references and document intentional content/height differences separately from preserved styling.

Public responses and client photographs must retain no-store revocation. PublicMediaAccess remains the sole derivative policy. Existing privacy flags do not sanitize free prose or photographic alt text: Admin must review those before publication. No external cache can recall a previously downloaded copy.

Results, exact mapping and operator instructions will be appended after verification.
