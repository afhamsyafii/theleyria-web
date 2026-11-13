# Staff security staging verification

Phase 3F, 13 November 2026 (MYT). Base main `32e11b6` includes merged PR #15. Results below describe isolated fixtures, never actual staff/customer data or production verification. Infrastructure facts/assumptions and executable setup are in STAGING_SETUP.md; exact final counts and machine evidence are in VALIDATION.md.

## MySQL migration and concurrency

Verified on local **MySQL 8.4.13 / InnoDB / utf8mb4_unicode_ci**, PHP 8.4.27. The production major/provider remains unknown.

`THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-staff-security.php` creates only new random `theleyria_audit_<12 hex>` schemas on fixed loopback 33067. It applies all earlier migrations **before** the staff migration, inserts Super Admin/Admin/Editor/former staff/ordinary users with real synthetic native hashes/remember values, an immutable revision with real author/reviewer FKs and a historical staff audit subject. It checks every prior user column/hash/role/verification/remember/date, account readiness defaults, historical `was_staff` classification, author/reviewer/audit integrity, both new indexes and singleton lock row. A fresh native HTTP-kernel login succeeds for each of the five preserved identities after upgrade, including former staff/ordinary accounts with their original nonprivileged redirect. No prior user is silently invited, disabled or assigned another role.

The script imports a complete upgraded dump into a second owned schema and compares all user columns including an intentionally inactive account/epoch. It then runs isolated down/re-up: rows/roles/history survive, but the disabled state does not. This confirms **security schema downgrade is unsafe without state reconciliation**. The complete backup retains inactive/epoch evidence. The down test is evidence of a destructive boundary, not a recommended production recovery method.

`THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-readiness.php` now runs **22 independent-process pairs**, retaining all seventeen existing booking/content/media/communications/deadlock cases and adding:

| Staff pair | Observed invariant |
| --- | --- |
| Two owners concurrently demote themselves through trusted locked provisioning | Exactly one saved and one protected; at least one active password-ready Super Admin remains |
| Two edits to one version | One saved, one stale; no lost update |
| Actor demotion contending with that actor's mutation | Mutation succeeds before revocation or is denied after the freshly locked role check; no post-revocation authority adoption |
| Actor deactivation contending with mutation | Same ordering rule; inactive actor cannot perform a later committed privileged mutation |
| Two native HTTP reset consumptions of one token | One succeeds, one stale; native token row is consumed once |

Races use independent PHP processes/barriers against MySQL, not SQLite or an in-process mock. The induced deadlock also verifies bounded Laravel retry. Each runner deletes only schemas/directories it created in `finally`; inspect failures before rerunning. Keep SQLite regressions as an additional engine check, not a substitute.

## Real authentication/session verification

The staging web layer uses workspace-local **Nginx 1.26.3 + PHP-FPM 8.4.27**, document root `public/`, private media outside it, and local TLS explicitly trusted by the test clients. Database sessions and a separate persistent private **file session** directory are exercised; `SESSION_FILES_PATH` is now configurable with the unchanged existing default. No Redis/session cluster was supplied or selected; Redis/cookie/S3/external broker configuration alone is not validation.

`tests/Browser/phase3f-security.cjs` uses real HTTPS cookie jars, native production middleware/CSRF, secure/HttpOnly/Lax cookies and independent clients. It verifies login/logout, remember-only recovery before revocation, actual selected session persistence, wrong-current-password rejection, protected HTTP role updates, stale session and old remember-cookie rejection, deactivation/new-login rejection/reactivation with fresh login, Admin denial, ordinary-account cross-ID JSON isolation and self-lockout prevention. Fresh native login records reliable timestamps; the full PHP suite retains last-owner, provisioning, rate-limit, profile/ownership and audit regressions. Last-owner concurrency is separately exercised directly on MySQL above.

Session revocation applies on subsequent requests; an already-running HTTP request/provider call cannot be recalled. File sessions need persistent correctly permissioned storage on the chosen topology. Database session/cache/queue connection capacity and distributed-node behaviour remain target infrastructure checks.

## Private onboarding and reset safety

Native `staff:setup-link` remains a reviewed trusted-console action. Generated URLs are written only to new owner-only files under an owner-only directory, never printed in reports or browser screenshots. Web create/setup does not send an invitation or expose a password/hash/token. Existing roles, current-password review, immutable author ownership and private audit remain unchanged.

The HTTPS staging probe checks file mode `0600`, overwrite refusal, public-root/broad-directory refusal, inactive-account refusal, replacement-token invalidation, 60-minute expiry, one-time consumption, recipient-chosen native password/login and audit secret absence. Reset pages are no-store/noindex. A Firefox request observation checks that reset-token paths do not enter outgoing referrers; no reset-page screenshot, trace, HAR or raw HTML is retained.

Three confirmed defects were reproduced before correction:

- **P2:** native reset accepted an array through the weak token rule and reached `password_verify` with an array, producing HTTP 500. The token is now a bounded string; malformed payloads return validation errors without changing credentials.
- **P2:** Invalid native reset submissions returned different unknown-account/token errors. Unknown-account failures now use the same invalid-token response, verified with real HTTPS/CSRF as well as PHP regression checks. This prevents the demonstrated message-based enumeration; no constant-time guarantee is claimed.
- **P2:** `strict-origin-when-cross-origin` still forwards full token URLs on same-origin asset requests. Reset/request routes now send `Referrer-Policy: no-referrer`, including validation responses. Existing public/admin policy and approved UI are unchanged.

**72 database + 73 file = 145 real HTTPS checks pass**, including the Firefox no-referrer observation with a trusted private CA/server chain. Three focused PHP regressions fail on the original implementation and pass after correction. Infrastructure must additionally redact reset URI/query/referer from access/error/APM logs; an application header cannot sanitize web-server failure logs. The staging access log is status/timing-only, key/handoff/profile/session files are private and cleanup removes them after evidence collection. Review custom aliases/parent directories, owner identity and private transfer channel; a file-mode check does not establish production backup/host security.

## Delivery and recovery boundaries

The ordinary staging/default application fuse is off and returns `live_delivery_disabled`. Positive-path communication acceptance is exercised only in a separate temporary **local array-only process**: both mailer names are `array`, explicit test transport is on, and the fixture-only gate is enabled to traverse the existing delivery contract. No provider credentials or SMTP transport are selected. The process is stopped and the disabled-fuse default restored afterward. This does not enable the application's real mail configuration or verify inbox/provider delivery. Every accepted fixture row must record array transport/simulation; restored real jobs are never processed.

MySQL dump/import and authenticated encrypted database/media archives, original/derivative checksums, complete row digests, restored application key and wrong-key rejection are recorded in BACKUP_RESTORE_RUNBOOK.md. A status/epoch-preserving full restore is preferable to security down migrations. Ready owners can recover through private native tokens without first disabling the final owner.

Remaining launch decisions include actual production major/topology/session/cache driver, protected off-host backup/key recovery, canonical HTTPS/proxy/CDN rules, supervision/cron/monitoring, owner content/crew/legal/rights approvals, physical/assistive devices and inherited homepage contrast/lab LCP/CLS. A green local application/staging check is not production go-live approval.
