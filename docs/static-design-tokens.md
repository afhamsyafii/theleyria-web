# Static design tokens

The Astro shell takes its values from the existing Laravel public UI. The Phase 00 [design baseline](design-baseline.md), Laravel [public components](../resources/views/components/) and [public CSS](../resources/css/app.css) are the references.

| Area | Static implementation |
| --- | --- |
| Palette | Identical six OKLCH values for ivory, sand, beige, charcoal, ink and gold, exposed as CSS variables and Tailwind theme colours. Legacy foreground and border values anchor copy and separators. |
| Typography | Jost body at weight 300 and Cormorant Garamond headings at weight 300, with italic Cormorant in the footer. Local Latin variable WOFF2 files from Fontsource replace the hosted CSS. OFL notices accompany the build. |
| Layout | 1500px editorial max width, 20–48px gutters, 80–128px section spacing, 1280px header max width. The menu panel is full-width below 640px and 384px from 640px through the tablet range. Footer splits at 768px and desktop navigation replaces the mobile control at 1024px. |
| Controls and surfaces | Square 48px-minimum editorial buttons, 11px uppercase tracking, legacy ink and ivory colours, one-pixel borders, gold focus rings and the legacy soft shadow token. Header keeps the 24px scroll threshold and subtle scrolled border and elevation. |
| Motion | The interior reveal uses the original 1s bezier and 20px offset. Links, controls and gallery hover preserve timing and easing. Reduced motion disables transitions and smooth scrolling. |
| Images | Existing dark/light marks are retained. The dark mark uses Astro's responsive WebP output. `ResponsiveImage` accepts explicit widths, sizes, alternative text and load priority. Galleries can use the inherited 4:5 cover crop and 1.03× hover treatment. |

## Comparison evidence

The captures use Chromium, reduced motion and matching Phase 00 viewport sizes. Phase 01 comparison covers the fixed header, logo, menu, colour surfaces, footer grid, responsive gutters and typography. The aligned mobile headers retain the 80px row, left mark and right menu control. The new samples use the actual local fonts, whereas the Phase 00 browser fell back when the font CDN was blocked.

| Viewport | Phase 00 interior reference | Phase 01 shared preview |
| --- | --- | --- |
| 1440×1000 | [Contact desktop](evidence/phase-00/contact-desktop.jpg) | [Foundation desktop](evidence/phase-01/foundation-desktop.jpg) |
| 768×1024 | [Contact tablet](evidence/phase-00/contact-tablet.jpg) | [Foundation tablet](evidence/phase-01/foundation-tablet.jpg) |
| 375×850 | [Contact mobile](evidence/phase-00/contact-mobile.jpg) | [Foundation mobile](evidence/phase-01/foundation-mobile.jpg) and [open menu](evidence/phase-01/foundation-mobile-menu.jpg) |

Content, hero photography and overall page height differ because the preview exercises the shared shell. Future page captures should compare identical content with loaded approved images, fonts and standard motion. The preview uses a native mobile dialog and leaves unconverted destinations inactive. The old login item and unapproved legal links are absent.

## Phase 02 application

The reconstructed homepage and interiors reuse the palette and container tokens. The homepage adds the legacy dark-at-top header and light mark, paired with the ivory scrolled state. The homepage footer restores the legacy Explore/Studio columns, while interiors retain their editorial navigation grid. The transparent header receives a dark tint for legibility over the loaded sample photograph.

The legacy Hero, photography crops, editorial galleries, square CTA and rhythm are reused. The original local font family is now visible on source pages where Phase 00 used fallbacks. Homepage scroll reveals use the existing bezier and a native observer/animation pair. Reduced motion bypasses them, and the page remains fully readable without scripts. See [Phase 02 visual comparison](phase-02-visual-comparison.md).
