# Phase 3F staging setup and evidence plan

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
