# Technical SEO audit — Phase 3D.3

Evidence: local synthetic published records, rendered HTML/JSON-LD, sitemap/robots responses, framework visibility tests and browser publication/withdrawal workflows. No live Search Console, ownership verification, indexing, DNS or crawler coverage is asserted.

## Findings

- **P2 fixed:** homepage fallback `<title>`/Open Graph title were “Default Title”, with a one-word fallback description. The shared layout now uses the already documented studio/service/location facts for a useful fallback, plus explicit OG type/URL. Existing owner-approved page/global overrides retain precedence; the homepage body/template is unchanged.
- **P2 fixed:** nine homepage-layout stylesheet URLs referenced files absent from the shipped public directory. Removed only those dead references, retained active styles and added a missing-local-asset regression test.
- **P2 fixed:** Portfolio/Stories/Services/Packages default pagination canonicals collapsed page 2+ to the index URL. Canonicals now retain the validated page number and discard arbitrary tracking query parameters. Detail routes and explicit Journal/legal canonicals are unchanged.
- **P2 open:** one original homepage enquiry-strip CTA has `href=""` in `resources/views/frontend/home.blade.php`; it reloads the homepage. Other contact/package paths pass acceptance checks. It remains explicitly recorded because that file's exact approved structural fixture is preserved. Correct this through owner-reviewed source/fixture change, documenting the single intentional navigation difference rather than regenerating visual baselines to conceal it. Do not interpret the current baseline pass as proof this original link is useful.

Thirteen public pages were inspected for one H1, canonical/description/title, appropriate schema and private fixture-marker absence. Portfolio ImageGallery and Story/Journal BlogPosting reflect visible synthetic content only; no LocalBusiness coordinates, invented price/review/rating claims, obsolete FAQPage or aggregate-rating markup was added. Offering visibility/pricing/consent and public-author approval remain enforced. Canonical production origin is protected against untrusted Host requests but must be correctly configured with HTTPS/proxy forwarding at deployment.

Sitemap lists only currently eligible records and legal pages, with published updated times. Drafts/private previews/admin/auth are excluded; private success/denial/auth responses carry noindex/no-store. Withdrawn pages and owner-dependent images return 404 unless legitimate shared ownership remains. Former slugs use temporary no-store redirects only while their target is visible, preserving withdrawal rather than allowing a permanent cached redirect to bypass privacy checks. Search/filter policy and large-catalogue crawling need real content review.

`public/robots.txt` currently allows crawling (`User-agent: *`, empty Disallow); robots is not an access-control system. Private permissions and HTTP noindex work independently. Decide staging/production robots/indexing policy before release. The file is static and may be served by the web server, so APP_URL and application settings do not automatically rewrite it. A canonical absolute Sitemap directive may be added by the operator once the actual host is approved; no domain was invented here.

## Search Console readiness procedure

1. Confirm the owner-controlled HTTPS canonical origin, valid TLS/redirects/trusted proxy and intended public indexing. Resolve placeholders, content/rights/legal and performance gates in PRODUCTION_READINESS.md.
2. Check `https://<CANONICAL_HOST>/robots.txt` and `https://<CANONICAL_HOST>/sitemap.xml` from outside the hosting network. Validate XML/status/URLs/visibility and cache bypass after withdrawal; do not submit a local or staging IP sitemap.
3. Use an owner-controlled Search Console property. Website Settings supports Super Admin-approved verification tokens; HTML-meta verification can be configured through the existing UI. DNS domain verification requires separate authorised DNS action. This task performed neither external verification nor DNS changes.
4. Inspect representative approved listing/detail/legal URLs, compare rendered canonical/structured data to actual content, submit the sitemap and monitor real coverage/errors. Request indexing only for intended public pages. Robots disallow does not reliably remove already indexed URLs; keep noindex and access checks appropriate to the resource.
5. Confirm private URLs/previews cannot be fetched without permission and never publish client records or master URLs merely to make a crawler test pass. Search-engine caches and previously downloaded photographs are outside application revocation control.
