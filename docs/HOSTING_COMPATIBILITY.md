# Phase 3G hosting compatibility audit

13 November 2026 (MYT). Written before implementation on `feature/phase-3g-hosting-preflight`, based on main `36b9976cf582f8b97c7f29ecfdefea4ea6a654cb`. PR #16 is merged; GitHub reports no separate submitted review records. The owner's instruction establishes the merged main as the approved working base, not evidence of an independent review.

## Owner selection and evidence boundary

The owner selected **Hostinger Premium**, has **not purchased hosting**, and proposed **theleyria.com or another available domain**. No domain ownership/registration availability, account/server, database engine/major, runtime, filesystem, worker supervisor, backup service or monitoring is connected. The managed development workspace has no hosting credentials/provider identity. No purchase, provisioning, DNS change, deployment, real email or customer mutation is authorised.

Audit the current public provider documentation as plan-level statements, then compare the exact account/region/plan limits after purchase. A plan sales page is not proof of a running host, SSH access, process supervision, private mount, restore system or domain ownership. Do not assume an upgrade labelled Cloud gives root access or durable worker supervision.

## Ordered evidence plan

1. Record official source URL/title/date/content digest and identify Premium's documented SSH/Composer, PHP, DB, storage/upload/resource, cron, backup and process boundaries. Distinguish documented, unknown and unavailable capabilities.
2. Build an operator-only read-only preflight with strictly allowlisted, secret-free observations and explicit unknowns for FPM/external operations not observed. Never auto-configure, migrate, send, queue or write cache/session/media probes.
3. Build a clean, reproducible locked release artifact in a new isolated directory with production dependencies/assets and no environment/key/database/master/debug/test/hot-file contents. Never migrate or cut over automatically.
4. Investigate the five inherited contrast findings with the smallest token/opacity correction, preserve immutable DOM/visual contracts and report intentional text-pixel changes. Repeat responsive/axe/mobile lab observations with synthetic isolated fixtures.
5. Rehearse package/runtime/preflight, existing security/media/booking/outbox/restore paths on isolated equivalents only. Do not label Phase 3F MySQL 8.4 evidence as the unpurchased provider's database match. Document owner content/legal/device UAT and actionable NO-GO gates.

## Premium plan review — not account verification

Official pages retrieved over verified HTTPS on 13 November 2026. Limits page describes **v6 plans, default since 22 September 2026**; a future purchase's region/version/order must be checked against its actual contract. Sales limits are ceilings, not reserved resources or benchmarks.

| Requirement | Provider documentation | Actual evidence / decision |
| --- | --- | --- |
| Laravel 12 / PHP | PHP selector documents 8.2–8.5; new sites default 8.3. Our regression range is 8.2–8.4. Laravel deployment article targets **Laravel 8**. | Laravel 12 compatibility, CLI/web parity, extensions and patch version require preflight. Do not select 8.5 without expanding validation. |
| SSH / Composer | Premium and higher support SSH; Composer 1/2 documented, Composer 2 for PHP 8+. | Account not purchased; no login performed. Use locked artifact built elsewhere, never the tutorial's `composer update`. |
| DB / InnoDB | 10 databases, 3GB/database, 50 connections/user, 500 global; 16MB packet; 200MB import; 60s query/300s statement limits documented. | Exact MySQL versus MariaDB version, isolation, SQL mode and locking unknown. Prior/new MySQL 8.4 evidence is an isolated equivalent, **not** the provider's DB match. |
| Public root / private media | Laravel 8 tutorial places application above `public_html`, public files in `public_html`. | Actual private sibling access, aliases, permissions and index/bootstrap adaptation unverified. Whole project must never be placed in `public_html`. Our artifact expects `release/public`; verify custom root or review a safe adaptation before upload. |
| Sessions / cache | PHP and DB access documented; does not prove durable storage. | Database driver supported by application. Verify session revocation, cache locks, persistence, quotas and multi-process access on actual account. |
| Queue supervision | **40 PHP workers** documented (web request capacity). No reviewed source establishes persistent Laravel daemon supervision/restart on Premium. | **Pre-purchase blocker.** Obtain explicit process-lifetime, CLI `pcntl`, Supervisor/systemd/equivalent, restart and monitoring guarantees. Cron alone does not establish these. Do not purchase an upgrade simply assuming its name proves support. |
| Cron | Premium+ unlimited cron entries; UTC schedules, PHP/custom commands documented. | Actual one-minute execution, overlap prevention, command paths, exit monitoring and recovery unverified. |
| Resources | 1 CPU, 2GB RAM, 20GB SSD, 400,000 inodes; IO 12,288KB/s. PHP limits up to 1,536MB memory/post/upload, 360s execution/input. | Shared resources and 20GB photographic storage need measured capacity/retention headroom. Actual GD/WebP/EXIF, upload batch/proxy limits and CLI timeout capabilities unverified. No indiscriminate image compression or public masters. |
| Vite | Premium lists Node.js **websites unavailable**. | This does not prove Node CLI absent; runtime Node service unnecessary. Build assets on CI, deploy `public/build` from artifact. |
| HTTPS / origin | Plan advertises SSL. | No registered/verified domain, certificate, canonical redirect, proxy topology or HTTPS response. `theleyria.com` is a candidate only; availability/ownership not checked. |
| Backups | Premium advertises weekly backups. | Does not satisfy a coherent encrypted off-host DB/media/key restore, approved RPO/RTO, retention or independent access. No selected backup destination/monitoring. |
| Logs / monitoring | Generic hosting facilities are insufficient operational evidence. | Need restricted/redacted logs, rotation, worker/cron/backup/error alerts, named responder and recovery drill. |

**Recommendation:** treat Premium suitability as **unproven**, especially supervised queues, private storage layout/capacity and database engine. Before purchase, have the owner obtain written answers for these requirements. If Premium cannot satisfy them, select a plan with proven durable worker supervision and private storage; a self-managed VPS would also require patching, firewalling, monitoring and competent operational ownership. No provisioning is part of this phase.

## Official sources

- [Plan comparison](https://www.hostinger.com/web-hosting).
- [Current plan parameters and limits](https://www.hostinger.com/support/6976044-parameters-and-limits-of-hosting-plans-in-hostinger/).
- [PHP version selection](https://www.hostinger.com/support/1575755-how-to-change-the-php-version-of-your-hostinger-hosting-plan/).
- [SSH](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/) and [Composer](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/).
- [Laravel 8 deployment example](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-8-at-hostinger/) — historical example, not Laravel 12 certification; do not copy its public artisan path or run migrations automatically.
- [Cron setup](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/) and [cron entry counts](https://www.hostinger.com/support/1583765-how-many-cron-jobs-can-you-set-up-in-hostinger/).
- [Extensions/configuration](https://www.hostinger.com/support/which-php-extensions-and-configuration-options-are-supported-at-hostinger/) — broad guidance includes obsolete settings; not evidence for our required GD/EXIF/WebP or `pcntl` capabilities.

Retrieval URLs, HTTP statuses and content digests are retained in the local Phase 3G evidence bundle; these are public documentation observations, not a hosting attestation. No account credentials, purchase, DNS lookup/change or provider contact occurred.
