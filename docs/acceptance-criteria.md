# Acceptance criteria

## Phase 00 evidence

- Target identity and main SHA verified. Changes consist of assessment documentation, synthetic screenshots and repository guidance. No application code, hosting settings or workflow files changed.
- Runtime inventory accounted for 167 registrations. All 18 HTML patterns returned 200 using synthetic eligible data, and an unknown route returned 404 at each viewport. Sitemap returned XML including the synthetic story, robots was served, and the fixture derivative was reachable. See [capture manifest](evidence/phase-00/manifest.json).
- `composer test` passed 385 tests and 3,514 assertions. The isolated Playwright public-pages script passed 56 page and viewport checks, including the mobile menu, populated gallery and FAQ search. This uses Chromium and synthetic SQLite data. Production MySQL, physical devices, enabled remote fonts/media and Cloudflare deployment are outside this evidence.
- Official Astro/Cloudflare source docs and package metadata reviewed. Owner review requires the draft PR, these documents and agreement on the Phase 01 local-only scope.

## Static release gates

- **Parity and content.** Approved public paths and metadata matched against legacy and the public export. Generated detail pages, sitemap, redirects and legal availability checked. Admin, auth and private routes absent. Real error statuses and no soft 404s. Owner accepts reviewed visual differences.
- **Enquiry.** Every business category, package and availability case opens the verified WhatsApp destination with correct encoding and editable context. Accessibility and mobile handoff checked. No stored leads, hidden transmission or success claim.
- **Safety.** Locked dependencies audited, build inputs and dist allowlisted, and negative privacy fixtures prove excluded content is absent from HTML, JSON, JS, sitemap and assets. CSP and other security headers verified in the hosted result. Only approved external destinations used.
- **Usability.** Responsive captures and Playwright across required viewports. Keyboard paths, focus restoration, Escape, disclosure, zoom, contrast, touch, reduced motion and no-JS content checked. Use automated accessibility tests with manual review.
- **Performance.** Check responsive image delivery, dimension stability, no excess JS and representative full-scroll cost against the loaded legacy baseline. Verify total dist file count, maximum file size and documented build budget before publishing.
- **Operations.** Reproducible npm build and local Wrangler verification, target-only GitHub integration configured after approval, indexing policy and release/rollback/withdrawal documented. Verify actual production routes, headers, redirects and asset revocation after authorised deployment. The owner approves release and production deployment explicitly.
