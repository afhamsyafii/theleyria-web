# Phase 06 Laravel retirement and recovery

The preserved commit is `1da3710221fcfde44cac12b50a6a36747e3d7c5f`. It is the owner merge of Phase 05 PR #7 into the duplicated repository. It contains the complete tracked Laravel application, workflow and original development documentation. It remains an ancestor of Phase 06. The separately maintained original Laravel repository is `afhamsyafii/theleyria`. No operation changed it. [Preserved tree](https://github.com/afhamsyafii/theleyria-web/tree/1da3710221fcfde44cac12b50a6a36747e3d7c5f) · [Original repository](https://github.com/afhamsyafii/theleyria)

## Tracked source retirement

| Area | Files |
| --- | ---: |
| Laravel runtime, bootstrap and configuration | 170 |
| Database, Blade and frontend resources, routes and storage skeleton | 170 |
| Legacy public assets and entry points | 6 |
| Root Laravel and frontend commands, dependency manifests and configuration | 11 |
| Laravel tests, utilities and CI | 117 |
| **Total** | **474** |

Imports, scripts, content validation and local public assets were reviewed before retirement. The existing Astro app holds its own source copy, approved logo files, editorial sample rasters, fonts and licences. The regression and staging tools in `static-site/` remain active. Historical documentation, release records and evidence stay in Git. The prior PHP 8.4 dependency audit failure remains visible in the historical CI run. [Phase 05 legacy run](https://github.com/afhamsyafii/theleyria-web/actions/runs/48747067038)

The pre-existing working checkout also contained ignored local configuration, SQLite data, generated caches, build files and installed packages. Those local files were identified by path class only and left in place. They are not part of the Git recovery point and must never be copied into Astro or deployed. Private recovery requires separately controlled backups.

## Recovery

1. Verify the preserved commit locally with `git cat-file -t 1da3710221fcfde44cac12b50a6a36747e3d7c5f`.
2. Use a separate local checkout with `git worktree add --detach ../theleyria-legacy-recovery 1da3710221fcfde44cac12b50a6a36747e3d7c5f`.
3. Follow the Laravel development and deployment documents in that checkout, with independently authorized backups and credentials where needed.
4. Validate in isolation. Restore production only through the applicable approved incident or release process.

No additional remote tag or legacy branch is required. The Git commit preserves tracked source; it is not a database or production backup.
