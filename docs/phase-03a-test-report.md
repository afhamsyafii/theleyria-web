# Phase 03A verification

## Local and build checks

| Check | Result |
| --- | --- |
| Clean `npm ci` | Passed from the locked versions in the existing checkout and an isolated copy containing only the static application. |
| `npm run content:validate` | Passed. Dry run reports 10 available public routes and zero approved commercial/editorial records, policies or media manifest rows. |
| `npm run check` | Passed with zero diagnostics. The empty ordinary Markdown collection produces an expected content-loader notice. |
| Lint and Prettier | `npm run lint` and `npm run format:check` passed. |
| `npm run build` | Both ordinary and isolated standalone builds passed. Browseable ordinary output consists of ten public pages and the branded 404. |
| `npm test` | **75 passed, 0 failed**, including 48 validation tests and all 27 Phase 02 Playwright regressions. |
| `npm audit` | Four related moderate advisories remain in Astro's build-time `svgo`, `css-select` and `css-what` chain. No dependency downgrade or unsafe SVG processing was introduced. |

The validation tests cover explicit approvals, absent relationships, duplicate slugs/IDs/categories, service/package/event coverage, prices and currencies, hidden amounts, media path traversal and bytes, EXIF stripping requirements, missing media and Markdown, unsafe Markdown links and HTML/images, dates, testimonial consent, example validity and fixture segregation. The existing Chromium suite covers desktop/mobile navigation, local imagery and typography, empty public and populated fixture routes, search, contact and preview safeguards, release 404s, and ten public pages at all nine Phase 02 viewport sizes. It verifies candidate and fixture marker exclusion from ordinary HTML and JavaScript. Build from an isolated copy also yielded 11 HTML files without an embedded candidate or fixture marker.

## Static inventory

| Measure | Phase 02 ordinary | Phase 03A ordinary | Phase 03A fixtures |
| --- | ---: | ---: | ---: |
| HTML files including 404 | 11 | 11 | 21 |
| Non-HTML assets | 28 | 28 | 31 |
| Total files | 39 | 39 | 52 |
| Total bytes | 1,440,258 | 1,440,305 | 1,617,557 |
| Largest file in bytes | 446,658 | 446,658 | 446,658 |
| Generated WebP image variants | 17 | 17 | 20 |
| Local build duration as reported by Astro | — | 1.72 s | 1.42 s |

The ordinary inventory changes only one generated CSS bundle, by 47 bytes for populated catalogue presentation. No images or pages were added to ordinary output. The largest file is the existing closing photograph variant. Measured totals meet the documented Workers Free asset cap of 20,000 files and 25 MiB per static asset. No Cloudflare configuration or deployment was exercised. [File inventory](evidence/phase-03a/build-inventory.json) · [Cloudflare limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets)

## Hosted verification

The existing Astro workflow remains in use and covers content dry-run validation. Phase 03A hosted results are recorded separately in the draft PR. The independent Laravel CI audit remains enabled, with its known PHP 8.4 dependency-audit issue separate from Astro. No production data, Cloudflare credentials or private media were needed.
