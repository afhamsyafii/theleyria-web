# Phase 06 verification

The authorized starting and preserved Laravel commit is `1da3710221fcfde44cac12b50a6a36747e3d7c5f`. Node 24.22.3, npm 11.19.1, Wrangler 4.173.1 and Chromium 156 were used locally.

| Verification | Scope |
| --- | --- |
| Locked install, content validation, type checking, lint and formatting | Passed in a fresh checkout of the implementation commit. |
| Node and Playwright regressions | 56 Node and 74 Playwright tests passed. Covers approved starting prices, nine responsive widths, editorial fixtures, no JavaScript, preview SEO, internal links and artifact guards. |
| Local Wrangler | Six tests passed in 8.8 seconds. All 28 ordinary content routes, branded 404, slashless redirects and preserved enquiry queries, fixture alias, representative image/font/CSS/JS, response headers, ETag and 304, package selection and copy |
| Dry run | Pinned Wrangler verified the generated asset directory with no bindings. It exited at `--dry-run` and did not authenticate. |
| Databases and PHP | The static checkout and build do not use Laravel, PHP, Composer, MySQL or an external runtime. |

All 136 automated tests passed in the clean checkout. Hosted outcomes are recorded on the draft pull request.

Deployment input is the ordinary `dist` only. The public artifact matches Phase 05 byte for byte apart from the two control files. The actual local Wrangler evidence includes status, redirects, headers and asset cache results. Optional Request.cf metadata refresh can fall back to a placeholder in the managed environment. That tool behavior is independent of the page and does not stop loopback serving. Production edge configuration and behavior remain unverified.

Firefox 162 and WebKit 27.2 installation retries returned domain-policy HTTP 403 from the Playwright distribution hosts. Physical devices and assistive technologies were not exercised. The ordinary commercial flow, including missing-recipient behavior, was verified on Chromium. The gallery uses isolated synthetic media.

## Dependencies

Wrangler adds development dependencies including Miniflare 5.20261208.1, workerd 1.20261208.1, esbuild 0.28.2 and Undici 8.13.1 in Wrangler's direct dependency tree. The SDK and simulators are tooling and are absent from the deployment directory. The lockfile adds 129 package records, including platform variants, and does not change a previously locked package version.

Current npm audit found four moderate records in the existing Astro → SVGO → CSS Select and CSS What chain. The affected selector advisories are GHSA-4x64-245j-54h4, GHSA-2xp8-p559-r942 and GHSA-9j36-46c5-8qff. The pinned CSS What 7.0.0 remains affected. Its patched 8.1.0 line is outside SVGO's current constraint. No compatible supported remedy was identified. The audited path is optional build tooling for SVG optimisation, which the static app leaves disabled. Approved media is raster. Release risk review and acceptance remain open. No new Wrangler-related advisory appeared in this audit. The independent hosted audit job remains visible at its default severity. [Prior advisory assessment](phase-05-dependency-review.md)

[Local HTTP evidence](evidence/phase-06/local-runtime.json) · [Contact](evidence/phase-06/contact-local.jpg) · [Branded 404](evidence/phase-06/404-local.jpg) · [Fixture gallery](evidence/phase-06/fixture-gallery-local.jpg)

## Local performance and visual stability

Chromium 156 and Lighthouse 13.8.0 sampled Home, Services, Packages, representative package detail, Portfolio, Contact and a populated fixture gallery through local Wrangler. It used standard simulated mobile and desktop presets. All 14 runs scored 100 for Performance, Accessibility and Best Practices. The maximum mobile LCP was 1.22 seconds, maximum sampled CLS was 0.042, and preview SEO stayed at 66. The matched Phase 05 sample had mobile Performance 92–100, Accessibility 100 and worst mobile LCP 1.35 seconds. These lab observations are compatible with the byte-for-byte comparison of publicly served assets. They do not establish edge or field performance. [Local Lighthouse measurements](evidence/phase-06/lighthouse-local.json) · [Phase 05 baseline](evidence/phase-05/lighthouse-after.json) · [Dependency audit summary](evidence/phase-06/dependency-audit-summary.json)
