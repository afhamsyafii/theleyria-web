# Phase 06 Cloudflare configuration

`static-site/wrangler.jsonc` pins the Worker name `theleyria`, compatibility date `2026-12-11`, disabled Version URLs and asset directory `./dist`. The asset configuration drops trailing slashes and serves `404.html` for missing routes. The asset-only configuration passed local Wrangler and deployment dry run in Wrangler 4.173.1. Node 24.22.3 is pinned in `.nvmrc` and verified locally. npm 11.19.1 is recorded in package metadata and used to verify the lockfile.

From `static-site/`:

| Task | Command |
| --- | --- |
| Locked install | `npm ci` |
| Validate approved content and media | `npm run content:validate` |
| Type check, lint and format | `npm run check`, `npm run lint`, `npm run format:check` |
| Ordinary and fixture regression suite | `npm test` |
| Ordinary Astro build and preview | `npm run build`, `npm run preview` |
| Clean deployment artifact build | `npm run build:deployment` |
| Validate artifact mode and inventory | `npm run deploy:check` |
| Local Wrangler on loopback port 8787 | `npm run cf:preview` |
| Local Wrangler regression suite | `npm run test:cloudflare` after the ordinary and fixture builds |
| Wrangler dry run | `npm run cf:dry-run` |
| Future authorized remote deployment | `npm run cf:deploy` |

The deployment build cleans ordinary output and any previous provenance file. Astro generates controls after validating the approved content. The public passthrough allowlist is unchanged. Validation compares the artifact hash, selected mode, current source revision, generated route allowlist and Cloudflare controls. Local state and logs for Wrangler stay in ignored directories. A remote release requires a clean identified source revision. The sidecar is a local integrity and provenance check, and should be captured with the release record.

The wrapper expects preview by default, even if an indexing variable leaks into the environment. A separately approved indexable release must set the canonical origin, recorded owner approval and indexing variable, then explicitly pass `production` to the deployment build, validation and deploy commands. Workers Builds non-main production attempts fail. The fixture output is never the deploy target.
