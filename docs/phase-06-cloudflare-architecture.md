# Phase 06 Cloudflare architecture

The application produces a static file bundle. Wrangler serves it as Workers Static Assets with the configured default HTML handler and custom 404. There is no user Worker entry point, runtime API, storage binding, cron or runtime credential. The Free plan covers the current static asset file count and file sizes. Asset requests are free and unlimited under the documented Workers Static Assets policy. Account usage, build minutes and edge behaviour need review after authorised connection.

Official sources verified on 12 December 2026 using Cloudflare's documentation and its maintained source repository:

- [Static Assets](https://developers.cloudflare.com/workers/static-assets/) · [Billing and limitations](https://developers.cloudflare.com/workers/static-assets/billing-and-limitations/) · [Workers limits](https://developers.cloudflare.com/workers/platform/limits/)
- [Wrangler configuration](https://developers.cloudflare.com/workers/wrangler/configuration/) · [HTML handling](https://developers.cloudflare.com/workers/static-assets/routing/advanced/html-handling/) · [404 handling](https://developers.cloudflare.com/workers/static-assets/routing/static-site-generation/)
- [Response headers and caching](https://developers.cloudflare.com/workers/static-assets/headers/) · [Redirect rules](https://developers.cloudflare.com/workers/static-assets/redirects/)
- [GitHub integration](https://developers.cloudflare.com/workers/ci-cd/builds/git-integration/github-integration/) · [Build settings](https://developers.cloudflare.com/workers/ci-cd/builds/configuration/) · [Build image](https://developers.cloudflare.com/workers/ci-cd/builds/build-image/) · [Branches](https://developers.cloudflare.com/workers/ci-cd/builds/build-branches/)
- [Worker Previews](https://developers.cloudflare.com/workers/previews/) · [Version URLs](https://developers.cloudflare.com/workers/versions-and-deployments/version-urls/) · [workers.dev](https://developers.cloudflare.com/workers/configuration/routing/workers-dev/)
- [Version retention](https://developers.cloudflare.com/workers/versions-and-deployments/#version-retention) · [Rollback](https://developers.cloudflare.com/workers/versions-and-deployments/rollbacks/) · [Custom domains and TLS](https://developers.cloudflare.com/workers/configuration/routing/custom-domains/)

The proposed CI integration is Workers Builds. GitHub Actions only verifies the source and artifact. Phase 06 uses local simulation and dry run. The [owner deployment guide](phase-06-deployment-guide.md) lists connection settings and later gates.
