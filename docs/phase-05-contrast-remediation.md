# Phase 05 contrast remediation

Chromium computed styles were sampled from rendered controls, converted to sRGB in a canvas, and evaluated using WCAG relative luminance. Display rounding accounts for small differences from Phase 04 estimates. The focus indicator uses a dark outline and an adjacent light ring, giving a contrasting edge over light, dark and photographic surfaces. Essential input and filter boundaries use a dedicated darker token. Decorative gold and brand backgrounds retain their existing values.

| Rendered pairing | Before | After |
| --- | ---: | ---: |
| Ink on ivory | 18.02:1 | 18.02:1 |
| Charcoal on sand | 13.42:1 | 13.42:1 |
| Outer focus outline on ivory | 2.76:1 | 18.02:1 |
| Outer focus outline on sand | 2.47:1 | 16.12:1 |
| Input boundary on ivory | 1.35:1 | 5.02:1 |
| Light and dark focus-ring separation | Single gold ring | 18.02:1 |

The dark ring was verified against ivory and sand. The contrasting inner ring remains visible against ink. On photography, the paired edges retain contrast with each other. Sample screenshots identify visual changes and fixture-only states. [Before](evidence/phase-05/contact-focus-before.jpg) · [After](evidence/phase-05/contact-focus-after.jpg)

[Photographic hero](evidence/phase-05/home-hero-focus.jpg) · [Mobile menu](evidence/phase-05/mobile-menu-focus.jpg) · [Fixture gallery](evidence/phase-05/fixture-gallery-focus.jpg) · [Fixture FAQ](evidence/phase-05/fixture-faq-focus.jpg)
