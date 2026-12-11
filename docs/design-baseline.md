# Design baseline

The public Laravel application at `cd6b0d2` is the visual and interaction reference. See [capture manifest](evidence/phase-00/manifest.json) for every screenshot, status, viewport, external load failure and overflow check. Representative reference images include [desktop homepage](evidence/phase-00/home-desktop.jpg), [tablet portfolio detail](evidence/phase-00/portfolio--qa-linked-collection-tablet.jpg), [mobile contact](evidence/phase-00/contact-mobile.jpg) and [mobile 404](evidence/phase-00/404-mobile.jpg).

## Capture

Playwright Chromium recorded full-page JPEGs at 1440×1000, 768×1024 and 375×850. All 18 public HTML route patterns used one representative slug where needed, and the unknown route returned 404. A new disposable SQLite database and media root used local synthetic navigation and browser fixtures, array mail and disabled communications. Sample service, package, story, collection, journal and legal content is synthetic. No production data or photographs were used. The screenshots use reduced motion and disabled capture animations for consistent frames.

There are 57 captures, all with the expected HTTP status, zero detected horizontal overflows and zero uncaught page errors. Cloud egress blocked Google Fonts CSS, Unsplash, cdnjs and unpkg in the capture. Photography, loaded typography, Font Awesome and CDN motion effects therefore require a second visual comparison with authorised asset access before design acceptance. Blank fixture photographs document composition rather than approved imagery. Existing [homepage visual evidence](evidence/HOMEPAGE_VISUAL_REVIEW.json), [staging evidence](evidence/PHASE3F_STAGING_QA.json) and the checked-in homepage contract fixtures are supplementary references.

## Design system

| Element | Existing reference to preserve |
| --- | --- |
| Tokens | `--ivory` OKLCH(0.982 0.006 85), `--sand` (0.945 0.012 80), `--beige` (0.885 0.022 75), `--charcoal` (0.255 0.008 60), `--ink` (0.175 0.006 60), `--gold` (0.68 0.062 72). [Source CSS](../resources/css/app.css) |
| Typography | Cormorant Garamond display at 300–400 and editorial line height around 1.04–1.12. Jost body and UI at 300–400. Small uppercase eyebrows with approximately 0.28em tracking. |
| Spacing and grids | Up to 1500px containers, roughly 20–48px gutters and 80–128px sections. Shared editorial splits and offset photo blocks stack on smaller widths. Interior galleries progress from one to two columns around 640px and three at 1024px. |
| Shared structure | Existing header, desktop links, focusable mobile navigation dialog, dark photo hero, editorial cards and CTA, image frame/lightbox, footer links and monogram. Copy the approved logo variants and retain the CMS favicon fallback behaviour using a real icon asset. |
| Motion and controls | Homepage AOS/Lenis and CSS motion; interior hero reveal, gallery zoom, mobile dialog focus/Escape, native FAQ details and consent controls. Verify reduced-motion and keyboard focus in addition to default animation timing. |

Use a paired legacy/Astro capture on the same content, viewport, browser, loaded asset set and motion setting. Track intentional differences individually and obtain owner approval for significant departures. Check keyboard focus, screen reader names, touch controls, image crop and text wrapping separately from pixel comparison.
