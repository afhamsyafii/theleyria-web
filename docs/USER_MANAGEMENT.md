# Crew image, staff security and navigation audit plan

## Baseline inventory — 12 November 2026 (MYT)

Fetched main `18fcc996bb59490ab2997cb40031449dbb5efd84`, containing merged homepage CMS PR #14 (`e41ecba`) and the owner's subsequent layout/indentation commit. No later remediation PR was listed. Work is isolated on `feature/admin-users-navigation-crew-image`; preserve those owner changes. No deployment, production migration, live email, authentic crew/content publication or environment publication is authorised.

### A — Crew image first

About's existing third editorial section is Behind the Camera, with an eyebrow, heading and one paragraph. Add one optional photograph below this existing copy, no duplicate section, placeholder, team biography or stock photo. Blank state must have identical DOM/layout to this base.

Website Content already has immutable schema-1 revisions, Admin publication/reversion, an asset field type, private picker/preview, SiteAssets attachments plus real content_revision_id references, and PublicMediaAccess current-owner checks. Extend the registered About slots with `crew_image_id`; generalise the existing page asset editor rather than a second upload workflow. Register both social and crew slots atomically through SiteAssets; historical references continue protecting deletion. Public rendering must check current approval/owner each request; private revision previews use authorised admin derivative routes. No new media owner type/table is needed.

### B — Staff security inventory and planned boundary

Existing users table/model, Breeze login/reset/profile, admin_role (`super-admin`, `admin`, `editor`), fixed Gates and pre-binding AdminAuthorization are authoritative. Staff provisioning currently uses `staff:grant`; there is no account status/version/last-login field or web staff manager. Profile deletion currently also permits staff deletion and must be guarded to preserve historical owners/last-owner recovery. Password reset uses native 60-minute broker tokens and generic request feedback. New staff management will not send email or reveal passwords/tokens through web responses.

Add active/setup status, optimistic staff/security versions and reliable nullable last-login tracking. Serialise security changes through an independent singleton staff lock, then user row locks; recheck actor permission inside the transaction. Protect self-role/status changes and the final active, password-ready Super Admin, including console provisioning. Rotate remember tokens, revoke database sessions and enforce security versions/active status on every authenticated request for non-database session drivers too. Preserve ownership; no staff DELETE endpoint. Keep public account creation nonprivileged and prevent self-service profile deletion for historical staff accounts.

Super Admin alone may create/edit staff or review the central role matrix. Mutations require the operator's current password plus explicit review, version checks and server validation. New accounts start with an unknown random password and require a native reset-token setup; an owner-controlled console command writes a short-lived setup URL to a new private file (no email, URL/password/token in stdout/audit or web HTML). Reset completion retains inactive status and invalidates previous sessions. Role/status changes must suppress future in-app/internal communication and stale background authorisation; no current assignment/booking/content history is rewritten.

Central permission map retains existing grants, with manage-users restricted to Super Admin. Ordinary registrants are excluded by default; promoting an existing ordinary identity requires deliberate trusted console review, not accidental web list selection. Internal notes are unnecessary and will not be added.

### C — Actual menu inventory

Current flat nav: Overview; Wedding enquiries/Availability calendar (business); Communications or Email templates (role dependent); Website Content/Settings; Journal; Testimonials/FAQs; Services/Packages/Add-ons; Wedding Stories; Portfolio; Media library; public website. Native account/profile/logout actions remain.

Create a declarative registry with real named routes, parameters, fixed Gate, active patterns, group and order. Groups: Dashboard; Business Management (enquiries/calendar only: no distinct booking/availability routes); Portfolio & Stories (collections/categories/stories/categories); Services & Pricing (services/packages/both category routes/add-ons); Content Management (Journal/categories/testimonials/FAQ/categories); Website Management (content/settings/media); Communications (real overview/delivery-history page, templates, notifications, protected settings); Administration (Users/actual role matrix). No fake Audit Log, duplicate availability or nonexistent communication overview/history routes.

Use native details/summary disclosures enhanced with existing Alpine, real aria-expanded, current-route auto-expansion and per-account sessionStorage persistence. Hide entire empty groups; server Gates still protect direct routes. Scope sidebar styles under .studio-admin and preserve public/home styling/assets.

## Verification sequence

Establish full PHP baseline and immutable homepage/About blank screenshots/DOM before changes. Implement/test A and commit; implement B foundation/HTTP/UI plus race tests and commit; integrate declarative C and test. Use disposable SQLite/private media, generated accounts/passwords and array/fake mail only. Test permissions across roles and IDs/JSON, status/session/remember/reset/last-owner/self-lockout/optimistic races, current publication/shared-media/historical attachment rules, menu routes and keyboard/persistence. Run full PHP/build/Blade/PHP/Pint/diff, Chromium/Firefox at all seven widths, accessibility and unchanged homepage/blank-About photographic comparisons. Document actual test coverage, limits, migration/rollback boundaries and the complete changed-file manifest. Open a draft PR; never merge/deploy/publish automatically.

## Implemented staff administration

The audit plan above records the pre-change inventory. The current implementation reuses `users`, native Laravel authentication/password broker, existing three roles and existing private audit trail. **Administration → Users** is Super Admin only, including JSON and model-bound routes. Ordinary registrants are excluded; retained former staff remain visible with “No staff access”. There is no delete endpoint or automatic reassignment of authors, approvals, enquiries, bookings or audit records.

The list supports name/email search, role/status filters, stable name/ID sorting and 20-row pagination. Details/edit show creation time, current status, password-pending state and actual last successful login since tracking began (MYT); historical login times are not invented. Account details include a bounded private event history. The read-only role matrix is generated from the same `StaffPermissions::ABILITIES` map used by server Gates.

Create/edit requires the operator's **current password on every mutation**, explicit review, server-side allowlisted fields and optimistic `staff_version`. A native accessible confirmation dialog additionally reviews the chosen identity/role/status before create/edit. Setup revocation has its own explicit review checkbox. New accounts receive an unknown random hashed password and `password_setup_required=true`; no password, token, hash or invitation is returned through the web UI. Name/email/role/status are editable; optional internal notes were unnecessary and omitted. Public registration/profile mass assignment cannot set any privilege/status field.

### Fixed permission matrix

All grants additionally require an active, password-ready staff account. Object-specific media/content constraints continue applying.

| Ability family | Super Admin | Admin | Editor |
| --- | --- | --- | --- |
| Dashboard, media, draft Portfolio/Stories/offerings/community/Journal/page content/email templates | Yes | Yes | Yes |
| Business enquiries/calendar/CSV; communications/history/notifications | Yes | Yes | No |
| CMS publication/approval/categories/add-ons; delete media; general website settings | Yes | Yes | No |
| Staff users and read-only matrix; annual capacity; communications routing; SEO/robots/tracking integrations | Yes | No | No |

No new grants expand Admin/Editor powers. Staff membership predicates are also used by assignment validation, notification recording and queued delivery context checks. Current unavailable enquiry assignments are retained and labelled; new assignments require an eligible business staff account.

## Private onboarding and recovery (no email)

1. Super Admin creates the verified person in Users with the minimum appropriate role. Keep inactive until identity review if necessary. Pending accounts cannot log in. Do not promote an unverified ordinary registrant; any deliberate existing-account promotion requires trusted-console review.
2. An authorised server operator chooses an owner-only directory **outside all web-served/backup-export paths**, mode `0700`, and a new filename. After confirming the person/address, run:

   ```sh
   php artisan staff:setup-link verified-person@example.com --output=/private/owner-only/new-setup.txt
   ```

   This writes a native broker URL to a new `0600` file, refuses overwrite and known public roots, and prints only generic status. Production requires HTTPS APP_URL. The example address/path must be replaced; no credentials are seeded. The command issues no email. A valid active staff identity is required; password-pending and ready accounts are supported for onboarding/recovery.
3. Read/transfer the file through an authenticated private channel after verifying the recipient. Do not put the URL into tickets, screenshots, CI output, command arguments, analytics, shared storage or Git. Delete the file after handoff/use/expiry. Operators must also exclude reset URLs/query strings from proxy/web access logs and external error capture, and prohibit third-party resources on sensitive reset pages; application no-store/noindex headers are already retained. Permission checks cannot discover every custom web alias or insecure parent directory: private-path selection is an operator responsibility.
4. Recipient opens the HTTPS link and chooses their own native hashed password. Staff/former staff require at least 12 characters with mixed case, a number and symbol. Tokens expire after **60 minutes**, are hashed in the native token table and consumed once; issuance of another invalidates the previous token. Reset consumption shares the staff security lock so concurrent requests cannot both succeed. Password setup does not verify legal identity or automatically mark email verified, and never reactivates an inactive account.
5. Confirm login, least-privilege menu and expected access with the person. No live reset/invitation provider test is part of this milestone.

Super Admin may select **Require new password setup** on another staff account after password confirmation/review. This blocks login, revokes sessions/remember credentials and invalidates earlier links even if setup was already pending. An operator must then issue the new private handoff. Public forgot-password requests for pending/inactive accounts return the same generic response without issuing tokens or sending mail, preserving the private handoff. Ready accounts keep the existing native public recovery route/transport; do not activate real mail without separate owner authorisation.

For the sole ready Super Admin's forgotten password, the trusted operator can issue `staff:setup-link` directly without first disabling that account. Completion rotates credentials/sessions. Maintain two separately controlled ready Super Admins as an operational recommendation, not seeded shared accounts. `staff:grant` remains trusted-console emergency provisioning/revocation with hidden password prompt for `--create`, and `--activate` only after identity review; it now shares the last-owner lock. Never use direct SQL as routine recovery.

## Security and operational boundaries

- `staff_security_locks` is a separate singleton transaction lock, acquired before fresh actor/target row locks. Permission is rechecked under lock; bounded transaction retries and optimistic versions prevent stale overwrites. A last-owner check counts only active **password-ready** Super Admins. Self email/role/status/setup changes require another ready Super Admin; own name/password may use the permitted workflows. Pending owners do not provide recovery access.
- Email/role/status/password/setup changes advance `auth_version`, rotate remember tokens, remove database sessions and invalidate old/new-address reset tokens. Every authenticated web request refreshes status and checks the session's user/version tuple; other session drivers also reject stale epochs. Password hash session validation is retained. Already-running requests/provider calls cannot be recalled; later requests and pending background contexts are revalidated. This is not MFA or central device/session inventory.
- Last-login updates come only from actual successful native Login events; rejected pending/inactive attempts never record success. Login/reset/signup throttles, CSRF, private response headers and generic reset/login feedback remain. Passwords are never auditable values.
- Staff/former-staff public profile deletion is prohibited to preserve identity/history. Their email must change through Users; an email change clears verification, requires new private password setup and is blocked while the old address is in protected communications routing. Remove that routing explicitly first. Role removal alone can leave an ordinary login if the account stays active; deactivate when all account access must stop.
- Future in-app alerts and queued staff deliveries skip known inactive/pending/non-business former recipients, including static routing entries. Existing delivery/notification history and content ownership are retained. Cancellation cannot recall previously accepted provider messages or copies already delivered. Environment fuse, approval requirements and queue claims are unchanged.
- Audit events record actor/subject IDs, changed field **names**, old/new role/status/setup state, version and token expiry only. No password/hash/token, handoff URL or names/email values are duplicated into new audit metadata. Authorised staff details/search naturally show the account's private name/email.

## Schema and rollout

Migration `2026_11_12_100000_add_staff_account_security` adds six user security/status/history columns and the independent lock row. Existing users stay active/password-ready, password hashes/roles stay unchanged, and `was_staff` is backfilled from roles and existing staff audit ownership. No business/media tables or snapshots change. New fields default safely for existing ordinary registrations; roles remain excluded from public mass assignment.

Deploy schema and matching code together only after separate authorisation, protected backup and production-major staging validation. Fresh/populated SQLite upgrade/rollback and independent-process races are automated. This milestone does **not** prove production MySQL locking or session-store behaviour. Recheck the five staff race scenarios on the documented production major/session/cache setup before rollout. Do not delete the lock row.

Although migration down preserves users/roles/history rows, it removes active/setup/epoch/last-login evidence. Old code can restore access to disabled staff. Prefer forward repair/maintenance mode; do not automatically roll back security schema/code on an active service. Preserve a pre-change encrypted backup and reconcile account states explicitly if an authorised downgrade is unavoidable. See [PRODUCTION_READINESS.md](PRODUCTION_READINESS.md), [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md), [ADMIN_NAVIGATION.md](ADMIN_NAVIGATION.md) and [VALIDATION.md](VALIDATION.md#crew-image-staff-management-and-navigation--12-november-2026).
