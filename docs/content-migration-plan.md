# Content migration plan

## Verified sources and gaps

- Blade contains the approved homepage and shared shell, copy fallbacks, generic labels, interior compositions, legacy demonstration slots and references to external imagery. `config/public-site.php` and `config/website-content.php` hold repository defaults and registered text slots. Treat repository examples and placeholder contact information as unverified.
- The database holds current settings, page revisions, programme ordering, CMS stories/portfolio, offerings, FAQs, reviews and journal content. Repository fixtures and the single development user seeder provide test shapes. They contain no approved business dataset.
- The tracked public tree supplies logo variants. Current logo/favicon override, About crew image, covers, posters and gallery files are database-selected derivatives stored on the separate Laravel `media` disk. Legacy external stock imagery, fonts, scripts and video embeds require availability and rights review. Originals, private albums and full-resolution films are outside the migration.
- Owner must provide an approved public export for live overrides, published entries, visible slugs/aliases, category labels/order, approved images with usage consent and rights, effective legal revisions, verified WhatsApp/contact/social values, canonical domain and indexing intent. Existing owner-approved changes may have overridden repository defaults, so confirm differences against the public site or an approved manifest.

## Public allowlist

| Source | Destination and allowed fields |
| --- | --- |
| Settings, navigation, homepage and fixed pages | JSON with approved display name, public contact/social links, brand asset identifiers, approved navigation paths, section copy, featured item handles, display order and page metadata. Explicit optional fields permit omission. |
| Portfolio and wedding stories | Collection entries with approved slug, title, excerpt, category, order/featured, body blocks, cover/gallery asset keys, public captions/alt/focal points and visible related slugs. Include publicly authorised names, venues, dates and locations individually. |
| Services and packages | JSON/collections for approved labels, slug, summary, descriptions, list groups, galleries, public associations and add-ons. Include only the actual display price and approved currency/price mode. Exclude internal and hidden amounts. |
| Testimonials and FAQs | Approved consented review copy, publishable attribution/image/rating if individually approved, and eligible target slugs. FAQ public question, safe Markdown answer, active category and approved visible placements. |
| Journal | Markdown and allowlisted typed fields for slug/title/excerpt/body/category/cover, approved publication date and optional expressly approved byline, valid related slugs and metadata. |
| Legal, media and SEO | Effective published legal copy, titles and effective dates. Approved static derivative assets with intended owner, source rights, alt/caption and affected URLs. Public canonical, title/description, social asset, robots preference and verified redirects. |

Exclude raw records, database identifiers unless required for a reviewed legacy public redirect, admin/user/author account data, enquiry and booking records, communications, audit logs, consent evidence, internal notes, draft/scheduled/unpublished content, private previews, original media, unapproved press claims, hidden pricing and secrets. Free prose, URLs, image text and EXIF can contain sensitive information independently of field flags. Review those values and strip unnecessary metadata from derivatives.

## Export and validation

1. Owner or authorised operator creates the allowlisted export from current public visibility and real media ownership. A field being reachable publicly is only one input to owner approval. Keep the export free of database dumps and original client files.
2. Owner reviews source rights, consent, contact values and effective policy dates. Record approval and checked URLs separately from public payloads. Use approved empty states where export is unavailable.
3. Map slugs and relations into schema-validated local JSON and Markdown. Reject invalid pricing, unsupported blocks, raw HTML, unapproved external URLs, duplicate slugs, broken references, path traversal and disallowed media types.
4. Compare the generated route/sitemap and emitted assets to the approved manifest. Review HTML and JS/search indices for leaks, and inspect media visually. Require deploy/rebuild and affected CDN purge after withdrawal. Verify 404 for former public assets where appropriate, understanding previously downloaded copies cannot be revoked.

## Phase 02 content boundary

The ordinary build reads `static-site/src/data/public-content.json` and the trusted editorial collection under `static-site/src/content/editorial/`. The JSON catalogue is currently empty. Its strict schemas accept only the documented public fields, local raster asset keys, enumerated providers and public prices. Duplicate routes or missing referenced media fail the build. Related cards resolve only to entries in the public input. Only effective legal pages are emitted. Add approved JSON/Markdown and approved local derivatives during Phase 03.

Static fallback prose is a reviewed extraction of legacy template configuration. The three legacy stock image IDs used for the hero, investment and closing compositions are sample imagery, separate from studio work. No unverified email, phone number, address, rates or social links were imported. The owner still needs to verify the public contact channels, legal releases, content/media rights and public metadata before release.

`tests/fixtures/` has synthetic route data, a synthetic Markdown article and fictional policy revisions. The explicit fixture command uses a separate content source, cache and build directory. An ordinary output scan checks that fixture paths and synthetic content are absent. No production database or media storage was accessed.

## Phase 03A approved import contract

The versioned catalogue validates records, required and optional relationships, dates, explicit publication approval and approved raster references. Phase 02's literal category objects become references to one definition per domain. The actual Phase 02 ordinary catalogue was empty, so no real entries were converted. Only the synthetic examples were mapped to the new shape. [Architecture](phase-03a-content-architecture.md) · [Migration framework](phase-03a-migration-framework.md) · [Owner guide](content-maintenance-guide.md)

## Phase 03B approved batch

Promoted the owner-confirmed service categories, package IDs, amounts, MYR starting mode and event scopes. Public records use short factual excerpts. Full descriptions and draft FAQ wording stay outside the site until explicitly approved. Media, articles, testimonials, legal revisions and contact settings can be supplied in subsequent owner-reviewed batches. [Intake register](phase-03b-content-migration.md) · [Catalogue verification](phase-03b-catalogue-verification.md)
