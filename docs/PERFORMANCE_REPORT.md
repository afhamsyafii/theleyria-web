# Performance report — Phase 3D.3 historical baseline

## Phase 3G lab recheck — 13 November 2026 (MYT)

Extracted locked release served by isolated Nginx 1.26.3/PHP-FPM 8.4.27/MySQL 8.4.13; generated consent-backed patterned fixtures and realistic-length synthetic story/package/testimonial copy. Native lazy loading, reduced motion, fresh browser context per sample, cold then primed warm. Mobile: 375/390×844, DPR3, touch/mobile emulation, 4× CPU slowdown, 150ms latency, 200,000B/s download and 93,750B/s upload. Desktop 1440×1000/DPR1 unshaped. Five samples/profile/cache state, **30/30 completed initial loads**, no failed requests/console errors/overflow. Exact reusable runner: `tests/Browser/homepage-performance.cjs`; see Phase 3G commands in VALIDATION.md.

| Width | Cold LCP median / max | Cold FCP median | Cold TTFB median | Max cold CLS | Cold bytes median / images | Warm LCP median |
| --- | --- | --- | --- | --- | --- | --- |
| 375 | 2.308 / 2.320s | 2.308s | 109.2ms | 0.02233 | 1,347,192 / 1,014,162 | 0.352s |
| 390 | 2.324 / 2.416s | 2.296s | 99.3ms | 0.02071 | 1,376,289 / 1,043,304 | 0.372s |
| 1440 | 0.832 / 0.956s | 0.832s | 114.3ms | 0.00041 | 426,647 / 93,584 | 0.192s |

Cold JavaScript transfer medians: 81,317 / 81,057 / 81,344 bytes respectively (HTTP transfer, not uncompressed bundle). Warm total median 76,698 bytes and CLS 0 for every profile. Initial-load scope excludes a forced full-gallery scroll: no warm image bytes often means cached above-fold stock images, **not** a new caching policy for private derivatives. PublicMediaAccess/no-store/revocation, original image assets and responsive formats remain unchanged.

These are **lab observations**, not physical devices, real-user 75th percentile LCP/INP/CLS, provider performance, or evidence that contrast changes improved LCP. Native event timing/field INP was not remeasured in this pass. The earlier mobile CLS 0.21248 outlier was not reproduced; its cause remains unproven, not declared fixed. Phase 3F's 2.508s individual LCP remains historical. Remeasure actual approved imagery/content on the selected host and real devices; establish field evidence only after a separately authorised launch. No production Lighthouse/Search Console/provider measurement occurred.

**Current frontend evidence: Phase 3E.1.** The original 15.1MB/timeout homepage finding below is superseded by [HOMEPAGE_PERFORMANCE.md](HOMEPAGE_PERFORMANCE.md): 0.516MB desktop initial transfer (96.6% lower), 1.105MB full-scroll desktop transfer (92.7% lower), and completed constrained loads. Final cold LCP medians span 0.508–2.484s; individual outliers and external failures remain reported. This is lab remediation, not field or production verification. The original measurements below are preserved rather than rewritten.

## Method and limits

10 November 2026 MYT. Chromium CDP equivalent browser lab tooling: one cold navigation per route/profile, cache disabled, local PHP development server, isolated synthetic CMS fixtures. Desktop: 1440px/unthrottled CPU; mobile: 390px with requested 4x CPU, 200,000 bytes/s download and 150ms emulated latency. Load deadline 25s plus 1.5s observation. LCP/CLS/FCP come from PerformanceObserver/navigation entries; network byte counts from CDP loading events. TTFB is responseStart minus requestStart, not a production server benchmark. Decoded module-body sizes were unavailable through the selected Resource Timing initiator filter (zero readings are stored as null in the published evidence); script transfer uses CDP rather than treating that zero as an empty bundle. External services and concurrent cloud-host activity introduce variability.

These are individual lab samples, **not field/75th-percentile Core Web Vitals, Lighthouse scores or proof of production performance**. Solid synthetic CMS photographs compress unusually well and do not model a real large wedding library. There is no sustained load/provider-throughput test. Raw aggregate evidence is in [READINESS_LAB.json](evidence/READINESS_LAB.json); runtime resource detail remains outside Git.

## Final navigation samples

Times are milliseconds; bytes are observed transfer KB (decimal). Homepage mobile is incomplete and its image/transfer count is a partial observation, not the eventual total.

| Route | Profile | LCP | CLS | FCP | TTFB | Total KB | Image KB | Script KB | Load complete |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| / | desktop | 1060 | 0.0 | 1060 | 44.3 | 15091.5 | 14661.8 | 87.9 | True |
| /portfolio | desktop | 476 | 0.011 | 476 | 64 | 394.2 | 105.1 | 70.7 | True |
| /portfolio/qa-linked-collection | desktop | 420 | 0.035 | 420 | 74.8 | 342.2 | 49.5 | 70.7 | True |
| /stories | desktop | 524 | 0.006 | 524 | 86.7 | 389.8 | 101.3 | 70.7 | True |
| /stories/qa-wedding-story | desktop | 616 | 0.0 | 616 | 183.1 | 349.0 | 49.5 | 70.7 | True |
| /journal | desktop | 528 | 0.01 | 300 | 68 | 391.0 | 101.3 | 70.7 | True |
| /journal/qa-journal-renamed | desktop | 572 | 0.001 | 572 | 214.1 | 351.0 | 49.5 | 70.7 | True |
| /services | desktop | 408 | 0.0 | 360 | 73.2 | 390.0 | 101.3 | 70.7 | True |
| /packages | desktop | 504 | 0.0 | 328 | 111.5 | 391.9 | 101.3 | 70.7 | True |
| /about | desktop | 444 | 0.0 | 352 | 104.1 | 388.4 | 97.6 | 70.7 | True |
| /contact | desktop | 456 | 0.0 | 328 | 94.7 | 390.0 | 97.6 | 70.7 | True |
| /experience | desktop | 628 | 0.0 | 496 | 87.9 | 387.0 | 97.6 | 70.7 | True |
| /faq | desktop | 360 | 0.0 | 360 | 66.5 | 387.7 | 97.6 | 70.7 | True |
| / | mobile | 3216 | 0.015 | 2440 | 65.2 | 389.3 | 40.4 | 88.0 | False |
| /portfolio | mobile | 2084 | 0.052 | 1848 | 59.5 | 394.2 | 105.1 | 70.7 | True |
| /portfolio/qa-linked-collection | mobile | 1748 | 0.0 | 1624 | 106.9 | 348.9 | 56.2 | 70.7 | True |
| /stories | mobile | 2104 | 0.068 | 1912 | 87.3 | 389.8 | 101.3 | 70.7 | True |
| /stories/qa-wedding-story | mobile | 1764 | 0.0 | 1640 | 150 | 352.0 | 52.4 | 70.7 | True |
| /journal | mobile | 2116 | 0.0 | 1944 | 58.1 | 391.0 | 101.3 | 70.7 | True |
| /journal/qa-journal-renamed | mobile | 2036 | 0.002 | 1728 | 184.5 | 353.9 | 52.4 | 70.7 | True |
| /services | mobile | 2628 | 0.0 | 2324 | 413.8 | 390.0 | 101.3 | 70.7 | True |
| /packages | mobile | 2204 | 0.0 | 1936 | 109.3 | 391.9 | 101.3 | 70.7 | True |
| /about | mobile | 2096 | 0.002 | 1928 | 72.7 | 388.4 | 97.6 | 70.7 | True |
| /contact | mobile | 2284 | 0.017 | 2284 | 163.6 | 390.0 | 97.6 | 70.7 | True |
| /experience | mobile | 2120 | 0.008 | 1920 | 106.4 | 387.0 | 97.6 | 70.7 | True |
| /faq | mobile | 2760 | 0 | 2504 | 201.6 | 387.7 | 97.6 | 70.7 | True |

## Interaction sample

A separate trusted menu-open/Escape sequence on ten mobile routes at 390px/4x CPU used Event Timing entries with durationThreshold 16ms. Candidate maxima ranged **48–104ms**. This is a small synthetic interaction sample, **not field INP or a percentile pass**; navigation-only runs cannot establish INP. Values and event counts are preserved in the evidence JSON.

## Confirmed improvements

- The application bundle previously included an unused Axios bootstrap (repository search found no consumers outside that bootstrap). Removing the unused import reduces observed script transfer on the Portfolio lab page from **130.22KB to 70.68KB**, about **46%** (CDP bytes include response overhead; the final Vite bundle is **70.52KB**), while retaining the updated package lock and native fetch/CSRF behaviour. The earlier Phase 3D.2 Vite bundle was about 119.42KB; do not confuse those two baselines. Full browser form/editor/queue checks verify the shared script still works. No claim of a controlled LCP percentage improvement is made.
- Removed nine stylesheet references whose files are not shipped (a new local-asset test reproduced the missing files); no asset files were deleted. The homepage samples were refreshed after this cleanup.
- Removed an unused TinyMCE remote script from the shared homepage layout; no editor initialisation existed. Kept the approved photography, fonts and animation libraries.
- Profiling a 12-revision template history showed **12 author queries**. Eager loading reduces it to **one**. Notification destination checks now use **one batched enquiry lookup per page**, verified with twenty notices. No speculative indexes or infrastructure cache were added.

## Remaining performance risks / release decisions

**P1 launch gate:** the unchanged original homepage transferred about **15.1MB** in the desktop sample, dominated by **14.7MB** of original remote photographs. Its constrained mobile load exceeded the deadline; recorded LCP is incomplete. Owner-reviewed responsive image/asset work is needed before claiming an acceptable mobile launch experience. The original photography/URLs and protected homepage baseline were deliberately not replaced or regenerated in this audit.

Services and FAQ mobile samples exceed the 2.5s LCP target, and isolated timings vary. Final observed CLS is below 0.1 in these samples, but that does not establish field percentiles. Confirm with real approved photography, production compression/HTTP caching for nonprivate hashed assets, target hosting/database, repeat runs and field data when available. External fonts and existing layout resources need owner privacy/availability review.

CMS cards retain natural dimensions, WebP srcset/sizes, bounded variants and lazy loading; galleries are paginated/limited and masters remain private. Hero/background sample imagery uses a reserved layout. No indiscriminate recompression or quality reduction was applied. Public derivative no-store causes repeat transfer and fresh ACL queries by design. Keep that policy: a CDN cache needs an independently tested purge/ownership/consent invalidation strategy before it can preserve next-request revocation. No untested secure-caching claim is made.

Existing bounded queries/search/sitemap/ACL code and scheduler/dedicated queue were reviewed. Actual production cardinalities, query plans, connection limits, dashboard load, worker throughput, provider latency and cache/CDN behaviour remain staging/production-dependent. Measure those workloads before adding full-text search, indexes or distributed cache complexity.
