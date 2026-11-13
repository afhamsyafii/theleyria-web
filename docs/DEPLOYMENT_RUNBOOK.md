# Deployment and operational recovery runbook

Phase 3F, 13 November 2026 (MYT). **No deployment is performed or approved.** Use PRODUCTION_READINESS.md's go/no-go gates and this procedure only after separate owner authorisation. Actual host, database major, domain, proxy/CDN, session/cache/broker and off-host backup service remain unspecified. Existing DEPLOYMENT.md/COMMUNICATION_OPERATIONS.md contain detailed module rules; this runbook consolidates current release order without deleting their historical evidence.

## Preflight and stop conditions

- Owner/operator records release commit, target host/topology, database major/collation/UTC policy, PHP/FPM/web versions/extensions, private mount, canonical HTTPS origin, cache/session/queue drivers, backup set and recovery contacts. Re-run the guarded staging checks on that actual match; local MySQL 8.4 is not proof of an unknown provider.
- Confirm no unresolved P0/P1 application finding, ready Super Admin recovery, authentic content/photography/testimonial/legal/contact approval and separately reviewed accessibility/performance residuals. Review public-registration need/MFA policy and real-device checks. Green tests do not constitute owner approval.
- Back up coherent database/private files/release/config and required encryption keys; prove restore access. Do not proceed with missing private volume/key, failed backup, unknown migration state, public master alias, unsafe session cookies, unreviewed recipients or a mismatched build.
- Keep `COMMUNICATION_LIVE_DELIVERY=false`, `COMMUNICATION_TEST_TRANSPORT=false` in production and no test credentials/content. Do not activate a provider, DNS, analytics or customer publication as a deployment side effect.

## Runtime and build

PHP ^8.2 compatible locked application dependencies; verify target FPM as well as CLI: PDO MySQL, GD JPEG/PNG/WebP, EXIF, mbstring, XML/DOM, OpenSSL, curl/zip and pcntl for worker timeout handling. Build with compatible Node >=22.12 (CI uses Node 24). Install locked Composer dependencies with `--no-dev --prefer-dist --no-interaction --optimize-autoloader`, run `npm ci && npm run build` in a trusted build workspace and ship the matching manifest/assets atomically. Node need not run on the serving host. Never ship `public/hot`, `.env`, source/backups or a development Vite listener as public assets.

PHP/FPM recommended upload settings for existing synchronous eight-photo batches: `upload_max_filesize=20M`, `post_max_size=170M`, `max_file_uploads=20`, `memory_limit=512M`, `max_execution_time=180`; align web request/body/FPM timeouts. Existing 24MP/memory checks remain. Measure concurrency/resource limits before choosing pool/worker sizes; local three-child FPM is an exercised equivalent, not a production sizing recommendation.

## Web, configuration and storage

- Document root is **only `public/`**. Use a front controller restricted to `index.php`; reject other PHP/dotfiles, disable directory listings, never expose dependency/config/backups/private masters. Static hashed `/build/` assets may have immutable caching; private derivatives and public CMS HTML/sitemaps/search/withdrawal/redirects must preserve application no-store and bypass CDN/proxy caches.
- Use a valid owner-controlled HTTPS certificate, HTTP→HTTPS/canonical host redirects and APP_URL matching the trusted origin. Production APP_ENV, APP_DEBUG=false; protect the existing APP_KEY/previous keys. HSTS is sent only on secure production responses; review scope before includeSubDomains/preload. Set explicit trusted proxy ranges only if needed and verify HTTPS forwarding. Do not trust `*` or arbitrary Host headers to hide configuration errors.
- Session cookies must be Secure/HttpOnly/SameSite=Lax (default), appropriate lifetime/path/domain and strong shared keys. Database/file drivers are tested locally; file sessions require persistent private `SESSION_FILES_PATH` and consistent access across intended nodes. Database sessions/cache/queues need protected permissions, connection capacity and cleanup. Do not silently select cookie/array/sync as durable production state. Redis/external brokers need separate availability/lock/visibility tests if selected.
- Mount `MEDIA_STORAGE_ROOT` outside the web root with least-privilege runtime ownership, private files, capacity/inode alerts and matched backups. Never link media into `public/storage` or a static/CDN origin. Separate deploy-owned read-only code from runtime-writable cache/views/log/session/private media. No `chmod 777` or live credentials in Git.
- Keep authentication/reset pages no-store/noindex. Reset URLs carry bearer tokens: redact URI/query/referer from web/proxy/error/APM logs on those routes, disable request/body/header dumps, prevent analytics/capture and keep private handoff files owner-only outside all web aliases/exports. The app now uses `Referrer-Policy: no-referrer` for reset/request pages. Default Nginx error logs can include URLs on failures; production must implement route-safe logging/redaction without losing status/error monitoring. The local staging access log deliberately stores status/timing only.

## Authorised release order

1. Identify the last compatible release and coherent backup; pause scheduler/mutating workers and enter reviewed maintenance/read-only state. Check in-flight attempts and preserve accepted/ambiguous communication history.
2. Stage code/locked dependencies/matching assets in an isolated release directory; inject restricted configuration/keys and mount persistent private storage. Check `php artisan about`, extensions and database identity privately without dumping the environment/secrets.
3. Apply reviewed pending additive migrations once under a deployment lock. PR #15 requires `2026_11_12_100000_add_staff_account_security`: six users fields plus singleton staff lock. Inspect `migrate:status`, ensure row 1 exists, validate old hashes/roles/history, existing readiness and backup owners. MySQL DDL can partially commit on failure; stop and inspect rather than retry/down blindly.
4. Build configuration/routes/views caches against the target configuration using the application's supported commands. Do not call `cache:clear` across shared production namespaces indiscriminately. Configuration/cache changes require worker/FPM reload as appropriate. Keep APP_KEY stable and restart version-compatible processes.
5. Atomically switch to the matched release and run protected smoke checks: HTTPS/Host/cookies/HSTS/noindex, login/logout/role boundaries/revocation, private media 404/master denial, representative published/draft/withdrawn pages, forms/snapshots/booking invariants and health/status without debug leakage. Monitor logs/latency/errors and private volume access. No synthetic public test content in the real catalogue.
6. Resume only approved workers/scheduler under supervision; communications remain fused off until a separate owner-controlled provider procedure. Verify no duplicate outbox/notification work, retained history and current recipient context. Exit maintenance after owner/operator acceptance; keep compatible release/backup available.

## Queue, scheduler and monitoring

Dedicated supervised worker: `php artisan queue:work database --queue=communications --tries=1 --timeout=30 --sleep=3` (adapt connection only to a verified chosen broker). Normal/default queue must not consume this queue accidentally. Database retry-after defaults 90s; mail/provider timeout <=20s, worker 30s, supervisor stop-wait >30s. Preserve `pcntl`; supervisor restarts failed workers and workers are restarted after releases. Application controls bounded retries/backoff and ambiguous outcomes; do not add automatic broker/provider failover that might duplicate mail.

Cron under the runtime account: `* * * * * cd /approved/release && php artisan schedule:run >> /restricted/status-log 2>&1`. Registered dispatch is every minute, reminders hourly MYT, pruning at 03:00 MYT. Use persistent database/shared cache locks; `withoutOverlapping` alone is not a whole distributed-host schedule leader. Choose a single scheduler instance or separately test an explicit multi-node leader design. Do not assume container clocks/timezones or a successful `schedule:list` prove cron is installed. Exercise duplicate prevention, overdue/expired handling and alerts on missed runs in target staging.

Monitor: HTTP 5xx/auth anomalies/latency, DB health/connections/deadlocks, media disk/inodes/read errors, queue age/backlog/failed/attempting/ambiguous states, scheduler last success/cache locks, backup age/integrity, certificate expiry and key-recovery access. Assign alert recipients/escalation times privately and test notification delivery separately. Rotate/restrict logs; never log raw SMTP diagnostics, reset/session tokens, keys, passwords, customer bodies or decrypted snapshots. Accepted transport is not inbox delivery. SPF/DKIM/DMARC/provider/domain/controlled real mailbox verification stays owner-approved and unexecuted in this phase.

## Incident actions and rollback boundaries

| Incident | First safe response | Recovery boundary |
| --- | --- | --- |
| Failed migration | Stop release/writes, preserve versions/output/backup | Inspect implicit DDL commits; forward-fix or coherent restore. Down may erase CMS/communications/security evidence. |
| Broken assets | Revert atomic code+matching manifest/assets | Do not delete originals or mix releases. Rebuild caches for restored compatible code. |
| Missing media | Restrict affected publication; inspect mount/permissions/capacity | Restore matched private files/checksums and verify references/ACL. No public master alias or bulk orphan deletion. |
| Database outage | Safe errors, pause mutating processes | Repair connectivity privately; inspect transactional/outbox state before restart. No credential logging/destructive migration retry. |
| Queue/provider outage | Fuse off/pause affected workers; inspect age/category | Retry only eligible explicit transient/recovered outbox records; never accepted/ambiguous bulk replay. |
| Scheduler failure | Alert on missed runs, cache/cron health | Repair and run eligible idempotent commands once; avoid catch-up storms/blanket lock clearing. |
| Accidental publication/consent withdrawal | Withdraw affected owners or revoke media approval globally | Check shared owners/next-request no-store/CDN purge; previously downloaded copies cannot be recalled. |
| Staff compromise/lockout | Restrict access, revoke account, use trusted operator recovery | Preserve histories/ready owner; private one-time setup, session/remember revocation. Never regenerate APP_KEY or restore old auth code as a login fix. |
| Elevated errors | Preserve restricted evidence, disable affected path safely | Last compatible release or forward repair with coherent data; no debug output or unreviewed schema down. |

A staff-security down/re-up demonstrably reactivates default status and loses epochs. Prefer disabling administration or forward repair. If restoring a database is necessary, all writes since the recovery point may be lost and business/mail events may diverge; quantify loss, reconcile booking/recipient/publication/security state and obtain explicit incident approval. Follow BACKUP_RESTORE_RUNBOOK.md. No rollback, cutover, deployment or live email has been performed by Phase 3F.
