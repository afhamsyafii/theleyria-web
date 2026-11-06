# TheLeyria development rules

- Laravel 12, Blade, Alpine, Tailwind 3 and Vite are the established stack.
- Work on feature branches; preserve user changes and existing records.
- `resources/views/frontend/home.blade.php` is the approved homepage. Do not redesign it or replace its assets. Change shared homepage code only for a demonstrated functionality/accessibility defect and verify it.
- Derive new pages from the existing CSS tokens, Jost/Cormorant typography and spacing. Scope interior-specific CSS under `.public-page`.
- Do not invent real weddings, testimonials, founder identities, prices, delivery promises or package inclusions. Label sample imagery and use honest empty states.
- Keep reusable presentation in `resources/views/components/site`. Static public editorial data lives in `config/public-site.php`; portfolio collections and Wedding Stories use their CMS models.
- Validate public input on the server, preserve CSRF, throttle enquiry submissions and require consent. Never expose enquiry records through public routes.
- No production deployment, destructive migrations or external customer communications without explicit authorisation.
- Use the existing isolated checkout rather than creating a worktree unless requested.
- Validate with `composer test`, `npm run build`, actual browser interactions and responsive checks. Report untested capabilities accurately.
- Phase 3A: all admin routes require `access-admin`; enquiry/calendar/export routes additionally require `manage-business`. Only Super Admin may change annual capacity. Do not broaden Editor access to private customer records.
- Keep every calendar/capacity mutation under `BookingSetting::lockCurrent()` within a database transaction. Retain date/enquiry unique constraints and the enquiry confirmation invariant. Run the independent-process concurrency regressions when changing bookings.
- Grant staff through the trusted `staff:grant` console command; never add role fields to public mass assignment or seed shared admin credentials. Audit sensitive changes without logging passwords, hashes, tokens or message bodies.
- Phase 3B.1: originals and derivatives live on the private `media` disk. Never link that root into public storage or add master URLs to JSON/HTML. Future public derivative delivery must check approved, published content.
- Staff can manage media; only Admin/Super Admin can delete it. Preserve Editor restrictions on enquiries/bookings. Validate uploads server-side, keep pixel/memory limits and generate paths rather than trusting filenames.
- Use `MediaLibrary::reference/unreference` within content transactions when future CMS modules attach media; protect both draft and published references. Never write arbitrary owner references from request input. Do not bypass deletion tombstones or file-cleanup retries.
- Media processing tests require GD with WebP and EXIF. Browser mutation tests require isolated databases/storage and synthetic accounts; never run them against real photography or customer records.
- Phase 3B.2: use PortfolioManager for collection/gallery mutations, preserve version checks and synchronize MediaLibrary references in the same transaction. Editors prepare drafts; only Admin/Super Admin may publish/archive/delete or manage categories. Shared media metadata on published/scheduled collections also needs Admin permission.
- PublicMediaAccess is the sole public derivative policy; approval alone is insufficient. Add a real owner resolver for future Stories instead of broadening access to arbitrary references. Preserve no-store headers and never expose masters.
- Portfolio dates/locations/venues are private unless explicitly enabled. Escape editorial text and captions; do not introduce arbitrary HTML. Keep former slug reservations and query-time scheduling/privacy checks.

- Phase 3B.3: use StoryManager and StoryBlockSchema for story mutations, keep version checks, media locks/real owner references and audits inside the transaction. Editors edit drafts and reset content approval; only Admin/Super Admin approve, schedule, publish, archive, delete or manage story categories.
- Story block data is versioned, bounded and escaped. Never add arbitrary HTML, remote embed URLs or unrestricted CTA destinations. Unsupported saved schemas are preserved read-only and hidden from public visibility until supported by the application.
- Couple names/date/venue/location default private. Public staff attribution is opt-in through a separate public author name. Never derive story content from business records. Privacy switches do not scrub free prose/captions/photographs; publication requires Admin review of all public copy and imagery.
- Story and portfolio publication are independent. PublicMediaAccess must require an actual visible owner, actual attachment and its real foreign-key registry reference. Shared derivatives stay accessible through any legitimate visible owner; preserve next-request/no-store revocation and private masters.
