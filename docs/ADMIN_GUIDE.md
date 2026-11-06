# Studio administration — Phase 3A

## Access and provisioning

Sign in through the existing `/login`. Staff are directed to `/admin`; `/dashboard` also redirects staff there. Sign out and profile/password editing use the existing Breeze workflows. Password reset uses the configured mail transport; live delivery has not been verified. No public form can create or grant a staff role. Ordinary public registration, if retained for client accounts, grants no administrative access.

From a trusted application server console:

```sh
php artisan staff:grant owner@example.com --role=super-admin --create
```

This prompts for a display name and a hidden, strong password when creating an account. Use a real owner-controlled email in practice; no default admin or shared password is seeded. Omit `--create` to grant access to an existing account. `--role=none` revokes access. Roles are deliberately excluded from public mass assignment. This server command is privileged; restrict server access and verify the account before granting a role. No password is accepted as a command argument or sent by email.

| Capability | Super Admin | Admin | Editor | Ordinary account |
| --- | --- | --- | --- | --- |
| Overview counts | Yes | Yes | Yes | No |
| Private enquiries, notes, CSV | Yes | Yes | No | No |
| Calendar / manual confirmation | Yes | Yes | No | No |
| Annual capacity | Yes | No | No | No |
| Content tools | Phase 3B–D | Phase 3B–D | Phase 3B–D | No |

Editors see only aggregate overview metrics and an explicit content-tools pending state. Upcoming couple details and administrative activity are not rendered to them. Every business route enforces permissions independently of hidden navigation.

## Enquiries

Search name/email/venue, filter status, and open the reference. Assign an Admin or Super Admin, set a follow-up date, update status, and append internal notes. The original customer message and consent timestamp are retained. Notes and audit history are private; no customer message or notification is sent by these actions. Displayed activity times use Malaysia time (MYT).

Statuses: New, Contacted, In Discussion, Quotation Sent, Confirmed, Declined and Closed. Confirmed can only be entered through a confirmed calendar booking. Release a booking in the calendar before moving its enquiry to Declined or Closed. Exports follow current filters, escape spreadsheet formula prefixes and are audited. Exports still contain personal data: restrict storage, sharing and retention.

## Availability and manual confirmation

Select a month or manage a date. Unmarked dates are **not reviewed**, rather than a promise of availability. Explicit states: Available, Tentative, Confirmed, Blocked. Link an enquiry using its reference; the date must match the enquiry's event date. One entry is allowed per date and per linked enquiry. Reopen an existing entry rather than adding another entry for the same date.

To approve a booking, link the enquiry and save Confirmed. The annual confirmed count must remain within capacity (initially 24). Each wedding counts in the calendar year of its date. Unchanged confirmations remain editable when at capacity. Releasing a confirmed entry changes the former enquiry to Contacted. Changing or clearing the linked enquiry is handled within the same transaction.

Super Admin may change annual capacity, but cannot set it below the confirmed count of any existing year. SQLite acquires a write lock before checking counts; databases supporting row locks use the singleton capacity row. Unique constraints guard dates and linked enquiries. Two-process SQLite tests cover a shared date and two dates competing for the final annual slot. This version permits one wedding per date; multiple teams/events on one date require a separate design change.

## Auditing and limitations

Audit events record staff login/logout, profile/password field changes (never values/hashes), console role changes, enquiry updates/notes added, CSV exports, calendar changes and capacity changes. Events have no edit/delete routes. Notes and personal messages are not duplicated into audit metadata. Direct privileged database edits remain outside application-level auditing.

CMS, media, portfolio/story publishing, services/packages, FAQ/blog editing, general settings, legal content and notifications are deferred to Phases 3B–D. There is no automatic booking, payment or customer email in Phase 3A. A web-based role management screen, MFA and detailed audit browsing are not implemented. Enquiry/calendar deletion is intentionally absent; change state to retain history.

# Phase 3B.1 — private media foundation

Open **Media library** from the administration menu. Super Admin, Admin and Editor can browse, upload, describe and select images. Only Super Admin/Admin can delete. Editors still cannot access enquiries, calendar or capacity settings.

Upload one or up to eight JPEG, PNG or WebP photographs through the file chooser or drop zone. Each must be at most 20 MB, 24 megapixels, and 12,000px on either side; damaged/animated images, GIF, SVG, RAW and other file types are rejected. The server may reject images that exceed its available processing memory. Progress describes network upload; at 100% the button changes to processing until derivatives are complete. Batch registration is atomic: a failed batch does not partially appear in the library.

Masters are preserved byte-for-byte in private storage. WebP derivatives are orientation-corrected and re-encoded at quality 88, with long-edge bounds of 320, 960, 1920 and 2560px; images are never upscaled. Transparency is retained. Re-encoding removes source EXIF/GPS from derivatives. All derivatives are also private in this milestone, served only through authorised, no-store admin routes. There is no master download or public media endpoint.

Use grid/list view, title/filename/alt search, file-type and metadata/usage filters. Edit a photograph's title, descriptive alt text and optional caption. Client approval defaults to not recorded: only change it after verifying permission. The flag does not publish anything. Original filenames are informational and never control storage paths. Leaving an edited metadata form triggers the browser's unsaved-change warning.

**Choose reusable images** opens an accessible native dialog with search, pagination and multiselect. Selection returns stable image IDs and safe preview metadata, without copying files or creating a content reference. Actual portfolio/story attachments arrive in the next milestones. Reusable component: `<x-admin.media-picker id="cover-picker" />`; open that dialog from a button. It emits a `media-selected` event with `{ picker: 'cover-picker', items: [...] }`. A consuming form must validate IDs and register references on save; selecting an ID is not sufficient to mark an image as in use.

Deletion asks for confirmation and checks the entire selected batch. If any selected image is referenced by content, no image in the batch is deleted. All references, including future draft content references, block deletion. After metadata is soft-deleted, the master and derivatives are erased. If erasure fails, the image remains hidden/unavailable and the operator can retry `php artisan media:purge`. Audit tombstones remain; this is not a recycle bin or an undelete feature.

This milestone does not publish photographs, change the homepage, replace sample public galleries, or add portfolio/story administration. Those are Phases 3B.2 and 3B.3.

# Phase 3B.2 — portfolio collections

Use **Portfolio** → Add collection to prepare a draft. Editors, Admins and Super Admins can create and edit drafts and preview them privately. Only Admin/Super Admin may publish, unpublish, archive, delete collections, or manage categories. Editors cannot edit an already published/scheduled/archived collection; ask an Admin to return it to Draft. Media attached to published/scheduled collections also requires Admin permission for metadata changes, so live captions/alt/approval cannot bypass review through the shared library. Draft and unreferenced media remain editable under the prior media permissions.

Create owner-approved categories from Manage categories. Names, slugs, descriptions, display order and active state are editable. Only active, nonempty categories appear in public filters. Deactivating a category withdraws all its collections and public photographs on the next request. A category in use cannot be deleted; reassign its collections first. No initial categories or client collections are seeded.

A collection supports title, generated/custom unique slug, category, description, plain-text editorial introduction, private location/venue/date, explicit public privacy toggles, cover/gallery/social images, featured flag, display order and SEO fields. Location, venue and event date are hidden by default. Names in a collection title/description are public when published: use only client-approved display wording. Editorial text and per-image captions are escaped; arbitrary HTML is not an editing format.

Upload/describe/approve photographs in the existing Media library. The portfolio picker filters to approved media; all attached photographs additionally require alternative text. New selections require approval even in drafts. Previously attached images whose approval has since been revoked can be retained privately while unpublishing/archiving or repairing a draft; publishing remains blocked until every attached image is eligible. Choose a cover, optional social image, and gallery photographs. Cover/social uses the first selected image. Gallery selections are deduplicated; captions and standard/full-width/pair emphasis are collection-specific. Drag images or use the accessible Up/Down buttons. Saving persists the complete sequence and updates media references atomically. Photographs preserve their aspect ratio; below-fold images are lazy-loaded and public previews use responsive derivatives.

Draft preview requires staff authentication and sends noindex/no-store headers. It uses authorised admin derivative URLs, not public master URLs. Saving changes before previewing is required; the preview represents the saved version. The form warns before leaving with unsaved changes. A version conflict requires reloading before reapplying changes, protecting another staff member's reorder or publication decision.

To publish, an Admin selects Published and saves. An active category, approved cover and at least one approved gallery photograph are required; social media, when selected, must also be approved. Publish-at input/display uses Malaysia time (MYT), stored in UTC. Blank means publish now; a future date keeps pages and photographs private until the timestamp. No background scheduler is required for this query-based visibility. Featured collections appear first, then display order and ID. Dashboard counts use real portfolio records/visible collections.

Choose Draft to unpublish; Archived also removes public visibility while retaining content and media references. Deleting removes collection/gallery metadata and its references, while leaving photographs in the Media library. Previous slugs remain reserved as tombstones: old URLs redirect temporarily to the current slug only while the collection is visible. Deleted, draft, archived, future or otherwise ineligible slugs return 404. Slug reuse is deliberately blocked to avoid old client links pointing to unrelated collections.

Public access requires current publication, active category and approval/alt text on all attached images. Revoking any attached image's approval withdraws the whole collection. Unpublishing one collection does not withdraw a photograph still approved and referenced by another visible collection; revoke that image's approval to withdraw it globally. See DEPLOYMENT.md for no-store/edge-cache requirements and the limits of revoking already downloaded copies. Masters remain private without a download endpoint.
