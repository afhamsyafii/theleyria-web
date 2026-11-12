# Production readiness and launch gates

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
