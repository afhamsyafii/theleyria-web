# Studio administration — Phase 3A

Current staff and navigation additions are documented in [USER_MANAGEMENT.md](USER_MANAGEMENT.md), [ADMIN_NAVIGATION.md](ADMIN_NAVIGATION.md) and the crew workflow at the end of this guide. Earlier phase sections are historical.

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
| Implemented content tools | Author / approve / publish | Author / approve / publish | Draft authoring | No |

Editors see aggregate overview metrics and their authorised content tools. Upcoming couple details and administrative activity are not rendered to them. Every business route enforces permissions independently of hidden navigation.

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


## Phase 3B.3 Wedding Stories

Open **Wedding Stories** in the existing admin navigation. Editors and Admins can search/filter stories, add a draft and open a saved private preview. Admin/Super Admin additionally manage categories, approve, schedule, publish, archive and delete. Editors cannot edit a story that is not Draft; any Editor draft save clears its content approval. Their access to enquiries/bookings remains restricted.

Create an active story category first (no pretend client content/categories are seeded). Add title/slug, subtitle, excerpt, introduction and optional SEO copy. Choose the approved cover, optional social image, and photographs from the existing Media picker. New selections require client approval and alt text. The related portfolio selector offers currently visible collections; a retained association to a withdrawn collection is allowed but its public link is hidden. A public author name is optional and defaults to TheLeyria; the internal creator is recorded privately and is never automatically published.

Couple names, venue, location and wedding date are private by default. Enable each structured detail only with permission. The switches control those fields; they cannot detect names embedded in titles, paragraphs, captions, alt text, video titles, photographs or the slug. Review every public surface before checking the explicit client-permission/content/privacy approval. SEO/JSON-LD additionally redact literal hidden structured values, but this is no substitute for reviewing free copy and URL choices. Never copy internal enquiry or booking information into stories without approval.

### Editorial blocks

| Block | Editable content |
| --- | --- |
| Editorial text | Heading, subheading, paragraphs, optional quote, left/centre alignment |
| Full-width photograph | One approved image and caption |
| Two-image composition | Two images, captions, balanced/asymmetric arrangement and order |
| Three-image composition | Three images, captions and order; mobile stacking |
| Image + text | One image, text fields, left/right position and optional approved internal CTA |
| Cinematic film | HTTPS YouTube/Vimeo URL, optional approved poster and caption |
| Story highlight | Serif quote and optional attribution |
| Image gallery | Up to 50 images, captions, order and fullscreen lightbox |
| Section divider | Compact, normal or generous spacing from existing design tokens |

Use **Add block**, **Duplicate block**, **Remove block**, the explicit drag handles or Up/Down buttons. Photograph ordering also has drag handles and Image up/down buttons. The server accepts at most 50 blocks and 200 editorial image placements. Repeated use across blocks is allowed; a single block cannot repeat an image. No HTML authoring, arbitrary embed code or unrestricted CTA URL is accepted. Future unsupported block types/versions remain preserved read-only, are explained in private preview and withdraw the story from public visibility until the application can support them.

Save before previewing: **Preview story privately** renders the saved version, requires staff login and sends noindex/no-store. Public derivative URLs are not used for draft previews. The unsaved warning protects navigation away from edits. A version conflict requires reload and reapplication; it never silently overwrites another staff member's changes.

### Approval and publication

Only an Admin can check content/privacy approval and publish. Publication requires an active category, valid cover, valid nonempty blocks and approval/alt text for every cover, social, editorial and poster image. Choose **Published** for now (blank Publish at), or **Scheduled** with a timestamp. Input/display are MYT; storage is UTC. Due Scheduled stories become visible on the next request without a scheduler. A future Published timestamp also stays private until due.

Choose Draft to withdraw or Archived to retain privately. Existing revoked images may remain while withdrawing/repairing a private draft, but cannot be newly selected or republished without approval. Deletion removes story content/references, keeps photographs and reserves old slugs. Deactivating the category or revoking any attached photograph's approval withdraws the entire story. Featured stories appear first, then display order/ID; public lists paginate by nine and show only active nonempty category filters.

Stories and portfolios publish independently. Withdrawing a story leaves its associated portfolio intact; a shared image remains public if any other legitimate visible owner still uses it. Revoke media approval to withdraw an image globally. Shared published/scheduled media metadata changes require Admin permission. Public details include related and previous/next stories, related portfolio, SEO/social metadata and sitemap entries only while visible. Former slugs redirect temporarily only while their current owner is visible.

Films load only after the visitor chooses **Load film**. URLs must use the allowlisted HTTPS YouTube/youtu.be/youtube-nocookie or Vimeo/player hosts and valid identifiers; arbitrary HTML is rejected. This consent prevents initial player contact, but loading the film contacts that provider. See DEPLOYMENT.md for cache/revocation, external-provider and production verification limits.


## Phase 3C.1 services, packages and add-ons

Use **Services**, **Packages** and **Add-ons** in the Studio navigation. Editors can prepare service/package drafts and saved private previews; Admin/Super Admin approve, publish, schedule, archive, delete and manage categories/add-ons. Editors cannot change published/scheduled content or private enquiries/bookings. Their draft saves reset content approval. Shared imagery attached to any published/scheduled offering also requires Admin permission for metadata changes.

### Create and publish

1. An Admin creates an active service or package category. Categories are separate for each kind; no sample offerings or prices are seeded.
2. Add a draft with name/slug, short/full description, optional public notes and SEO. Select an approved cover and optional supporting photographs with the existing picker. Drag gallery handles or use Image up/down; captions and original proportions are retained. Features, inclusions, deliverables and exclusions have Add/Up/Down/Remove controls; only approved business wording belongs here.
3. For a package, enter optional duration and team counts, choose its pricing mode/currency, select related published services and active add-ons, and optionally link approved portfolio/story examples. Multi-select controls support Ctrl/Command or Shift/arrow keys. Existing withdrawn associations can be retained; their public links stay hidden.
4. Save, then use **Preview privately** to inspect the saved version. Staff login is required; previews are noindex/no-store and cannot publish or enquire about the draft. The editor warns before leaving unsaved changes. Version conflicts require reload/reapplication instead of silently overwriting another editor.
5. An Admin reviews the business offering, all copy/prices/inclusions and client imagery permissions, checks approval and chooses Published or Scheduled with a timestamp. Publish-at input/display uses MYT, stored UTC. Blank Published means now; due Scheduled (and future-dated Published) content becomes visible at query time without a queue/cron.

Draft/Archived withdraw on the next request. An inactive category, revoked/missing alt text on any attached image, missing cover or content approval also hides the offering. Existing revoked imagery can remain during private withdrawal/repair but cannot be newly selected or republished. Deletion retains photographs and historical enquiry snapshots while reserving slugs. Former URLs redirect directly and temporarily only while the current offering is visible.

The editor supports 100 supporting photographs and 40 items in each of four content groups. Public lists paginate by nine, prioritize Featured then display order/ID, and offer active nonempty category filters. Service details link up to six related published packages; selected portfolio/story recommendations are capped at three each. Photographs use private-storage WebP derivatives and the established lightbox. Scheduling/publication of portfolio, story, service and package owners is independent; shared photographs stay public through any legitimate visible owner. Revoke image approval for global withdrawal.

### Prices and add-ons

| Pricing mode | Public presentation | Configured amount / currency in snapshot |
| --- | --- | --- |
| Exact | Explicit MYR or SGD amount | Captured as decimal text with displayed label |
| Starting | “Starting from” and explicit currency/amount | Captured as decimal text with displayed label |
| Request quotation | Quotation wording only | Hidden stored amount/currency omitted |
| Hide price | No price line | Hidden stored amount/currency omitted |

Exact/starting modes require an amount. Prices allow up to eight whole digits and two decimal places; signs, exponent notation, extra precision and floating-point API values are rejected. Decimal storage and string formatting avoid arithmetic rounding. Currency selection does not convert the number: enter a separately approved MYR or SGD amount. Public schema includes an Offer only for an exact configured package price, with no invented availability/reviews; starting prices are not represented as fixed offers.

Admins create reusable add-ons, optional prices/currency, display order and active status under Add-ons. Active approval is off initially. Select applicable add-ons in each package editor; an assigned add-on cannot be deleted until detached. Deactivate to hide it without losing assignments. Add-on prices retain their own currency, even when different from the package, and are quoted separately. No package total, exchange calculation or final quote is generated.

Visitors can compare two or three published packages selected on the current listing page; the result stacks comfortably on mobile and shows only configured public details. They can request a quotation from listing/detail cards. No prices or package promises are invented when the CMS is empty.

### Enquiry selection and history

Service/package CTAs open Contact with the selected published offering identified. The existing Interested service, preferred collection free text, customer details, consent, honeypot, validation and throttling remain. New **Selected service** / **Selected package** fields are optional and show only currently visible offerings. If both are chosen, the service must belong to that package. A withdrawn/invalid direct link is unavailable; if an offering is withdrawn while the visitor completes the form, validation preserves their other details and asks them to change the selection.

The server rechecks visibility/approval and creates the snapshot at submission; posted price/snapshot fields cannot override it. Admin enquiry details show the name and displayed price at submission. Later renaming, price changes, withdrawal or deletion never rewrite this history; deletion only nulls the optional FK. Legacy records remain unchanged without invented snapshots. Use the established assignment/follow-up/note workflow. Submission still creates a New enquiry only: no booking/date reservation, quote, payment or customer email is created.


## Phase 3C.2 testimonials and central FAQs

Open **Testimonials** or **FAQs** in the Studio navigation. Staff can search, filter status, sort, paginate, create drafts and inspect saved private previews. Admin/Super Admin manage publication/deletion/consent, FAQ categories and list ordering. Editors edit drafts only, cannot override consent, and reset content approval when saving. Private enquiry/booking permissions are unchanged.

### Testimonial creation, permission and withdrawal

Enter the authentic client words, title and a private client display name; partner, event details, rating and photographs are optional. Rating starts blank and must be a genuine client rating from 1–5. No review invitation, client import, consent inference or external message is generated. Nothing is seeded into the application. The optional relation selectors reuse visible portfolios/stories/services/packages; a retained withdrawn relation is allowed but its public link is omitted.

Every name/detail/photo display switch starts off. Select approved images through the existing picker, then explicitly choose whether each client/cover image may appear. A selected but hidden photo remains deletion-protected and private unless another legitimate visible owner independently publishes it. Review all public title/review wording and image alt text too: switches cannot detect identities written into free copy. Internal notes and consent evidence remain private.

Only an Admin records permission status, actual recorded date (MYT) and source/reference, then checks approval of the authentic review, selected details and imagery. Publication requires Granted consent, a past/current recorded date and nonempty reference, current content approval and approved images with alt text. An optional rating is not automatically inferred. Admin must verify authenticity/permission; the application records that decision rather than verifying an external consent source itself.

Choose Draft/Pending Approval/Approved for private authoring/review, Published for immediate publication, or Scheduled with a MYT time. A future Published time also stays private until due. Save before previewing; previews require staff login and send noindex/private no-store. Editors cannot edit a record outside Draft. A stale version requires reload/reapplication.

To revoke permission, select **Withdrawn** and save. An existing published testimonial moves to Draft and clears content approval atomically; it disappears from About/related pages and loses its own media-delivery authority at the next request. This works with retained revoked imagery, without asking for renewed image approval merely to withdraw. Re-granting requires recorded permission and fresh Admin content approval before publication. Archive also hides while retaining references. Deletion keeps library images. Other independently approved owners may keep a shared image public; revoke global image approval to withdraw all dependent owners. See DEPLOYMENT.md for cache/download limitations.

Approved cards appear on About (up to six) and associated service/package/portfolio/story details (up to three). They share one testimonial record, keep natural photographic proportions and use static editorial quotation layouts. No new testimonial page or automatic carousel was introduced. The homepage, including its existing clearly labelled illustrative section, is unchanged.

### FAQ authoring and central placements

Admins create active FAQ categories with unique slugs, descriptions and order. Deactivating a category hides its questions without deleting them; in-use categories cannot be deleted. Add a question and answer with controlled Markdown: blank lines create paragraphs, `- item` creates lists, `*text*` / `**text**` add emphasis and `[Ask us](/contact)` adds a safe link. Allowed link targets are `/about`, `/contact`, `/faq`, `/portfolio`, `/stories`, `/services`, `/packages`, `/experience`. HTML, images, headings, code, external URLs and individual unpublished/detail paths are not accepted. Business answers must be supplied/reviewed by the owner; legacy config answers are not silently imported or published.

Each FAQ receives an immutable public anchor when first saved; changing its question/answer does not change that key. Mark Active and select optional related services/packages with Ctrl/Command or Shift/arrow keys. The main FAQ and every related page read this same record; editing it once updates all eligible placements. Public detail pages show up to six related FAQs and keep their existing enquiry CTA/full FAQ link.

An offering-specific FAQ is hidden everywhere while any linked offering is private, revoked or deleted. This prevents its contextual details remaining on the general FAQ page or other placements. A deleted offering leaves a missing-placement marker. To reuse that FAQ as general content, an Admin must review/remove obsolete wording, clear the named missing-placement confirmation and approve it again. Ordinary edits preserve the marker; removing a private association requires the same content review before publication. No service/package record stores a duplicate answer.

Publication requires Admin approval, Active FAQ, active category, supported format and public placements. Pending/Approved remain private; Scheduled requires a MYT timestamp. Private saved preview works for staff. Unsupported future answer versions remain stored/read-only and private until the editor supports them. Limits are 12,000 answer characters, 3,000 parsed nodes, depth 10 and 50 offering placements.

The public page preserves Find an answer and native accordions. Typing searches all current questions, visible answer text and category names after a short debounce; category filters and 20-result pagination preserve search state. Native GET forms/links remain usable without JavaScript. Loading, failed refresh, no matches and empty-catalogue states are explicit. Enter/Space on a focused summary expands/collapses it. Public results expose only eligible question/answer/category/anchor content.

Admin list ordering uses explicit drag handles or Up/Down in the unfiltered Display order view, then **Save display order**. It reorders the current page; Featured records remain first publicly. Use a record's Display order field for a specific global position. A stale batch rejects all changes. Unsaved form/order navigation warns before leaving.

Normal metadata, stable internal anchors and `/faq` in the sitemap remain. FAQPage/Review/aggregate-rating markup is intentionally absent: Google's [May 2026 changelog](https://developers.google.com/search/updates#faq-deprecation) confirms FAQ rich results were retired. No ranking or rich-result promise is made.

## Phase 3C.3 Journal

Open **Journal → Add article**; **All Articles** supports search/status/sort/pagination. Admin/Super Admin use **Categories** to create/order/activate categories. In-use categories cannot be deleted; deactivation withdraws their articles without losing drafts.

1. Enter title/slug, excerpt, category, optional subtitle and SEO. The current slug determines the canonical URL; former/deleted slugs stay reserved. Select an approved cover and optional social image from the existing Media Library.
2. Add editorial blocks. Stories controls are shared: text/headings, full photograph, pair, triple, image with text, quote, gallery, divider and consent-loaded YouTube/Vimeo film. Journal adds rich text, bullet/numbered lists and internal content links. Duplicate/remove blocks, drag their handles or use Up/Down buttons; image ordering and captions work the same way. Save before opening the private preview; unsaved changes trigger a browser navigation warning.
3. Rich text accepts **bold**, *emphasis*, paragraphs, lists and approved index links (`/about`, `/contact`, `/faq`, `/portfolio`, `/stories`, `/services`, `/packages`, `/experience`, `/journal`). HTML, images, code, external links and arbitrary embeds are rejected. Use a typed Internal content link block for a specific published service/package/portfolio/story/article. Select up to 20 related records; Ctrl/Command selects multiple on desktop. Invalid submissions preserve input and show server validation feedback.
4. Keep author name/biography separate from internal staff identity. A second Admin checkbox explicitly approves public author material; until then attribution defaults to TheLeyria and biography stays hidden, including private previews. Target reader, editorial summary, suggested links and review status are private editorial aids. Never paste client/business secrets into public titles, prose, captions, links, metadata or alt text.
5. Editors create/edit drafts and arrange permitted media; every Editor save clears content/author approval and resets review status. Admin/Super Admin review authentic copy, permission for all selected imagery, alt text, authorship and every public field; set **Content review status → Approved**, confirm content permission/approval, and choose Published or Scheduled. Scheduled requires a time in MYT; UTC storage and query-time visibility avoid early publication. Publication also requires active category, approved cover, all selected images approved and valid nonempty supported content.
6. Admin can return to Draft, Archive or Delete. Draft/archive retain references and deletion protection; delete releases Journal references while preserving photographs and slug reservations. Revoked images may be retained during private withdrawal/repair. Stale edits require reload/review; unsupported future blocks stay read-only until an editor upgrade.

Public Journal shows only currently eligible content with public-field search/category filtering, nine articles per page, featured/editorial ordering and derived 200-words/minute reading estimates. Pending authors, staff names/emails and private guidance are excluded from public pages/search/schema. Publication dates use MYT. Related content follows its own visibility: withdrawn/deleted selections and their labels disappear while the article stays functional. Existing unavailable selections can be retained or explicitly removed; new selections must currently be public and correctly typed.

Public photography needs an actual visible owner, attachment and matching real owner reference. Journal withdrawal removes its delivery permission on the next request; other legitimate visible owners retain shared derivatives. Global client-approval withdrawal affects every dependent owner. Originals remain private. No fabricated author/article seed, newsletter or automatic article publisher exists; owner-authored approved content is required before live publication.

## Phase 3D.1 website settings and content

**Website Settings** has General, Contact, Branding, Social and (Super Admin only) Integrations groups. Each save approves the whole displayed group and checks its version. Stale conflicts require reload/review; do not overwrite another person's changes. Unsaved form changes trigger a navigation warning. Audit history identifies the group/actor/time without storing content or identifiers in the audit payload.

- General: public business/registered name, tagline, description, location and service areas. No new real-world facts are supplied automatically. The old homepage footer includes unverified legacy phone/hours/copy; confirm accurate information before publication. Blank general/brand/SEO text uses approved legacy fallbacks. Once Contact is approved, blank optional contact fields hide those details; untouched settings retain their previous fallback. Public email/phone/WhatsApp/address/hours/map values feed existing footer/contact placements without changing form fields, recipients, consent, validation, snapshots or booking rules.
- Social: configure an HTTPS URL on its approved platform and enable it separately. Disabled/empty links stay hidden. No arbitrary external hosts, credential-bearing URLs or invented profiles. Homepage icons retain their original classes; existing empty hrefs and repeated labels are corrected. Header has no social slots, so no new header widgets are added.
- Branding: use the approved private Media Library picker and confirm permission for public brand use. Primary/light-background logo serves the existing header; a dark-background variant can be retained for supported placements without introducing a new footer layout. Ratios 1:3–2:1 protect the fixed header. Favicon is square; public assets use WebP derivatives and never masters. Removing/revoking a brand asset restores the existing logo/favicon or omits a social image. Default contact CTA/copyright and global SEO sharing image use existing slots.
- Integrations: only Super Admin edits default SEO title/description, noindex policy, public Search Console token, GA4 measurement ID, GTM container ID and analytics enablement. These are public identifiers, not secrets or script snippets. Existing specific page/article SEO stays higher priority than global defaults. Analytics enablement requires an ID and published owner-approved Privacy/Cookie policies. Visitors must opt in before scripts load, may refuse equally, and can withdraw through Privacy choices. Withdrawal disables new loading, reloads the page and clears known accessible first-party analytics cookies. Private/admin previews never load analytics. Review configured tags/legacy external resources and privacy wording before enabling anything live.

**Website Content** lists fixed core pages, landing introductions, shared interior CTA and three legal documents. Dynamic collections/stories/offerings/testimonials/FAQs/articles stay in their existing modules. Source photography, classes, fonts, grids, motion, section order and form behavior cannot be edited here. Some homepage headings have separate opening/emphasis/closing text slots to preserve the original markup. Demo weddings/prices/reviews are not duplicated into this CMS.

1. Open a page; fields show the approved fallback or latest saved draft. Edit only the registered text slots/approved internal CTA paths. SEO/canonical/social fields are included; canonical can only match the registered route, never an arbitrary redirect. Blank fixed content uses the original source fallback.
2. Save page draft. Every save creates an immutable revision; the public page still uses its previous published revision or original fallback. Use Preview revision privately to render the same existing template. Guests/ordinary accounts cannot access it; noindex/private no-store is applied. Unsupported future formats are preserved read-only until the editor is upgraded.
3. Admin/Super Admin reviews the exact saved revision, all wording/permissions/public images, checks approval and publishes. Editors cannot publish. To correct content, create a new draft; do not edit old revision bodies. History permits approved reversion to a previous revision. Core Restore original fallback keeps history and restores approved source text without disabling the route.
4. For Privacy Policy, Terms and Conditions and Cookie Policy, enter owner-approved title and structured legal sections. Markdown supports paragraphs/lists/emphasis and approved internal index/legal links, not arbitrary HTML, code, images or external URLs. Set an effective date in MYT. Publication requires nonempty valid sections, explicit approval and a date no later than today. No terms are generated or silently published. Legal routes/footer/sitemap remain absent until approved. Published legal information has no ordinary hide toggle; publish a correction or revert instead.

Published values render on the next application request using versioned settings caching and fresh media approval checks. Draft and historical photo references still protect deletion. Other legitimate visible owners can retain shared derivatives after page/brand withdrawal; global client-approval withdrawal affects all dependent owners. Existing downloaded/external cached copies cannot be recalled. Email notifications/delivery configuration, payments and deployment remain separate work.

## Phase 3D.2 communications

Communications is available to Admin/Super Admin. Editors see only Email templates, where they can save controlled Markdown drafts and render synthetic examples. Seven fixed transactional template purposes are registered, disabled and unapproved at installation. Saving a draft leaves the approved version intact. Admin/Super Admin review a saved revision and explicitly activate it; disabling stops unsent eligible work. History preserves previously reviewed content. Unknown variables, raw HTML, remote links and executable template expressions are rejected. Staff-only variables cannot be selected in customer templates.

Super Admin manages separate **Private communication settings**: sender, Reply-to, studio recipients, controlled test recipient, in-app toggle, lead days and optional automatic rules. Public contact settings do not change routing. No SMTP/API secret field exists. The live-delivery environment fuse is independent and starts off. Template/routing approval does not itself imply provider connectivity or inbox delivery. Changing routing invalidates queued messages created under its older version.

Valid enquiries record native staff notifications and, if explicitly enabled/approved, customer acknowledgement/studio alert delivery records. Calendar confirmation/release can notify staff and optionally email the customer only after the actual BookingManager action succeeds. Internal enquiry statuses, assignments and follow-up dates never automatically email the customer. Existing calendar capacity/date/confirmation rules still apply.

To send a manual message, open an enquiry and choose **Send message · preview first**. Select an approved customer template, inspect its exact private HTML/plaintext snapshot and recipient, check both review confirmations and explicitly queue it. Booking confirmation/release templates validate real calendar events. Duplicate form submission reuses the same logical delivery. No free recipient, bulk send or automatic quotation generation exists.

Delivery History supports masked-recipient/enquiry-reference search, type/status filters and pagination. A detail shows trigger, timing, state, safe error categories, attempt history and eligible cancel/retry actions. Accepted means transport acceptance; inbox status is unknown. Simulated acceptance is labelled as such. Permanent errors never automatically retry. Ambiguous outcomes require Super Admin provider checks plus a duplicate-risk acknowledgement; accepted or attempting messages cannot be cancelled/retried. Super Admin may redact a terminal encrypted snapshot early; metadata remains, while render/retry becomes unavailable.

The header links your unread notification count. The centre supports event/read filters, individual read/unread, all-read and per-event in-app preferences. Staff reminder email is an explicit personal opt-in, also requiring globally approved routing. Reminder dates use Malaysia time. Assignment/date changes cancel prior generations; overdue follow-ups are identified on enquiry details. Notification destination routes retain business authorisation and Editors have no notification/business access.

The controlled test button creates a **synthetic preview only**, addressed to the saved Super Admin test mailbox. Confirming it is a separate send action and requires a separately authorised live testing procedure. This development milestone sent no live email. Follow [communication operations](COMMUNICATION_OPERATIONS.md) before any future activation.

## Dynamic homepage CMS integration

The homepage now selects real records from the existing modules; no homepage record copies or manual Blade edits are needed. See [exact mapping and limits](HOMEPAGE_CMS_INTEGRATION.md).

1. Upload photographs in Media Library, review alt text and record image approval. Originals remain private. Select approved covers and required galleries/editorial blocks in the appropriate module.
2. In Portfolio, Wedding Stories or Packages, prepare authentic copy and explicit privacy choices. An authorised Admin must approve content where required and publish it (or schedule it using the existing MYT input). A future publication or inactive category is ineligible. Editors still cannot publish.
3. Set **Featured** and **Display order** in that module. Featured records come first, then lowest display order, then ID as a stable tie-breaker. The first eligible story occupies the featured composition; the next three occupy the story grid without repeating the first. Up to three collections populate Selected Work, an addition explicitly approved by the owner. Up to three packages populate the existing Investment rows.
4. Package pricing retains the established formatter: `MYR 1,880.00`, `Starting from SGD 1,880.00`, `Request quotation`, or no price. These are formatting examples, not approved prices. Currency changes do not convert amounts. The row opens the package detail page; its existing Request quotation action preselects Contact. Only a valid current offering is accepted and its trusted displayed details are captured historically. No booking is made automatically.
5. Testimonials need authentic client words, dated referenced consent and Admin content approval. Enable only permitted identity/detail/photo flags. The homepage shows at most three; an opted-in cover takes precedence, otherwise an opted-in client photo is used. Neither permission means no photo is rendered, without substituting stock imagery. Optional ratings appear only when recorded. Withdraw consent to remove the quote and owner-only photograph access on the next request. Another legitimate visible owner can still authorise a shared photograph.
6. Website Content → Homepage still manages fixed wording and registered CTAs, now including the existing story/testimonial headings and labels. Its saved private preview uses eligible public content only; drafting fixed copy does not publish a story or testimonial.

Fewer records produce fewer cards/rows, with no duplication. With none, the featured-story section collapses, other empty record groups are omitted, fixed headings/index CTAs remain and the testimonial introduction explains that approved words are pending. Empty packages never display the former Essential/RM 1,880 demos. No new service/Journal/FAQ placements are added; those modules continue powering their public interiors.

Changes are visible on the next request without rebuilding assets or editing code. Pages and derivatives use no-store; operators must preserve this at proxies/CDNs. Browser history, downloaded files or an external cache that ignores those headers cannot be recalled. Review long titles/descriptions and photography crops in context before publication; privacy switches do not sanitize free prose or photographic content.


## Crew image, Users and grouped navigation — 12 November 2026

Current staff workflows supersede the historical Phase 3A console-only limitation above. Super Admin can use **Administration → Users** to search/filter/list/create/review/edit retained staff; **Roles & permissions** is read-only. Each mutation requires current operator password, review and fresh version. New accounts cannot log in until private native password setup. Deactivate rather than delete; historical ownership, bookings and audits remain. Another ready Super Admin must change your own email/role/status/setup; the last ready owner is protected. Detailed no-email handoff, recovery, revocation and security boundaries: [USER_MANAGEMENT.md](USER_MANAGEMENT.md).

### Publish an authentic crew photograph

1. In **Website Management → Media library**, use the existing file chooser/drop uploader for an authentic owner-approved crew photograph. Current JPEG/PNG/WebP MIME/extension/signature, byte/pixel/memory rules still apply. Describe it with meaningful alt text through the existing metadata editor; obtain/record appropriate image permissions and mark approved. No sample crew is supplied.
2. Open **Website Management → Website Content → About → Behind the Camera → Crew Lineup Image**. Choose an existing approved image; the same field links to Media library for upload/alt editing. The selected authorised thumbnail is private. Choose another to replace, or Remove to clear.
3. Save a draft and use **Preview revision privately**. Editor may prepare/preview; Admin/Super Admin must explicitly approve the revision to publish. Review the entire revision, including editorial copy/social image, not only the photograph.
4. Publish the reviewed revision. Exactly one optional, naturally proportioned image appears below the unchanged Behind the Camera copy. Responsive WebP derivatives have dimensions, srcset/sizes, lazy loading and async decoding; masters remain private. An empty/unapproved/revoked image leaves no placeholder.
5. To remove publicly, save/publish a cleared slot, restore the original fallback, or publish a reviewed earlier revision without it. To revert, review and publish the intended historical revision; every asset must still be eligible. Media approval withdrawal hides the crew image and denies its otherwise unowned public derivatives on the next request.

Draft/historical revision attachments protect deletion but do not independently grant public delivery. A photograph legitimately shared with another visible owner can remain public; revoke its media approval to withdraw globally. Already downloaded copies cannot be recalled. Preserve no-store/edge restrictions. This adds no new owner/reference table: registered crew and social slots both use existing SiteAssets/revision foreign keys and media references atomically.

The eight-group expandable sidebar and actual route hierarchy are documented in [ADMIN_NAVIGATION.md](ADMIN_NAVIGATION.md). Enter/Space controls the native disclosures; current pages expand their group and receive an active indication. Preferences persist within the current user's tab. Profile, notifications and logout are retained. No new booking, audit-log or duplicate delivery-history endpoint was invented.
