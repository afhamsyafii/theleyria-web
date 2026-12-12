# Phase 05 security header policy

Astro builds a document-level Content Security Policy. It restricts default resource loading and base URLs, allows same-origin scripts and styles with generated hashes for Astro's executable inline content, and allows same-origin images, fonts, connectivity and form actions. There are no wildcard sources, unsafe-inline, unsafe-eval or provider-specific resource allowances. Local connectivity lets browser tooling independently read robots.txt. The static app's enquiry feature has no submission endpoint or background send.

The response headers in the table were applied only by a loopback test server. The fixture is outside deployable inputs.

| Proposed response header | Candidate value and rationale |
| --- | --- |
| Content-Security-Policy | `frame-ancestors 'none'`. Frame restrictions require a real response header and complement the HTML policy. |
| X-Content-Type-Options | `nosniff`. Serve HTML, styles, scripts and images with their correct types. |
| Referrer-Policy | `strict-origin-when-cross-origin`. The WhatsApp link and approved film links suppress referrers explicitly. |
| Permissions-Policy | `camera=(), microphone=(), geolocation=(), payment=(), clipboard-write=(self)`. Copy is a deliberate local action. |
| Strict-Transport-Security | Deferred until verified production HTTPS and domain policy. |

Before release, verify actual headers on HTML, assets, redirects and errors, and validate the selected HTTPS policy on the real hostname. No Cloudflare configuration or remote response policy was activated.
