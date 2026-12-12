# Phase 06 Cloudflare deployment guide

Use only after separate owner approval. Connecting GitHub can trigger an initial deployment automatically. Obtain approval for the intended public surface and configure preview access before connecting.

| Workers Builds setting | Recommended value |
| --- | --- |
| Worker | `theleyria` |
| Repository | `afhamsyafii/theleyria-web` |
| Production branch | `main` |
| Root directory | `static-site` |
| Build command | `npm exec --yes --package=npm@11.19.1 -- npm ci && npm run build:deployment` |
| Deploy command | `npm run cf:deploy` |
| Static asset directory | `dist`, from Wrangler configuration |
| Build variables | `NODE_VERSION=24.22.3`, `SKIP_DEPENDENCY_INSTALL=1` |
| Indexing | Leave `THELEYRIA_INDEXING` unset |
| Plan | Free |
| External preview builds | Initially disabled |

After approval, select Workers & Pages, create or open the authorized Worker, and in **Settings → Builds** connect the GitHub repository. Restrict GitHub authorization to the target repository. Set the production branch, directory, build and deploy commands, and build-time variables above. Use **Branch control** to keep preview builds disabled initially. The deploy wrapper validates the artifact and calls the pinned project Wrangler. The build-time variables select tooling and publication behavior. There are no runtime Worker variables or secrets.

Branch previews are builds associated with a branch. They can use the separate Worker Previews model. Version URLs identify uploaded Worker versions. This configuration disables Version URLs and does not create a custom domain. The account's production `workers.dev` route can be public after an authorized deployment. Confirm its intended access before connecting. A private GitHub repository, robots.txt and noindex do not restrict access. If external previews are later approved, isolate their build variables and protect access where supported. Keep their indexing variable unset. [GitHub integration](https://developers.cloudflare.com/workers/ci-cd/builds/git-integration/github-integration/) · [Branch controls](https://developers.cloudflare.com/workers/ci-cd/builds/build-branches/) · [Worker Previews](https://developers.cloudflare.com/workers/previews/)

## Future custom domain and HTTPS

After approving the domain, verify Cloudflare zone ownership, existing DNS and current mail-related records. Choose the canonical hostname and clarify apex versus www handling. Add the authorized Worker Custom Domain and let Cloudflare provision its TLS certificate. Confirm HTTPS and approved redirects without disturbing MX, TXT, SPF, DKIM or DMARC records. Validate real route, response-header, asset and caching behavior. Only then separately approve the canonical origin and indexing release and consider HSTS. [Worker Custom Domains](https://developers.cloudflare.com/workers/configuration/routing/custom-domains/)
