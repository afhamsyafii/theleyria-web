# Phase 06 rollback and recovery

For future authorized deployments, record the deployed Git SHA, Worker version, `.nvmrc`, npm and Wrangler versions, expected indexing mode, build variables, artifact inventory and SHA-256, as well as the previous known-good approved version. No production release SHA exists yet.

## Provider rollback

Pause automatic deployment before rollback according to the owner's incident procedure. Review the selected version for consent withdrawals and current commercial and legal accuracy. In the Worker **Deployments** view, select the retained known-good version and use the rollback operation. Confirm the restored version, routes, 404, headers, ETags, cache, indexing and WhatsApp safeguards. Keep the incident record. The documented retention is 30 days, plus the 100 most recent versions and currently deployed versions. Verify that the desired version is still available. [Version retention](https://developers.cloudflare.com/workers/versions-and-deployments/#version-retention) · [Cloudflare rollback](https://developers.cloudflare.com/workers/versions-and-deployments/rollbacks/)

## Rebuild a reviewed commit

Use an isolated checkout of the approved static release SHA. Install its lockfile at its recorded Node and npm versions. Run the deployment build and validation with the original approved publication mode, compare its artifact with the release record, and apply the approved recovery deployment. Rebuild from current corrected content instead when an older version would expose revoked photography, obsolete policies, private information or inaccurate prices. Check the real public routes, asset status and cache invalidation before allowing automatic deployment to resume.

The preserved Laravel tree is a separate recovery mechanism for historical source. It is excluded from Workers recovery. [Legacy recovery](phase-06-legacy-retirement.md)
