# TheLeyria static website

The project carries the existing public wedding photography and videography site into a static Astro application in `afhamsyafii/theleyria-web`. Phase 00 establishes the Laravel baseline at `cd6b0d23cea61518025a4379fa367f235b55c2cb`, the verified remote main commit. The existing Laravel application remains the design and behaviour reference. The separately owned `afhamsyafii/theleyria` repository is outside scope.

The commercial site should showcase approved work, communicate services and packages, and help visitors open relevant WhatsApp conversations. It should preserve the existing visual identity, public URLs, accessibility and editorial structure. The target requires a build environment with Node, but no PHP, database, server process, runtime API, admin, authentication or live background jobs.

| Owner review document | Decision or evidence |
| --- | --- |
| [Legacy application audit](legacy-application-audit.md) | Repository, workflow, runtime and security observations |
| [Public route inventory](public-route-inventory.md) | Existing-to-target templates, dependencies and behaviour |
| [Design baseline](design-baseline.md) | Visual reference and capture limitations |
| [Feature parity](feature-parity-matrix.md) | Retain, convert, replace, remove or request approval |
| [Content migration](content-migration-plan.md) | Allowlisted fields, export and withdrawal |
| [Target architecture](target-architecture.md) | Astro, Cloudflare and documented limits |
| [Implementation roadmap](implementation-roadmap.md) | Separate approval phases |
| [Risk register](risk-register.md) | Gates and owners |
| [Acceptance criteria](acceptance-criteria.md) | Validation and release conditions |

[Legacy project overview](legacy-project-overview.md) and the existing Laravel architecture notes remain historical documentation. Phase 00 adds an assessment only. Implementation and deployment require separate owner decisions.
