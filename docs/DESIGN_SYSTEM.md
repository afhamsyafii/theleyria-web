# Approved visual foundation

Source of truth: the existing homepage and `resources/css/app.css`.

Headlines: Cormorant Garamond, weight 300–400, compact editorial line heights (1.04–1.12). Body/UI: Jost, weight 300–400. Eyebrows are approximately 11px, uppercase, with 0.28em tracking.

Use existing `--ivory`, `--sand`, `--beige`, `--charcoal`, `--ink`, `--gold` tokens. Do not replace their OKLCH values. Interior pages reuse the warm backgrounds and dark, quiet hero treatment. Missing real photography is not a reason to present stock photographs as client work.

Containers: max 1500px; 20–48px responsive gutters; section spacing 80–128px. Two-column editorial compositions become one column on mobile. Buttons use square corners, small uppercase labels and understated colour transitions.

Interior styles are scoped to `.public-page`; shared original styles remain intact. Interior hero reveal and gallery zoom use the homepage's restrained timing. Reduced-motion preference disables those effects. Native dialogs supply modal focus trapping/Escape; native details provide keyboard-accessible FAQ accordions.
