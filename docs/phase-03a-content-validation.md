# Phase 03A validation contract

Run `npm run content:validate` from `static-site/`. The command is read-only and reports counts only. Errors identify the file, field and array index (zero-based). The validator suppresses submitted values and unknown field names. The Astro build and development startup apply the same file checks. [Validated migration procedure](phase-03a-migration-framework.md)

| Area | Accepted and rejected inputs |
| --- | --- |
| Publication | Version `1`. Explicit `public` approval for every ordinary record, media, alias and external link, or `fixture` for isolated inputs. No future publication dates. Testimonial requires an approved attribution and `publicationConsent: true`, with evidence held privately by the owner. |
| Identity | Globally unique entry/FAQ/testimonial IDs, unique slug per collection, unique category slug per domain and legal slug per current revision. Hyphen-separated lowercase ASCII slugs. Strict shape rejects undeclared fields. |
| Relationships | An offering package must identify an approved service by its service slug. Related entries and editorial links must resolve by collection and slug. Missing required destinations, self-references and duplicate relations fail. Omit optional relationships if legitimately absent. Empty sections stay hidden or use the existing page empty state. |
| Pricing | Positive exact two-decimal string and MYR/SGD. Explicit `exact` or `starting` mode. `quotation: true` means quote-only and forbids amounts. Omit both fields for an unpublished price. No hidden/internal amount field. |
| Site settings and links | Navigation targets one of the built core paths. Optional phone and WhatsApp are international numbers. Contact/social requires public approval with HTTPS social URLs listed in the catalogue. Approved canonical origin is stored separately from current non-indexable output. |
| Media | Public path under `src/assets/approved/` using only lowercase hyphenated path segments and approved raster extensions. A manifest entry with approved rights is required for each cover, placement and gallery image. Reject missing, unused, mislabelled, oversized, animated or symlinked derivatives and EXIF/XMP/IPTC. |
| Editorial and Markdown | Reject unsupported block types, files without a matching approved journal entry, missing files, raw HTML and inline images, duplicate H1 and unsafe link targets. Markdown has no frontmatter. Explicit output-safe internal routes/anchors and allowlisted public HTTPS links only. Video uses typed YouTube/Vimeo IDs with no auto-load or arbitrary embed URL. |
| Public aliases | Explicit approvals, unique sources, normalized slash-separated paths, generated targets, no protocol-relative paths, path traversal, internal route collisions, chains or cycles. Redirect generation is deferred. |
| Legal | One current effective explicit revision for privacy, terms and cookie. Requires title, page description, full sections, revision number and effective date no later than the current date in Malaysia. Keep future and unapproved versions outside catalogue. |
| Output | Protect the passthrough tree with an exact private-file exclusion boundary. Only reviewed favicon, robots and font licence files can be copied directly. Staging inputs, Markdown source, worksheets, private payloads and fixtures are outside the deployable tree. |

## Manual review remains required

Technical checks do not establish consent, authenticity, commercial terms, ownership, publishability of a person's details, or the safety of prose and images after approval. Each promoted file must be reviewed against the public export allowlist. Approval markers represent an editorial decision recorded in the owner PR. They do not substitute for it. Inspect the generated pages and asset inventory, including previously cached media where applicable. [Public allowlist](content-migration-plan.md#public-allowlist)
