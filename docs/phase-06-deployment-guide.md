# Phase 06 Cloudflare deployment guide

Use the owner-authorised manual release described here after separate hosting approval. The public origin and indexing decision are independent. Keep Workers Builds disconnected to ensure each deployment is checked against GitHub Actions evidence and expressly approved. [Release governance and GitHub settings](phase-07-1-release-governance.md)

| Setting | Recommended value |
| --- | --- |
| Worker | `theleyria`, Cloudflare Workers Static Assets |
| Source | `afhamsyafii/theleyria-web`, reviewed `main` |
| Root and assets | Run in `static-site`. Deploy only `dist`. |
| Toolchain | Node `24.22.3`, npm `11.19.1`, pinned local Wrangler `4.173.1` |
| Build command | `npm run build:deployment` |
| Deployment | Owner runs `npm run cf:deploy` after the release guard passes |
| Indexing | Leave `THELEYRIA_INDEXING` unset for the ordinary build |
| Plan | Free, no runtime Worker script or credentials in GitHub |
| External previews | Disabled initially, including version URLs via `preview_urls: false` |

## Verify a reviewed release

1. After an approved merge, open **Actions → Static foundation**. Select the completed push run for the exact reviewed `main` SHA. Record its numeric run ID. For an explicitly authorised indexable release, first approve the real HTTPS origin and `indexingApproval: "owner-approved"` in a reviewed commit. From **Actions → Static foundation → Run workflow**, choose `main` and `production` for that SHA.
2. On the owner-controlled release workstation use a clean checkout of the reviewed SHA. Match the hosted toolchain on Linux if the first reproducibility comparison differs. Authenticate the GitHub CLI for access to this repository and its Actions artifacts. From the repo root:

   ```sh
   git fetch origin main
   git switch --detach <reviewed-main-sha>
   cd static-site
   node --version
   npm --version
   npm exec --yes --package=npm@11.19.1 -- npm ci
   npm run build:deployment
   npm run deploy:check
   npm run cf:dry-run
   export THELEYRIA_RELEASE_RUN_ID=<numeric-github-actions-run-id>
   npm run release:verify
   ```

   Substitute the recorded values. For the separately approved indexable release, set `THELEYRIA_INDEXING=production` and pass `-- production` to all five build, check, dry-run, verification and deployment commands. The manifest is retained in Actions for 14 days. Rerun the workflow on the exact reviewed current main commit if the evidence has expired. Save the CI run ID, attempt, source SHA, mode, artifact digest and owner approval in the release record.
3. Review both hosted jobs. **verify** must pass. A passing **dependency-audit** uses the normal deployment path. A failed audit permits inspection and requires the separately signed, unexpired exception for an actual release. [Owner signing instructions](phase-07-1-release-signing.md) After authorising the deployment and preparing the intended Worker and visibility on Free, authenticate pinned Wrangler locally to the approved Cloudflare account. With the same checkout, mode and run ID, invoke `npm run cf:deploy`. The wrapper rechecks the current main SHA, hosted evidence and artifact checks before starting Wrangler. Keep the build directory exclusively under your control during verification and upload.
4. Record the resulting Worker version and the previous known-good version, then check the real route, custom 404, cache/ETag, security headers, approved redirects, media, crawl directives and contact behavior. A workers.dev route can be public. Confirm intended access in the account before release. The account's domain and edge behavior require verification. [Rollback and recovery](phase-06-rollback-guide.md)

## Future custom domain and HTTPS

After approving the domain, verify Cloudflare zone ownership, existing DNS and current mail-related records. Choose the canonical hostname and clarify apex versus www handling. Add the authorised Worker Custom Domain and let Cloudflare provision its TLS certificate. Confirm HTTPS and approved redirects without disturbing MX, TXT, SPF, DKIM or DMARC records. Validate route, response-header, asset and caching behavior. Separately approve the canonical origin and indexing release and consider HSTS after verification. [Worker Custom Domains](https://developers.cloudflare.com/workers/configuration/routing/custom-domains/) · [workers.dev routes](https://developers.cloudflare.com/workers/configuration/routing/workers-dev/)
