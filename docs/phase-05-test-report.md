# Phase 05 verification

The approved starting commit is `5326202a8a40c3a3c5921d7516283537cab95fab`. It includes the reviewed Phase 04 change `a1fd7cc67fa003998aa6b1ff03d42d9840dbcf6d`.

| Check | Local result |
| --- | --- |
| Locked install and content validation | Passed. The ordinary catalogue still contains four approved services and fourteen approved packages. |
| Astro and strict TypeScript, lint and formatting | Passed. |
| Ordinary and isolated fixture builds | Passed. The ordinary artifact contains 29 HTML documents, including the branded 404. |
| Clean committed build | Exported only the committed static directory, installed the lockfile and built all 29 documents in 2.56 s. The resulting directory matched the main local build byte for byte. |
| Node and Playwright | 52 Node and 74 Playwright tests passed, zero failed. |
| Indexing and metadata | Development, preview and fixture outputs remain non-indexable. An isolated candidate emitted 24 matching canonicals and sitemap URLs. A production build without approval fails. |
| Routes and content | Every ordinary document was checked for unique titles and descriptions, valid internal links and fragment destinations. No fixture content or test recipient in the ordinary output. |
| Security and privacy | Static CSP and local response-header trial passed the scripted interactions. Enquiry inputs remain local unless customer action uses a separately approved transfer. |
| Responsive and accessibility | Nine widths from 320px through 1920px. Chromium manual checks include 200% root text at 320px on Contact, skip/focus, native dialogs and FAQ. |

The isolated fixtures exercise exact, quotation-only and unpriced packages alongside the approved starting-price path. The test suite covers reduced motion, no-JavaScript core content, an intercepted handoff, edit and copy behaviour. Automated accessibility and lab performance evidence are linked below. Firefox and WebKit downloads returned domain-policy 403 responses from the browser distribution hosts. No physical device or screen-reader run was available.

The hosted Astro workflow remains the release CI entry point. The draft PR records the actual Hosted Astro and legacy PHP matrix outcomes. No tracking, deployment, indexing activation or actual WhatsApp transfer was exercised.

[Performance and build inventory](phase-05-performance-report.md) · [Contrast and screenshots](phase-05-contrast-remediation.md) · [Manual browser evidence](evidence/phase-05/manual-browser.json)
