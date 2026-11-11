# Final QA report — Phase 3D.3

**Phase 3E.2 current navigation status:** H01 hero WhatsApp is repaired and seven unapproved demos are explicitly inactive under the owner’s decision. No active empty link remains in the audited states; all six optimized photographic comparisons are identical. See [NAVIGATION_AUDIT.md](NAVIGATION_AUDIT.md) and [CONTENT_APPROVAL_CHECKLIST.md](CONTENT_APPROVAL_CHECKLIST.md) for current evidence/decisions. Earlier milestone results below remain historical; content and production gates are not launch-approved.

Started 10 November 2026 MYT. PR #10 verified merged 7 November 2026 at 06:03:53 UTC; freshly fetched main `f86c9e8dd323b2702c563413bb650002b8430f8d`. Branch `feature/phase-3d3-production-readiness`. This plan precedes application changes. No production deployment, configuration change, DNS change, live email or actual customer-data test is authorised.


## Phase 3E.1 frontend follow-up — 10 November 2026 MYT

The requested homepage performance and enquiry-strip fixes are implemented on `feature/phase-3e1-homepage-performance` for review. Initial desktop transfer is **0.516MB vs 15.091MB (96.6% lower)**; full scrolling is **1.105MB (92.7% lower)**. All final repeated constrained cold/warm loads complete; cold LCP medians at 1440/768/390/375/320px are **508/2484/2276/2340/2300ms**, with individual outliers retained. Same photograph IDs, crop/classes/fonts/motion and original fixture remain; explicit delivery/CTA changes and nonidentical photographic/offline screenshots are documented, not hidden. A demonstrated no-JavaScript visibility defect and unused resource references are corrected.

Final PHP regression: **303 tests / 2,517 assertions**. Existing Chromium coverage is **326 representative page/viewport checks**; settings/consent and public navigation were repeated after asset cleanup. Homepage acceptance adds 22 checks and five Firefox homepage viewports with real photo decoding; final five-width console/network checks and two automated accessibility scans pass. See [the complete implementation, source inventory, lab tables, visual evidence and limitations](HOMEPAGE_PERFORMANCE.md). The Phase 3D.3 table below is historical; its homepage transfer and specific enquiry-strip findings are superseded. All other production/recovery/content/rights/device gates remain, and **eight other original demo anchors still need owner-approved destinations**. No merge, deployment or live email is authorised/performed by this work.


## Executive conclusion

**Application audit/remediation is ready for review; production launch remains blocked by the open gates below.** No reproducible application P0 issue was found. Compatible dependency patches and confirmed P2 auth/privacy/headers/performance/accessibility/SEO corrections are implemented and validated. Staging-equivalent results do not prove the actual hosting, database, backups, provider or legal/content readiness.

| Evidence | Final result / scope |
| --- | --- |
| Baseline | 285 tests / 2,199 assertions on refreshed main |
| Backend | **300 tests / 2,312 assertions**, all prior suites retained; sixteen independent-process SQLite races included |
| Chromium | **573** standard page/viewport combinations, no overflow/JS failures; requested 390px added |
| Firefox | **112** combinations across all seven requested widths, mobile-menu fallback/lightbox and representative admin editors; no overflow/JS failures |
| Acceptance / keyboard | Single package → enquiry snapshot → internal notice → assignment/reminder → real booking → approved preview → array queue → private history journey: **16/16** checks. Two additional keyboard-only Story/Journal Up/Down reorder/restore workflows pass without saving. |
| Accessibility | Zero automated A/AA violations on **13 public + 7 admin** representative pages after footer/reflow fixes; manual scope and incomplete/physical-device limits documented |
| MySQL | **8.4.13, seventeen independent-process cases**, including booking capacity/date conflicts, content/media-reference versions, delivery/reminder/confirmation/cancellation claims and an induced deadlock retry. Actual production-major match unknown. |
| Recovery / integrity | Fresh migrations; populated pre-communications upgrade; **58 tables / 103 FKs**, matching full-table SHA-256 digests and a restored pre-upgrade CMS revision, unique booking indexes, exact decimal/MYT/history, FK transaction rollback, five private media-file checksums and synthetic-key/snapshot restore; latest down migration preserves prior fixture rows |
| Performance | 26 route/profile navigation samples plus ten menu-interaction candidates; script transfer about **46% lower** on the profiled interior page. Homepage image cost/mobile deadline remains a launch gate. No field percentiles/real-user INP or production throughput claim. |
| SEO / privacy | Meaningful homepage head metadata and pagination canonicals corrected; sitemap/publication/withdrawal/JSON-LD/private-marker checks; actual Google verification/indexing not performed |
| Homepage | Original template and approved fixture unchanged. Main/header DOM identical at **375/768/1440px**, all **six screenshots pixel-identical**. Footer ivory opacity intentionally changed for contrast; no full-footer identity claim. |
| Dependencies / build | Final Composer/npm audit zero known advisories; build, repository Pint, Blade compilation/compiled PHP, source PHP syntax and diff checks pass |
| Communications | Fake/array/marker evidence only; real database queue worker exercised with array mail. Actual application fuse/routing approval defaults preserved; no live email/provider test. |

## Unresolved launch blockers and remediation order

1. **Phase 3E.1 lab remediation complete; production review remains:** the original 15.1MB homepage/timeout finding is addressed by responsive same-photo delivery and measured resource cleanup. See HOMEPAGE_PERFORMANCE.md for actual results, explicit review differences and remaining field/hosting dependencies. The earlier Services/FAQ timing observations have not been remeasured in this homepage-only phase.
2. **P1 / missing production evidence:** confirm actual database/major version, host/web server/proxy/CDN, HTTPS/canonical origin, private-volume/cache/session/worker/scheduler setup and monitoring. Repeat the disposable validation on an isolated match.
3. **P1 / operational recovery:** configure and actually restore protected production-equivalent database/media/key/environment backups with agreed RPO/RTO, retention and incident ownership. The synthetic restore does not verify actual backup archives.
4. **P1 / owner approvals:** authentic business/contact/pricing/photography/testimonial/legal/privacy/retention and third-party processing review. Do not publish illustrative or unapproved material as real client evidence.
5. **Phase 3E.1 specific enquiry CTA fixed / P2 demo follow-up remains:** the enquiry strip now opens Contact, covered by an explicit source/attribute contract and keyboard/form checks. Eight other legacy demo anchors remain empty; their content/destinations require owner review, not invented customer slugs.
6. **P2 / external/device checks:** real mobile/assistive-technology/WCAG review, Search Console ownership/indexing, proxy/cache revocation and any chosen live email/provider/domain test require separate actual evidence/authorisation. Email may remain disabled; it must not be enabled merely to complete a checklist.
7. **P2 / product/access decision:** decide whether ordinary public signup is needed and review staff-authentication/access policy. Signup is nonprivileged/rate limited, but existing duplicate-email behaviour is not enumeration-free.

No unapproved live email, production migration/configuration change, DNS/provider registration, customer-data mutation, merge, deployment or cloud-environment publication occurred. See [security findings](SECURITY_AUDIT.md), [performance](PERFORMANCE_REPORT.md), [accessibility](ACCESSIBILITY_AUDIT.md), [SEO](SEO_AUDIT.md) and [consolidated launch/operations checklist](PRODUCTION_READINESS.md). A green application suite is not launch approval.

## Original pre-change audit plan

## Audit order and acceptance evidence

| Workstream | Evidence / method | Gate |
| --- | --- | --- |
| A: security/privacy | Enumerate routes/controllers/gates, authentication/session/CSRF/role and cross-user probes; inspect media ingestion/delivery, safe renderers, metadata/logs, dependency audits and compatible staged headers | Fix reproducible P0/P1; record P2/P3 and deployment obligations |
| B: database/recovery | Disposable MySQL where feasible: fresh/populated migrations, decimal/MYT integrity, independent booking/content/media/delivery/reminder races and rollback/restore; isolated SQLite regressions retained | No customer database mutation; identify production engine/version uncertainty |
| C: performance | Browser lab navigation timings/LCP/CLS/transfer sizes on representative public pages; query profiling before targeted optimisation | Lab evidence only; INP/75th-percentile field metrics cannot be inferred |
| D: accessibility/responsiveness | Automated scans and manual keyboard/dialog/form/consent/editor probes at 320/375/390/768/1024/1440/1920, reduced motion and zoom | Minimal demonstrated fixes; preserve approved homepage baseline |
| E: SEO | Crawl rendered metadata, sitemap/robots, canonical origin, visibility/withdrawal, schema and links | No invented business attributes, obsolete FAQ schema or external verification claims |
| F/G: communication/UAT | Dedicated database worker with array mail only; full package-to-enquiry-to-assignment/reminder/booking/history and publication/withdrawal journeys; existing browser suites | Consent, booking singleton/capacity, immutable snapshots, independent media ownership and email fuse preserved |
| H/I: operations/reporting | Paired backup/restore fixture, deploy/rollback/monitoring runbooks; required reports, launch checklist, changed files, build/test/Blade/lint/format/diff and draft PR | Clearly separate passed checks, unresolved blockers, owner approval and production-dependent evidence |

## Initial risks requiring investigation (not confirmed defects)

| ID | Potential severity | Hypothesis / missing evidence | Next check |
| --- | --- | --- | --- |
| R01 | P1 | Production database/version/infrastructure not identified in existing docs; only SQLite races recorded | Try local disposable MySQL; record chosen version and missing production match |
| R02 | P1 | Security headers/CSP and secure session production defaults not established | Route/response/config and browser compatibility audit |
| R03 | P2 | Password reset returns distinct existing/unknown-account responses and lacks route-level IP throttle | Reproduce response enumeration and rate-limit behaviour |
| R04 | P1 | Production backup/restore and encrypted snapshot/key recovery unverified | Restore disposable database/private-media fixture and compare checksums |
| R05 | P1 | Dependency advisories may have appeared since last lock validation | Current Composer/npm audits with exact versions and reachability notes |
| R06 | P2 | Public/admin WCAG and lab performance lack measured evidence | Axe/browser keyboard/timing/transfer and query profiling |
| R07 | P1 | MySQL row-lock, datetime/decimal and schema behaviour may differ from SQLite | Independent-process staging races, migration and integrity checks |
| R08 | P1 | Live origin, legal/content approvals, domain/email/DNS, cache/proxy and physical devices remain unverified | Record owner/deployment launch gates; do not enable/send/deploy |

Findings will be updated with reproducible evidence, remediation and verification rather than treated as failures merely because evidence is absent. Existing pre-change homepage fixture and external resource/screenshot baseline remain the source of truth and will not be regenerated.

## Evidence and reproducibility

Reports describe actually performed checks and separate open hypotheses/owner gates. Detailed private logs, aggregate raw browser output and screenshots are under `/workspace/tooling/readiness-qa/` and `/workspace/tooling/readiness-*.log`; published nonsecret lab aggregates are in `docs/evidence/READINESS_LAB.json`. Existing published homepage reference images/DOM/external-resource replay remain under `/workspace/tooling/site-settings-qa/baseline/` and were not recaptured/replaced. Only compare outputs were produced.

Executable browser/regression fixtures are in `tests/Browser/` and `tests/Staging/seed-browser.php`; the new seed helper refuses production/nonisolated paths and requires an explicit synthetic password. MySQL scripts require explicit opt-in, fixed loopback staging and generated schema names, and only drop schemas they created. Test keys/fixtures/servers/databases are removed after validation; tools, reports and selected screenshots remain outside Git. The actual application database and existing photography are not used for destructive tests.

Browser lab performance uses single navigations and unusually compressible synthetic CMS photographs, not a representative production wedding library or sustained workload. Broad CSP remains report-only; actual future analytics/provider/hosting integrations require their own compatibility and privacy review. No full WCAG, field CWV, live SMTP, actual backup, DNS or Google coverage guarantee is implied.

## Dynamic homepage follow-up — 11 November 2026

Homepage CMS integration now reads existing public scopes/price/consent/media rules with safe empty states and the owner-approved Selected Work grid. Final PHP: **335 tests / 2,937 assertions**. Dynamic browser audit: **70 responsive observations / 259 checks**, plus 22 retained frontend checks and normal local CSRF rejection/acceptance. No production data, deployment or email enablement occurred. Original contracts remain immutable; intentional content/height changes and current evidence are in HOMEPAGE_CMS_INTEGRATION.md.

This does not clear prior production gates. A forced-visible original/new scan exposes five inherited contrast nodes in the populated homepage, and performance retains one CLS 0.21248 outlier plus constrained cold LCP variability through 3268ms. These unresolved review/staging findings are recorded openly; passing functional regressions are not launch approval.
