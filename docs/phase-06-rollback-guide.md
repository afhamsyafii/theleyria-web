# Phase 06 rollback and recovery

For an authorised release, record the deployed Git SHA, Worker version, Node/npm/Wrangler versions, indexing mode, configuration identity, CI run and attempt, artifact inventory and SHA-256, and the previous known-good approved version. There is no production release record for this phase.

## Provider rollback

Cloudflare generally retains versions for 30 days. The 100 most recent versions and any version currently serving traffic are retained past 30 days. Rollbacks can target only the 100 most recently published Worker versions, even if older versions are retained. Confirm the proposed version is eligible before choosing it under **Workers & Pages → theleyria → Deployments**. A rollback normally replaces the current deployment with 100% traffic to the selected version. [Version retention](https://developers.cloudflare.com/workers/versions-and-deployments/#version-retention) · [Cloudflare rollback](https://developers.cloudflare.com/workers/versions-and-deployments/rollbacks/)

Freeze releases and, if a separate legacy automatic trigger exists, have the owner disable it before recovery. Confirm the intended old version contains only currently authorised content. If it would restore withdrawn media, obsolete policies, an incorrect recipient, stale pricing or private information, fix forward on reviewed main and release a new verified build.

## Git recovery and acceptance

If the provider cannot restore the approved version, restore the reviewed application changes via a new PR or create a narrowly targeted correction against main. Use the affected release's Git SHA, toolchain, lockfile, mode and manifest to reproduce its behavior in isolation. Review current prices, rights, legal revisions and indexing settings before releasing the corrected main commit through the current CI guard and the owner-controlled release procedure. The preserved Laravel tree is historical recovery material for a different application. [Deployment guide](phase-06-deployment-guide.md) · [Legacy recovery](phase-06-legacy-retirement.md)

| Incident | Post-recovery confirmation |
| --- | --- |
| Incorrect package price | Check affected listing, comparison, detail, preselection and prepared enquiry against approved amounts and starting-price semantics. |
| Wrong WhatsApp recipient | Disable the live handoff until recipient and disclosure are reapproved. Check ordinary output and intercepted fixture behavior without sending messages. |
| Accidental indexing | Confirm intended robots.txt, per-page directives and absence of unintended canonical and sitemap data. Review search removal or recrawl in the authorised search account if needed. |
| Broken deployment | Confirm routes, real branded 404, images, local fonts and TLS. |
| Security policy regression | Check edge and document CSP, frame protection, referrer policy, MIME, permissions and any approved redirects. |
| Withdrawn photographs or obsolete legal content | Verify old route and derivative URLs at the edge and purge affected objects with owner approval if they remain accessible. Check current legal revisions and search results as applicable. |

From a fresh session compare HTML and asset bytes, headers and ETags to the verified release. Check clean browser and edge responses so stale HTML or immutable assets are identified. Record the version and any targeted cache invalidation before resuming releases.
