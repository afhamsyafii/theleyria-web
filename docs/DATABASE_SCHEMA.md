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


## Phase 3C.2 testimonials and central FAQs

- `testimonials`: required private client name/title/review; optional partner/rating (integer 1–5)/event type/date/location; seven false-by-default public identity/detail/photo flags; optional client-photo/cover FKs restricted on media deletion; nullable real portfolio/story/service/package FKs (null on owner deletion); consent status default `not_recorded`, nullable consent date/reference and internal notes; featured/order/content approval/status/publish timestamp; creator/updater user FKs, optimistic version and timestamps. Staff deletion nulls attribution. Consent evidence/notes/staff IDs are hidden in serialization and are not used in public DTOs/views. No enquiry/booking FK or consent inference exists.
- `testimonial_media`: actual testimonial/media/slot attachments, cascading testimonial FK, restricted media FK and unique `(testimonial_id, slot)`. Both client and cover can reuse the same image without copying it. Hidden-slot references protect deletion but do not grant public delivery.
- `media_references.testimonial_id`: real nullable restricted testimonial FK supplementing internal `testimonial` owner type/id/slot. The manager locks involved media in ID order, uses MediaLibrary reference/unreference and atomically synchronizes attachments/registry/FK. PublicMediaAccess additionally requires an enabled matching photo flag, currently visible testimonial, actual attachment and correct owner ID/real FK. Other owner resolvers retain their existing rules.
- `faq_categories`: name, globally unique slug, description, active flag, display order, optimistic version and timestamps. Admin managed; in-use deletion is refused and deactivation retains/hides FAQs.
- `faqs`: immutable server-generated unique ULID `public_key` (stable `faq-{key}` anchor), question, controlled Markdown `answer`, derived normalized visible `answer_text`, integer `answer_version` (1), nullable restricted category FK, false-by-default active/content approval flags, featured/order/status/publication time, creator/updater nullable user FKs, version and timestamps. No separate FAQ detail routes/slugs or duplicate answer columns in offerings are needed.
- `faq_placements`: real cascading FAQ FK and nullable offering FK (null on offering deletion), unique FAQ/offering pair. A retained null row marks a deleted owner and keeps the FAQ hidden, rather than silently turning context-specific content into a general answer. Existing markers survive ordinary saves. Only an explicitly reviewed Admin action clears them. Service/package kinds and new visible associations are validated; no answer content is copied into this pivot or parent offerings.

Both modules support Draft, Pending Approval, Approved (private), Scheduled, Published and Archived. Only due Published/Scheduled records with current Admin approval are public. Testimonials also need granted, dated, referenced consent and approval/alt text on all selected images; photos additionally need their individual public flags to permit delivery. Withdrawing granted consent atomically resets publication to Draft and clears content approval, even when retained imagery has been revoked. Editors cannot alter consent evidence and reset content approval on draft saves.

FAQs additionally require active FAQ/category, supported answer format and every linked offering currently visible. A deleted/private parent suppresses the central FAQ and every other placement immediately at query time. A newly selected relation must be visible; retained private relations may be kept while withdrawing/repairing a draft. Unsupported answer versions are preserved/read-only and hidden publicly. Sources allow 12,000 characters, 3,000 parsed nodes and nesting depth 10; allowed AST nodes are paragraphs/lists/plain text/emphasis/strong text/newlines/approved index-page links. Raw HTML, headings, code, images, embeds and unrestricted URLs are rejected. The existing CommonMark dependency produces escaped safe HTML at rendering and derived search text at save time.

Saves, deletes and Admin batch ordering are transactional, compare versions and audit bounded metadata without review/answer bodies, private notes or consent references. SQLite takes a writer lock before reads; independent-process tests race both modules. MYT date inputs are converted once to UTC storage and raw MYT values survive validation recovery. Ordering locks IDs deterministically, updates at most 20 submitted records and rolls back the entire batch on a stale record.

Migration `2026_11_06_600000_create_testimonials_faqs_cms` is additive and seeds nothing. Its rollback removes only the new real testimonial references/FK and the five new tables, retaining original media/files, offerings, earlier CMS, enquiries/snapshots and booking data. This milestone's review/consent/FAQ history is lost on rollback: back up and restore the database and private volume together if it must be retained. Independent rollback checks verify preservation of prior records/capacity and media.

## Phase 3C.3 Journal

Additive migration `2026_11_07_700000_create_journal_cms` seeds nothing. See JOURNAL_ARCHITECTURE.md for the recorded design.

| Entity | Stored data and constraints |
| --- | --- |
| journal_categories | Name, unique slug, description, active/order/version/timestamps. Restricted article FK prevents in-use deletion. |
| journal_articles | Title/unique current slug/subtitle/excerpt; nullable restricted category/cover/social-image FKs; public author/bio with false-by-default author approval; content approval/review status; featured/order/status/UTC publication time; SEO title/description; derived search text/reading minutes; private target reader/editorial summary/suggested links; nullable staff creator/updater FKs/version/timestamps. Publication index on status/time. |
| journal_blocks | Cascading article FK, unique article/position, type/schema version and validated JSON data. |
| journal_media | Actual deduplicated article/media attachments, cascading article FK, restricted media FK, unique article/media. |
| journal_slugs | Unique current/former slug, nullable article FK on deletion: tombstones retain reservations. |
| journal_relations | Cascading source article FK, unique source/slot; typed kind/original target ID; real nullable offering/portfolio/story/article FKs with null-on-delete. Slots generated internally for related selections and inline link blocks. Original IDs allow harmless retained unavailable selections, not content snapshots. |
| media_references.journal_article_id | Real nullable restricted article FK; manager uses MediaLibrary and synchronizes owner type journal, owner ID, slot and actual attachments atomically. |

JournalManager checks versions inside a transaction, locks media IDs deterministically and atomically replaces blocks/attachments/relations, reserves slugs, calculates text/reading time and records audit events without body/private guidance. SQLite obtains a writer lock before reads; independent processes test competing edits. Admin input is MYT, storage UTC. Editors can edit drafts only and reset content/author approval and review status. Publication needs approved review/content, active category, cover, supported nonempty blocks and approval/alt text on every attached image. A future timestamp remains private at query time, with no scheduler job.

Nine original block kinds delegate to StoryBlockSchema. Version-1 additions: rich_text (heading, controlled Markdown, alignment), list (heading, bullet/numbered style, 1–40 items of up to 500 characters), link (label and typed target ID resolved through JournalRelation). Max 50 blocks, 200 photograph placements and 100,000 derived editorial characters; each text/Markdown block max 12,000 source characters. Markdown uses existing CommonMark with max 3,000 nodes/depth 10, safe paragraphs/lists/emphasis/internal index links; HTML/images/code/arbitrary URLs are rejected. Reading time is Unicode word count / 200, rounded up, minimum one minute.

Search uses bound database LIKE predicates over currently visible title/excerpt/derived body/category name, with category filter and nine-per-page pagination. Derived body omits contextual link labels, author fields and private editorial guidance. Related targets are eagerly resolved using their own visibility/kind; withdrawn/deleted targets omit links/cards/labels without hiding the source. Staff identity never supplies public attribution. Canonical URL derives from current slug.

Rollback removes only Journal references/FK and six new tables, preserving earlier media/files, CMS rows, enquiries/snapshots and business settings. It loses Journal editorial history: take paired database/private-media backups before migration or rollback. Roll later dependencies back first.

## Phase 3D.1 website settings and content

Migration `2026_11_07_800000_create_site_content_cms` is additive. It initializes only singleton settings with empty JSON and fourteen immutable page keys; no override revisions, terms, authors, business facts or photographs are seeded.

| Table / extension | Data and constraints |
| --- | --- |
| site_settings | Singleton id 1, typed allowlisted JSON, optimistic version, nullable private updater FK and timestamps. Groups: general/contact/branding/social/integrations. |
| content_pages | Unique immutable registered key, optimistic version, nullable restricted published revision FK and timestamps. Keys: home/about/experience/contact/portfolio/stories/services/packages/journal/faq/shared/privacy/terms/cookies. |
| content_revisions | Real cascading page FK, unique page/number, schema version 1, immutable structured JSON, optional legal effective date, private creator/reviewer FKs, approval timestamp and timestamps. Publication selects a revision; editing inserts a new one. Version numbers may have gaps because publication/reset also increments the page version. |
| site_assets | Actual settings/revision/media/slot attachments, restricted media/settings FKs, cascading revision FK, unique owner/slot. Managers generate ownership; clients cannot supply it. |
| media_references | Real nullable restricted site_setting_id/content_revision_id FKs supplement internal site_setting/page_revision owner type/ID/slot. Earlier resolvers/columns remain intact. |

WebsiteSettings rejects unknown group keys, validates platform HTTPS hosts/credential-free URLs/IDs/tokens/plain text, requires public approval and checks the singleton version under a transaction/writer lock. Admin/Super Admin manage non-sensitive public groups; integrations are Super Admin only. Audit data contains group/key names/version, never saved values. Cache keys include driver/host/port/database and a fresh database version, so updates select a new key and stale readers cannot repopulate the current version; old entries expire after one hour. SiteContent memoizes reads only for one request, with explicit middleware reset for persistent/test containers. Media visibility is checked freshly outside the text cache.

PagePublishing validates the immutable registry, approved route destinations, fixed canonical path, bounded plain text or safe legal sections. At most 30 legal sections, heading 255/text 12,000 characters; SafeEditorialText retains its CommonMark AST/node/depth restrictions and allowlisted internal paths. Save compares page version and creates a draft. Editor saves cannot approve/publish; Admin publication requires explicit approval and valid media. Legal publication also requires title/sections/effective date not later than today MYT. Unsupported schema revisions remain stored/read-only and cannot be published. Saved body/page/number/schema/date/author fields cannot be updated/deleted through Eloquent. Reversion selects an earlier reviewed body and records a new publication audit; core reset clears only the override. Published legal documents cannot be hidden through a normal toggle.

SiteAssets locks media deterministically and synchronizes attachment/registry/FK records in the owner's transaction. Client approval and alt text are required; settings saves also explicitly approve public brand use. Logo ratios must fit 1:3–2:1 without changing the fixed header; custom favicon is square. Public delivery requires current settings data or an actually published/approved/supported revision, actual attachment and matching real registry owner. Draft/history references prevent deletion but grant no independent delivery. Shared legitimate owners retain public derivatives after withdrawal; masters remain private.

Rollback drops only new references/FKs/tables, removing this phase's settings/revision/legal history while preserving all prior CMS/business/enquiry/snapshot/media rows and files. Back up database/private media together and restore paired backups if new history must survive. Roll later dependent migrations back before earlier ones.

## Phase 3D.2 communication schema

Additive migration `2026_11_07_900000_create_communications` preserves all existing business/CMS/media records, adding only the following tables and counters. It seeds a disabled routing singleton and seven disabled template identities; no approved copy, revisions, staff, recipients or customer records are seeded.

| Table / extension | Purpose and constraints |
| --- | --- |
| communication_settings | Singleton private allowlisted nonsecret routing/rules JSON, optimistic version and nullable staff updater FK. |
| email_templates | Unique fixed key, display name, enabled flag, optimistic version and restricted nullable published revision FK. |
| email_template_revisions | Actual template FK, unique template/number, supported schema version, immutable subject/body, private creator/reviewer FKs and approval time. Deactivation replaces deletion so history remains. |
| enquiries / calendar_entries | Add unsigned communication_version counters solely for reminder/booking event generations; existing fields/constraints/snapshots remain. |
| communication_events | Unique immutable logical key, kind, nullable real enquiry/calendar/actor FKs, generation, identifiers-only JSON and cancelled flag. No duplicated names/messages. |
| communication_deliveries | Real event/revision FKs, nullable business/user FKs, unique keyed event/template/recipient idempotency hash, masked recipient/keyed hash, encrypted immutable rendered payload, eligibility guard JSON, bounded lifecycle/version/attempt count, confirmation/attempt/acceptance/retry/expiry times, safe error category, claim UUID, transport and simulation flag. State/retry and enquiry/history indexes. |
| communication_attempts | Real delivery FK, unique delivery/attempt and unique claim UUID, state/category, optional provider message ID and start/end times. |
| notification_preferences | Unique real user FK, allowlisted per-event/channel JSON and optimistic version. |
| notifications | Laravel-native UUID/type/notifiable morph/data/read_at/timestamps. Data contains event/resource references only; deterministic UUIDv5 per event/user. |

Delivery snapshots are encrypted through Laravel's application-key cast and hidden from model serialization, alongside recipient hashes/claim tokens. Exact rendered body/address retention is justified by review-to-send integrity and bounded by the configured terminal retention policy (default 90 days), with explicit Super Admin early redaction. Snapshot redaction preserves attempts/audit/business state. See [operations](COMMUNICATION_OPERATIONS.md) for remaining metadata retention and key/backup duties.

Queue payloads contain a delivery ID only. Database claims serialize competing workers before any provider call; optimistic control versions prevent stale staff updates. Durable pending/retry/handoff recovery survives broker outages; ambiguous acceptance cannot safely auto-retry. Notification ownership and business gates are enforced on every route. The down migration drops these new tables/columns only, keeping earlier Website Settings/content revisions, CMS, private media, enquiries/snapshots and capacity data. Rollbacks require paired code/schema and an authorised maintenance procedure.


## Staff account security and optional crew asset — 12 November 2026

Additive migration: `2026_11_12_100000_add_staff_account_security`.

| Table/column | Definition / purpose |
| --- | --- |
| users.is_active | Boolean, indexed, default true; native login/request/background eligibility |
| users.password_setup_required | Boolean, default false; block login until native password setup |
| users.was_staff | Boolean, indexed, default false; retain staff identity/deletion protection after role removal |
| users.staff_version | Unsigned integer, default 1; optimistic account edits |
| users.auth_version | Unsigned integer, default 1; session security epoch, hidden from model serialisation |
| users.last_login_at | Nullable timestamp; successful native logins since rollout, stored UTC/display MYT |
| staff_security_locks.id | Unsigned integer primary key; preinserted singleton 1; serialises account lifecycle/native reset claims independently of booking locks |

Backfill marks existing non-null-role users and historical staff audit actors/User subjects as `was_staff`; existing passwords, roles, email verification, content/customer ownership and snapshots remain unchanged. Existing users remain active/password-ready. Ordinary registration remains nonprivileged. All role/status/setup changes use explicit assignment; public fillable fields are still only name/email/password.

Transactions acquire the singleton before actor/target user rows, freshly recheck permission/current password/version and count only ready active Super Admins for recovery. Reset issuance/consumption share that lock. Model security changes rotate auth/remember versions and remove database sessions and old/new-address reset tokens. No separate user/role database, invitation table, internal notes or staff-delete endpoint exists.

About's `crew_image_id` is a registered asset in immutable `content_revisions.data`. Existing `site_assets.content_revision_id`, slot and `media_asset_id`, plus `media_references` real revision foreign keys, protect current and historical attachments. Current approved published owner resolves public access; historical references protect deletion only. No media table/schema change is necessary.

Fresh/populated SQLite migrations and non-destructive user/history rollback are tested in `StaffMigrationTest`; communications rollback tests now include later dependent migrations while retaining earlier content/business assertions. Down removes indexes before SQLite columns and preserves user/history rows, but **loses status/security/last-login evidence**. Old code could admit disabled staff: forward repair is preferred; a downgrade requires explicit state reconciliation and backup, never an automatic production rollback. Production-major locking/migration/session verification remains outstanding; see USER_MANAGEMENT.md.
