# Transactional communication operations — Phase 3D.2

## Scope and activation

This phase adds transactional enquiry acknowledgements/studio alerts, optional actual booking confirmation/release messages, manually reviewed customer messages, assigned staff reminders and private native database notifications. It does not add marketing, subscriptions, quotes, payment recognition, booking approval by email, WhatsApp or delivery webhooks.

Email starts disabled. The migration creates seven fixed, disabled template identities, **no approved wording**, and private routing with email rules off. In-app notices default on for Admin/Super Admin. Editors can draft templates and render synthetic examples, but cannot access business messages, notifications, customers, routing or send actions. Public Website Settings never configure mail routing.

Before any future live activation, the owner must approve the sender/domain, transactional wording and purposes, recipients, public studio contact details, and each automatic rule. A production deployment or controlled real test requires separate owner authorisation. This task does not perform either.

## Environment and transport

Provider credentials remain in protected environment/secrets configuration. Do not enter SMTP/API credentials in Website Settings, communication settings, template text, commands, tickets or logs. Use Laravel's existing `MAIL_*`/provider configuration and install the selected provider SDK as Laravel requires. No particular provider is required.

```dotenv
# Default off, independent of the approved private routing toggle.
COMMUNICATION_LIVE_DELIVERY=false
COMMUNICATION_MAILER=smtp
COMMUNICATION_QUEUE_CONNECTION=database
COMMUNICATION_RETENTION_DAYS=90
# Array simulation only in local/testing. Keep false in production.
COMMUNICATION_TEST_TRANSPORT=false
MAIL_TIMEOUT=20
```

Use a named single Laravel SMTP, sendmail, SES, Postmark, Resend or Mailgun transport. A name is a configuration key, never a URL/DSN. Log/null/array transports cannot represent live acceptance. Array is accepted only in local/testing with the explicit simulation flag. Testing refuses all non-array transports. Composite failover/roundrobin transports are refused because switching providers after an ambiguous result could duplicate a message. Configure one accountable transport instead. Provider integrations beyond array/fakes were not exercised here.

`APP_URL` must be a trusted origin, HTTPS in production. Admin links derive from configuration, never the incoming Host header. Configure HTTPS and session security as documented for the existing app. Verify SPF, DKIM, DMARC and permitted From/Reply-to identities with the selected provider. Domain verification and inbox deliverability require external operational validation; this application does not claim them.

Super Admin → Communications → Private routing settings manages the nonsecret sender name/address, Reply-to, up to five studio alert recipients, a fixed controlled test recipient, upcoming lead days and approved rule switches. All writes are version checked and audited by changed key names only. Unknown/credential fields and header controls are rejected. The screen reports readiness, not successful SMTP connectivity. Sender/routing changes invalidate older queued snapshots; prepare new reviewed messages rather than silently changing their contents.

## Queue and scheduler

Run additive migrations with a verified backup during a separately authorised deployment. Keep the normal application worker and add a **dedicated communications queue** worker under a process supervisor:

```sh
php artisan queue:work database --queue=communications --tries=1 --timeout=30 --sleep=3
```

Use the configured connection name if different. Native async drivers database, Redis, SQS and Beanstalkd are supported by the readiness gate; their external infrastructure remains an operator responsibility. Do not use `sync` or `deferred`. Do not wrap the delivery worker in an encompassing business transaction. Set broker visibility/retry-after above the worker timeout and stop-wait above the timeout (database defaults: retry-after 90 seconds; worker timeout 30 seconds). SMTP defaults to 20 seconds. Configure equivalent HTTP/provider timeouts below the job timeout. A supervisor must restart timed-out workers and restart workers after deploying code/config.

Install the ordinary Laravel scheduler entry under the application account:

```cron
* * * * * cd /path/to/theleyria && php artisan schedule:run >> /var/log/theleyria-scheduler.log 2>&1
```

The scheduler runs:

- `communications:dispatch` every minute: recover pending broker handoffs/due transient retries, expire stale snapshots, classify abandoned attempting records as ambiguous.
- `communications:remind` hourly, using Malaysia calendar dates: once upcoming and once overdue per enquiry assignment/date generation, only for the currently assigned Admin/Super Admin. Changing assignment/date cancels older reminder generations and hides their native notices. In-app preferences default on, staff email off. Email additionally requires global routing/template approval. No customer is contacted by a reminder.
- `communications:prune` daily at 03:00 MYT: redact expired encrypted snapshots from terminal delivery records after the configured retention interval. It does not delete enquiries, bookings, CMS, photographs or historical offering selections.

`withoutOverlapping` uses the configured cache. Monitor cron, cache, queue depth, supervisor health, database growth and the private Failed Messages view. Laravel `queue:failed` covers framework-level failures; outbox status/attempts cover transport failures that the job deliberately sanitizes and records. Jobs serialize a delivery ID, never message content, recipients or credentials. Do not enable SMTP protocol debug logging or log raw provider exceptions.

## Lifecycle and retry procedure

Business transactions persist events, deduplicated delivery intents and concise database notifications. The mail provider is contacted after commit, outside business locks. If the queue is unavailable, the scheduler recovers the durable intent. A crash between committing queued and broker handoff is recovered after five minutes; duplicate jobs compete for one transactional claim. An actual attempt is recorded before the external call.

Snapshots expire after 24 hours by default. A worker rechecks consent, current customer email, approved template activation, private routing version, staff role/preference, current reminder generation/date and actual calendar booking generation before claiming. Changing an internal enquiry status alone sends no email. A confirmation preview needs the real confirmed calendar booking; a release message needs a recorded real release event and no current confirmed booking. Neither message mutates bookings.

Statuses are pending, queued, attempting, accepted, failed and cancelled. **Accepted means transport/provider acceptance only, not inbox delivery.** Simulation is explicitly labelled; there is no bounce/delivery webhook. Automatic retries are limited to explicit temporary rejection (e.g. SMTP 4xx or HTTP 429), with configurable `config/communications.php` limits/backoff (three attempts, 60/300/1800 seconds; the last interval is only relevant if the configured attempt limit grows). Permanent recipient rejection is not automatically retried. Authentication/configuration errors require operator correction. Accepted messages cannot be resent with retry controls.

Unknown errors, connection timeouts and interrupted attempts may have occurred after provider acceptance. They are ambiguous, have no automatic retry, and require Super Admin to check provider non-acceptance and explicitly acknowledge duplicate risk before a bounded manual retry. No database lock can atomically commit with an unrelated mail server: true end-to-end exactly-once delivery is impossible without provider cooperation. Cancelling an attempting or accepted message is refused. A booking/consent/routing change after the worker's final state check cannot retract a message already in flight; the worker never holds calendar/capacity locks over external network calls.

The normal operator sequence is to inspect the private delivery and attempt history, identify the safe error category, correct configuration/recipient through its approved source, and use an eligible version-checked retry. If routing or source details changed, prepare a **fresh explicit preview**, since old snapshots must remain immutable. Never directly change statuses/payloads in SQL, repeatedly run `queue:retry all`, or bypass an ambiguous outcome. Do not increase retry limits to force delivery of an expired or permanently rejected message.

## Manual messages and controlled tests

An Admin/Super Admin opens Enquiry → Send message, selects an approved customer template, reviews the exact immutable rendered HTML/plaintext snapshot and recipient, checks both purpose/recipient and wording confirmations, then explicitly queues it. CSRF, throttles, permissions, UUID form nonces and transactional claims protect this flow. No arbitrary recipient or bulk-send API exists. Saving an enquiry/status/preview never implicitly confirms a manual send.

For a separately authorised real controlled test, Super Admin saves an owner-controlled test mailbox, verifies the chosen sender/provider/domain and secure origin, approves the acknowledgement template/routing, and temporarily enables the environment delivery fuse through the normal deployment process. “Prepare synthetic test preview” uses only literal synthetic content and the saved test mailbox. Review it, explicitly confirm it, process only its queue job, and check the provider dashboard and receiving mailbox. Record acceptance and actual inbox results separately, then disable unwanted rules/fuse. Do not use a customer enquiry as a test and do not claim success from the readiness screen. This milestone used only fake/array/marker transports; **no real controlled test was performed**.

## Privacy and retention

Delivery history is business-role protected and responses are no-store/noindex. Summary tables mask recipients. The exact address and body are decrypted only for authorised review/transport. Rendered immutable snapshots are necessary to preserve the exact preview-to-send contract and investigate delivery attempts without rewriting history after template edits. They are encrypted with the existing application key and retained for 90 days by default after the last terminal-state update; configure an owner-approved shorter period as appropriate. Pending records expire instead of remaining eligible indefinitely.

Super Admin can explicitly redact a terminal snapshot early (e.g. a verified privacy request); it then cannot be retried or rendered. Native notifications contain event/resource IDs, not customer names, emails, notes, messages or consent evidence. Events retain identifiers/generations. Metadata/attempts remain for audit, including masked recipient/domain, keyed recipient hash and optional provider message ID; these can still be personal data and need an owner-defined retention/legal basis. This phase does not automatically erase the existing customer/business record retention obligations. There is no enquiry deletion UI; handle wider verified erasure requests through a separately reviewed privacy process and backup retention policy.

Keep `APP_KEY` and encrypted backups protected and recoverable. Rotating/destroying encryption keys without Laravel's supported previous-key plan makes retained snapshots unreadable; never log decrypted bodies to recover them. A database snapshot, private media and encryption/secrets backup require coordinated protection.

## Rollback

Stop communications workers and scheduler/disable the delivery fuse first; inspect attempting records and resolve provider outcomes before replaying anything. Back up the database and keys. Review pending/accepted history before applying the phase's rollback in an authorised maintenance window. Its down migration removes only the new communication/notification tables and generation columns; prior business/CMS content remains. Roll back application code together with the schema because the new navigation/hooks require these additive tables. Do not run a destructive rollback merely to disable email: the fuse, routing toggles and template deactivation preserve the audit history.

## Phase 3D.3 readiness audit

The guarded disposable MySQL audit now exercises communication claims, duplicate confirmations, reminder deduplication and cancel/confirm contention with two independent processes, in addition to SQLite tests. An induced database deadlock verifies bounded Laravel transaction retries. The backup/restore fixture verifies an encrypted synthetic snapshot can be decrypted with its restored **synthetic** key. Browser acceptance runs the actual database queue against array transport only. These checks do not verify SMTP, inbox delivery, broker/provider throughput, the real production database or actual backup keys.

Security response hooks retain the stricter email sandbox and private no-store/noindex. Notification destination checks and template author history are batched rather than issuing one lookup per row. Verify the full queue/broker timeout relationship again on the selected deployment; do not expose diagnostics or enable the fuse merely because the local readiness checks pass. PRODUCTION_READINESS.md records unresolved owner/infrastructure/provider gates; DEPLOYMENT.md adds incident and recovery procedures. The controlled live test procedure above remains unexecuted and requires separate owner authorisation.


## Staff lifecycle eligibility — 12 November 2026

Staff management does not enable the delivery fuse, approve templates or send onboarding invitations. Pending/inactive accounts cannot log in; future in-app business notifications and queued internal deliveries revalidate current active/password-ready business role, including known former staff retained in static recipient settings. Historical assignments/notifications/delivery records remain; accepted external messages cannot be recalled. Remove a staff address from protected routing before changing that account's email; the account then requires fresh private password setup. Existing recipient/confirming-user/reminder/claim checks remain in force. No provider call occurs while holding the staff security lock.

Use the private native-token handoff in USER_MANAGEMENT.md for onboarding/recovery until a separate owner-approved communication workflow exists. Public reset requests for pending/inactive accounts are generic no-ops and cannot invalidate the private setup token. Ready accounts retain native reset transport behaviour; do not enable live mail to test it without separate authorisation. This milestone tested fake/array/marker transports only.
