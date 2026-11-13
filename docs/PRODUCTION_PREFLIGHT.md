# Read-only production preflight

Run only with owner-authorised read-only access to the selected account. Hostinger Premium is unpurchased; local reports cannot prove hosting readiness. See [hosting matrix](HOSTING_COMPATIBILITY.md) and [launch gates](GO_LIVE_CHECKLIST.md).

## CLI collection

```sh
umask 077
php tools/production-preflight.php > /private/operator-evidence/cli.json
# Explicit optional metadata SELECTs; no application/customer rows:
php tools/production-preflight.php --database --document-root=/verified/release/public > /private/operator-evidence/cli-db.json
```

Use the real CLI binary configured for the application. Exit **1** means failed configuration/inspection, **2** means remaining unknowns; neither authorises launch. An operator-declared document root is labelled as such. A report always says `NO_GO` because external gates require separate evidence. No automatic fixing, migrations, writes, cache/session probes, job dispatch, email/provider connection, key generation or `phpinfo` occurs. Only config/env bootstrap runs, **not** framework providers/kernel/package discovery. MySQL opt-in opens the configured connection for engine/version/InnoDB and schema metadata only; use a read-only DB identity where feasible. Do not point it at another database merely to get a pass.

Output uses fixed identifiers, enums, booleans and bounded version/limit values. It excludes keys, host/database/user names, passwords, paths, tokens, raw exceptions, rows and raw supplied web captures. Failed inspection returns a generic error. Protect the surrounding SSH, web-server, PHP startup and APM logs too; the tool cannot control those systems.

## Web PHP parity

The script lives **outside `public/`**. Never create a public diagnostic route, `phpinfo.php`, symlink or permanent endpoint. An authorised operator may execute the same script through a private local FastCGI channel with `THELEYRIA_PRIVATE_PREFLIGHT=1` and the correct `DOCUMENT_ROOT`/application environment; capture stdout into a mode-0600 file. With no explicit private flag a non-CLI request returns 404. The flag is defence in depth, not authentication: the server must never route this script publicly. LiteSpeed hosting may not offer a private FastCGI channel; request a provider-supported private inspection or record web runtime as unverified. Do not improvise a public endpoint to bypass this limit.

```sh
php tools/production-preflight.php --web-runtime-report=/private/operator-evidence/web.json > /private/operator-evidence/combined.json
```

The optional capture is shape-checked but **not signed or trusted host attestation**; it does not prove CLI/web extension/config parity. Compare versions, required extensions, GD formats, upload budgets, effective settings, filesystem access and actual HTTPS responses manually. No supplied arbitrary fields are echoed.

## Interpretation and operations

- Require PHP 8.2–8.4; image pipeline requires GD JPEG/PNG/WebP and EXIF. CLI queue timeout requires `pcntl`/`pcntl_signal`. Web SAPI absence does not prove CLI absence. Run `composer check-platform-reqs --no-dev` separately.
- Upload budget checks cover the existing eight × 20MB batch plus multipart overhead, 512MB memory and more than eight file slots. They do not prove decoding memory, proxy quotas or shared-host throughput.
- Require private media outside the effective public root, no public symlink to it/an ancestor, no world access, writable runtime paths and valid manifest files confined to `public/build`. A bounded/unreadable/broken-link scan fails closed. Custom server aliases/CDN caches, hard links, ownership/ACLs and durable storage require operator review.
- Keep `COMMUNICATION_LIVE_DELIVERY=false` and `COMMUNICATION_TEST_TRANSPORT=false`. Before controlled email approval, set **`MAIL_MAILER=array`** and `COMMUNICATION_MAILER=array` in private configuration. Native password-reset notifications are separate from the communications fuse; `log` can retain reset tokens and SMTP can send them. Do not connect provider credentials in prelaunch configuration.
- Confirm database/file/Redis session persistence, cache lock behaviour and async `communications` queue with retry-after greater than the 30s job timeout. Configured drivers are not broker/store health or supervised-process evidence.
- App environment must be production/debug false, valid recovered key and canonical HTTPS origin, secure HttpOnly SameSite=Lax cookies. Configuration is not evidence of a working certificate, trusted proxy, redirect or domain ownership.
- Worker supervision/restart, cron, encrypted off-host restore, key escrow, RPO/RTO, monitoring, content/legal/device approval remain `unknown` until separately witnessed. No checker can infer these from a PHP config file.

New unit tests cover read-only/SQLite non-creation, public/ancestor/broken aliases, bad manifests, secret redaction, native-mail isolation and unsafe roots. Re-run the checker after changes and after recovery; keep reports restricted even though their schema excludes secrets.
