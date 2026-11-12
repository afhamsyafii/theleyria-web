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
