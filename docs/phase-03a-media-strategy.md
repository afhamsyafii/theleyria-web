# Phase 03A approved photography strategy

The existing Astro image component produces responsive WebP variants and retains width/height, sizes, lazy loading and crop presentation. Keep the previously used homepage sample imagery distinct from actual studio work. Phase 03A validates the path and prepares the process. Bulk media migration, owner asset export and photography rights confirmation remain Phase 03B.

## Preparation

- Keep originals, RAW files and licensing or consent evidence outside Git and the static site. Save only a reviewed photographic derivative in `static-site/src/assets/approved/<domain>/<item-slug>/<subject>-<number>.webp`. Raster JPEG, PNG, AVIF and WebP are accepted. Use lowercase ASCII words, hyphens and no personal identifiers in filenames.
- Normalize orientation during export. Export landscape hero images with enough pixels for a wide crop, generally around 1920 px wide at minimum for the existing largest slot. Use images with a mobile-safe focal area, portrait 4:5 thumbnails and larger uncropped originals retained privately. For gallery derivatives, aim for roughly 1440–1920 px on the long display-relevant edge, accounting for portrait crops and avoiding artificial enlargement.
- Use visually reviewed compression and responsive sizing. The reusable component generates widths up to 320, 640, 960, 1440 and 1920 px, clamped to source width. WebP is the current output format. AVIF input is supported. Check skin tone, low-light detail, borders and crops before selecting a codec or quality. Do not process untrusted SVG or upload full resolution film files.
- Strip EXIF, XMP and IPTC, including location and camera owner identifiers. Remove any photographed private material from the crop, filename, alt and caption. ICC colour profiles can be retained. Confirm responsible alt text per placement and text equivalents for informative images. Rights approval in the public manifest must correspond to private owner evidence.
- Add each file once in `media`, with its path relative to `src/assets/`, explicit public approval and rights approval. References use that asset path, descriptive alt text, optional approved caption and `standard`, `wide` or `pair` emphasis. A published portfolio or wedding story needs a cover. An empty optional gallery is valid. The verifier checks real existence, actual raster type, file size, metadata and referenced use.

## Withdrawal

1. Remove or replace every cover, gallery, block, testimonial and other reference to the withdrawn file. Remove its manifest row and associated derivative from the approved tree in the same change. Check for multiple owners of the same derivative.
2. Run `npm run content:validate`, rebuild and inspect generated pages, search/metadata and `dist/`. Confirm the withdrawn derivative and generated variants are absent. Record former paths using the approved release inventory.
3. Once a separately authorized deployment exists, redeploy and purge affected Cloudflare cache URLs when necessary. Verify each former public URL no longer returns the image and check for stale thumbnail references.
4. Previously downloaded copies and Git history can remain. Escalate a verified exposure privately. History rewriting and production operations require explicit owner approval.

Current Cloudflare Workers Free documentation lists 20,000 static assets per Worker version and 25 MiB per asset. The build report measures the current static output. There is no external image service or Cloudflare configuration. [Cloudflare platform limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets)
