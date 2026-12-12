# Risk register

| Risk | Observed evidence or uncertainty | Control and gate |
| --- | --- | --- |
| Inherited or external deployment triggers | No deploy step in four tracked workflows. GitHub deployment history returned integration 403, and external hooks were not verified. PR/release/issue workflows call mutable Laravel upstream references with write permissions. | No release/tag creation or workflow/hosting changes in Phase 00. Owner verifies external auto-deploy branch filters before implementation pushes and retires or pins stale write-capable automations before static release. |
| Private information in repository or output | Filename and signature scans of available Git history returned no probable sensitive filenames besides the example dotenv file and no selected token/key signatures. This was not an exhaustive secret scan. | Scan broader refs/history and dist before release. Report verified exposure privately. Do not publish raw dumps or rewrite history without owner approval. |
| Exposure after a withdrawal | Legacy checks visibility and ownership on every derivative request. Static sources and CDN assets persist until rebuilt and purged. | Owner-approved manifest, minimal fields/derivatives, controlled rebuild/purge and post-withdrawal verification. Keep private originals and consent evidence outside the repository. |
| Missing approved knowledge | Repository contains structure, fallback copy and test fixtures, but no approved database export or photography library. | Owner supplies approved public values/rights and export. Record missing items and leave unpublished states honest. |
| Visual parity regression | 57 baseline shots exist. CDN fonts, photos and animation libraries were blocked during capture. | Reproduce legacy/static pairs with verified assets and ordinary/reduced motion. Require review of meaningful discrepancies. |
| Wrong WhatsApp destination or undisclosed data transfer | Existing fallback links are insufficient to verify the studio's active recipient. | Owner verifies international number and wording. Test encoding, redirects and accessible manual fallback; no silent send or personal data persistence. |
| URL/search regression | Legacy filters and paging use query state; former slugs and eligible routes are data-driven. | Obtain approved slug/alias map, test search and route compatibility, return real 404s, make canonical/sitemap consistent and noindex preview. |
| Quota and external asset availability | Free limits verified from docs, account usage and final corpus are unknown. Existing external media depend on network and licence. | Budget asset variants/files and build usage, check licence and self-host approved derivatives and fonts. Keep large films as approved click-to-load links/embeds. |
| Static bundle leaks or stale indexing | No static build exists yet. Public search bundles and metadata can unintentionally include hidden fields. | Schema allowlist with negative fixtures, scan generated HTML/JS and image metadata, validate robots and purge plan. |

## Phase 02 status

| Open gate | Current evidence |
| --- | --- |
| Content, rights and privacy | Ordinary detail and legal routes are gated. Three stock photographs use the same public Unsplash IDs already in Blade, served as local sample derivatives. Confirm source terms and all owner media rights before publication. |
| Interactions | No enquiry transmission. Phase 04 must verify WhatsApp, scope, keyboard/touch lightbox, paging, interactive compare and video consent. |
| Audit | The same four moderate dependency entries occur in Astro's SVG tooling. Build inputs use raster photos and trusted inline icons. Evaluate a supported upstream fix before release. |
| Account controls | GitHub Billing & plans blocked Phase 01. See [Phase 02 test report](phase-02-test-report.md) for the current run. External deployment hooks remain owner-controlled and unverified. |
| Production SEO and deployment | Preview safeguards retained. Cloudflare project, domain, redirects, cache and media withdrawal are still pending later owner approval. |

## Phase 03A status

| Risk | Evidence and gate |
| --- | --- |
| Unconfirmed pricing | All 14 candidate values remain outside Astro inputs with pricing mode unset. Owner confirms each public display amount and copy. |
| Publication boundaries | Separate approval enums and validation reject synthetic records, unknown/private fields, orphaned relationships, unsafe Markdown and unlisted media. Technical validation does not prove consent; an owner-reviewed PR controls promotion. |
| Media revocation | The approved media manifest enforces current use and raster preparation. Verify affected build outputs and cache invalidation after a separately authorized deployment. |
| SEO and routing | Canonical and alias values can be prepared in validated inputs. Indexing, redirects, canonical delivery and Cloudflare deployment remain gated. |
| Dependency advisories | Known moderate Astro SVG build dependency chain remains reviewable; validated media only permits static raster assets. Laravel dependency auditing remains enabled and runs separately. |

## Phase 03B status

The approved starting-price batch is integrated. Keep longer consultation copy and unverified tier benefits out of public build inputs pending owner review. No rights-cleared photography was supplied, so production photography readiness remains open. Verified recipient and privacy wording are required before enabling the customer handoff. Legacy dependency audits and the outstanding Astro advisories remain release risks. [Missing inputs and approval register](phase-03b-owner-review.md)

## Phase 04 status

WhatsApp handoff is gated on a verified business number and approved privacy notice. The ordinary build supports local review and the isolated fixture verifies encoded handoff with no network send. WhatsApp receives the message payload when the customer chooses to continue, so legal review and a separately authorized device check remain release gates. Photography rights, commercial copy, contact and business settings, verified historical URLs, and the existing Astro and Laravel audit findings remain open. [Owner review](phase-04-owner-review.md)

## Phase 05 status

The ordinary preview is non-indexable and live WhatsApp is disabled. The isolated release build verifies canonical and sitemap eligibility. Source-level CSP and local supplemental headers passed policy checks. Actual domain and response behaviour remain a hosting gate. Existing moderate SVG advisories require release review. Approved contact information, privacy wording, legally effective revisions, real media and verified historical aliases remain pending. [Owner actions and gates](phase-05-owner-review.md)

## Phase 06 status

The static runtime and deployment controls were verified locally. Edge configuration, preview access, legal and commercial approvals and a verified recipient remain open. The retired Laravel audit finding stays in historical checks. The static dependency audit continues to surface unresolved SVG findings. [Owner gates](phase-06-owner-review.md)

## Phase 07.1 status

Exact inventory and canonical validation now reject the independently reproduced artifact and SEO faults. GitHub main remains unprotected on the currently private repository. Require owner-reviewed PRs and authenticated GitHub Actions evidence before any manual release. The audit remains red on the known SVG chain, Firefox/WebKit and physical devices await verification, and commercial consent, contact, privacy, policy and domain gates remain open. [Phase 07.1 finding closure](phase-07-1-findings-closure.md)
