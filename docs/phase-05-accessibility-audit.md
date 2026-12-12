# Phase 05 accessibility audit

The rendered baseline used Chromium and axe-core against eight ordinary pages and three fixture pages. It identified 44 affected nodes in two rules. The same scoped WCAG 2.x rule set returned zero violations after the changes. Lighthouse mobile and desktop results are reported separately. Axe does not measure all applicable WCAG 2.2 AA requirements.

| Severity and finding | Remediation and verification | Residual risk |
| --- | --- | --- |
| Medium. Muted homepage words against sand measured 4.11:1 in four sampled nodes. | Applied the existing darker muted text token. The corresponding axe failures cleared. | New photography and copy require their own visual review. |
| Medium. Linked card and gallery button accessible names omitted visible words. | Cards use their visible contents as the link name. The gallery button includes its visible label in the accessible name. Axe, browser and focus-restoration checks passed. | Confirm announcements with assistive technology before release. |
| Medium. Shared focus and input outlines fell below 3:1 on light surfaces. | Dedicated functional tokens and a paired light/dark focus ring. See [rendered measurements](phase-05-contrast-remediation.md). | Verify on final owner photography and physical devices. |

Manual checks cover the keyboard skip link, mobile dialog and Escape, catalogue navigation, error and review focus, gallery keyboard controls, FAQ disclosures, reduced motion, text enlargement and reflow. The Playwright test suite checks the nine supported viewport widths and core navigation without JavaScript. The gallery is tested with synthetic raster fixtures. Physical mobile hardware, screen readers and compliance certification remain outside this evidence.
