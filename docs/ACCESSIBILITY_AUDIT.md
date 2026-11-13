# Accessibility and responsive audit — Phase 3D.3

Scope: WCAG 2.2 A/AA-oriented automated and selected manual browser evaluation, 10 November 2026 MYT. This is **not a complete conformance claim**. Meaningful real-image descriptions, all states/contrast over photography, assistive technologies and physical devices require further review.

## Evidence and corrected findings

| Finding | Evidence | Correction / scope |
| --- | --- | --- |
| A01 / P2 footer contrast | Axe identified five homepage-footer text nodes at approximately 4.36:1, below 4.5:1 for their size | Change only the existing footer text token from ivory 45% to 50%. Existing palette/typography/spacing/structure retained. This intentional footer appearance difference requires PR review; main/header visual baselines are unchanged. |
| A02 / P2 enlarged-text reflow | At 320px and 200% root text scaling, contact form grid/min-content sizing and footer links overflowed | Scoped `.public-page` minimum-width/maximum-width/wrapping rules allow interior grid items, controls and long footer text to reflow. No homepage main/header styles changed. Manual reflow check now passes. |

Final axe-core Playwright scans using wcag2a/wcag2aa/wcag21aa/wcag22aa report **zero automated violations on thirteen representative public routes and seven admin screens**. Incomplete rules, especially text over imagery, still require human evaluation. The public set includes homepage, listings, populated Portfolio/Story/Journal details, Services, Packages, About, Contact, Experience and FAQ. Admin includes enquiry, notifications, templates, routing, Stories/Journal/package editors. Private marker/metadata checks run separately.

The single customer journey includes keyboard skip-link focus, mobile menu open/focus containment/Escape and 200% contact reflow. Existing suites exercise native lightboxes, arrow/zoom/Escape/swipe simulation, FAQ search/accordions, consent refusal/withdrawal, errors, media pickers and editorial Up/Down alternatives to dragging. Semantic labels, H1/landmarks, visible focus rules, dialog semantics, explicit control names and existing reduced-motion behaviour were reviewed. These checks do not simulate the full experience of a person using a screen reader.

Responsive Chromium regressions add 390px to the retained 320/375/768/1024/1440/1920 coverage where the suite already uses those widths; some narrower admin suites retain their existing representative subset plus 390px. Firefox separately covers all seven widths on public pages and representative admin screens, including the nondeclarative mobile-menu fallback and lightbox. Exact page/viewport totals are in FINAL_QA_REPORT.md. No actual iPhone/Android hardware, Safari/WebKit, VoiceOver, TalkBack, NVDA or JAWS was available/tested.

## Remaining review

- Review actual approved alt text and image purpose, not only nonempty strings or synthetic fixture descriptions.
- Manually assess contrast in all animation/hover/focus/error/consent states over the real photos, keyboard paths through every editor state, meaningful reading order and announcement quality.
- Check real mobile devices, browser text scaling/pinch/landscape/OS preferences, high-contrast/forced-colour modes and assistive technologies.
- Do not classify a zero-violation automated scan or viewport count as full WCAG 2.2 AA compliance. The original homepage contains illustrative content and a legacy empty enquiry CTA noted in SEO_AUDIT.md; baseline preservation is not evidence that every original interaction is correct.

Visual preservation verification uses the pre-existing published main/header DOM and screenshots at 375/768/1440px; all six images remain identical. The fixture and captured baselines were not regenerated. The footer contrast change and interior-only enlarged-text wrapping are explicitly outside any claim of full-page pixel identity.

## Dynamic homepage forced-visible comparison — 11 November 2026

The CMS milestone renders the untouched `52e385d` homepage Blade in an isolated browser and makes all AOS sections visible before scanning; the populated variant uses the same method. At each of 375/1440px the original has six color-contrast nodes and the populated variant five: `text-white/45` on `#1f1f1f` is 4.4:1; `text-gray-500` on sand `#f1ece4` is 4.11:1, below the applicable 4.5:1 threshold. Removing private feature metadata removes one original node; no colours changed. The exact original findings are retained in `tests/Fixtures/homepage-cms-accessibility-baseline.json`. Browser regressions compare both computed contrast data and the original element class tokens; every remaining violation is reported, not discarded as a pass.

These are unresolved P2 findings under this milestone's explicit palette-preservation requirement. Owner/accessibility review should approve minimal contrast remediation separately before claiming AA. Historical zero-violation smoke runs did not establish complete section coverage or conformance. Manual screen readers and physical devices remain untested; current keyboard, menu, no-JS and responsive evidence is linked from HOMEPAGE_CMS_INTEGRATION.md.


## Phase 3F staging recheck — 13 November 2026

The current populated homepage retains **five inherited contrast nodes per width** at 375/1440 (4.4:1 and 4.11:1 against 4.5:1). Both forced-visible scans find no new class/computed-contrast signature. These are open P2 findings, not zero violations or complete AA conformance. Palette and homepage markup remain unchanged.

The native customer journey reproduced a 320px/200% text overflow with a long configured business name: interior footer grid children retained their min-content width. A minimal `.public-page footer .grid > *` min-width/wrapping rule fixes it; the complete journey now passes 16/16 including enlarged-text reflow. Home is outside this selector. Seven representative admin scans and eight crew/Users/matrix scans report zero violations on tested states; About incomplete/manual contrast/ARIA items remain. Across 767 page/viewport observations no ordinary-width overflow/JS error remains. Original six DOM and twelve main/header photographic comparisons match. No physical iPhone/Android/Safari, assistive-technology certification or full WCAG claim is made; exact evidence is in VALIDATION.md / PHASE3F_STAGING_QA.json.
