# Phase 06 repository cleanup

The target is `afhamsyafii/theleyria-web`. GitHub confirmed PRs #1 through #7 were merged. The Phase 05 final commit `363b3ee35f518d12f3003c6151a0bc0232476f2f` is incorporated in owner merge `1da3710221fcfde44cac12b50a6a36747e3d7c5f`, the starting commit of dedicated Phase 06 work.

`static-site/` is the existing Astro app and the Cloudflare build root. Source, approved rasters, site data, public licences, test fixtures and build scripts stay there. Root governance and documentation remain. The README and AGENTS now describe the Astro project. Legacy PHP development instructions are recoverable from the preservation commit. The duplicate checkout's ignored local Laravel artefacts remain protected by root ignore rules.

The inherited `.github/workflows/tests.yml` built, audited and tested the retired PHP application. It was removed along with its inputs. The Astro workflow now validates the ordinary and isolated fixture build, local Wrangler and deployment artifact. The Node audit runs in a separate visible job with its default severity treatment. Branch rules were not changed. GitHub reported main as unprotected and returned no active required status check rules for it at review time.

Earlier architecture documents describe the old dual-tree setup as a historical baseline. See the [retirement inventory](phase-06-legacy-retirement.md) and [deployment commands](phase-06-cloudflare-configuration.md) for the active arrangement.
