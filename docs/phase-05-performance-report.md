# Phase 05 performance report

The frozen before build comes from the Phase 04 owner merge. The after build is the ordinary Phase 05 artifact plus the current isolated fixture. The Browser plugin was unavailable. Local Chromium 156, Lighthouse 13.8.0 and axe-core 4.14.1 supplied the browser evidence. Lighthouse used its default mobile simulated conditions and desktop preset with fresh navigation to loopback URLs. The axe scan used reduced motion at 1440px. It bypassed CSP only to inject the scanner. Separate interactions verified the actual policy enabled. Scores are local lab results. TBT is not field INP.

The page hero keeps editorial translation while rendering the primary text immediately. This reduces the mobile paint delay on offering details without altering the crop or hero quality. Functional focus and reflow changes reuse the design tokens. Raster variant width selection, the approved local fonts, and layout dimensions were retained. Featured hero images use high priority, galleries stay lazy and the lightbox requests an existing display derivative when opened. The output still uses 17 ordinary WebP variants. Local Jost and Cormorant Garamond use OFL-licensed variable Latin files with swap. Preloading additional fonts or photographs was unnecessary in these runs. Measure again with owner photography and real hosting.

| Build | HTML | Other assets | Files | Bytes | CSS | JavaScript | Fonts | Image bytes | WebP variants | Largest file | Build |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Phase 04 reference | 29 | 29 | 58 | 1,643,950 | 43,640 | 7,200 | 103,476 | 1,187,390 | 17 | 446,658 B | 1.21 s |
| Phase 05 ordinary | 29 | 29 | 58 | 1,664,901 | 41,859 | 7,845 | 103,476 | 1,187,390 | 17 | 446,658 B | 1.42 s |
| Phase 05 fixture | 23 | 32 | 55 | 1,691,021 | 41,859 | 7,845 | 103,476 | 1,233,176 | 20 | 446,658 B | 1.58 s |

The fresh baseline run reported 2.32 s. The table retains the Phase 04 report's 1.21 s for comparison. Standalone CSS and JS columns count emitted assets. HTML includes document-level security and metadata, plus any inlined resources. The ordinary build adds 20,951 bytes overall, mostly document metadata and CSP. It fits the Free plan's 20,000-file and 25 MiB individual-file limits. [Cloudflare official limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets)
