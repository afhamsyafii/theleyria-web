# Backup and restoration runbook

Phase 3F, 13 November 2026 (MYT). This is an owner/operator procedure for a separately authorised deployment or incident. The executed drill uses generated MySQL schemas, synthetic media and ephemeral keys; it does not verify any real backup service. Production host, storage provider, backup destination, retention and RPO/RTO remain owner inputs.

## Recovery set and responsibility

| Component | Preserve / verify |
| --- | --- |
| MySQL | All tables, migrations, constraints, CMS revisions/ownership, enquiries/offering snapshots, booking capacity/calendar, staff status/security epochs, outbox/attempt history, queue/cache/session state |
| Private media | Masters, every derivative, generated paths/tombstones and a protected SHA-256 manifest; current approval/owner references come from the matching database |
| Encryption | Existing APP_KEY and any required APP_PREVIOUS_KEYS; recoverable independently of the database; separate archive encryption key/credential |
| Release | Commit, locked dependencies, matching built assets/manifest, runtime/extension versions, migration inventory and protected environment/config version |
| Operations | Worker/scheduler/supervisor configuration, proxy/cache rules, monitoring/escalation contacts and documented consent/retention decisions |

Owner assigns an operator and alternate, authorises recovery access/cutover, agrees RPO/RTO and approves retention/legal deletion handling. Operator maintains encrypted, access-restricted, off-host copies, integrity manifests and alerting for failures/age/capacity. Recommend daily full backup plus binlog/managed point-in-time recovery frequent enough for the agreed RPO; this is a recommendation, not an installed schedule. Prove a restore periodically and after database/storage/key changes. Keep successful and failed drill records with measured elapsed time and responsible person; do not invent production RPO/RTO from a small fixture.

## Consistent backup

1. Record release/schema version and backup identifier privately. Confirm destination, encryption and independent key access before starting. Do not put credentials on command lines or in shell history; use protected client credential files/secret management and a restricted backup identity.
2. Enter an authorised maintenance/read-only state; stop mutating workers and scheduler. Allow in-flight media writes/transactions to settle. Investigate attempting communications before replay decisions; stopping a worker cannot recall a provider call already made.
3. For InnoDB use a transaction-consistent dump (`mysqldump --single-transaction --routines --triggers --hex-blob --set-gtid-purged=OFF --no-tablespaces <approved-schema>`), or the verified managed snapshot/binlog procedure. MySQL DDL implicitly commits: prevent migrations during this window. A dump alone does **not** coordinate a simultaneously changing filesystem.
4. Snapshot/copy the matching private media volume and manifest while writes remain stopped. Include masters/derivatives; never expose the root through a public alias/CDN/storage link. Capture the matching release/config and restricted key recovery material through its separate secret backup process.
5. Encrypt and authenticate every backup component before off-host transfer. Separate archive keys from encrypted artifacts, restrict key readers, test authentication/decryption, record checksums and inspect access permissions. File mode `0600` under `0700` is a local protection, not off-host encryption or a KMS policy. Never archive plaintext keys beside a database dump for production.
6. Verify archive completeness/readability/checksums and independent key recovery. Resume operations only after a coherent backup is secured and the owner-approved workflow is restored. Alert immediately on incomplete/old backups; do not delete the last known good set.

For online backup, replace the maintenance window only with a proved coordinated DB/binlog/volume recovery point, including writes in flight and media reference reconciliation. Do not guess which files are orphaned or delete a tombstone to make a restore appear clean.

## Isolated restoration drill

1. Provision an isolated authorised destination with separate schema/credentials/private volume and no public access. Set live delivery fuse off; workers/scheduler stay stopped. Ensure no restored URL, queue, cache/session namespace, analytics or storage endpoint points to production. Do not run restored real jobs during a drill.
2. Restore the matching release/config, database and private volume to the same recovery point. Restore the **existing** APP_KEY/previous keys through the protected secret mechanism, never `key:generate` against retained data. Verify all files/counts/constraints, original-master checksums, CMS revisions/authors, offerings/enquiry snapshots, booking date/capacity integrity, staff disabled/setup/version state and encrypted communication snapshot decryption.
3. Wrong archive/application keys or authentication/checksum failures are a **stop**, not a reason to replace the application key, discard encrypted history or skip checks. Locate the correct recovery set; preserve restricted incident evidence.
4. Rebuild caches for the isolated configuration and test native login/roles/current-password/remember/session revocation; private preview/current owner/shared-media withdrawal/master denial; public CMS/publication/sitemap; enquiry/snapshot and booking conflicts; queue/outbox expiry/duplicate guards using only synthetic replacement records/array transport. Check actual web/FPM identity, mount permissions and no-store through every proxy.
5. Establish explicit dispositions for restored queues, expired previews, accepted/attempting/ambiguous messages and persistent cache locks before any later production cutover. Never indiscriminately `queue:retry all`, replay accepted mail, reset communication generations or force-expire every lock.
6. Record result, exact recovery point/versions, elapsed drill time, failures and unresolved differences. Destroy only the drill resources/keys created by that drill after evidence collection. A production cutover needs a separate authorised decision and change plan.

## Staff migration recovery boundary

`2026_11_12_100000_add_staff_account_security` down preserves users/roles but discards active/setup/version/login evidence and its singleton lock. A down/re-up makes previously inactive accounts active by default. Phase 3F **reproduces this hazard** on MySQL and proves a complete backup retains the disabled state/epoch. Prefer forward repair/administration maintenance. Never use schema downgrade as an account-recovery shortcut or restore old auth code while exposing the site. Any unavoidable downgrade requires reviewed state reconciliation, protected backup and an explicit owner decision. Keep at least one ready Super Admin; use the private native-token recovery flow, not direct SQL or a shared default password.

## Executed evidence

`THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-staff-security.php` creates populated pre-security MySQL fixtures, checks original user/hash/role/readiness and author/audit references, imports a full security-state dump into a second owned schema, then tests down/re-up and verifies the complete backup retains revocation state.

`THELEYRIA_MYSQL_AUDIT=1 php tests/Staging/mysql-backup-restore.php` creates fresh owned loopback schemas, uses a real MySQL dump/import and private filesystem copy, authenticates/encrypts synthetic database/media artifacts with a separate ephemeral AES-256-GCM key, rejects wrong archive keys/tampering, restores media hashes/all-table digests and decrypts an encrypted synthetic delivery with the restored APP_KEY. A wrong APP_KEY is explicitly rejected. It also validates exact DECIMAL/MYT/history, FK transaction rollback and booking unique constraints. All generated schemas, archives and keys are removed in `finally`. The fixture's archive-key file is a simulation of separate recovery, not production KMS/off-host verification. Results/counts are in STAFF_SECURITY_STAGING.md and VALIDATION.md.
