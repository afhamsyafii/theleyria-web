# Exact canonical and sitemap validation

The validator calculates public routes and indexability from the validated catalogue and production origin. The generator uses the same route eligibility rules. Verification derives expected URLs from inputs and compares those expectations separately with each HTML document, the parsed XML sitemap and `robots.txt`.

Each eligible production page requires exactly one canonical link in its head. It must exactly equal the approved HTTPS origin and the slashless route, with `/` for the homepage. Query strings, fragments, aliases, fixture routes, other hosts and alternate paths fail. Eligible pages preserve the existing default indexing policy and reject robots overrides. Preview pages, empty listings and the branded 404 require one `noindex, nofollow` directive and no canonical.

The XML parser verifies well-formedness and the sitemap namespace, prohibits DTDs and unexpected processing instructions, and does not fetch resources. It currently accepts the generated `urlset/url/loc` structure. It checks each URL for membership and uniqueness, then checks for missing eligible URLs. The current sitemap emits no optional date fields. Approved editorial timestamps in page metadata remain intact. Any future sitemap date fields need corresponding validation against approved source data.

The isolated example-origin candidate has 24 canonical URLs and 24 matching unique sitemap entries. The excluded HTML is the empty Portfolio, Stories, Journal and FAQ plus the 404. Preview retains crawl disallow, no sitemap and no canonical. Fixtures cannot enable indexing. Production requires explicit indexing mode, validated HTTPS origin and owner approval. [Independent challenge evidence](evidence/phase-07-1/independent.json)
