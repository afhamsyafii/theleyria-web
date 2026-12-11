# Phase 05 dependency review

The locked installation uses Astro 7.5.0, Vite 8.4.2, Zod 4.6.7, Sharp 0.35.6, Satteri 0.11.7, Tailwind 4.3.5 and Playwright 1.66.0. The audit reported four moderate entries in one chain. Three advisories directly affect `css-what`, and npm also identifies dependent packages in the chain. The locked version is 7.0.0.

| Advisory | Condition and affected versions |
| --- | --- |
| GHSA-4x64-245j-54h4 | Selector parsing and serialization can re-emit unescaped structural delimiters. Versions 3.0.0 through 8.0.x. |
| GHSA-2xp8-p559-r942 | Recursion on deeply nested selectors can exhaust the parser stack. Versions 2.0.0 through 8.0.x. |
| GHSA-9j36-46c5-8qff | Recursion on deeply nested selector ASTs can exhaust the serialization stack. Versions 3.0.0 through 8.0.x. |

These conditions apply to CSS selector processing in the transitive SVG tooling. Astro exposes SVGO as an optional optimizer, and this project does not configure it. Catalogue media uses validated raster files. Reviewed inline icons are source markup, and the production artefact contains no SVGO runtime. An untrusted repository change or future configuration that enables untrusted SVG processing would require reassessment. [GitHub Advisory Database](https://github.com/advisories?query=css-what)

The registry offers fixed `css-what` 8.1.0. Latest SVGO 4.1.0 declares `css-what ^7.0.0` and `css-select ^6.0.0`. CSS Select 7 supports the fixed line but is outside SVGO's range. Astro's latest version remains the pinned 7.5.0. A forced npm remedy would install Astro 5.15.9. No supported combination was available within the existing chain, so the lockfile stays intact. Keep the build-input controls and reassess the advisories before production exposure. The owner should expressly accept any residual risk that remains at release.

Legacy Laravel has a separate Composer lockfile and workflow. Its PHP 8.4 locked-dependency audit is tracked in hosted CI, separately from Astro. Audit jobs remain enabled.
