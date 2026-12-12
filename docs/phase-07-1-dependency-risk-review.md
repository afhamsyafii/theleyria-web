# Dependency review and proposed owner risk acceptance

The locked audit reports four moderate graph entries and three underlying advisories. Astro 7.5.0 uses SVGO 4.1.0, which uses CSS What 7.0.0 directly and through CSS Select 6.0.0. There are zero high or critical entries, and the added HTML and XML parsers introduced no reported advisories. The audit remains an independent failing job.

| Advisory | Affected CSS What versions | Condition |
| --- | --- | --- |
| GHSA-4x64-245j-54h4 | `>=3.0.0 <8.1.0` | A consumer accepts and re-emits attacker-controlled selector delimiters. |
| GHSA-2xp8-p559-r942 | `>=2.0.0 <8.1.0` | Deeply nested selectors can exhaust the parser's stack. |
| GHSA-9j36-46c5-8qff | `>=3.0.0 <8.1.0` | Deeply nested selector ASTs can exhaust the serializer's stack. |

Registry verification on 12 December 2026 found Astro 7.5.1 still specifies `svgo ^4.1.0`. Latest SVGO 4.1.0 specifies `css-what ^7.0.0` and `css-select ^6.0.0`. The fixed CSS What 8.1.0 falls outside the supported range. npm's proposed Astro 5.15.9 downgrade crosses two major versions. The dependency was kept locked without an override.

The optional Astro SVG optimizer is disabled in the current configuration. Approved photos are restricted to validated raster inputs, there is no public SVG upload or selector input in the build, and the website deploys static assets with no affected modules at runtime. A future build configuration accepting unreviewed SVG or selector content could make the vulnerable path reachable during generation.

**Proposed acceptance, owner approval pending.** If a supported update is still unavailable, the owner may review and explicitly accept only the three listed advisories against this exact chain and build configuration through **12 January 2027**. Record the owner, decision date, reviewed commit and expiry in the release record. Reassess immediately if SVG optimisation or input exposure changes, any affected version or advisory changes, a new advisory appears, or a supported fix becomes available. The current deployment guard requires a passing audit. Written acceptance alone does not override it. Any exception would require a separately reviewed, narrowly scoped change bound to these advisories and their expiry. [Sanitized npm evidence](evidence/phase-07-1/dependency-audit.json) · [GHSA-4x64-245j-54h4](https://github.com/advisories/GHSA-4x64-245j-54h4) · [GHSA-2xp8-p559-r942](https://github.com/advisories/GHSA-2xp8-p559-r942) · [GHSA-9j36-46c5-8qff](https://github.com/advisories/GHSA-9j36-46c5-8qff)
