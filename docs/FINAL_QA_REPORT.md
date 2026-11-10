# Phase 3D.3 audit plan and evidence register

Started 10 November 2026 MYT. PR #10 verified merged 7 November 2026 at 06:03:53 UTC; freshly fetched main `f86c9e8dd323b2702c563413bb650002b8430f8d`. Branch `feature/phase-3d3-production-readiness`. This plan precedes application changes. No production deployment, configuration change, DNS change, live email or actual customer-data test is authorised.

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
