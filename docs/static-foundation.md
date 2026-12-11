# Static application foundation

Phase 01 starts from the owner-merged Phase 00 commit `0f7f553cb33ae8ea4e4db6be30111323054f980a`. The Astro preview serves one route as a component reference. The Laravel application remains in the repository root, with `cd6b0d23cea61518025a4379fa367f235b55c2cb` as the original visual baseline. Its public assets and PHP code are outside the Astro project and output.

## Repository structure

| Path under `static-site/` | Responsibility |
| --- | --- |
| `astro.config.mjs`, `tsconfig.json`, `package*.json` | Static mode, strict types, pinned dependencies and commands |
| `src/pages/`, `src/layouts/` | Route composition and document shell |
| `src/components/` | Shared metadata, header, desktop/mobile navigation, footer, button/link, section, skip link and responsive image |
| `src/styles/`, `src/assets/` | Legacy design tokens, local fonts and image imports |
| `src/content.config.ts`, `src/content/editorial/` | Validated build-time Markdown collection, with a fixture for the component preview |
| `src/data/`, `src/utils/` | Plain JSON settings and derived navigation |
| `src/scripts/` | Browser-side navigation, viewport and scroll handling |
| `public/` | Explicit passthrough assets, robots and font licence notices |
| `tests/`, `playwright.config.ts` | Chromium tests of the built static site |
| `dist/` | Generated static site, excluded from Git |

Astro does not read the Laravel `public/` folder or PHP configuration. The build has no adapter or server entries. The runtime does not require Node, PHP, MySQL, account credentials or API access. The package registry and Chromium distribution are setup dependencies. HTML is non-indexable, robots disallows all crawling and there is no canonical domain configured. Navigation labels from the legacy shell remain visible where appropriate. Destinations become links when their pages are converted.

## Development

Run from the repository root:

```sh
cd static-site
nvm use
npm ci
npm run dev
```

Node 24.22.3 is pinned in `.nvmrc`. Astro telemetry is disabled by the checked-in CLI settings. The command needs no secret or local environment file. In an environment that auto-backgrounds Astro, use `npm run dev -- stop` or add `--ignore-lock` when starting to keep the server in the foreground.

| Command under `static-site/` | Purpose |
| --- | --- |
| `npm run check` | Astro diagnostics and TypeScript no-emit check |
| `npm run lint` | ESLint for Astro, TypeScript and JavaScript |
| `npm run format` / `npm run format:check` | Apply or verify Prettier formatting |
| `npx playwright install chromium` | Install the browser once. CI uses `--with-deps`. |
| `npm test` | Build static output and run Playwright against a loopback Astro preview |
| `npm run build` | Generate `dist/` |
| `npm run preview` | Serve the built output for local review |

An existing compatible Chromium can be selected via `PLAYWRIGHT_CHROMIUM_EXECUTABLE=/usr/bin/chromium npm test`. The Astro dev server defaults to port 4321, so stop it before running the test suite or use a different dev port.

## Workflow boundaries

Phase 01 retires the three inherited PR, issue and release workflows that invoked mutable upstream Laravel workflows with write permissions. The existing Laravel test workflow is verification only. The new Astro workflow uses read-only repository permission and runs install, checks and tests. Neither workflow has a deploy step or provider secrets. The branch targets the duplicate repository only. GitHub returned HTTP 403 when reading webhook configuration, so account-level hooks and other external automation remain unverified. Cloudflare settings and production infrastructure were not accessed.

## Verification and decision

- Clean `npm ci` and static build ran from an isolated copy containing only `static-site/`. Workspace development and built preview returned HTTP 200. The build emitted one HTML route, with 12 static files including CSS, WebP and WOFF2. The output check found no PHP, database file, Laravel directories or environment files.
- Formatting, lint, Astro diagnostics and TypeScript checks passed. All six Chromium tests passed, covering three viewport sizes, responsive images, loaded local fonts, document metadata, no off-origin requests, keyboard/menu focus, Escape, responsive dialog close, reduced motion, 404 and core content with JavaScript disabled.
- `npm audit` reports four moderate, related entries in Astro's build-time SVG dependency chain (`svgo → css-select → css-what`). The npm force fix would downgrade Astro across major versions. Phase 01 uses trusted PNG/WebP assets and inline icons. Review a supported upstream fix before processing untrusted SVG or publishing a production build. [Advisory](https://github.com/advisories/GHSA-4x64-245j-54h4)
- [Design tokens and capture comparison](static-design-tokens.md) documents the shared shell against Phase 00. The visual acceptance of actual public pages belongs to their conversion phases.

**Recommendation — GO for Phase 02 after owner approval.** The independent build and shared shell are ready for local page conversion. Approved page content, photography and legal inputs remain downstream gates, and production is outside this recommendation.
