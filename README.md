# TheLeyria

TheLeyria's public wedding and engagement photography and videography website is a static Astro application in `static-site/`.

Use Node.js 24.22.3 and npm 11.19.1. From the repository root:

```sh
cd static-site
npm ci
npm run dev
```

Run `npm run content:validate`, `npm run check`, `npm run lint`, `npm run format:check` and `npm test` for verification. Playwright requires its supported Chromium build or a compatible local Chromium set via `PLAYWRIGHT_CHROMIUM_EXECUTABLE`.

For a clean deployment candidate, run `npm run build:deployment`. Use `npm run preview` to preview with Astro, or `npm run cf:preview` for loopback-only Wrangler. The only deployable directory is `static-site/dist/`. The ordinary artifact is non-indexable, and live WhatsApp remains gated. Cloudflare connection and deployment require separate owner approval.

- [Content maintenance](docs/content-maintenance-guide.md)
- [Cloudflare preparation and deployment guide](docs/phase-06-deployment-guide.md)
- [Legacy Laravel retirement and recovery](docs/phase-06-legacy-retirement.md)
