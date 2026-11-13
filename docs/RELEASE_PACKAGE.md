# Production release artifact

This builds an artifact, **not a deployment**. Only an approved committed revision is included; uncommitted changes, `.env`, generated keys, customer data and private media from the working directory are never copied. Require Git, Python 3.12+, tested PHP/Composer 2 and Node 24/npm on the build machine. Host runtime does not need a Node website service.

```sh
umask 077
python3 tools/build-release.py --ref REVIEWED_COMMIT --output /private/builds/unique-release
cd /private/builds/unique-release
sha256sum -c SHA256SUMS
```

The output directory must be new and outside the checkout. Never run the builder inside the production web root or with customer data. On failure inspect its mode-0600 build log; no cutover has occurred. The build strips inherited app/DB/mail/queue/cache/media/frontend-secret environment variables, uses an empty key, in-memory DB, discarded array mail and false delivery fuse. Do not use `composer setup`, `update` or key/migration commands for packaging.

The builder archives the exact Git commit, rejects source links/traversal, installs **locked** production Composer dependencies without lifecycle scripts, explicitly discovers packages, uses locked `npm ci --ignore-scripts` and Vite production build, and checks real PHP platform requirements. Vite/esbuild's platform package is resolved by the lockfile; a missing platform binary fails the build rather than enabling arbitrary install scripts. It checks lockfiles did not change and development Composer packages are absent. It removes node_modules, seeders/factories, databases, runtime files, hot/storage links and excludes documentation/tests/Git/CI/environment files from the deployable tree. Public original assets and migrations are retained.

`BUILD-MANIFEST.json` contains commit, lock digests, production dependency versions and per-file SHA-256 (excluding itself). Tar entries have fixed commit timestamps/ownership/order; gzip timestamp is zero. Compare two independent builds of the same revision/toolchain before claiming byte reproducibility. `SHA256SUMS` detects transfer corruption; it is **not** a signature or proof of owner approval. Review and securely bind the checksum to the approved release. Build logs/staging tree are private builder outputs, **not** part of the tarball.

## Layout and private configuration

Extract into a **new** private release directory. Set web document root to exactly `release/public`, never the project root. Standard `public/index.php` expects private app/vendor one level above. Hostinger's `public_html` requires a verified custom root or separately reviewed safe public-only adaptation; compatibility is currently unresolved. Do not move artisan, keys, vendor, config, migrations or masters into public_html, or add a broad alias.

Attach protected persistent runtime/media volumes outside the release's public directory; preserve appropriate owner/group 0750 dirs/0640 files (owner-only handoffs 0700/0600). No `chmod 777`. Artifact permissions do not replace actual host ACL/identity verification. Configure private environment externally with real backed-up APP_KEY/previous keys, canonical owned HTTPS APP_URL, DB credentials, production/debug false, secure sessions and **array mail / false delivery fuse**. Use the operator runbooks; no environment or key ships in the artifact. Never run `key:generate` when restoring existing encrypted data.

Do not package config/route/view caches from another machine/environment. After private configuration is attached, validate effective configuration/preflight, then compile caches on the target using the intended binary, with no live communications. Environment values become cached: restart supervised workers after changes. Do not expose build source maps or development hot files.

## Cutover and recovery boundary

Use [deployment runbook](DEPLOYMENT_RUNBOOK.md): approved backup/restore first; maintenance, stop mutating workers, explicit reviewed migrations, preflight and smoke, cache build, atomic release switch only after owner approval, restart workers, then monitor. No automatic production migrations, DNS edits, email enablement or release switch exists in this tool. Retain a compatible prior code artifact; schema rollback, APP_KEY replacement or stale DB/media restore can invalidate staff revocations, encryption, references and outbox history. Prefer forward fixes/feature disablement; never automatically down/re-up the staff-security migration.
