# Phase 03A public content architecture

The owner merged Phase 02 into main at `970f076c97eb98b1f1c93b83b0dadbf2397db54d`, which contains reviewed commit `07b5c0b9ed92ec487aa12ccf076a31025c08d2ea`. This phase works within `afhamsyafii/theleyria-web/static-site`. The original repository and the Laravel reference stay outside the migration. [Phase 02 owner review](phase-02-owner-review.md)

## Phase 02 audit

Phase 02 had one JSON catalogue with five listing/detail kinds plus FAQ, legal and testimonial arrays. Strict schemas rejected unknown fields, unsupported display prices and malformed image filenames. Astro generated detail paths and filtered legal effective dates. Markdown supported a title and description that the catalogue already held. The catalogue accepted repeated category labels, optional related references that renderers silently ignored when absent from the build, mismatched quotation flags, and no explicit approval value for each record. Business configuration and external Markdown links had no central validation. A file could be missing from an unreferenced image declaration until rendering reached it.

## Source ownership

| Source | Owns |
| --- | --- |
| `static-site/src/data/site.json` | Public brand fallback, region, navigation, default SEO and optional separately approved contact values and canonical origin. |
| `static-site/src/data/legacy-copy.json` | Previously approved Laravel fallback copy and Homepage/CTA composition text slots. |
| `static-site/src/data/public-content.json` | Versioned approved catalogue of categories, articles/offerings/projects, testimonials, FAQs, effective legal revisions, approved raster manifest, explicit HTTPS links and proposed future routing aliases. |
| `static-site/src/content/editorial/<slug>.md` | Approved Journal article body. Catalogue owns its title, excerpt, optional SEO overrides, author, publish date, category, cover and relations. |
| `static-site/src/assets/approved/` | Tracked, manifest-listed raster derivatives with verified rights. Per-placement alt text and captions are in the catalogue. |
| `static-site/tests/fixtures/` | Synthetic data and Markdown with a distinct approval enum, cache and output directory. |
| `docs/content-templates/` | Non-deployable examples and the candidate commercial worksheet. |

Keep the catalogue consolidated for now. A single owner review can see service/package associations, references and their affected prices and media together. The catalogue's domain arrays provide editing boundaries without a file-discovery convention. If content volume later makes the file unwieldy, split physical files behind the same normalized renderer model. Keep IDs and slugs intact and validate their merged graph before building. [Content maintenance guide](content-maintenance-guide.md)

The compatible renderer uses the same normalized entry types. Category definitions are keyed by domain and slug, and both entries and category filters follow explicit numeric order, with file order breaking ties. The homepage uses the single featured story, then orders remaining stories by catalogue order. Portfolio and package featured entries lead their homepage groups, retaining stable order within each group. Article title and excerpt are required metadata. Optional per-entry SEO overrides apply to detail titles and descriptions. No canonical URL is emitted before the later SEO approval. [Phase 02 shapes and routes](public-route-inventory.md#phase-02-static-implementation)

Ordinary content carries `approval: "public"`; fixture records require `"fixture"`. There is no draft or schedule runner. An input that contains a future publication/effective date fails validation. Explicit links only target the published graph. Invisible categories do not create routes or appear in an empty listing. Alias data is validated and remains inert until approved redirect configuration in Phase 06.

The schema and file validator are shared by Astro preflight and the local dry run. Node performs the checks only during development/build. Runtime remains static HTML, CSS, JavaScript and local media. [Validation rules](phase-03a-content-validation.md)
