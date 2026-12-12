# Target architecture

## Astro build

Use static Astro with TypeScript strict checking, reusable layouts and components, local JSON for structured business data, and build-time content collections with schema validation for Markdown and editorial content. Individual pages use `getStaticPaths()` with eligible slugs. Keep one canonical path format and test Cloudflare's HTML handling against it. Render lists, FAQ text, legal and primary content into HTML. Use small vanilla modules for dialog navigation, gallery controls, local search, accessible status, consent and package/date context. Preserve useful direct links and no-JS content. No server adapter, API or runtime database. [Astro routing](https://docs.astro.build/en/guides/routing/) · [Astro collections](https://docs.astro.build/en/guides/content-collections/)

Use current stable Astro, Tailwind and Wrangler after locking versions and passing build/parity checks in Phase 01. Astro documents Tailwind 4 with the official Vite integration. Port the existing Tailwind 3 tokens and visual CSS explicitly, and check default changes to spacing, borders, colours and typography against screenshots. Use Astro assets for reviewed imports under `src/` with responsive widths/formats. Use `public/` only for already optimised assets or stable paths, since it copies files unchanged. Self-host verified font files if their licences and source are approved. No runtime dependency on image transforms or UI libraries. [Astro styling](https://docs.astro.build/en/guides/styling/) · [Astro images](https://docs.astro.build/en/guides/images/)

## Enquiries and metadata

Validate a verified international WhatsApp destination as digits, construct an HTTPS `wa.me` URL with a URL-encoded text query, and include only user-selected categories, package and availability context the visitor explicitly chooses to share. Cover wedding/engagement photography and videography. No background send, third-party preflight, private persistence or false submission confirmation. Include an accessible manual link when appropriate and hold activation until the owner approves the destination and handoff. Render per-page canonical and social metadata, public sitemap/robots policy, approved structured data, and historical redirects without including hidden entries.

## Cloudflare Workers Static Assets

Publish only `dist/` using Wrangler `assets.directory`, no Worker script or binding unless a future approved requirement establishes one. Set `assets.not_found_handling` to `404-page` with a generated `404.html`. Choose and test the HTML trailing-slash strategy and check known and unknown URLs. Use `_redirects` and `_headers` in static output. Verify real redirect statuses, aliases, query preservation and no chains. Apply a tested CSP, nosniff, referrer and permissions policies, framing controls, and scoped caching for fingerprinted assets. Confirm policy behaviour at Cloudflare including errors and redirects. [Cloudflare static routing](https://developers.cloudflare.com/workers/static-assets/routing/static-site-generation/) · [Headers](https://developers.cloudflare.com/workers/static-assets/headers/) · [Redirects](https://developers.cloudflare.com/workers/static-assets/redirects/)

Use Cloudflare Workers Builds GitHub integration after explicit approval. Scope the GitHub App to the target repository, use approved production branch and preview controls, run a reproducible Node build and Wrangler deployment from the configured build settings. Keep unapproved previews separate and non-indexable. Set a release and rollback procedure that includes asset withdrawal. The integration and custom domain remain pending. [GitHub integration](https://developers.cloudflare.com/workers/ci-cd/builds/git-integration/github-integration/) · [Astro Cloudflare deployment](https://docs.astro.build/en/guides/deploy/cloudflare/)

| Cloudflare Free documentation | Design impact |
| --- | --- |
| Static asset requests free and unlimited. Free asset allocations allow 20,000 files and 25 MiB per file. | Count all files under dist, verify the maximum file size and avoid full-resolution videos. |
| Workers Builds allows 3,000 build minutes per month, one concurrent build and a 20-minute timeout. | Measure CI duration, monitor monthly use and restrict unnecessary previews. |
| Static site redirects support 2,000 static plus 100 dynamic rules. Headers support 100 rules. | Generate bounded configuration and validate output. |

Budget RM0 recurring **hosting** within the documented Free constraints. Domain registration, external services and plan changes are separate. No account allowance or new deployment has been exercised. Official docs were checked on 2026-12-11 via provider-maintained GitHub sources because the Cloud network denied the documentation web domains. Reconfirm limits at release. [Cloudflare platform limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets) · [Static asset billing](https://developers.cloudflare.com/workers/static-assets/billing-and-limitations/) · [Build limits and pricing](https://developers.cloudflare.com/workers/ci-cd/builds/limits-and-pricing/)

## Compatibility evidence

The npm registry reported Astro 7.5.0 (Node at least 22.23.4, Vite `^8.4.1`), Tailwind Vite plugin 4.3.5 (peer range includes Vite 8), Wrangler 4.173.1 (Node at least 22.19.0) and Playwright 1.66.0 (Node at least 20). The audited Cloud environment uses Node 24.22.3. This is a metadata compatibility check. A locked install and production build are Phase 01 acceptance checks.

## Phase 06 active layout

`static-site/` is the only active application. The duplicated Laravel source is retained through the [preserved Git commit](phase-06-legacy-retirement.md). The [reviewed Wrangler configuration](phase-06-cloudflare-configuration.md) uses the existing Astro artifact with no Worker script. The Phase 06 deployment guide supersedes earlier proposed build settings.
