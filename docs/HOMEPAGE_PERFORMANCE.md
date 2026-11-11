# Homepage performance — Phase 3E.1

**Navigation follow-up:** Phase 3E.2 repairs the hero WhatsApp action and explicitly deactivates seven unapproved demos. The Phase 3E.1 delivery implementation/contract and historical measurements below are retained. Current navigation, unchanged image transfer, six pixel-identical optimized comparisons and owner decisions are in [NAVIGATION_AUDIT.md](NAVIGATION_AUDIT.md).

## Pre-change plan and provenance

10 November 2026 MYT. PR #11 merged at 10:01:31 MYT into main `70bc2ecdd6ba9fe06f8c1630da4fe0162bfb34ca`. GitHub exposes no submitted formal review; merge is confirmed, separate review evidence is unavailable. Work starts from that main on `feature/phase-3e1-homepage-performance`.

Before implementation: inspect the homepage, shared layout, stylesheet, Vite entry, existing reports and original fixture. Capture repeated cold/warm network/rendering samples at 1440/768/390/375/320px and a fresh pre-change photographic reference, preserving the earlier approved artifacts. Inventory each photo placement, actual dimensions/bytes, render sizes and LCP. Review provider permissions; prefer transformations at the existing provider rather than copying third-party imagery into the repository or private client-media workflow.

Implement bounded responsive delivery for the same sources, preserve CSS crop/layout/typography/motion, give the measured initial image appropriate priority, and lazy-load below-fold photography. Correct only the enquiry-strip CTA destination to the existing Contact route. Retain the original approved fixture byte-for-byte; record intentional attribute differences in a separate explicit review contract and assert all remaining structure/copy/classes against it.

Validate each increment with repeat lab samples, actual photographic comparisons plus original preservation checks, keyboard/no-JavaScript/mobile interactions, PHP/build/Blade/Pint/diff checks and existing contact/Portfolio/Media/offering/consent regressions. Document remaining production and ownership evidence without claiming field Core Web Vitals, full WCAG or live launch approval. No production data/configuration, email, deployment, DNS or merge is authorised.

Original fixture SHA-256: `04138e5130ccf6f9005341d6eb671801911193725b08c39692cf92864d244b33`.

## Implementation and explicit review differences

`HomepageImages` and `x-site.home-image` supply delivery attributes for the **four exact existing public stock URLs only**. All thirteen placements retain their photograph, alt text, wrappers, classes, section order, object position, typography, palette and motion attributes. The original source URLs remain in the template/component inputs and the source catalogue; no original image file is overwritten or newly committed. Unknown/local/private sources keep their exact URL and do not acquire guessed variants or public dimensions. The private Media Library pipeline, ACLs, reference policy, no-store headers and masters are unchanged.

Provider URLs use `auto=format&fit=max&w=<bounded width>&q=85`. Candidate widths are 480/768/960/1200/1536/1920/2400/2880/3840/4800, always below the known original width. The browser negotiates AVIF/WebP/JPEG; native `src` remains a supported-format fallback, and responsive selection and loading use native HTML rather than application JavaScript. No `<picture>` wrappers, client resize script, image proxy, local derivative job, new dependency or new CDN origin was added.

Sizes follow the actual layout, including **1.875× source-width allowance for 4:5 boxes holding 3:2 photos**, the existing 1.06 featured-image scale, square inset cropping, asymmetric testimonial columns and capped content widths. Hero and closing backgrounds allow `max(100vw, 150svh)` so a tall viewport does not select a soft, CSS-width-only landscape image. Full-scroll checks at 390px DPR1/2/3 and 1440px DPR1 verify every visible photo has sufficient decoded source pixels for its actual crop; this is stricter than checking the hero alone. Existing crop/hover transforms are retained. These sizes target the approved copy and tested layouts; repeat source-pixel checks after unusually long future CMS copy, changed imagery or layout changes.

The visible hero alone is eager/high priority; every below-fold photograph is lazy, with intrinsic dimensions and asynchronous decoding. The measured initial LCP was the **H1**, not the decorative hero image. No image preload or blanket high priority was introduced. The hero still needs timely visual paint, while the below-fold closing photograph no longer competes for startup bandwidth. Different legitimately selected widths may require separate requests; repeated uses of the same selected URL can share browser cache. Request counts/waterfalls are reported rather than claiming all duplicates are eliminated.

The enquiry-strip anchor alone now targets the existing named Contact route (`/contact`). Its visible CMS copy remains unchanged; the accessible name includes that copy and explains “open contact and enquiry options.” The legacy fallback text is “Whatsapp Us”; Contact contains the existing WhatsApp and enquiry options. Owner review can change that copy through its existing CMS field. Keyboard Enter, mobile navigation and a valid isolated form submission pass; package preselection/historical snapshot tests are retained.

An actual JavaScript-disabled check reproduced AOS CSS hiding editorial content. A small homepage-layout `<noscript>` style restores visibility/transforms only when JavaScript is disabled. JavaScript-enabled animations and all active design styles/libraries remain unchanged.

`tests/Fixtures/homepage-approved.json` is **unchanged**. `homepage-performance-changes.json` is a separate review contract: exact before/after attributes for thirteen `IMG` nodes and the single enquiry anchor, pinned to the original fixture hash. PHP and browser preservation checks apply those explicit replacements, then compare every remaining element, copy, class and attribute. Browser comparison normalizes only local test origins and class token order (Alpine can reinsert header classes); it retains all class tokens. No arbitrary attribute-ignore list or wholesale fixture regeneration hides regressions. The noscript head addition is separately documented above.

## Complete photograph inventory

All sources are **remote JPEGs at `https://images.unsplash.com/`**. Dimensions and body sizes were inspected from original browser responses; transferred byte counts also include response overhead. IDs below append to that origin. Original files remain remote. Full source URLs, original priorities, all thirteen placements and rendered dimensions at **all five requested widths** are in [HOMEPAGE_IMAGE_INVENTORY.json](evidence/HOMEPAGE_IMAGE_INVENTORY.json).

| ID / original source | Original dimensions | Original body bytes | Placements |
| --- | ---: | ---: | --- |
| `photo-1519741497674-611481863552` | 6720×4480 | 3,810,473 | Hero, philosophy main/inset, featured/secondary, story 1 |
| `photo-1591604466107-ec97de577aff` | 5861×3907 | 2,739,166 | Story 2 |
| `photo-1515934751635-c81c6bc9a2d8` | 6000×4000 | 3,839,733 | Story 3, investment, all three testimonials |
| `photo-1522673607200-164d1b6ce486` | 5472×3648 | 4,222,689 | Closing CTA background |

Those four original bodies total **14,612,061 bytes**; each was unnecessarily large for its rendered slot. Repetition shared the same URLs, so the original cost was four huge downloads, not thirteen independent masters. Two header-logo nodes share an existing local PNG (40,228 body bytes), excluded from the photograph inventory but included in lab image counters. Every homepage photograph uses `<img>`; there are no CSS photograph backgrounds needing an image-set workaround.

| Placement (index) | Source suffix | Rendered 1440px W×H | Rendered 390px W×H | Original loading / priority |
| --- | --- | ---: | ---: | --- |
| Hero (0) | `...552` | 1440×1000 | 390×1000 | auto / auto; only above-fold photo |
| Philosophy main (1) | `...552` | 647.4×809.2 | 350×437.5 | lazy / auto |
| Philosophy inset (2) | `...552` | 208×208 | hidden | lazy / auto |
| Featured (3) | `...552` | 949.8×593.6 | 371×463.8 | lazy / auto |
| Secondary (4) | `...552` | 532×354.7 | 350×233.3 | lazy / auto |
| Story 1 (5) | `...552` | 426.7×284.4 | 350×233.3 | auto / auto |
| Story 2 (6) | `...aff` | 426.7×284.4 | 350×233.3 | auto / auto |
| Story 3 (7) | `...2d8` | 426.7×284.4 | 350×233.3 | auto / auto |
| Investment (8) | `...2d8` | 568.8×379.2 | hidden | auto / auto |
| Testimonial 1 (9) | `...2d8` | 544×362.7 | 350×233.3 | auto / auto |
| Testimonial 2 (10) | `...2d8` | 736×490.7 | 350×233.3 | auto / auto |
| Testimonial 3 (11) | `...2d8` | 544×362.7 | 350×233.3 | auto / auto |
| Closing (12) | `...486` | 1440×640.6 | 390×668.6 | auto / auto |

## Ownership, external assets and privacy

No photographer ownership records, model/property releases or photo-specific licence evidence were supplied. Do not claim the studio owns these stock photographs. [Unsplash's dynamic-image documentation](https://unsplash.com/documentation#dynamically-resizable-images) was successfully retrieved and explicitly supports width/format/quality/fit URL transformations at its existing service. The general licence-page fetch returned HTTP 401; that page and individual usage rights were not independently verified. This phase therefore uses the existing hotlinked provider path only, with **no self-hosting, redistribution in Git or local production derivative files**. Browser QA caches/screenshots remain private workspace evidence. Owner rights/attribution/real-content approval is still a launch gate; technical transformation support is not proof of ownership or releases.

The existing Cormorant Garamond/Jost Google stylesheet and fonts are retained; computed text families confirm these are the actual design fonts. AOS and Lenis are referenced by the Vite entry and retain their original URLs/versions/init. After the image-only run still showed a 2.74s median in one mobile profile, source inspection and full-scroll/mobile-menu CSS coverage justified removing **six unused stylesheet references**: four legacy font stylesheets (Figtree; Open Sans/Raleway/Poppins; Open Sans/Poppins/Source Sans Pro; Montserrat), GLightbox and Swiper. Their CSS totals about 207KB before transfer compression; the tiny used Swiper ranges only define unused custom properties. The unused anime.js script and redundant preconnects were also removed; no anime API consumer exists. Font Awesome **stays**: default-fixture coverage alone missed its conditional published social-link icons. This is why coverage alone was not treated as proof of removal safety. CSS coverage also does not reliably account for font-face usage; active fonts and reduced-motion Lenis are assessed separately. See [asset evidence](evidence/HOMEPAGE_ASSET_REVIEW.json). No active animation/font replacement or self-hosting licence assumption was made. Full photographic geometry/typography comparisons are rerun after this cleanup; removed references are explicit head/body-source differences outside the main/header attribute contract.

No optional analytics was enabled, consent policy changed or third-party origin added. Existing external-resource processing/availability remains an owner concern. Static stock-provider caching is separate from private CMS derivatives: this change does not establish consent revocation at a stock CDN, change private no-store policy or make private masters public.

## Lab methodology and results

Chromium 156.0.8078.79 / Playwright 1.65.0 / Node 24.22.1 / PHP 8.4.27, 10 November 2026 MYT. Three independent contexts per width, each cold then a fully primed warm navigation: **30 original + 30 final observations**, plus **ten separate full-scroll observations** (one pair per width). The original complete desktop sample aligns with Phase 3D.3’s approximately 15.1MB result. Warm priming is unshaped so the original timed-out cold page does not masquerade as a fully populated cache. Desktop 1440px is unshaped; 768/390/375/320px request 4x CPU, 200,000 bytes/s and 150ms latency. All use DPR1, 1000px height, reduced motion and a 25s load deadline plus 1.5s observation. Identical PHP/Vite configuration and synthetic homepage defaults are used. These are browser lab samples, not field percentiles or guaranteed network throughput; external CDNs and shared cloud scheduling vary.

Original incomplete transfers are shown as **observed bytes including pending encoded payload**, with * marking timeout/partial LCP. The legacy loadingFinished-only counter would show only about 389KB on those incomplete pages, which is not their actual eventual size. Completed-request bytes and every metric’s median/range/sample count are also retained in [HOMEPAGE_LAB.json](evidence/HOMEPAGE_LAB.json), together with initial request waterfalls for all five widths before/after.

| Original cold width | Observed MB | Image MB | Image requests | LCP ms median (range) | FCP ms median | TTFB ms median | Maximum CLS | Load completed |
| --- | ---: | ---: | ---: | --- | ---: | ---: | ---: | --- |
| 1440 | 15.091 | 14.662 | 5 | 1276 (632–3296) | 1276 | 62.1 | 0.0004 | 3/3 |
| 768 | 10.902* | 10.553* | 5 | 2980 (2972–4412)* | 2980 | 54.8 | 0.0004 | 0/3 |
| 390 | 5.349* | 5.000* | 5 | 3280 (2716–3524)* | 2456 | 50.7 | 0.0148 | 0/3 |
| 375 | 8.522* | 8.174* | 5 | 3232 (2920–3784)* | 3232 | 43.8 | 0.0159 | 0/3 |
| 320 | 11.666* | 11.318* | 5 | 2836 (2824–4040)* | 2352 | 118.1 | 0.0000 | 0/3 |

| Final cold width | Total MB | Image KB | Image requests | LCP ms median (range) | FCP ms median | TTFB ms median | Maximum CLS | Load completed |
| --- | ---: | ---: | ---: | --- | ---: | ---: | ---: | --- |
| 1440 | 0.516 | 93.5 | 2 | 508 (408–552) | 508 | 34.8 | 0.0004 | 3/3 |
| 768 | 0.516 | 93.5 | 2 | 2484 (2328–2608) | 2284 | 196.9 | 0.0004 | 3/3 |
| 390 | 0.516 | 93.5 | 2 | 2276 (2252–2508) | 2200 | 61.2 | 0.0148 | 3/3 |
| 375 | 0.516 | 93.5 | 2 | 2340 (2228–2360) | 2236 | 61.6 | 0.0159 | 3/3 |
| 320 | 0.516 | 93.5 | 2 | 2300 (2260–2392) | 2184 | 40.3 | 0.0000 | 3/3 |

| Warm width | Original → final total KB | Original → final image KB | Original LCP ms median (range) | Final LCP ms median (range) | Final max CLS | Completion before/after |
| --- | ---: | ---: | --- | --- | ---: | --- |
| 1440 | 348.2 → 363.6 | 40.4 → 40.4 | 962 (712–1212) | 172 (156–180) | 0.0000 | 3/3 → 3/3 |
| 768 | 348.2 → 363.6 | 40.4 → 40.4 | 2332 (2300–2536) | 1772 (1704–1948) | 0.0000 | 3/3 → 3/3 |
| 390 | 348.2 → 363.6 | 40.4 → 40.4 | 2128 (2120–2424) | 1716 (1692–1820) | 0.0000 | 3/3 → 3/3 |
| 375 | 348.2 → 363.6 | 40.4 → 40.4 | 2508 (2292–2568) | 1768 (1740–1812) | 0.0000 | 3/3 → 3/3 |
| 320 | 348.2 → 363.6 | 40.4 → 40.4 | 2544 (2288–2756) | 1728 (1712–1760) | 0.0000 | 3/3 → 3/3 |

Complete desktop initial transfer falls **96.6%** (15.091MB → 0.516MB). All fifteen final cold loads and all fifteen warm loads complete, with zero recorded failed requests/page exceptions in the reported final series. All final cold **median** LCPs are below 2.5s, but individual samples include values above it; no all-sample or field pass is claimed. The measured initial LCP remains H1. One original warm desktop LCP was unavailable (n=2), retained rather than invented. Warm payload grows about 15.4KB in this uncompressed local setup because explicit srcsets add HTML; photograph caching still works. A production compression/cache result is not implied.

Full scroll accounts for deferred cost, not merely a lower startup number. Every visible photograph decoded; hidden desktop-only slots remain hidden. These are single cold/warm pairs per width, **not repeated distributions**, and their late scrolled LCP entries must not be used as initial-load CWV.

| Width | Full-scroll cold total MB | Image KB | Image requests | Warm total KB | Failed requests |
| --- | ---: | ---: | ---: | ---: | ---: |
| 1440 | 1.105 | 682.8 | 9 | 363.6 | 0 |
| 768 | 1.037 | 614.2 | 6 | 363.6 | 0 |
| 390 | 0.995 | 572.1 | 5 | 363.6 | 0 |
| 375 | 0.994 | 572.1 | 5 | 363.6 | 0 |
| 320 | 0.994 | 572.1 | 5 | 363.6 | 0 |

Even after full desktop scrolling, transfer is **92.7% below** the original desktop page, which already eagerly downloaded all four original JPEGs. Different resized widths explain additional image requests while total bytes remain far lower. Preserve photo quality rather than eliminating necessary responsive requests.

Failed attempts are not concealed: an interrupted series encountered a local QA-server exit/connection refusal and was retained but not treated as a complete run. A later 320px profile had eight failed external requests in its first cold sample and one failed font request in its second, during transient environment/CDN errors. After runtime policy returned to enforced and a fresh probe succeeded, **the entire 320px cold/warm profile was repeated**, not just its fastest sample. All six original profile rows, including the clean third sample and warm observations, are retained in the evidence JSON. Other valid slow observations remain in the reported ranges. Provider/network availability remains a real operational dependency; these laboratory retries do not prove external reliability.


## Visual review

The original published DOM/screenshot references at `/workspace/tooling/site-settings-qa/baseline` and the committed original fixture were retained, never regenerated. Their external replay metadata contains **failed requests for every external asset**, including photographs/fonts. Those references still protect the original offline structure and fallback rendering, but cannot prove photographic quality. New intrinsic image dimensions also intentionally reserve space when an image fails, rather than reproducing collapsed broken-image layout; original offline main screenshots must not be described as pixel-identical.

Before changing the homepage, an additional original-source photographic reference was captured at 375/768/1440px under `/workspace/tooling/homepage-performance/visual`, with **all thirteen photos decoded**, original fonts/styles recorded and external bytes retained for repeatable visual comparison. Optimized comparison replays those same font/design resources while fetching the real optimized photo bytes. Original before captures remain intact. Early geometry capture recorded different scroll offsets under smooth scrolling; comparison converts visible main coordinates to document-relative coordinates and retains the originals. Hidden zero rectangles have no meaningful vertical position. Later captures use instant audit scrolling; product scrolling/motion is unchanged.

Final explicit-contract DOM comparison passes at all three widths. Photographic comparison checks **307 main/header nodes at each width**, all thirteen decoded same-source photos, and unchanged full-page dimensions. Maximum visible geometry difference is **0.015625px**, within the stated 0.1px subpixel tolerance. [HOMEPAGE_VISUAL_REVIEW.json](evidence/HOMEPAGE_VISUAL_REVIEW.json) retains both photographic and old offline pixel results.

| Width | Photographic main dimensions before/after | Main mean absolute RGB error (0–255) | Main RMS RGB error | Original offline header pixels | Original offline main pixels |
| --- | --- | ---: | ---: | --- | --- |
| 375 | 375×13095, equal | 0.527 | 1.659 | identical | different: reserved broken-image space |
| 768 | 768×12532, equal | 0.646 | 1.487 | identical | different: reserved broken-image space |
| 1440 | 1440×9821, equal | 0.581 | 1.434 | identical | different: reserved broken-image space |

The loaded-photo header dimensions also match; its pixels differ slightly because the same optimized photo is visible through the transparent header. Original offline main image heights change from 12,164/11,079/9,194px to 13,444/12,609/9,873px at 375/768/1440: this is a **reported failed-resource-state difference**, not a claim of identical offline screenshots. Actual fully loaded photographic main dimensions remain 13,095/12,532/9,821px before and after.

Reproduce the geometric and RGB comparison (Pillow is external test tooling):

```sh
python3 tests/Browser/compare-homepage-visuals.py \
  /path/to/retained-photographic-reference \
  /path/to/retained-original-offline-reference
```


Compression/resampling and the transparent header's underlying photo are expected pixel differences. They are reported, not suppressed. Source IDs, object-fit/position, classes, full-page dimensions, text and spacing are independently checked. Human visual review of the paired photo crops found no composition change; small RGB error or an automated score alone cannot certify premium photographic quality. Owner review of the retained before/after images is still required. No screenshot reference was overwritten to turn a mismatch green.

## Validation, reproduction and remaining work

- Baseline **300 tests / 2,312 assertions**; final **303 / 2,517**, including every earlier booking, communication, CMS, privacy and media suite. No existing test was removed or weakened; the preservation expectation now applies only its explicitly enumerated review contract against the immutable original.
- Existing Chromium regression set: **326 page/viewport checks** (Stories 42; Services/Packages 91; Portfolio 35; Media 18; settings/legal/consent 84; public navigation 56). After the final asset cleanup, settings/consent 84 and public 56 were repeated; these are not inflated into extra unique coverage. The settings suite additionally checks the actual enabled social icon still receives its Font Awesome family/pseudo-element.
- **22 final homepage acceptance checks** pass: mobile menu/Escape, existing AOS initialization, Contact destination/keyboard/accessible name, valid isolated enquiry, JavaScript-disabled photo/content/navigation, every visible photo's crop-aware source resolution at 390px DPR1/2/3 and 1440px DPR1, WebP/JPEG fallback negotiation. No live message was sent.
- Firefox 159 additionally passes five requested widths with actual image decoding, no overflow/JS/resource failures, mobile menu fallback and keyboard Contact. Its bundled profile initially lacked the managed proxy CA; importing the supplied CA into a private QA profile fixed that environment issue with TLS verification kept enabled. Normal navigation cancellations are recorded separately; final repeat has none.
- Final console/network/overflow checks at all five widths pass. Automated WCAG-oriented scans at 375/1440px report **zero violations**; incomplete colour-contrast/ARIA rules still require human review. This is not full conformance. Evidence: [HOMEPAGE_ACCESSIBILITY.json](evidence/HOMEPAGE_ACCESSIBILITY.json).
- Production Vite build, Blade compilation, compiled/source PHP syntax, repository-wide Pint and whitespace checks pass. No dependency lock or private-media/booking/communication/database code changed. No new MySQL/restore/production test is claimed; Phase 3D.3 evidence remains historical.
- Original fixture hash, exact contractual DOM and loaded-photo geometry checks pass. All six photographic screenshots and all six original offline screenshots are retained with explicitly reported pixel differences; no originals were regenerated.


To repeat on isolated original-base and feature instances with matching fixtures/build/runtime:

```sh
PUBLIC_TEST_URL=http://127.0.0.1:8010 \
PLAYWRIGHT_MODULE=/path/to/playwright \
HOMEPAGE_REPORT_DIR=/tmp/homepage-cold-warm \
node tests/Browser/homepage-performance.cjs

# Separate full-page deferred cost; scroll-run LCP is not initial-load LCP.
PUBLIC_TEST_URL=http://127.0.0.1:8010 \
PLAYWRIGHT_MODULE=/path/to/playwright \
HOMEPAGE_SAMPLES=1 HOMEPAGE_SCROLL=1 \
HOMEPAGE_REPORT_DIR=/tmp/homepage-full-scroll \
node tests/Browser/homepage-performance.cjs
```

Use a fresh, synthetic database/private volume and disabled delivery fuse, not application/customer data. Existing guarded `tests/Staging/seed-browser.php` can supply the readiness-path CMS fixtures; run Stories before Services/Packages, then fresh exclusive media for Portfolio and settings, followed by Media/consent/public checks. Keep PHPUnit's `DB_DATABASE=:memory:` environment separate from browser QA: an exported browser database can otherwise be reset by RefreshDatabase. The audit corrected this isolated fixture setup and reran the suites; no actual customer database was involved. Browser scripts require their documented synthetic passwords/images; never print or commit those values.

The preservation runner remains compare-only for the established reference. The new photographic capture helper refuses to overwrite its before reference; use it only against the original before implementation. Reports/waterfalls/screenshots are retained outside Git under `/workspace/tooling/homepage-performance/`; aggregate nonsecret evidence is committed below. No Lighthouse score, field INP/75th percentile, real device/Safari, target production hosting/cache/TLS, uptime/rights or full WCAG claim follows from these lab runs.

Other **eight original demo anchors** still have empty destinations (hero WhatsApp, featured-story, three story cards and three package rows). This phase corrects the explicitly requested enquiry strip only; it does not invent client stories/package slugs or redesign demo content. Those navigation/content decisions remain an owner-reviewed P2 follow-up. Production infrastructure/database/version, actual backup/restore, authentic content/legal/rights, physical/assistive-device and Search Console gates in PRODUCTION_READINESS.md remain open. Email stays off pending separate authorisation. No merge, deploy, production migration/configuration, DNS or live send occurred.

## Dynamic homepage CMS follow-up — 11 November 2026

The dynamic integration preserves the original stock helper, fixed photography, application CSS/JavaScript and E1/E2 fixtures. Current records replace demo slots, and the owner approved up to three matching Selected Work cards. Native-lazy lab initial medians are 0.526MB desktop / 0.512MB mobile populated, versus fresh pre-change 0.518MB; synthetic populated full-scroll desktop is 1.222MB, including 0.237MB in five unique CMS derivative requests. No original masters, duplicate CMS URL requests or new production JavaScript were observed.

These are **not** universal performance passes: one populated mobile cold sample recorded CLS 0.21248, not reproduced in three extra cold traces; initial mobile LCP ranges were 2324–2592ms in the main series and 2656–3268ms in diagnostics. Preserve these outliers and investigate on production-equivalent staging. All 46 observations completed without failed requests/console errors. Full methods, empty/populated/scroll/diagnostic series, image-cost differences, exact preservation evidence and unresolved contrast/CWV limits are in HOMEPAGE_CMS_INTEGRATION.md and evidence/HOMEPAGE_CMS_QA.json. Historical E1 figures above remain unchanged.
