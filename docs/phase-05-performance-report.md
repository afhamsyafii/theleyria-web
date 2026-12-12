# Phase 05 performance report

The frozen before build comes from the Phase 04 owner merge. The after build is the ordinary Phase 05 artifact plus the current isolated fixture. The Browser plugin was unavailable. Local Chromium 156, Lighthouse 13.8.0 and axe-core 4.14.1 supplied the browser evidence. Lighthouse used its default mobile simulated conditions and desktop preset with fresh navigation to loopback URLs. The axe scan used reduced motion at 1440px. It bypassed CSP only to inject the scanner. Separate interactions verified the actual policy enabled. Scores are local lab results. TBT is not field INP.

The page hero keeps editorial translation while rendering the primary text immediately. This reduces the mobile paint delay on offering details without altering the crop or hero quality. Functional focus and reflow changes reuse the design tokens. Raster variant width selection, the approved local fonts, and layout dimensions were retained. Featured hero images use high priority, galleries stay lazy and the lightbox requests an existing display derivative when opened. The output still uses 17 ordinary WebP variants. Local Jost and Cormorant Garamond use OFL-licensed variable Latin files with swap. Preloading additional fonts or photographs was unnecessary in these runs. Measure again with owner photography and real hosting.

| Build | HTML | Other assets | Files | Bytes | CSS | JavaScript | Fonts | Image bytes | WebP variants | Largest file | Build |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Phase 04 reference | 29 | 29 | 58 | 1,643,950 | 43,640 | 7,200 | 103,476 | 1,187,390 | 17 | 446,658 B | 1.21 s |
| Phase 05 ordinary | 29 | 29 | 58 | 1,664,901 | 41,859 | 7,845 | 103,476 | 1,187,390 | 17 | 446,658 B | 1.42 s |
| Phase 05 fixture | 23 | 32 | 55 | 1,691,021 | 41,859 | 7,845 | 103,476 | 1,233,176 | 20 | 446,658 B | 1.58 s |

The fresh baseline run reported 2.32 s. The table retains the Phase 04 report's 1.21 s for comparison. Standalone CSS and JS columns count emitted assets. HTML includes document-level security and metadata, plus any inlined resources. The ordinary build adds 20,951 bytes overall, mostly document metadata and CSP. It fits the Free plan's 20,000-file and 25 MiB individual-file limits. [Cloudflare official limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets)

## Lighthouse and request measurements

| Category or metric | Phase 04 before | Phase 05 ordinary and fixture after |
| --- | ---: | ---: |
| Mobile Performance | 99–100 | 92–100 |
| Desktop Performance | 100 | 100 |
| Accessibility | 96–100 | 100 |
| Best Practices | 100 | 100 |
| SEO with preview safeguards | 66 | 66 |
| Worst mobile LCP | 2.11 s | 1.35 s |
| Worst desktop LCP | 0.37 s | 0.37 s |
| Worst sampled CLS | 0.033 | 0.042 |

The ordinary homepage improved from 1.96 to 1.06 seconds mobile LCP and from 96 to 100 Accessibility. Mobile service and package detail LCP dropped from 2.11 to 0.90 seconds. The first after homepage run had 359 ms lab TBT and scored 92. The separately gated indexing build scored 100 SEO on home, service detail and contact in both profiles. Its first homepage mobile run scored 81 Performance with 779 ms TBT during concurrent local checks. These are lab timing samples. Production Core Web Vitals and field INP require real traffic.

The first-load Chromium request count on home went from 11 to 10, and Services listing from 10 to 11. The sampled about, contact, package, portfolio and editorial routes kept their request counts. Assets were served on the same origin. The build has no remote font dependency. The local font licences are shipped with the fonts.

For reproduction, serve each static artifact locally. Run Lighthouse 13.8.0 with Chromium headless using the default mobile preset or `--preset=desktop`, and select `performance,accessibility,best-practices,seo`. Audit the eight public and two isolated fixture routes recorded in the summaries. Use the isolated release configuration for indexable checks and do not expose it to crawlers.

[Baseline Lighthouse](evidence/phase-05/lighthouse-before.json) · [Phase 05 Lighthouse](evidence/phase-05/lighthouse-after.json) · [Isolated indexing Lighthouse](evidence/phase-05/lighthouse-indexed.json) · [Browser request and contrast evidence](evidence/phase-05/browser-before-after.json) · [Per-file build inventory](evidence/phase-05/build-inventory.json)

An isolated homepage repeat with concurrent local QA complete scored 100 Performance in both mobile and desktop for the ordinary and indexable configurations. The indexed repeat retained 100 SEO. [Homepage repeat measurements](evidence/phase-05/lighthouse-home-repeats.json)
