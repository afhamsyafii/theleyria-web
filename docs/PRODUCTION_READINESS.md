# Production readiness and launch gates

## Current decision: Phase 3G — NO-GO, 13 November 2026 (MYT)

**Application/release preparation is verified locally; actual hosting is not.** The owner selected **Hostinger Premium**, not purchased, and proposed `theleyria.com` or another available domain. No domain availability/ownership, account, actual PHP/DB/private storage/worker/backup/monitoring has been verified. [PR #17](https://github.com/afhamsyafii/theleyria/pull/17) is draft; no merge, provisioning, deployment, DNS change, live email or customer publication is authorised/performed.

| Area | Verified application/isolated evidence | Remaining mandatory gate |
| --- | --- | --- |
| Host suitability | Current official Premium docs reviewed; SSH/Composer, PHP selector and cron documented | Written worker supervision/restart/`pcntl`, private-root/storage and DB-engine/version evidence **before purchase**; PHP web workers are not Laravel daemons |
| Release / preflight | Final code artifact built twice with identical SHA-256, 77 no-dev Composer packages/6,591 inventoried files; no keys/env/customer data; private CLI/FPM checker, no writes; paired report 29 pass / 0 fail / 13 unknown | Actual public-only webroot or reviewed Hostinger public_html adaptation; runtime identities/cookies/proxy/HTTPS and external operational gates |
| Regression / CI | **385 PHP tests / 3,514 assertions**, PHP 8.2/8.3/8.4 CI, production builds/Blade/Pint/syntax/audits | Review/owner approval of exact release; untested PHP 8.5 is not approved by a provider selector |
| Database / recovery | MySQL 8.4.13: **35 staff migration checks**, **22 independent races**, 59 table digests/103 FKs/five private media files restored, wrong-key/tamper rejection | Isolated match of actual MySQL/MariaDB major/SQL mode/limits; real encrypted off-host backup/key/config/restore and approved retention/RPO/RTO |
| Auth / media | **145 native production-middleware HTTPS checks**, DB/file sessions; **399 crew/staff/navigation browser checks / 210 responsive observations / eight axe scans** | Actual intended store/topology/permissions, protected setup handoffs/logs, durable private mount and capacity |
| Public / business journey | **259 homepage checks / 70 responsive observations**, original contracts retained; 19 native false-fuse journey checks through enquiry/snapshot/internal notification/reminder/BookingManager | Owner authentic content/permissions/prices/contact/legal, physical-device/AT UAT |
| Contrast / preservation | Five inherited contrast nodes → zero at 375/768/1440; scoped existing-token/opacity CSS; six exact DOM/geometry and 12 RGB comparisons outside measured text; About/header identical | Owner visual review, real-image overlays/alt and broader manual accessibility; not complete WCAG conformance |
| Performance | 30/30 initial lab loads; cold mobile LCP medians **2.308 / 2.324s**, maximum CLS **0.02233**; no failures/overflow | Actual host/content/devices and later field metrics; earlier 0.21248 CLS spike not proven resolved |
| Communications / operations | Delivery false throughout 3G, native/communications array mail, unapproved templates unavailable, private notifications, actual artifact scheduler/empty worker and duplicate races | Durable supervisor/restart, installed minute cron/leadership, operational alerts/rotation. No positive worker transport acceptance or real provider/inbox test claimed in 3G |

No new confirmed P0/P1 application vulnerability was found in this stabilisation pass. The five confirmed P2 homepage contrast findings are corrected. Missing host/worker/private-root/DB/backup/key/monitoring evidence remains **release blocking**, not a fabricated confirmed vulnerability. New tooling defects found during rehearsal (absent-env diagnostic failure, alias/session-path validation gaps) were fixed with regression coverage; no existing application permissions/media policy was weakened.

**Next order:** owner confirms plan suitability → account/domain decision → authorised read-only host preflight and isolated target-equivalent DB tests → coherent off-host restore/key recovery/operational supervision → authentic content/legal/device approvals → separate exact-release deployment decision. Native password mail is separate from the communications fuse: prelaunch configuration must discard both via array mail, with `COMMUNICATION_LIVE_DELIVERY=false` and `COMMUNICATION_TEST_TRANSPORT=false`. Historical 3F positive array-only simulations below are not a new 3G enablement.

Use the [owner go/no-go checklist](GO_LIVE_CHECKLIST.md), [hosting evidence](HOSTING_COMPATIBILITY.md), [preflight](PRODUCTION_PREFLIGHT.md), [release process](RELEASE_PACKAGE.md), [deployment](DEPLOYMENT_RUNBOOK.md), [recovery](BACKUP_RESTORE_RUNBOOK.md) and current [validation](VALIDATION.md). Earlier sections are historical and do not override these unresolved gates.

Phase 3D.3 and its Phase 3E.1/3E.2 homepage/navigation follow-ups prepare a reviewable application and evidence; **production launch is not approved or verified**. No production infrastructure/version, canonical domain, DNS, provider account, real content/permission/legal approval or actual backup system was supplied. Local MySQL 8.4.13 is a staging equivalent, not proof of the intended production engine. Do not merge/deploy/send/configure providers automatically.

## Consolidated launch checklist and order

| Order | Gate | Current evidence / required action | Responsibility |
| --- | --- | --- | --- |
| 1 / P1 | Production host and database | Confirm engine/major version, hosting, PHP/FPM/web server, storage, proxy/CDN, cache and canonical HTTPS origin. Repeat engine/lock/restore tests on an isolated match. | Owner / operator |
| 2 / P1 | Recovery | Synthetic MySQL populated upgrade/restore, private media checksums and synthetic key recovery pass. Provision encrypted off-host backups, access/retention, restore drill and RPO/RTO for actual infrastructure. | Operator / owner |
| 3 / P1 | Authentic content/privacy | Approve legal documents, actual contact details, original imagery rights, testimonial evidence/identity flags, pricing/copy and cross-border/third-party/retention obligations. The homepage now uses published CMS records; no authentic content/consent approval is inferred from the integration or its isolated fixtures. | Owner / legal reviewer |
| 4 / P1 | Homepage review / production performance | Phase 3E.1 lab remediation: 15.091MB → 0.516MB initial desktop transfer; 1.105MB after full scroll; final constrained loads complete, cold LCP medians below 2.5s with individual outliers. Review the explicit photo/CTA contract and retained photographic/offline differences. Verify actual hosting, devices and field performance; lab results are not production CWV. See HOMEPAGE_PERFORMANCE.md. | Owner / frontend reviewer |
| 5 / P1 | Delivery operations | Keep fuse off until separate authorisation. Choose verified sender/provider/domain, protected credentials, supervised dedicated worker, cron/cache locks, visibility/timeout settings and controlled mailbox procedure. | Owner / operator |
| 6 / P2 | Accessibility / browsers | Automated and selected keyboard/reflow checks are recorded separately from conformance. Complete meaningful alt-text/contrast review against real imagery, assistive-technology and physical iPhone/Android tests. | Owner / accessibility reviewer |
| 7 / P2 | Search/crawling | Confirm HTTPS/canonical origin, robots/noindex choices, Search Console ownership and sitemap inspection after release authorisation. No Google indexing or DNS verification claim exists. | Owner / SEO operator |
| 8 / P2 | Public signup / staff auth | Decide whether ordinary public registration is wanted; it remains nonprivileged and rate limited. Review staff password/MFA/access policies and revocation responsibilities. | Owner |
| 9 / P2 | Observability / release | Alert on errors, disk capacity, denied access anomalies, queue age/failures/ambiguous records, missed scheduler and backup age. Configure log retention and staged CSP monitoring. | Operator |
| 10 / P2 | Homepage content publication / factual review | The dynamic integration removes the seven static demo controls and illustrative reviews. Current published CMS records independently populate the bounded slots; no title matching or content seeds. Owner approved up to three matching Selected Work cards. Populate authentic content/rights/prices/consent in the existing modules and review fixed copy against the actual catalogue. See HOMEPAGE_CMS_INTEGRATION.md and CONTENT_APPROVAL_CHECKLIST.md. | Owner / content reviewer |

Passed application checks, exact counts and residual issues are consolidated in FINAL_QA_REPORT.md. Security, performance, accessibility and SEO details are in their dedicated reports; avoid interpreting a green test count as launch approval.

## Runtime and release checklist

- PHP 8.2+ compatible locked dependencies (locally PHP 8.4; verify target FPM), extensions PDO MySQL/SQLite as selected, GD JPEG/PNG/WebP, EXIF, mbstring, XML/DOM, curl, zip, intl as required; pcntl for supervised Linux worker timeouts.
- Install locked Composer dependencies (`--no-dev --prefer-dist --no-interaction --optimize-autoloader` for release), build locked npm/Vite assets with compatible Node 22.12+ or current supported release. Deploy matching `public/build/manifest.json` and hashed files atomically; no development Vite/hot pointer.
- Serve **only `public/`**, deny dotfiles/backups/environment/dependency/source paths, HTTPS and canonical redirects before PHP, APP_ENV=production / APP_DEBUG=false / trusted APP_URL. Preserve protected APP_KEY and previous-key plan; never generate a replacement key for existing snapshots.
- Use a restricted application database identity, InnoDB/strict SQL, UTC server/session/timekeeping and correct charset/collation; migrations require backup, review and code/schema coordination. Never point staging scripts at a customer database.
- Mount private masters/derivatives outside public roots; no `storage:link` or CDN/web-server alias to the media root. Set least-privilege ownership, upload/body/memory limits and disk alerts; no chmod 777. Verify revocation/no-store at every proxy layer.
- Configure protected session/cache database or chosen infrastructure, secure HttpOnly/Lax cookies and appropriate lifetime, explicit trusted proxies, process supervision, queue broker visibility and scheduler cron. Check both web and worker PHP configuration.
- Keep mail credentials in the environment/secrets manager; configure provider/domain only after owner approval. `COMMUNICATION_LIVE_DELIVERY=false` remains the starting point. COMMUNICATION_OPERATIONS.md owns the detailed safe test/monitor/retry runbook.
- Restrict/encrypt database/media/key/environment/log backups; configure rotation, monitoring, restore access and incident contacts. Preserve database/private-file consistency using a maintenance/read-only window or a coordinated snapshot strategy that includes in-flight writes.
- Stage full route, role, publication, enquiry/booking, media revocation, analytics refusal/withdrawal, queue recovery and backup restoration tests with synthetic data. Remove staging accounts/fixtures before any real release and restrict/noindex staging.
- Obtain final owner review of the draft PR, unresolved gates and rollback plan before any separate merge/deployment decision.

## Executable isolated MySQL verification

Requires Docker and the application's matching PDO MySQL extension. These scripts intentionally use only a disposable loopback container, empty **test-only** root password and newly generated `theleyria_audit_<12 hex>` schemas; never copy those credentials into production. No destructive tests use an existing application/customer database.

```sh
# Tested official image digest; version observed: 8.4.13. Select a verified production-major match separately.
docker --host=unix:///var/run/docker.sock run -d --name theleyria-readiness-mysql \
  -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=theleyria_readiness \
  -p 127.0.0.1:33067:3306 \
  mysql:8.4@sha256:a81d043930e51745522bd5c430961cf8286f0a23f0a9a2a6e0108f7ea71b0902
# Wait for mysqladmin ping inside that container before running tests.
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-readiness.php
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-backup-restore.php
# Remove only this disposable audit container after collecting results.
docker --host=unix:///var/run/docker.sock rm -f theleyria-readiness-mysql
```

The race runner reuses the existing independent workers through a guarded CLI-only adapter. It creates/migrates fresh random schemas, exercises seventeen pairs (including an induced deadlock and bounded Laravel retry), checks logical outcomes, then drops only its generated schemas. The restore runner creates a populated pre-communications schema, checks upgrade preservation, exact DECIMAL/MYT/snapshot integrity and FK rollback, then dumps/restores a new schema plus private files and an ephemeral synthetic encryption key. Full-table SHA-256 digests match after restore, including the saved pre-upgrade CMS revision body. All schemas/temp keys/files are cleaned in `finally`. Inspect failures before rerunning; do not weaken expected outcomes or transplant this destructive procedure into production.

Native cloud Docker policy/proxy/CA instructions still apply. Do not change Docker credential configuration or point to a remote daemon accidentally. PostgreSQL, actual production MySQL settings/replication and managed-provider snapshots were not tested.

Phase 3E.2 verifies 314 PHP tests / 2,759 assertions, publication/withdrawal navigation, 140 Chromium/Firefox page/viewport checks and six pixel-identical optimized photographic comparisons. Unpublished policy destinations are rendered inactive without changing saved copy. Transfer remains comparable (about +0.45% navigation markup; unchanged image bytes). These results do not approve factual content, external contact ownership, legal terms, actual infrastructure/recovery or production launch.

## Dynamic homepage integration follow-up — 11 November 2026

The original palette, fonts, fixed photography, source CSS/JavaScript and public/private workflows remain. Safe empty groups intentionally collapse, and the owner-approved Selected Work grid is new inside its existing section. The homepage and fixed-content private preview share public-only content selection; pages and photographs retain no-store. No schema change, new publication authority, actual content seeding or infrastructure enablement is involved.

A forced-visible accessibility comparison finds **six inherited contrast nodes at each of 375/1440px on untouched main, five in the populated integration** (4.4:1 dark-section captions and 4.11:1 grey text on sand, below 4.5:1). Approved colours were preserved. This is an unresolved accessibility review/remediation gate, not zero violations or AA conformance. Earlier narrower scan results remain historical evidence. Exact current tests, visual differences and native-lazy lab costs are in HOMEPAGE_CMS_INTEGRATION.md / VALIDATION.md.

Remaining owner work includes authentic records/permissions; actual contact/legal/rights and fixed delivery/travel/inclusion promises; review of long content/crops and the "Three ways" fixed heading when fewer packages are public. Existing production database/recovery/provider/DNS/Search Console/physical-device/field-performance gates remain unchanged.

Dynamic CMS performance follow-up: initial byte cost remains comparable in this laboratory, but one mobile CLS 0.21248 sample and cold LCP samples up to 3268ms remain an **open P2 staging investigation**. Additional traces did not reproduce the larger CLS. No field/CWV pass or production timing equivalence is claimed; see the full series in HOMEPAGE_CMS_INTEGRATION.md.


## Crew/staff/navigation rollout gate — 12 November 2026

Application implementation is ready for draft review; this is not production release approval. The optional crew image is blank until authentic imagery/rights/alt and a full revision are approved. Public Home is unchanged; blank About retains its existing visual/DOM baseline. Only the new crew slot adds a natural-ratio photograph. Existing homepage contrast and intermittent lab CLS/LCP findings above remain open and were not masked by fresh baselines.

Before a separately authorised rollout:

1. Back up database, private media and encryption/environment configuration. Verify the intended production database major, migration/lock behaviour and actual session driver in isolated staging. This milestone's five new staff races and populated upgrade/rollback run on disposable SQLite; earlier MySQL evidence is historical and does not validate the new staff implementation.
2. Apply `2026_11_12_100000_add_staff_account_security` with matching code; verify singleton `staff_security_locks` row 1 and protected existing roles/status. Confirm at least one ready owner before access changes; maintain independently controlled recovery access. Do not migrate customer data during this review task.
3. Check database/file/Redis session revocation on the chosen production store, remember credentials, role/status changes and queued notification/delivery eligibility. Long-running already-started requests/provider acceptance cannot be recalled. Restart authorised workers with matching code when deploying; preserve communications fuse off and native queue/claim protections.
4. Provision a private owner-only handoff directory outside web aliases/exports; secure parent directories/backups, HTTPS APP_URL and log redaction for reset-token URLs/queries. Run `staff:setup-link` only after identity verification; never paste its output file into CI, tickets or Git. Clean files after use/expiry. No provider is needed for this private onboarding flow.
5. Review real crew crop/alt/permissions, user records/least privilege, menu keyboard behaviour and actual assistive/physical devices. Do not infer a complete WCAG or production browser pass from the recorded automated scans.

Migration down preserves user/history rows but discards status/epoch evidence; older code can restore blocked staff access. Prefer forward fixes or disable administration safely. Any rollback requires explicit owner/operator review and state reconciliation, not automatic `migrate:rollback`. See USER_MANAGEMENT.md for recovery, ADMIN_NAVIGATION.md for real menu routes and VALIDATION.md for evidence. Prior production infrastructure/recovery/provider/content/legal/search/accessibility/performance gates remain unchanged.


## Phase 3F release decision — 13 November 2026

**GO for application/staging review; NO-GO for production deployment today.** Main `32e11b6` contains merged PR #15. New staff-security MySQL compatibility, actual Nginx/FPM workflows, HTTPS database/file-session revocation, private onboarding, encrypted recovery and repeat homepage lab evidence are complete on isolated equivalents. Actual production infrastructure/major/topology and owner approvals remain unavailable. No production deployment/configuration, live provider email, DNS or actual customer publication occurred.

| Gate | Status / evidence | Required before production |
| --- | --- | --- |
| Staff migration/data | PASS: populated pre-security MySQL 8.4.13, **35 checks**, five preserved native logins, authors/audits/passwords/roles/default readiness/indexes/lock | Confirm actual engine/major/collation/permissions and rerun on an isolated match |
| Integrity concurrency | PASS: **22 independent-process MySQL pairs**, five staff cases plus retained booking/CMS/media/communications/deadlock invariants | Validate target topology/connection/retry limits; do not bypass singleton locks |
| Auth/session/onboarding | PASS: **145 real HTTPS production-middleware checks**, database/file stores, CSRF/Secure/HttpOnly/Lax/HSTS, current-password, remember/role/status/logout, one-time/reissue/expiry/private-file and reset referrer | Actual intended session/cache store/node design, recovery owners and protected handoff/logging |
| Recovery | PASS: **59 table digests / 103 FKs / five private media files**, authenticated encrypted DB/media archive, synthetic APP_KEY recovery, wrong-key/tamper rejection, exact snapshots/decimal/MYT | Configure encrypted off-host backups/independent keys, retention/RPO/RTO and prove actual backup restoration |
| Web/private storage | PASS: local Nginx 1.26.3 + FPM 8.4.27, public-only root, private tree outside it; reviewed media ACL/master/shared-owner/history journeys | Actual durable mount/runtime identity, HTTPS domain/proxy/static headers/CDN bypass/capacity/permissions |
| Queue/scheduler | PASS: real database worker accepts only simulated array messages, **12 accepted simulations**, no pending broker/failed jobs; scheduler registrations and actual dispatch; duplicate races retained | Supervised process/restart/timeout policy, installed cron/leader/persistent locks, alerts; provider remains off |
| Functional/UI | PASS: **373 PHP tests / 3,485 assertions**, **767 responsive observations**, 16/16 customer journey; exact six DOM/twelve photographic comparisons, original contracts/source unchanged | Owner review and actual content/crew rights/alt/legal/contact/prices; physical/assistive devices |
| Homepage accessibility/performance | OPEN P2: same five contrast nodes per populated width; 30 lab loads complete, cold mobile LCP medians 2.424/2.452s, individual values through 2.508s, max CLS 0.02233 | Approve minimal contrast remediation; retest actual imagery/hosting/devices/field data. Earlier 0.21248 CLS outlier not reproduced or proven fixed |
| Provider/domain/search/operations | ENVIRONMENT/OWNER: no real provider, DNS, Search Console, external monitoring or production backup evidence | Separate owner decisions/authorisation, verified domains/contacts/legal/retention and incident responsibilities |

Four reproducible P2 corrections are covered: malformed reset token arrays now validate instead of HTTP 500; reset routes no longer forward bearer URLs as referrers; invalid reset submissions use consistent account feedback; enlarged-text interior footer columns wrap long approved business names without overflow. Home palette/type/layout/motion are unchanged. Existing contrast/field-performance concerns remain visible.

**Unsafe downgrade boundary:** staff down/re-up makes an inactive fixture active again by default; complete backup restores the inactive epoch. Prefer forward repair/administration maintenance. Any older-auth/schema rollback needs explicit state reconciliation and a coherent backup, never an automatic down migration.

Remediation order: (1) owner confirms real host/database/store/topology; (2) protected backup/key restore and runtime permissions/HTTPS/worker/scheduler/monitoring; (3) owner authentic content/legal/crew and accessibility review; (4) actual device/field/crawler checks; (5) separately approved deployment/cutover. Email can remain disabled; live provider testing is an independent authorisation. Executable setup: STAGING_SETUP.md; exact staff results: STAFF_SECURITY_STAGING.md; procedures: BACKUP_RESTORE_RUNBOOK.md / DEPLOYMENT_RUNBOOK.md; full evidence/manifest: VALIDATION.md.
