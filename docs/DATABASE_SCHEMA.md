# Database

Existing users/password reset/session, cache and jobs tables are retained.

The additive `enquiries` migration stores name, email, phone, optional partner, event date/type, venue, interested service, optional collection/budget/referral, message, consent timestamp, status and timestamps. Status defaults to `new` and is indexed. No public read endpoint exists. No user relationship is required for a guest enquiry. Rollback drops this new table and loses its enquiries; do not roll back production without a data preservation plan.

No collection, story, CMS or availability tables exist yet. Protect database backups and configure retention/access rules before accepting real customer data.

## Phase 3A additions

- `users.admin_role`: nullable indexed string. Existing users remain non-staff. Only the trusted console provisions roles; this field is excluded from registration/profile mass assignment.
- `enquiries.assigned_to`: nullable user foreign key (null on user deletion); `follow_up_date`: indexed nullable date. Original customer fields are retained.
- `enquiry_notes`: enquiry and author references, escaped text body, timestamps. Notes cascade only if the parent is deleted by privileged database operations; no enquiry delete endpoint exists.
- `calendar_entries`: unique date, status, optional unique enquiry foreign key, private notes, timestamps. Enquiry deletion is restricted while linked.
- `booking_settings`: singleton row id 1, annual_capacity initially 24. Lock target for mutations and capacity checks.
- `audit_events`: nullable actor, action, subject type/id, bounded change metadata, created_at. User deletion nulls actor links; no secrets or message bodies are copied into change metadata.

Migration `2026_11_06_100000_add_admin_business_management` is additive. Rolling it back removes administration history/calendar data; preserve data before any production rollback. Tests and browser QA use separate databases and synthetic fixtures.
