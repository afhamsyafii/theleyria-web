# Phase 05 SEO architecture

The shared layout emits the document title, unique description, Open Graph and social card metadata. Titles preserve existing brand placement. Package descriptions derive from the approved name, event scope and tier. Engagement service and package pages use distinct titles. The language is English. Approved catalogue slugs remain the public identifiers.

The isolated release build emits a canonical and matching Open Graph URL for each eligible route. Covers from the rights-cleared public raster manifest may produce a JPEG sharing image with the approved alternative text. The ordinary catalogue currently has no eligible cover. Journal items can emit a verified publication date and approved author, when available.

Structured data is generated only for eligible canonical pages. The homepage emits Organization and WebSite. Service detail emits Service and BreadcrumbList. Other eligible details can emit BreadcrumbList, and published Journal entries can emit Article. Package prices, ratings, business addresses, coordinates and opening hours are excluded from structured data. No rich-result eligibility is implied. [Schema.org types](https://schema.org/docs/schemas.html) · [Google structured data guidelines](https://developers.google.com/search/docs/appearance/structured-data/sd-policies)

The existing studio copy identifies Kluang, Johor and Malaysia and Singapore. Phase 05 leaves those values and the approved commercial catalogue in place. A verified business address or separate local business record would need owner approval before corresponding structured data.

## Legacy URL migration register

| Source | Verified preservation or owner gate |
| --- | --- |
| Core public URL paths and current service and package slugs | Current HTML uses the paths shown in the [route inventory](public-route-inventory.md). The automated link audit checks generated destinations and fragment targets. |
| Legacy portfolio, Wedding Stories, service, package and Journal detail patterns | The Laravel route declarations establish the patterns. Historical slug values require an approved public mapping. The ordinary alias manifest is empty. |
| Legacy photographic derivative route | `/photographs/{media}/{variant}` was a gated Laravel route. Map individual approved URLs only after rights and public target verification. |
| Category, search, enquiry and pagination | Current categories and searches are linkable. Their eligible base routes are canonical. Enquiry parameters are never canonical. The current catalogue requires no pagination, so former paging URLs need case-by-case mapping. |
| Withdrawn, authentication, administration and unknown URLs | No public redirect. Generated 404 handles unknown paths locally. Cloudflare routing and HTTP verification belong to later phases. |

The alias validator reserves generated routes, legal routes, sitemap and robots paths, and private path families. It rejects duplicate sources and targets that are not generated. No redirects were configured.
