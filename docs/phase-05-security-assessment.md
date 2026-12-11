# Phase 05 security assessment

| Severity | Finding and evidence | Remediation, verification and release gate |
| --- | --- | --- |
| Medium | Astro SVG dependency advisories in the locked Node toolchain. | Validate raster-only media and keep SVGO optional tooling out of the runtime. No compatible package upgrade was available. Requires release review and risk acceptance. |
| Medium | Static previews still need protection if made externally accessible. | Preview defaults block crawling and set noindex. Authorization for an externally hosted preview belongs to release operations. |
| Medium | Live headers including framing and transport controls depend on hosting. | Hash-based document CSP is in the build. Supplementary headers passed local policy checks and remain an infrastructure gate. |
| Medium | WhatsApp transfer requires a verified recipient and approved notice. | The ordinary build only prepares and reviews. Isolated browser tests intercept the handoff, reject query overrides and verify no-referrer handling. Blocks live enquiries. |
| Low | Historical URLs and policy pages are incomplete. | Keep unknown routes on the branded 404. Generate policy pages only from current approved revisions. Production URL and legal review remain open. |

The static review found no customer storage, enquiry endpoint, analytics or automatic third-party playback. Catalogue schema validation, URL rules, alias checks, Markdown constraints, raster manifest and passthrough allowlists remain in force. Enquiry input uses text insertion. The sole SEO HTML serialization writes JSON-LD from a restricted projection and escapes less-than characters to protect the script boundary. The built output is checked for private and fixture markers. The repository and client-side protections reduce exposure within the reviewed scope, with a full hosting and release assessment still required.
