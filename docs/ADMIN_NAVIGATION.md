# Studio navigation

12 November 2026. The grouped menu preserves the established admin theme and existing routes. `config/admin-navigation.php` declares stable item/group IDs, labels, named routes, optional parameters, Gate, active-route patterns, parent, order and nullable icon. `AdminNavigation` orders and filters this registry; empty groups disappear. It is not a source of authorisation: the existing pre-binding route Gates and object-level managers remain mandatory.

| Group | Destinations |
| --- | --- |
| Dashboard | Overview |
| Business Management | Wedding enquiries; Availability calendar (including booking management) |
| Portfolio & Stories | Portfolio collections/categories; Wedding Stories/categories |
| Services & Pricing | Services; Packages; separate service/package categories; Add-ons |
| Content Management | Journal/categories; Testimonials; FAQs/categories |
| Website Management | Website Content; Website Settings; Media library |
| Communications | Overview & delivery history; Email templates; Notifications; Communication settings |
| Administration | Users; read-only Roles & permissions |

Calendar/availability and communications overview/history each already share one actual screen. No duplicate endpoints or nonexistent global audit viewer were added. Per-record audit histories remain in their existing authorised screens. Profile, notification shortcut, public-site link and POST logout remain available.

Super Admin sees every group. Admin cannot see Users/permissions or Communication settings. Editor has no private business/notification/history, restricted settings, category/publication or user-management links; Email templates remains available for permitted draft work. See [USER_MANAGEMENT.md](USER_MANAGEMENT.md) for the central Gate matrix.

## Disclosures and extension

Native `details`/`summary` supports mouse, Enter/Space and no-JavaScript operation. Alpine synchronises `open` and `aria-expanded`. The current destination receives `aria-current=page`; its group is initially open on the server and always expands after navigation. Other expansion preferences persist in per-user `sessionStorage` keys (`theleyria.admin.nav.v1.<user-id>.<group>`), within this tab/session only. Storage denial safely falls back to native controls; no customer data or security authority is stored there. New tabs/devices need not share preferences. At small widths the existing sidebar becomes a full-width navigation block; scoped rules prevent group-label overflow and retain visible keyboard focus.

To add an item, register a real named route with its enforced Gate first. Give the item a unique ID, correct parent/order, route parameters and nonoverlapping active patterns. Typed service/package links must include `kind`. Category routes deliberately use separate patterns so two items cannot claim the same active page. Add route/role/active-state assertions in `AdminNavigationTest` and browser keyboard/mobile coverage. Never add arbitrary configured URLs or infer permissions from labels.

Validation and remaining device/accessibility limits: [VALIDATION.md](VALIDATION.md#crew-image-staff-management-and-navigation--12-november-2026).
