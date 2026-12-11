# Phase 03B verification

The review starts from the Phase 03A merge on `main`, commit `d3a6a6a2ddab84d408ae82b0359110c781f44d6d`, which contains the approved PR #4 head `afb52d1f5905cf3a402037594f8ecd163d45ac5c`.

| Check | Local result |
| --- | --- |
| `npm ci` | Passed from the lockfile |
| `npm run content:validate` | Passed with 4 services, 14 packages and 8 scoped categories |
| Staged `content:validate` dry run | Passed with 18 entries and 28 public routes before the 404 document |
| `npm run check` | Passed with zero errors, warnings or hints |
| `npm run lint` and `npm run format:check` | Passed |
| `npm test` | 49 Node tests and 31 Playwright tests passed, zero failed |
| Public build and preview | Passed. The preview served the approved commercial routes and the branded 404 |
| Isolated fixture build and preview | Passed. Synthetic data remained isolated from the public build |

Playwright checked all 18 new detail routes, candidate pricing, the approved event and quotation text, catalogue filtering and comparison, and four representative detail pages at nine viewport widths. The [visual review](phase-03b-visual-review.md) includes 45 captures at desktop, tablet and mobile widths with zero horizontal overflow. The public build excludes pending drafts, fixture data and unapproved media.

| Build | HTML | Other files | Total files | Bytes | Generated WebP variants | Largest file | Build time |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Phase 03A public | 11 | 28 | 39 | 1,440,305 | 17 | 446,658 B | 1.72 s |
| Phase 03B public | 29 | 28 | 57 | 1,620,660 | 17 | 446,658 B | 1.12 s |
| Phase 03B fixture | 21 | 31 | 52 | 1,619,763 | 20 | 446,658 B | 1.12 s |

The public build added 180,355 bytes and 18 documents. The largest file remains the homepage closing WebP. The current public output fits the [Workers Static Assets Free limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets) of 20,000 files and 25 MiB per file. See the [per-file build inventory](evidence/phase-03b/build-inventory.json).

`npm audit` reported four existing moderate findings in the Astro/SVGO dependency tree. The suggested forced fix changes the Astro major version. The Phase 03B change leaves the lockfile unchanged. Hosted checks and any inherited workflow failures are recorded on the draft pull request.
