# Phase 03B approved catalogue verification

The owner reconfirmed every proposal amount and approved MYR starting-price display. The normal build now generates four service detail routes and fourteen package detail routes, retaining the approved stable IDs, slugs and order from the [candidate manifest](content-templates/candidate-catalogue.json). The old worksheet is an audit snapshot of the proposal and remains outside the build. The actual output reads `static-site/src/data/public-content.json`.

| Service | Event scope | Basic starting at | Premium starting at | Exclusive starting at |
| --- | --- | ---: | ---: | ---: |
| Wedding Photography | Akad Nikah or Reception | MYR 1,100.00 | MYR 1,300.00 | MYR 2,000.00 |
| Wedding Photography | Akad Nikah and Reception | MYR 1,500.00 | MYR 1,700.00 | MYR 2,500.00 |
| Wedding Videography | Akad Nikah or Reception | MYR 1,400.00 | MYR 1,600.00 | MYR 2,300.00 |
| Wedding Videography | Akad Nikah and Reception | MYR 2,000.00 | MYR 2,200.00 | MYR 2,700.00 |

| Engagement package | Starting price |
| --- | ---: |
| Engagement Photography | MYR 800.00 |
| Engagement Videography | MYR 1,200.00 |

**Final quotations are subject to confirmed event requirements.** The wedding catalogue has four groups with three tiers each. The two engagement packages each have one offering. Exact, quote-only and hidden amounts are available in the schema for future use. In this batch, all fourteen use the existing `From MYR` formatter.

## Display and verification

- The services list keeps the source ordering. Each service detail links to its eligible packages using the approved service association. The package list can be filtered by service category, and static comparison groups compare equal service and event scopes rather than displaying only the first three entries.
- Package detail pages show the exact approved starting amount, service link, tier when applicable, approved event wording and quotation condition. They carry the canonical public slug to the unavailable contact UI as enquiry context for Phase 04.
- Playwright checks all 18 commercial detail routes and compares the 14 promotions with the owner-confirmed historical inputs. Unit coverage rejects a second package with the same service, event coverage and tier even when its ID and slug differ.
- The [description review](content-templates/phase-03b-description-drafts.md) holds copy for explicit sign-off. Feature lists, staffing, albums, hours, fees and delivery terms remain absent until verified.
