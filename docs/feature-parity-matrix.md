# Feature parity matrix

| Classification | Existing feature | Static outcome |
| --- | --- | --- |
| Retain | Brand, approved home composition, all site routes and base SEO metadata | Preserve screenshots and responsive shell, URL paths, verified assets and public copy. Restore explicit page, sharing and canonical metadata. |
| Convert | Portfolio and wedding stories, covers, featured content and relations | Typed build-time content, checked slug routes and cards, approved responsive media, accessible keyboard/touch galleries and previous/next links. |
| Convert | Services, packages, comparison, add-ons | Display verified inclusions, associations and eligible prices only. Keep selected package links to the enquiry UI. |
| Convert | Journal, approved author, categories and editorial blocks | Markdown and typed block properties, generated routes and a public search index. Preserve safe provider video interactions when present and approved. |
| Convert | FAQs and testimonials | Native details, client-side full approved FAQ search with query state, accessible status and pagination. Only publish consented reviews and specifically approved placements. |
| Convert | Category/search/page query states and former slugs | Generate indexable list pages as needed and maintain compatibility for legacy query URLs. Build redirects from an approved former-slug list and check chains, status and query retention. |
| Convert | Legal revision views, sitemap, canonical and robots policy | Publish effective approved texts only. Generate from the same eligible route manifest. Custom 404 returns a real 404, including unpublished legal/detail routes. |
| Replace | Post-and-store enquiry, validation and success feedback | In-browser validation and an explicit encoded WhatsApp handoff, with verified recipient, service/package and availability context. Promise only that WhatsApp opens. |
| Replace | Public Laravel derivative endpoint and live revocation | Approved WebP/AVIF files with a mapping for public legacy paths where necessary. Rebuild, purge affected URLs and verify withdrawal. |
| Remove | Login, registration, password reset, profiles and dashboards | Exclude from public build. Old routes return 404 unless the owner approves a specific redirect. |
| Remove | Booking and calendar, enquiry CRM, email workflows, staff and audit logs | Keep these separate from the static application. No data export or runtime equivalent. |
| Remove | Admin CMS, private preview/media, Laravel PHP, queues, SQL, and session infrastructure | Repository files and PR review replace public content editing. Generate from eligible inputs without runtime credentials. |
| Requires owner approval | Actual catalogue/prices, contact and WhatsApp, social accounts, tracking, legal copy, media/consent, domain and release | Obtain positive approval; provide documented empty or unavailable state while information is pending. |

## Phase 02 implementation

| Feature | Implemented | Outstanding |
| --- | --- | --- |
| Homepage and fixed routes | Legacy header and homepage section order, local fonts and sample photos, homepage/interior footers, fixed public copy, branded 404 | Loaded-reference review with equivalent approved imagery and publication content. |
| Publications and details | Listings, cards, comparison layout, separate build-time slug routes, structured public details and related content | Approved owner export including media, content aliases and publication ordering. |
| Gallery and video | Responsive cropped images, captions, layout variants, optional explicit provider link | Full keyboard/touch lightbox and click-to-load embed behaviour. |
| Search and queries | Local category/FAQ/journal search with direct URL state, native FAQ disclosure | Legacy paging and selected package comparison, category mapping confirmed against export. |
| Legal and SEO | Effective legal templates, non-indexable metadata, no canonical origin | Approved revisions, canonical and sitemap, static redirect and Cloudflare configuration. |
| Contact | Legacy layout and labelled disabled inputs, no submissions or live recipient | Verified WhatsApp recipient and handoff, persistence-free selection and interaction. |
| Admin and database | Omitted from Astro build | Legacy reference remains available during conversion. |

## Phase 03A content support

| Feature | Implemented in Phase 03A | Outstanding |
| --- | --- | --- |
| Catalogue | Approved-only structured services, associated packages, event/tier labels and display pricing | Approval of four service categories, 14 candidate offerings, pricing modes and copy |
| Editorial and media | Ordered categories and entries, strict relationships, approved raster manifest and safe Journal Markdown | Owner-approved public projects, articles, media rights and bulk derivatives |
| Legal and commercial contact | Validated effective revisions and optional approved business settings | Final legal text, verified WhatsApp recipient and Phase 04 workflow |
| URL compatibility | Alias validation against built public paths | Approved mappings, redirect emission and behaviour checks |

## Phase 03B batch

| Feature | Verified in this batch | Outstanding |
| --- | --- | --- |
| Commercial storefront | Four service and 14 package pages, grouped comparisons, matched public MYR starting prices and coverage | Owner approval of longer descriptions and verified tier differences |
| Portfolio and stories | Existing publication gates and empty states | First rights-cleared owner batch and genuine event metadata |
| FAQ, journal, reviews and legal | Existing schemas and unavailable states | Approved wording, export and consent |
| Enquiry flow | Package and service details link to contact with the selected slug | Recipient verification, approved wording and Phase 04 handoff |

## Phase 04 interactions

| Feature | Static behaviour | Verification boundary |
| --- | --- | --- |
| Enquiries | Validated public-catalogue preselection, browser-only preparation and review | Live WhatsApp waits for the verified recipient and approved notice. The isolated handoff intercepts navigation. |
| Availability | Direct enquiry with optional planned date and no inventory claim | Availability is confirmed by the studio. |
| Gallery and film | Responsive derivatives, keyboard and touch dialog controls, and approved direct film links | Actual portfolio and stories are pending. Interaction coverage uses isolated fixtures. |
| Search and listings | Linkable categories, local Journal and FAQ search, native answers and static listings | Verified legacy aliases remain pending. Current volumes do not justify pagination. |

## Phase 05 hardening

SEO and indexing outputs are generated from current eligible public paths. The ordinary build retains preview safeguards. The isolated candidate verifies sitemap and canonical agreement. The contact flow preserves local preparation and adds deliberate copy. Source-level CSP, local header checks and focus contrast remediation are documented in the [Phase 05 verification report](phase-05-test-report.md).

## Phase 06 local deployment preparation

The active tree is Astro-only. Local Wrangler verifies the approved public routes, query-state continuity, branded 404, controls, fingerprinted assets and enquiry preparation. Historical Laravel and production feature evidence remain recoverable. [Runtime verification](phase-06-test-report.md)
