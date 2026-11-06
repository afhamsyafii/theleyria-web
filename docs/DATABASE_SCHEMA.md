# Database

Existing users/password reset/session, cache and jobs tables are retained.

The additive `enquiries` migration stores name, email, phone, optional partner, event date/type, venue, interested service, optional collection/budget/referral, message, consent timestamp, status and timestamps. Status defaults to `new` and is indexed. No public read endpoint exists. No user relationship is required for a guest enquiry. Rollback drops this new table and loses its enquiries; do not roll back production without a data preservation plan.

No collection, story, CMS or availability tables exist yet. Protect database backups and configure retention/access rules before accepting real customer data.
