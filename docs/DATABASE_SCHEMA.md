# Database

Existing users/password reset/session, cache and jobs tables are retained.

The additive `enquiries` migration stores name, email, phone, optional partner, event date/type, venue, interested service, optional collection/budget/referral, message, consent timestamp, status and timestamps. Status defaults to `new` and is indexed. No public read endpoint exists. No user relationship is required for a guest enquiry. Rollback drops this new table and loses its enquiries; do not roll back production without a data preservation plan.

Later increments below add availability, media, portfolio and story tables. Protect database backups and configure retention/access rules before accepting real customer data.

## Phase 3A additions

- `users.admin_role`: nullable indexed string. Existing users remain non-staff. Only the trusted console provisions roles; this field is excluded from registration/profile mass assignment.
- `enquiries.assigned_to`: nullable user foreign key (null on user deletion); `follow_up_date`: indexed nullable date. Original customer fields are retained.
- `enquiry_notes`: enquiry and author references, escaped text body, timestamps. Notes cascade only if the parent is deleted by privileged database operations; no enquiry delete endpoint exists.
- `calendar_entries`: unique date, status, optional unique enquiry foreign key, private notes, timestamps. Enquiry deletion is restricted while linked.
- `booking_settings`: singleton row id 1, annual_capacity initially 24. Lock target for mutations and capacity checks.
- `audit_events`: nullable actor, action, subject type/id, bounded change metadata, created_at. User deletion nulls actor links; no secrets or message bodies are copied into change metadata.

Migration `2026_11_06_100000_add_admin_business_management` is additive. Rolling it back removes administration history/calendar data; preserve data before any production rollback. Tests and browser QA use separate databases and synthetic fixtures.

## Phase 3B.1 additions

- `media_assets`: generated unique UUID storage key (not exposed through JSON), original filename, editable title/alt/caption, source MIME, source byte size, orientation-corrected dimensions, SHA-256 master checksum, JSON derivative manifest, client-approval flag (false by default), nullable uploader foreign key, timestamps and soft-delete tombstone. Master/manifest paths and checksum are hidden from model serialization. No original image bytes are stored in the database.
- `media_references`: media foreign key with restricted deletion, owner type/id, slot and timestamps; unique media/type/owner/slot tuple and indexed owner lookup. Types are restricted by the internal service to portfolio/story/page. This is a reference registry for the upcoming modules, not a duplicate portfolio/story table. Owner tables do not exist yet: future modules must validate real owners and register/unregister references in their content transactions. There is no public or client-supplied reference-creation endpoint.

`MediaLibrary::reference()` / `unreference()` acquire the same media-row lock used for deletion; SQLite acquires a writer lock first. These methods must be used by later CMS modules rather than writing reference rows directly. A live or draft reference prevents deletion. Soft-deleted assets cannot be selected, previewed, or newly referenced through the service. Tombstones remain for audit/retry and retain limited metadata; apply a documented metadata-retention policy before production.

Migration `2026_11_06_200000_create_media_library` adds only these tables, leaving all prior records/tables intact. Rolling it back removes media metadata/reference history but does not erase files. Back up database and media storage together before rollback or release.

## Phase 3B.2 portfolio schema

- `portfolio_categories`: name, unique slug, description, display order, active flag, optimistic version and timestamps. No business categories are seeded.
- `portfolio_collections`: title/unique current slug, nullable category/cover/social-media foreign keys, description/introduction, private location/venue/date and explicit privacy flags (default false), feature/order/status/publish timestamp, SEO fields, creator/updater foreign keys, optimistic version and timestamps. Category/media deletion is restricted; removing a user nulls attribution.
- `portfolio_images`: collection (cascade on collection deletion), media (restricted deletion), unique media and position per collection, caption and emphasis. Entire sequences are replaced inside the collection transaction so order and references cannot partially update.
- `portfolio_slugs`: globally unique current/former slug registry, nullable collection FK (null on collection deletion). Deleted slugs remain reserved. Active former slugs resolve directly to the current visible collection; no redirect chains are created.
- `media_references.portfolio_collection_id`: nullable real collection FK (restricted deletion) in addition to the reusable type/id/slot registry. PortfolioManager uses MediaLibrary reference/unreference, fills the owner FK, and clears references before deleting a collection. Draft and archived references also protect media from deletion.

Collection mutations lock the collection and involved old/new media in deterministic order and compare the submitted version before writing. SQLite takes a writer lock first. New slug uniqueness is backed by database constraints and reservation checks. Category mutations use their own version check/row lock. Existing enquiry/booking/media records are not rewritten.

Migration 2026_11_06_300000_create_portfolio_cms is additive. Its rollback clears only portfolio references carrying the new real owner FK, drops the new FK and new portfolio tables, and preserves media assets/files and all prior business tables. Back up first: rollback removes portfolio content/redirect metadata. An isolated test validates preserved media and removed portfolio references after rollback.


## Phase 3B.3 wedding story schema

- `wedding_story_categories`: name, globally unique slug, description, display order, active status, optimistic version and timestamps. Only Admin/Super Admin manage them; deactivation preserves stories but withdraws them publicly.
- `wedding_stories`: title/unique current slug, subtitle/excerpt/introduction, optional couple names/venue/location/date with four false-by-default public flags, explicit false-by-default Admin content approval, category/cover/social-image foreign keys (restricted deletion), optional portfolio foreign key (null on portfolio deletion), optional validated film URL, featured/order/status/publish timestamp, SEO fields, optional separate public author name, private creator/updater user FKs (null on user deletion), optimistic version and timestamps. Author and public author are deliberately separate; no business-record FK or import exists.
- `wedding_story_blocks`: cascading story FK, unique position per story, type, integer `schema_version`, structured JSON data. Version 1 allows nine types and at most 50 blocks / 200 editorial image placements; each gallery permits 50 images. Data keys, field lengths, image counts, safe internal CTA paths and provider video identifiers are server-validated. Plain text is escaped on rendering. Unknown types/versions remain stored and cannot be rewritten by this editor; those stories are hidden publicly until the application supports them.
- `wedding_story_media`: unique story/media pair, cascading story FK and restricted media FK. It contains the deduplicated cover/social/editorial/film-poster attachment set; images are not copied or moved between stories/collections.
- `wedding_story_slugs`: unique current/former slug and nullable story FK (null on story deletion), preserving former/deleted reservations. Old slugs redirect directly to the current visible story, without redirect chains; hidden/deleted stories return 404.
- `media_references.wedding_story_id`: real nullable story FK with restricted deletion, supplementing the existing owner/type/slot registry. StoryManager calls MediaLibrary to lock/reference/unreference assets and fills this FK inside the same transaction as the actual attachments/blocks/story. Both attachment and matching real owner reference are required for public derivative access. Drafts and archives continue protecting media from deletion.

Story save/delete locks the story and old/new assets in deterministic order, compares the submitted version and atomically synchronizes blocks/attachments/references/slugs/audits. SQLite takes a writer lock before reads; independent-process tests verify competing edits. Story/category state, active category, content approval, timestamp, supported schema and current image approvals are checked at query time. Scheduling does not require a job.

Migration `2026_11_06_400000_create_wedding_stories` is additive and does not rewrite earlier records. Its rollback removes only references with the new real story FK, that FK and the new story tables; media assets/files, portfolio and business tables remain. Story content and historical slugs are lost on rollback: back up the database and private volume together first. A dedicated isolated rollback test verifies media preservation and reference cleanup. Older migration rollbacks must run dependent later migrations first.


## Phase 3C.1 services, packages and enquiry selections

Services and packages share `Offering` because their editorial/publication/media fields and transaction rules are the same. `kind` separates their data, categories, permissions checks, URL namespaces and applicable fields; packages additionally carry pricing/coverage and service/add-on associations. Separate duplicate Service/Package tables and copied media files are unnecessary.

- `offering_categories`: service/package kind, name, slug, description, order, active flag, optimistic version, timestamps; unique `(kind, slug)`. Admin managed. Deactivation preserves content and removes public visibility.
- `offerings`: kind, name, type-scoped unique current slug, nullable restricted category/cover FKs, excerpt/description/public notes, featured/most-popular flags, false-by-default content approval, status/publish timestamp/order, SEO, creator/updater user FKs (null on deletion), optimistic version and timestamps. Package fields include optional coverage wording, crew counts, nullable `base_price DECIMAL(10,2)`, explicit MYR/SGD currency and exact/starting/quotation/hidden mode. Same-kind categories and package-only fields are validated server-side. Publication requires Admin approval, active category and approved cover; all selected photography needs approval/alt text.
- `offering_images`: offering FK (cascade), actual media FK (restricted deletion), position and caption; unique offering/media and offering/position. Supporting gallery is optional and bounded to 100 photographs. The cover has its own real FK. No master paths are stored in editorial data.
- `offering_features`: offering FK (cascade), group (`features`, `inclusions`, `deliverables`, `exclusions`), label up to 500 characters and unique position within group. At most 40 ordered items per group. Plain text only; all public copy is escaped.
- `offering_slugs`: unique `(kind, slug)` and nullable offering FK (null on deletion). Former/deleted slugs remain reserved in their route namespace and redirect temporarily only when the current owner is visible.
- `package_addons`: name, description, optional `price DECIMAL(10,2)`, explicit currency, price visibility, false-by-default active flag, display order, optimistic version and timestamps. Admin-only authoring. Activation approves public display on applicable packages; deactivation hides without removing assignments.
- `offering_addons`: unique offering/add-on FK pair. Offering deletion cascades; assigned add-on deletion is restricted. Only packages can acquire these relations through the application.
- `offering_services`: unique package/service pair, both real offering FKs with cascade on deletion. Server validation checks the kind on both sides and allows only currently visible new associations; existing withdrawn associations may remain but are omitted publicly. This prevents self/circular package associations through the CMS.
- `offering_portfolios` / `offering_stories`: unique offering/real collection-or-story FK pairs (cascade if either owner is deleted). New selections require visible content. Publication of each module remains independent.
- `media_references.offering_id`: nullable real restricted offering FK alongside the internal service/package owner type/id/slot registry. OfferingManager locks old/new media deterministically, calls MediaLibrary reference/unreference and atomically synchronizes actual attachments and this FK. PublicMediaAccess requires a visible offering, actual attachment, correct kind/owner ID and matching real FK. Draft/archived references still prevent media deletion.
- `enquiries.service_id` / `package_id`: new nullable offering FKs (null on offering deletion); `offering_snapshot`: nullable JSON. Legacy fields/rows are retained and no backfill is performed. The snapshot schema is version 1 with capture time and selected type/id/name/slug; package pricing includes its mode and displayed label, plus canonical decimal amount/currency only for exact/starting modes. Quotation/hidden stored amounts never enter the snapshot. A transaction locks selections in ID order and rechecks type/current visibility and package/service membership before recording server-built data. Existing enquiry status/consent and booking invariants are unchanged.

Decimal values remain strings in PHP/public formatting; no float calculations or currency conversions are performed. SQLite's decimal affinity differs from production fixed-precision engines; validate the chosen production engine before release. Scheduled visibility is evaluated at query time, with MYT form input and UTC storage. Content, media, slugs, relationships and audits update transactionally with version checks; independent-process SQLite tests cover both offering kinds.

Migration `2026_11_06_500000_create_services_packages_cms` is additive and seeds nothing. Back up database/private media together. Its rollback removes the new enquiry relationships/snapshots, new real references/FK and offering tables, preserving existing enquiries, media/files, portfolio, stories and business data. Rollback loses this milestone's content and selection history; restore paired backups if that history must be retained. Later dependencies must be rolled back before earlier CMS migrations.
