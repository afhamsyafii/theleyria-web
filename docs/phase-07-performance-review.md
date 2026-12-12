# Independent performance review

Lighthouse 13.8.0 with system Chromium 156 tested eight routes in both default mobile and desktop presets through loopback Wrangler. The sample covered Home, Services, service detail, Packages, package detail, Portfolio, Contact and an isolated populated gallery. All 16 samples scored 100 for Performance, Accessibility and Best Practices. SEO scored 66 on the intentionally non-indexable profiles.

| Lab metric | Mobile | Desktop |
| --- | ---: | ---: |
| Worst LCP | 1.47 s | 0.36 s |
| Worst CLS | 0.045 | 0.037 |
| Worst TBT | 16 ms | 0 ms |
| Requests per navigation | 7–10 | 7–11 |

Phase 06's reported worst mobile LCP was 1.22 seconds over a smaller route set. The current sweep included a populated service detail and all samples remained within the requested local performance target. Timing varies with scheduling and cache state. Full request and per-resource transfer breakdown is in the JSON evidence. The ordinary build inventory has 41,859 standalone CSS bytes, 7,845 standalone JS bytes, 103,476 font bytes and 1,187,390 raster and favicon bytes. HTML can also include inlined assets. Assets are byte-identical to the approved Phase 06 artifact. TBT is a lab metric and does not supply field INP. Genuine client photography and authorized production hosting require new measurements. [Lighthouse evidence](evidence/phase-07/lighthouse.json)
