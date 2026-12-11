# Phase 04 verification

The ordinary and fixture builds use the existing Astro and Playwright configurations. The Browser plugin was unavailable. Browser automation used local Chromium against the static preview, with the external handoff intercepted. The ordinary and fixture preview URLs were loopback-only.

| Check | Result |
| --- | --- |
| `npm ci`, `npm run content:validate` | Passed. The validator found 18 approved commercial entries and 28 public routes before the 404 document. |
| `npm run check`, `npm run lint`, `npm run format:check` | Passed. Astro reported zero diagnostics. |
| `npm run build`, isolated fixture build | Passed. |
| `npm test` | 50 Node and 68 Playwright tests passed, zero failed. |
| Ordinary build isolation | All 29 HTML files carry `noindex, nofollow`. The output scan and regression test found no fixture records or test recipient. |
| Browser review | Preview page status, interactive states, overflow, console and framework overlays verified. The evidence capture recorded no client warnings or errors. |

The regression suite covers four service entry points and all fourteen package links, prices and preselection states. New tests verify invalid and mismatched scope, native validation and errors, special characters and dates, storage and request behaviour, the intercepted fixture-only WhatsApp destination, mobile gallery navigation, category history, FAQ search and no-JavaScript content. The site shell and enquiry journey were checked at 320, 375, 390, 430, 768, 1024, 1280, 1440 and 1920 pixels. The tests do not send WhatsApp messages or cover real client media, physical devices or assistive technologies.

| Build | HTML | Other assets | Total files | Bytes | Generated WebP variants | Largest file | Build time |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Phase 03B ordinary | 29 | 28 | 57 | 1,620,660 | 17 | 446,658 B | 1.12 s |
| Phase 04 ordinary | 29 | 29 | 58 | 1,643,950 | 17 | 446,658 B | 1.21 s |
| Phase 04 fixture | 21 | 32 | 53 | 1,654,360 | 20 | 446,658 B | 1.41 s |

The ordinary build added one net asset and 23,290 bytes. The largest file is the homepage closing WebP. The output fits the [Workers Static Assets Free limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets) of 20,000 files per Worker version and 25 MiB per file. See the [per-file inventory](evidence/phase-04/build-inventory.json).

`npm audit` reports four existing moderate entries in the Astro/SVGO chain. The registry still lists the pinned Astro 7.5.0 and SVGO 4.1.0 as latest. The forced npm remediation would install Astro 5.15.9, so dependency remediation remains a Phase 05 item. Hosted Astro and the separate inherited Laravel jobs are reported in the draft PR.

## Visual evidence

The [capture manifest](evidence/phase-04/manifest.json) identifies ordinary and fixture-only captures. Compared with [Phase 03B](phase-03b-visual-review.md), the contact panel changes from a disabled preview to an interactive preparation and review flow. Package comparison keeps the editorial grid, the homepage preserves its section order, and interactive media and approved-content search are shown only where records exist.

| State | Evidence |
| --- | --- |
| Package comparison and detail | [Comparison](evidence/phase-04/package-comparison.jpg) · [Detail](evidence/phase-04/package-detail.jpg) |
| Ordinary contact | [Form](evidence/phase-04/contact-form.jpg) · [Preselection](evidence/phase-04/preselected-package.jpg) · [Review](evidence/phase-04/ordinary-message-review.jpg) |
| Error and unavailable states | [Invalid input](evidence/phase-04/invalid-input.jpg) · [Invalid package context](evidence/phase-04/invalid-package-context.jpg) · [Missing recipient](evidence/phase-04/missing-recipient.jpg) |
| Fixture-only interactions | [WhatsApp review](evidence/phase-04/fixture-message-review.jpg) · [Portfolio filters](evidence/phase-04/fixture-portfolio-filter.jpg) · [Gallery lightbox](evidence/phase-04/fixture-gallery-lightbox.jpg) · [FAQ search](evidence/phase-04/fixture-faq-search.jpg) |
| Navigation | [Mobile menu](evidence/phase-04/mobile-navigation.jpg) |
