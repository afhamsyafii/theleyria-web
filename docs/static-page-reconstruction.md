# Phase 02 public site reconstruction

The target is `afhamsyafii/theleyria-web`. Both prerequisite pull requests were merged by `afhamsyafii`. The starting main commit is `3e9136a08c6842246820539790eb78c2908f7272`, the Phase 01 merge containing reviewed commit `271055a593a1002ebba3537f10aa32fb4224e171`. Work is contained in `static-site/`, its verification workflow and project documentation. The Laravel runtime and original repository remain the references.

See the [route inventory](public-route-inventory.md#phase-02-static-implementation), [feature parity matrix](feature-parity-matrix.md#phase-02-implementation), [visual comparison](phase-02-visual-comparison.md) and [test report](phase-02-test-report.md).

## Implementation choices

- The homepage ports the approved Blade section order and Tailwind compositions. Its original fallback copy is drawn from `config/website-content.php` through a tracked JSON snapshot. Selected work, featured story, stories, packages and consented testimonials now consume the static catalogue. The featured story only renders when published content exists, consistent with legacy. Public empty groups use the same section placement with truthful availability text.
- Shared Astro heroes, editorial sections, card grids, gallery blocks, facts, accordion and related-content components implement the interior compositions. The homepage uses the legacy three-column footer composition, and interior pages use the legacy editorial footer.
- The five slug routes use `getStaticPaths()` without APIs. The root policy route enumerates only effective approved legal pages. Unknown routes use `404.html`. The ordinary build deliberately excludes detail and legal pages with no approved records. The isolated fixture build generates them and demonstrates populated states.
- The contact destination renders the legacy two-column composition, documented business region and an inert fieldset. Links from offering details carry a public slug for a future enquiry selection. The form controls have no submission form or script. No WhatsApp action, receipt, legacy POST or promise of response is presented.
- Locally served WebP derivatives of the three existing Unsplash sample images preserve the image positions and crops. Customer photography is pending approved export. No browser fetch is needed for fonts, stock images or motion libraries.
- The three legacy non-HTML endpoints remain separate. `POST /contact` is replaced in Phase 04, `GET /photographs/{media}/{variant}` is superseded by approved static assets and reviewable URL mapping in Phases 03 and 06, and `GET /sitemap.xml` is generated with the final approved SEO policy in Phase 06.

## Query and URL compatibility

| Legacy parameter or URL | Phase 02 | Future work |
| --- | --- | --- |
| `category` on portfolio, stories, offerings, journal and FAQ | Linkable public category slug. Build renders all eligible content, client filters using location search. Back navigation re-applies state. | Confirm exact category slug mapping from approved export. |
| Journal `search` and FAQ `q` | Local case-insensitive matching across visible fields. GET URLs work with JavaScript. Without it the full eligible list is readable. | Expand on approved content search and results accessibility in Phase 04. |
| `page` | Accepted by the URL but the current list shows all eligible entries. | Decide and verify pagination/permalink strategy in Phase 04. |
| `compare[]` legacy IDs | Static comparison presents up to three entries when at least two are eligible. | User-selected comparison with public identifiers and legacy mapping where approved. |
| `service_id`, `package_id` | Contact accepts old links, with no preselection or submission. New detail links carry `service` or `package` as a slug. | Implement safe display preselection and verified WhatsApp handoff in Phase 04. |
| Former content and media URLs | Exact established list/detail paths retained, unknown content returns 404. | Owner provides the verified mapping. Create and validate static redirects in Phase 06. |

## Local preview

Run from `static-site/` with the pinned Node version. Use `npm ci`, `npm run dev`, or `npm run build` and `npm run preview`. The preview keeps `noindex, nofollow`, blocks crawlers in `robots.txt` and omits canonical origin. `npm test` builds both outputs. `npm run build:fixtures` and `npm run preview:fixtures` explicitly opt into `.fixture-dist/`. This directory is ignored and isolated from `dist/`. See [owner review](phase-02-owner-review.md).
