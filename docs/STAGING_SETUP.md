# Phase 3F staging setup and evidence plan

**Phase 3G update (13 November 2026 MYT):** Hostinger Premium is selected but unpurchased; target DB/root/worker evidence remains missing. Reuse these isolated guards/runtime equivalents only. Phase 3G keeps the communications delivery fuse **false throughout**; do not apply the historical positive-path process enablement below to the 3G rehearsal. Transport acceptance is covered by existing test fakes/prior 3F evidence; 3G verifies negative controls, internal notifications and an empty false-fuse artifact worker. Current results, artifact provenance and limits: [VALIDATION.md](VALIDATION.md), [HOSTING_COMPATIBILITY.md](HOSTING_COMPATIBILITY.md), [RELEASE_PACKAGE.md](RELEASE_PACKAGE.md), [GO_LIVE_CHECKLIST.md](GO_LIVE_CHECKLIST.md).

13 November 2026 (MYT). Base `32e11b6f77edb824617d50b356965f17b50c5aeb` contains PR #15, merged 12 November. Branch `feature/phase-3f-staging-verification`. No production/customer database, hosting, DNS, provider, live email or customer publication is authorised.

## Facts, assumptions and ordered audit

Repository facts: Laravel 12/PHP ^8.2, Composer's PHP 8.2 compatibility platform and 8.2/8.3/8.4 CI; Node >=22.12 for Vite; MySQL and SQLite configured; database session/cache/queue defaults; private local media disk with explicit approval/current-owner delivery; three staff roles; dedicated communications queue, environment fuse off and three scheduled commands. PHP requires PDO, GD JPEG/PNG/WebP, EXIF, mbstring, XML/DOM, curl/zip and pcntl for worker timeouts. Actual FPM/web limits must match upload processing limits.

No document identifies an owner-selected hosting provider, MySQL major, server topology, canonical domain, object store, Redis service, backup destination/RPO/RTO or monitoring operator. Therefore local MySQL 8.4 LTS, local private persistent directories, database/file sessions and database queues are **staging equivalents**, not verified production infrastructure. Redis/S3 configurations alone do not establish an intended or available service.

Before implementation, the following evidence plan and priorities were recorded:

1. **P1 integrity:** fresh and populated pre-staff MySQL migrations, original password/role/author/audit preservation, five independent staff races (last owner, optimistic version, actor role/status revocation, native reset consumption), safe down/re-up and restored security state.
2. **P1 access/privacy:** real cookie login/logout/remember/session-driver revocation, pending/inactive/role/current-password/last-owner/public boundaries; native private setup file modes, expiry/one-time/reissue/invalid accounts and reset-page disclosure checks.
3. **P1 recovery:** disposable MySQL dump/import, separate private media tree/master+derivative checksums and synthetic APP_KEY decryption; wrong-key failure; no destructive tests outside newly generated schemas.
4. **P1 operations:** actual database worker/scheduler, disabled-fuse and approved array-only simulation, duplicate claims/recovery/retention and documented supervision/timeouts.
5. **P2 regression:** complete PHP/build/lint/audit/style/Git checks; existing CMS/business browser journeys; seven-width Chromium/Firefox; immutable homepage contracts/photographic comparisons; realistic-length synthetic published content for cold/warm mobile LCP/CLS and inherited contrast review.
6. Consolidate reproducible results, precise environment limits, backup/deploy/incident runbooks and owner go/no-go gates. Draft PR only; clean synthetic credentials/data after collecting evidence.

Results and exact reproduction instructions follow after execution; earlier reports remain historical evidence and are not substituted for new checks.

## Executed local equivalent

| Layer | Observed choice | Production evidence still needed |
| --- | --- | --- |
| Base | `32e11b6`, clean branch from merged PR #15 | Owner-reviewed release/cutover approval |
| PHP | CLI and real FPM **8.4.27**, three-child isolated pool; GD uploads, native sessions/auth, PDO MySQL | Actual supported FPM/CLI versions/extensions/limits and pool sizing |
| Web | Workspace-local **Nginx 1.26.3**, only loopback HTTP 8016 / TLS 8446, front controller restricted to public/index.php | Approved host, canonical HTTPS certificate, proxy topology, redirects/static headers |
| Database | Disposable Docker **MySQL 8.4.13**, InnoDB, utf8mb4_unicode_ci, generated schemas on loopback 33067 | Owner-selected engine/major/provider/replication/UTC/permissions/capacity |
| Storage | Generated `0700` private tree outside public/, actual private original/derivative restore | Durable production volume, ownership, multi-node access, capacity and off-host backups |
| Sessions/cache | MySQL database sessions/cache and private persistent file sessions; secure native HTTPS probes | Actual store/topology/retention/distributed-node validation; Redis not selected or tested |
| Queue/scheduler | Native database worker, dedicated communications queue, registered scheduler and actual schedule:run | Service supervision/restarts/cron installation/leader/cache-lock/monitoring on target host |
| Mail | Default/application fuse off; array only in explicit generated simulation | Separate provider/sender/DNS/mailbox approval; no actual provider/inbox evidence |
| Browsers | Chromium + Firefox, local TLS trusted explicitly; seven widths, CDP mobile profiles | Physical iPhone/Android, Safari/WebKit, assistive technology and field data |

The downloaded Debian FPM/Nginx packages were extracted under the workspace; no host system service or external hosting was installed/changed. Existing signed repository metadata and TLS validation were retained. Exact versions are observed, not a claim of an OS vulnerability certification or the latest possible vendor package.

## Reproduce in the managed workspace

These are **destructive fixture commands**, not deployment commands. Review the fixed loopback target and generated namespace before running. Requires current checkout dependencies, PHP PDO MySQL/GD/EXIF/OpenSSL, Docker's local socket, Playwright/axe/Pillow outside application dependencies and the workspace-local PHP-FPM/Nginx binaries. Preserve the platform proxy/CA and Docker registry configuration; never use a remote Docker context accidentally. Production/reusable provisioning belongs in the separate owner-controlled environment flow.

```sh
export PATH=/workspace/tooling/bin:$PATH
# Local daemon only; no remote host/context/TLS selector.
env -u DOCKER_HOST -u DOCKER_CONTEXT -u DOCKER_TLS -u DOCKER_TLS_VERIFY -u DOCKER_CERT_PATH \
 docker --host=unix:///var/run/docker.sock info
# Refuse to reuse an unrelated existing container; documented fixture-only empty password.
docker --host=unix:///var/run/docker.sock run -d --rm --name theleyria-readiness-mysql \
 -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -p 127.0.0.1:33067:3306 \
 mysql:8.4@sha256:a81d043930e51745522bd5c430961cf8286f0a23f0a9a2a6e0108f7ea71b0902
# Wait for mysqladmin ping before database work; no long blind sleeps.
docker --host=unix:///var/run/docker.sock exec theleyria-readiness-mysql mysqladmin ping --silent
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-staff-security.php
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-readiness.php
THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-backup-restore.php

# Creates a NEW random private /tmp/phase3f-<hex>, owned schema and generated credentials.
# Output contains only paths/schema, never credentials/key values.
mkdir -p /workspace/tooling/phase3f
PHASE3F_QA=1 python3 tests/Staging/phase3f-runtime.py > /workspace/tooling/phase3f/runtime.json
# Read the returned environment path and source that private file locally; never print it.
# The generator uses the recorded workspace binary/module paths; adapt reviewed paths as needed.
```

The generator's `env.sh` is `0600` under `0700`; it sets a fresh synthetic APP_KEY/password, owned schema, separate private media/file-session/view paths, array mail, disabled fuse and fixture flags. It never alters `.env` or the application/customer database. Its `owned-schema` marker, strict `theleyria_audit_<12hex>` name, fixed 127.0.0.1:33067, private root basename/permissions, media root, local/testing mode and array/fuse guard are required by the shared CLI fixture guard. A schema name supplied by an HTTP request can never select a fixture.

Start the generated FPM config with its private environment, existing PHP library/INI paths and `--fpm-config <root>/fpm.conf -F`. Start workspace-local Nginx with `-p <root>/ -c <root>/nginx.conf -g 'daemon off;'`. They bind only to loopback and use an ephemeral two-day private CA/server certificate chain; this certificate is **not** a production certificate. `curl --cacert <root>/tls-ca.crt https://127.0.0.1:8446/login` must validate without `--insecure`. For Firefox, create a private certutil profile, import the provided proxy CA and local test CA certificate and set FIREFOX_QA_PROFILE. For Node API clients use NODE_EXTRA_CA_CERTS pointing at a private concatenation of those public CA certificates. Never disable browser/TLS verification to hide failures.

### Module sequence

1. `php artisan migrate --force`, then `php tests/Staging/seed-browser.php initial`. Existing browser suites use generated `<ROLE>_TEST_PASSWORD`/URL variables from the private environment. Run Stories → Services/Packages → Testimonials/FAQs → Journal → Portfolio → Media → Website Settings → Communications → readiness customer journey. Add two exclusive synthetic images (`seed-browser.php extra`) before subsequent owner-withdrawal tests; do not expect 404 while another legitimate published owner references the photograph. Media additionally needs MEDIA_TEST_IMAGE pointing at a generated JPEG. All screenshots/logs go outside Git. Legacy logout/contextual-link/disclosure selectors now match PR #15's actual UI.
2. With the fuse off, record `DeliveryTransport::readiness() === live_delivery_disabled`: no provider attempt is allowed. For **positive-path simulation only**, stop the isolated FPM process and restart it with APP_ENV=local, MAIL_MAILER=COMMUNICATION_MAILER=array, COMMUNICATION_TEST_TRANSPORT=true and a process-only COMMUNICATION_LIVE_DELIVERY=true. Use the same array-only variables for native queue CLI children. This traverses the existing fuse/approval/claim contract without changing it; local test mode refuses non-array transports. No SMTP/provider credentials are supplied. Do not copy this setting to production or real application configuration. Stop that process and restore the default false environment afterward. `phase3f-operations.php` checks the negative control, simulated acceptance flags/array transport and empty broker/failed-job tables.
3. After recording results, guarded `seed-admin-crew.php reset` may reset **only the owned synthetic schema/media**; `seed-admin-crew.php seed` and `admin-crew.cjs` validate crew/staff/menu. Retained photographic comparisons use `phase3f-visual.cjs` with PHASE3F_VISUAL_REFERENCE pointing at the **existing** `/workspace/tooling/admin-crew/visual` before captures, and PHASE3F_REPORT_DIR outside Git. It writes compare outputs only and normalises the loopback port, never reference copy/classes/assets. RGB comparisons use Pillow; original approved/E1/E2/CMS fixtures are immutable.
4. Reset the owned schema/media again, then `seed-homepage-cms.php seed` and `homepage-cms.cjs`: empty/one/two/full/withdrawn states, publication/privacy, keyboard/no-JS, seven-width Chromium/Firefox and forced-visible contrast. Then set `full` and `realistic` for labelled realistic-length synthetic copy; run homepage-performance.cjs with the recorded sample/profile variables. Do not confuse performance's native lazy loading with visual inspection's temporary eager decoding.
5. Stop only the owned FPM master and restart under production middleware with APP_ENV=production, APP_DEBUG=false, APP_URL=https://127.0.0.1:8446, SESSION_SECURE_COOKIE=true and COMMUNICATION_LIVE_DELIVERY=false. For each SESSION_DRIVER=database/file, use SESSION_FILES_PATH inside the private root, the trusted local CA and run `phase3f-security.cjs` with PHASE3F_REPORT_DIR. Its seed/status CLI children explicitly use local mode and the owned guard; HTTPS requests use real production CSRF/session middleware. Do not run communication workers in this phase. Repeat on the actual chosen driver/topology before release.

### Cleanup and retained evidence

Stop only owned Nginx/FPM processes after checking their PID/config paths. Drop only the schema recorded by this generator, never a supplied customer name. Remove this run's private env/key/certificate/hand-off/session/media/browser-profile tree; remove only the disposable named MySQL container created for the drill. Keep redacted machine reports, immutable comparisons and selected synthetic screenshots under `/workspace/tooling/phase3f`; no reset URL/credentials/native auth HTML/HAR is a report artifact. Test namespaces are not production identities/credentials. Do not claim off-host restoration, supervised service/cron operation, external email or actual production readiness from these local procedures.
