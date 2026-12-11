# Phase 02 verification report

## Local results

| Check | Result |
| --- | --- |
| Clean `npm ci` | Passed using the existing lockfile and Node 24.22.3. |
| `npm run check` | Passed with zero Astro/TypeScript diagnostics. The empty approved Markdown collection is logged as an expected build warning. |
| `npm run lint` and `npm run format:check` | Passed. |
| `npm run dev` and production preview | HTTP 200 at loopback. Development, normal preview and fixture preview use distinct processes. |
| `npm run build` | Passed. Static HTML, CSS, JavaScript, WebP, PNG, WOFF2 and text. No database, PHP, API, runtime credentials or backend server. |
| `npm test` | **27 passed, 0 failed**. Contains the six Phase 01 checks with assertions updated for the reconstructed homepage and active navigation, plus 21 reconstruction checks. |
| Visual evidence | [60 screenshots](evidence/phase-02/manifest.json) including all 18 public patterns, branded 404 and an additional populated homepage at 3 viewport sizes. All screenshots passed HTTP status, image decode and horizontal overflow checks. |
| Dependency audit | Four related moderate findings in Astro's build-time SVG dependency tree. The registry's suggested force fix would replace Astro with an incompatible major version and was not applied. |

The dedicated Browser plugin was unavailable. Local validation used the project's Playwright tests with installed Chromium. The main viewport matrix ran all ten generated public pages at **320 × 740, 375 × 850, 390 × 844, 430 × 932, 768 × 1024, 1024 × 768, 1280 × 800, 1440 × 1000 and 1920 × 1080**. This is 90 route-and-size checks, with visible controls inside the viewport, one primary heading, title/description and non-indexing safeguards, valid hero image loads, no horizontal overflow and no unexpected console or off-origin requests. Five populated detail templates were tested across the three baseline widths. Three legal paths were tested with dated synthetic revisions.

The suite also validates desktop/mobile/footer navigation and internal targets, focus restoration, Escape and responsive menu transitions, disabled enquiry and zero submission, category and query links, fixture comparison and FAQ disclosure, reduced motion, homepage without JavaScript, unknown/private routes and public build file types. Phase 02 does not claim full legacy interaction parity, production Cloudflare routing, comprehensive accessibility conformance or physical device testing.

## Static output inventory

The [asset manifest](evidence/phase-02/build-inventory.json) enumerates every output file and byte count. The ordinary build generates ten index pages plus `404.html`. It omits all five unapproved detail patterns and three legal paths. The isolated build generates 21 HTML files, including the 11 ordinary files plus seven detail examples across five route patterns and three synthetic policy pages. Only ordinary `dist/` is a candidate for future release.

The browser tests examine generated files for private extensions, verify unknown/private/fixture URLs are 404 in the ordinary build, and check generated HTML and JavaScript for synthetic signatures. Source stock derivatives have no EXIF or XMP payload. No provider secrets or database connections are used. Ordinary asset counts and sizes are within the documented Cloudflare Free limits; Cloudflare itself was not configured or tested.

The dependency findings cover `css-what` and parent packages in Astro's SVG pipeline. Phase 02 uses trusted local raster imagery rather than accepting external SVG input. The existing [advisory family](https://github.com/advisories/GHSA-4x64-245j-54h4) remains a production review gate.

## GitHub Actions

The read-only Astro workflow remains enabled and runs the expanded suite. Phase 01 failed before job steps because GitHub would not allocate runners. The Phase 02 draft PR records the current remote check and annotations separately from the successful local results. No billing or runner settings were changed.
