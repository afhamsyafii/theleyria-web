# Phase 05 indexing controls

| Build | Page metadata | robots.txt | Sitemap |
| --- | --- | --- | --- |
| Local development | `noindex, nofollow` | Disallow all | Absent |
| Ordinary build and preview | `noindex, nofollow` | Disallow all | Absent |
| Isolated fixture | `noindex, nofollow` | Disallow all | Absent |
| Owner-authorised release | Eligible pages get a verified canonical. The 404 and unavailable content remain noindex. | Allow crawler access to public routes and assets | Only eligible canonical URLs |

Production indexing requires both `THELEYRIA_INDEXING=production` and an owner-reviewed `indexingApproval: "owner-approved"` with a valid HTTPS `canonicalOrigin` in the public site settings. Fixture indexing requests fail. Incomplete production configuration stops the build. Development always uses its non-indexable policy. Keep one artifact from one clean build per environment and verify deployment status before exposing it. The repository retains the preview default. The isolated release-candidate config uses a reserved example hostname and a loopback server.

The current ordinary catalogue yields 24 eligible URLs in the isolated sitemap. Four accessible empty listings, the branded error page, query variants, aliases, fixtures and unavailable policies stay excluded. Effective approved policies and populated listings can become eligible automatically. The sitemap omits optional timestamps and priorities. The canonical scheme follows the existing slashless paths, with `/` at the origin. Query state for filters, search and enquiry stays a presentation layer over those paths. Verify provider redirects and trailing slash behaviour when hosting is configured.

Robots rules do not protect access. A crawl block can prevent crawlers from seeing the page-level noindex directive, and externally linked URLs can still be known. Restrict access separately for previews containing nonpublic material. Review both robots and page directives when changing the release state. [Google robots meta guidance](https://developers.google.com/search/docs/crawling-indexing/robots-meta-tag) · [Google sitemap guidance](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap)
