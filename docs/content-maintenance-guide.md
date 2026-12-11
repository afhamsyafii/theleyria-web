# Maintaining TheLeyria public content

Review the [owner approval worksheet](phase-03a-catalogue-review.md) before moving content into `static-site/`. Keep candidate and private records separately. Use a content branch and an owner-reviewed PR. The [example bundle](content-templates/catalogue.example.json) intentionally uses fixture approval so it cannot enter an ordinary build.

## Field map

| Domain | Fields and editing procedure |
| --- | --- |
| Settings and navigation | Edit `static-site/src/data/site.json` for name, tagline, Kluang location, service areas and approved default SEO. Approved contact may contain email, E.164 phone and WhatsApp numbers, and labelled HTTPS social links present in the catalogue's external link list. Store the approved canonical origin only as an origin, with no path. Actual canonical and enquiry activation are separately gated. |
| Service | In catalogue `entries`, use `collection: "services"`, stable `id` and `slug`, `approval: "public"`, `title`, `excerpt` and `serviceType` matching one of `wedding-photography`, `wedding-videography`, `engagement-photography` or `engagement-videography`. Add optional description, category, order, SEO and approved gallery. |
| Package | Use `collection: "packages"` and the service slug in `service`. Wedding uses a basic/premium/exclusive `tier` and `eventCoverage: "one-event"` or `"two-events"`; engagement uses `"engagement"`. Fill only verified description, coverage durations, staffing, `groups` and `additions`. Groups are Features, Inclusions, Deliverables and Exclusions with explicit strings. Link to projects and FAQs via the shared relations. The existing detail-to-contact URL carries the package slug. |
| Update price | Find the package by stable ID. Set `price: { "currency": "MYR", "amount": "1100.00", "mode": "exact" }` only when this amount and exact display are approved. SGD and starting mode require separate approval. For a quote-only public label, remove `price` and set `quotation: true`. For no price label, omit both. The example amount is a worksheet input, not approval. |
| Portfolio | Use `collection: "portfolio"`, stable ID/slug, approved title/excerpt, category and public cover. Provide ordered `gallery` items, related services and stories, order, featured flag and optional SEO. |
| Gallery | Follow the [media strategy](phase-03a-media-strategy.md). Add a derivative and manifest row, then put the asset key, alt text and optional caption/emphasis in the placement. Keep gallery arrays in intended order. |
| Wedding Story | Use `collection: "stories"` and an approved cover. Set typed `blocks` using text, quote, images, list, film, link or divider. The `publicDetails` object is for individually cleared couple/date/location/venue fields. Leave unapproved values absent. Use related references to public projects/services. |
| Journal | Use `collection: "journal"`, a valid past/current `published` date and approved title/excerpt. Set category, cover, optional public author, SEO and relationships in JSON. Put body in `static-site/src/content/editorial/<editorial>.md`, or use typed blocks. Use the [body template](content-templates/journal.example.md). |
| Testimonial | Add stable ID, approved attribution, quote, order, explicit public approval and `publicationConsent: true`. Place only on legitimate eligible related content. The owner retains consent evidence privately. |
| FAQ | Add stable ID, approved question/answer, category slug and order. Use references to offerings where verified. Keep the [unanswered worksheet](phase-03a-catalogue-review.md#owner-worksheet) outside public data. |
| Legal policy | Use only privacy-policy, terms-and-conditions or cookie-policy; keep a single approved effective version for each, with title, description, effective date, revision number and sections. Keep drafts and future releases outside catalogue. |
| Approved URL alias | Record explicit original `from` and actually built `to` paths, with public approval. Alias mapping is validated but redirects remain a Phase 06 task. |
| Homepage featured content | Set `featured: true` on at most one approved story. The first ordered featured portfolio/packages lead their groups. Category and item order break ties by file order. Maintain approved fallback copy in its existing slots. |

## Review and publish a content PR

1. Edit only approved values in the appropriate catalogue or settings file. Preserve existing route identifiers and ensure photos and copy are reviewed for consent and rights.
2. Run `npm run content:validate` and `npm test` from `static-site/`. Then run `npm run build` and `npm run preview`, and inspect changed pages at mobile and desktop widths. Review related links, price labels, meta descriptions and the available route/asset diff.
3. In the GitHub PR, name the approved entries and file changes, record the effective revision or price approval, and use a preview screenshot without private artifacts. Check hosted Astro status and verify draft and fixture paths are absent from ordinary output. The owner independently reviews before merge. Publishing infrastructure is a separate approved phase.
4. To remove a photo, delete all references, its manifest row and derivative together. Review the revised build before an authorised redeploy and cache purge. [Withdrawal process](phase-03a-media-strategy.md#withdrawal)

## Phase 03B commercial content

The current ordinary catalogue contains the four approved services and fourteen packages. Each package reuses its confirmed service relationship, tier and coverage combination. To amend a price, record owner approval for the amount, currency and display mode in the content PR before updating the existing record. To promote a description, use the reviewed wording only after the owner signs off. [Commercial copy review](content-templates/phase-03b-description-drafts.md)

## Phase 04 enquiry settings

The validated public service and package catalogue supplies enquiry context. Keep private values outside public data. Only add the approved WhatsApp number and handoff notice after the owner verifies both. Follow the [activation steps](phase-04-whatsapp-integration.md) and use isolated fixtures to test the handoff without contacting WhatsApp.
