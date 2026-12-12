# Phase 06 security and caching

The generated `_headers` supplies a framing CSP, nosniff, strict origin-based referrer policy and a permissions policy on static responses. Astro's hash-based document CSP remains in HTML. The two policies are complementary. No remote runtime inputs, HSTS, use of unsafe-inline or Cloudflare account rules were added.

| Response | Intended cache behavior |
| --- | --- |
| Fingerprinted Astro CSS, scripts, fonts and raster variants | Public, one year, immutable. The artifact guard accepts only fingerprinted filenames under `/_astro/`. |
| HTML, favicon, robots and future sitemap | Provider default revalidation. Keep approved copy and pricing fresh. |
| Fixed redirects and 404 | Verify status and provider behavior. Avoid committing long-lived custom cache rules for these responses. |

The local runtime emits ETag values and returns 304 for a matching conditional request. The generated control files are internal to the asset server and are not served by public URLs. Cloudflare processes `_redirects` before custom headers, so alias redirects can omit the normal security headers. The local HTML slash redirects and branded 404 can carry the rules. Validate the actual production edge, especially redirects, 304 responses and errors. Apply HSTS only after domain, HTTPS and relevant subdomains are verified and the owner approves scope.

No approved scheme here sends enquiries automatically or changes the approved response-policy gate. Use release-aware revalidation and purge procedures after future withdrawals. [Cloudflare headers, ETag and cache defaults](https://developers.cloudflare.com/workers/static-assets/headers/)
