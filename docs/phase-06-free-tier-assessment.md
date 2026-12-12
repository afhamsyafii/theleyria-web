# Phase 06 Free-tier assessment

The validated limits are 20,000 files per Worker version and 25 MiB per individual asset. The guard includes both generated control files in its conservative count. They are not served as public files. Its 90% warning is an internal operational threshold. Change it with `THELEYRIA_ASSET_HEADROOM_PERCENT` for local monitoring.

| Inventory | Phase 05 ordinary | Phase 06 ordinary |
| --- | ---: | ---: |
| HTML documents | 29 | 29 |
| Other served assets | 29 | 29 |
| Control files | 0 | 2 |
| Count for conservative validation | 58 | 60 |
| Generated WebP variants | 17 | 17 |
| Total bytes | 1,664,901 | 1,665,231 |
| Largest asset | 446,658 B | 446,658 B |

The served output matches Phase 05 byte for byte. The extra 330 bytes are the generated `_headers` and `_redirects`. Remaining conservative file capacity is 19,940. The largest asset has 25,767,742 bytes of headroom. The command reports the directory hash, source commit, counts, image variants and maximum size. Limits were verified with current official documentation on 12 December 2026. [Free limits](https://developers.cloudflare.com/workers/platform/limits/#static-assets)

The isolated fixture build contains 23 HTML documents, 32 other public assets and two control files, totaling 1,691,394 bytes. It stays outside deployment inputs. The fresh ordinary build reported 2.37 seconds, compared with Phase 05’s recorded 1.42-second warm run. The Phase 06 warmed ordinary build reported 1.04 seconds. The clean deployment command rebuilt and validated the ordinary output in a build that reported 1.35 seconds. [Per-file inventory and clean commit provenance](evidence/phase-06/build-inventory.json)
