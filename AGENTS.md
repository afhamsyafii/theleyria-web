# TheLeyria development rules

- Laravel 12, Blade, Alpine, Tailwind 3 and Vite are the established stack.
- Work on feature branches; preserve user changes and existing records.
- `resources/views/frontend/home.blade.php` is the approved homepage. Do not redesign it or replace its assets. Change shared homepage code only for a demonstrated functionality/accessibility defect and verify it.
- Derive new pages from the existing CSS tokens, Jost/Cormorant typography and spacing. Scope interior-specific CSS under `.public-page`.
- Do not invent real weddings, testimonials, founder identities, prices, delivery promises or package inclusions. Label sample imagery and use honest empty states.
- Keep reusable presentation in `resources/views/components/site`. Public editorial data currently lives in `config/public-site.php`; it is not a CMS.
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
