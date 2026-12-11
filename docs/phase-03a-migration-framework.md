# Phase 03A migration framework

Use an owner-approved JSON/public Markdown export and prepared raster files. Never export a database or connect this checker to Laravel or production. The supported JSON format is the versioned [catalogue example](content-templates/catalogue.example.json). It is synthetic and carries fixture approval rather than public approval. The [site example](content-templates/site.example.json) also contains deliberately unapproved example contact values. [Article body template](content-templates/journal.example.md)

## Build an approved bundle

1. In a local directory outside the repository's deployment inputs, create `catalogue.json` with `version: 1` and arrays named `categories`, `media`, `aliases`, `externalLinks`, `entries`, `faqs`, `policies` and `testimonials`. Maintain a separate `editorial/` directory and `assets/approved/` derivative tree. Use an empty array for unavailable domains.
2. Map only publicly approved fields. Preserve already published slugs. For new records, lowercase ASCII words and join them with single hyphens, choosing a stable approved spelling for names that do not transliterate cleanly. Resolve collisions with an owner-approved distinct slug. Keep stable entity IDs independent of display titles. Add categories once by domain and slug, then map each source item to the approved category key.
3. Map links to `{ "collection": "...", "slug": "..." }`. A package's `service` is the public service slug. Where a legitimate optional target is unavailable, leave that relation out rather than creating a placeholder or leaking a draft. Move public prices to the typed display structure only when amount, currency and mode are all approved. Keep quote-only and hidden amounts out of the export.
4. For each published journal body, add `editorial/<editorial>.md` with no frontmatter. Place approved raster derivatives in `assets/approved/<domain>/<slug>/` and enter an approved `media` row for each file. Every image placement carries its own alt text and optional caption. Do not include original photo metadata or consent proofs.
5. Review the authored files, record explicit approvals and run dry-run validation. Private fields cause rejection rather than being silently truncated or logged. Correct the source and rerun.
6. Promote reviewed data into the real catalogue, matching media and Markdown, as one owner-reviewed Git change. Merge those records into the existing arrays rather than replacing unrelated published work. Dry-run again against the checkout, build and inspect. This tool never mutates staged files or promotes content automatically.

## Commands

From `static-site/`:

```sh
npm ci
npm run content:validate -- --catalogue /path/to/review/catalogue.json \
  --editorial /path/to/review/editorial --assets /path/to/review/assets
npm run content:validate
npm run build
npm run preview
```

Supply `--site /path/to/review/site.json` only when reviewing changed business settings. The dry run validates the combined bundle, including file types and all relationships. Its summary reports counts for entities, media, legal, Markdown and generated routes without printing copy, prices or contacts. Archive the review approval outside public package files when it contains private evidence. [Validation contract](phase-03a-content-validation.md)
