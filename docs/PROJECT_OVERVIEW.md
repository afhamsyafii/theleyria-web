# TheLeyria

Boutique wedding photography and cinematic films, based in Kluang, Johor, serving Malaysia and Singapore. The existing Laravel 12 homepage is the approved design foundation. Public interiors are Blade components with Alpine interactions; Vite builds Tailwind and JavaScript. Authentication remains Laravel Breeze. Phase 3A adds server-side staff roles, an admin dashboard, enquiry management and manual booking calendar; content CMS remains Phase 3B–D work.

Routes are in `routes/web.php`, editorial content in `config/public-site.php`, presentation in `resources/views/frontend/pages` and `resources/views/components/site`. Enquiry persistence is handled by `EnquiryController` and the `Enquiry` model. See FEATURE_ROADMAP.md for scope boundaries.
