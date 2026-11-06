# Journal architecture and route strategy

Recorded before implementation for Phase 3C.3, based on main f87ae72 (merged PR #7), 7 November 2026 MYT.

## Routes and discovery

The audit found no Journal/Blog route or reserved content URL. Use `GET /journal` (server search/category/page parameters) and `GET /journal/{slug}`. Keep former/current slug reservations with temporary no-store redirects only while their article is visible. The canonical URL is generated from the current slug, not an unrestricted override. Private saved previews remain under authenticated `/admin/journal/{article}/preview` with noindex/no-store. Add Journal to the existing interior footer; preserve the homepage template, original assets and shared primary navigation. No newsletter system exists, so no subscription CTA is introduced.

## Relational schema

- `journal_categories`: unique slug, name/description, active/order/version/timestamps; in-use deletion restricted.
- `journal_articles`: title/unique slug/subtitle/excerpt, category/cover/social-image FKs, separate public author name/biography/approval, featured/order/status/publication time, content approval/review status, SEO, derived public search text/reading time, private target-reader/editorial-summary/suggested-links guidance, private creator/updater FKs, version/timestamps.
- `journal_blocks`: cascading article FK, unique position, type/schema version and validated structured data.
- `journal_media`: deduplicated real article/media attachments with restricted media deletion.
- `journal_slugs`: globally reserved unique current/former slug and nullable article FK retaining deleted reservations.
- `journal_relations`: actual nullable FKs to an offering, portfolio collection, wedding story or another article, with internally generated related/block slots. Keep unavailable references harmless; omit their links and labels publicly without withdrawing the article. Related selection is relational, not a copy of parent content.
- `media_references.journal_article_id`: real restricted owner FK; use the existing MediaLibrary service in article transactions. No storage implementation or master endpoint is added.

## Reuse and controlled content

Extract the existing Stories JavaScript/editor controls into a small shared editorial editor and Blade block-controls component while preserving its DOM/classes and behavior. Journal validation delegates existing photograph/composition/text/quote/gallery/divider/video blocks to StoryBlockSchema and renders them with the existing public components. Add strict version-1 rich-text, list and typed internal-content-link blocks; share the existing CommonMark safe formatter with FAQ through a reusable validator while retaining FAQ's current allowed syntax/paths. Journal Markdown links are limited to approved public index pages; detail links use real typed relation IDs and disappear when their target is unavailable.

At most 50 blocks / 200 editorial image placements, with existing per-block image counts. Preserve unsupported types/versions read-only and hide such articles publicly until supported. Derive search text and estimated reading time from visible editorial text, excluding private editorial aids, staff data and contextual link labels. Reading estimates use 200 words/minute with a minimum of one minute.

## Publication and privacy

Editors create/edit drafts and reset content/public-author approval. Admin/Super Admin approve review/content, publish/schedule/withdraw/archive/delete and manage categories. Require an active category, approved cover and all selected photographs with alt text, nonempty supported blocks and current Admin approval. MYT input maps once to UTC storage. Version checks, sorted media locks, blocks/attachments/relations/slugs/audits update transactionally. Keep draft/archived references deletion-protected, and allow retaining revoked images during private withdrawal/repair.

Public attribution defaults to the existing TheLeyria organization; separately entered names/biographies are published only with explicit Admin approval. Never infer attribution from the internal staff name/email. No fabricated article/author/client seeds, automatic AI publishing or customer communications.

PublicMediaAccess gains an explicit Journal owner resolver requiring current visibility, actual attachment and correct real registry owner/FK. Approval or orphan registry entries alone grant nothing. Independent visible owners may retain shared-image access after Journal withdrawal. Successful pages/search/redirects/sitemap/derivatives retain no-store; previously downloaded/external cached copies cannot be recalled.

## Public delivery and validation

Use existing interior hero/layout/cards, scoped editorial CSS, responsive WebP sources, natural photo proportions, lazy loading, the established lightbox and consent-loaded allowlisted films. Listing search covers title/excerpt/approved body/category and preserves query parameters through pagination. Detail shows approved attribution/date/reading estimate, blocks, current related content, adjacent/related articles and enquiry CTA. Emit authentic BlogPosting metadata and sitemap entries only for eligible published articles; no duplicate FAQ/review schema.

Validate backend first, then shared editor/admin integration, then public delivery. Run all earlier suites and browser mutation checks on isolated synthetic records/private storage. Test roles, author privacy, format/URL validation, media/owner revocation, relationships, slugs, scheduling and MYT recovery, search/SEO, independent-process edits and additive rollback preserving earlier modules. No merge or deployment is included.
