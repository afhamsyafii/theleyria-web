## Static site development

The independent Astro foundation lives in `static-site/`. Use Node 24 and run `npm ci` and `npm run dev` in that directory. See [static development instructions](docs/static-foundation.md) and the [design comparison](docs/static-design-tokens.md). The Laravel application below remains the public-site reference.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## TheLeyria public website development

See [project overview](docs/legacy-project-overview.md), [design system](docs/DESIGN_SYSTEM.md) and [feature roadmap](docs/FEATURE_ROADMAP.md). The homepage remains the approved visual foundation. Public interiors were introduced in Phase 2; the phase sections below describe the completed content CMS modules. Real approved content, broader settings/notifications and release verification remain owner work.

For local development use PHP 8.2+ (the locked dependencies are validated on 8.4), Composer, Node 22.12+ or a compatible newer release, and SQLite or MySQL. Install with `composer install` and `npm ci`, copy `.env.example` to `.env` only if absent, configure the database, generate a key only for a new environment, and run `php artisan migrate`. Use `npm run build`, `composer test`, then `php artisan serve` and optionally `npm run dev`. Managed cloud runtime specifics are in [deployment notes](docs/DEPLOYMENT.md).

The enquiry form saves submissions without sending email or reserving dates. Do not accept production customer data until privacy/retention requirements and studio review procedures are approved.

## Phase 3A studio administration

Role-protected `/admin` now includes enquiries, internal notes, CSV export, availability and manual booking confirmations. Provision the owner using the trusted `staff:grant` console command; no default admin is seeded. See [admin guide](docs/ADMIN_GUIDE.md) for permissions, provisioning, calendar rules and limitations. The annual booking capacity begins at 24. Additional content CMS and notifications remain Phase 3C–D work.

## Phase 3B.1 private media library

The admin Media library now supports private photo uploads, WebP previews, metadata editing, reusable selection and reference-protected deletion. Provision PHP GD with WebP and EXIF support and configure private storage/upload limits as described in [deployment notes](docs/DEPLOYMENT.md). Portfolio/story publishing is the next milestone; public galleries have not been changed.

## Phase 3B.2 portfolio management

The admin Portfolio module now manages categories, drafts, approved media galleries, ordering and publication. Editors prepare drafts; Admin/Super Admin approve publication. The public Portfolio page lists only eligible published collections; originals remain private. See the [admin guide](docs/ADMIN_GUIDE.md), [publication/cache deployment rules](docs/DEPLOYMENT.md), and [validation report](docs/VALIDATION.md). Wedding Stories CMS is implemented in Phase 3B.3 below.


## Phase 3B.3 Wedding Stories

Wedding Stories now has staff CRUD, categories, a nine-block editorial editor, saved private previews and Admin-approved publication/scheduling. Approved private-library photographs can be shared with portfolio collections; public access follows each owner's visibility and real references. The public listing, story detail, reciprocal portfolio links, SEO and sitemap use CMS records with explicit privacy choices. No sample clients are seeded. See the [story workflow](docs/ADMIN_GUIDE.md#phase-3b3-wedding-stories), [schema](docs/DATABASE_SCHEMA.md#phase-3b3-wedding-story-schema), [validation and changed files](docs/VALIDATION.md#phase-3b3-validation--6-november-2026-myt) and [release requirements](docs/DEPLOYMENT.md#phase-3b3-wedding-story-release).


## Phase 3C.1 services and wedding packages

Services, packages and reusable add-ons now use the existing staff CMS, approval, media and preview workflows. Public Services/Packages pages and details read approved current content with editorial galleries, comparisons, optional MYR/SGD pricing, related work and enquiry CTAs. Selected offerings are validated again on enquiry submission; their names and displayed package prices are preserved in private historical snapshots. Existing enquiry fields and booking rules remain intact. No offerings, prices or inclusions are seeded. See the [creation/pricing workflow](docs/ADMIN_GUIDE.md#phase-3c1-services-packages-and-add-ons), [schema](docs/DATABASE_SCHEMA.md#phase-3c1-services-packages-and-enquiry-selections), [release notes](docs/DEPLOYMENT.md#phase-3c1-services-and-packages-release) and [validation report](docs/VALIDATION.md).


## Phase 3C.2 testimonials and central FAQs

Staff can prepare testimonials and central FAQs with saved private previews, audit/version protection and Admin publication. Client identity/details/photos default private; testimonials require dated, referenced permission and explicit approval. Approved client words appear on About and relevant service/package/portfolio/story pages; the homepage is unchanged. One formatted FAQ answer can serve multiple offerings and the main FAQ page, with instant full-catalogue search, categories, native accordions and pagination. Private/deleted offering placements withdraw dependent FAQs. No reviews, identities, ratings, consent or answers are seeded. See the [workflow](docs/ADMIN_GUIDE.md#phase-3c2-testimonials-and-central-faqs), [schema](docs/DATABASE_SCHEMA.md#phase-3c2-testimonials-and-central-faqs), [release notes](docs/DEPLOYMENT.md#phase-3c2-testimonials-and-faqs-release) and [validation/change manifest](docs/VALIDATION.md).

## Phase 3C.3 Journal

`/admin/journal` provides versioned articles/categories, twelve controlled editorial block types, the shared Stories editor/media picker, private previews, related content and Admin-reviewed publication/MYT scheduling. Public `/journal` and `/journal/{slug}` offer search, categories, featured/latest articles, responsive photography/lightbox, approved author attribution, SEO, sitemap and historical slug redirects. Pending authors and editorial guidance stay private. No articles/authors are seeded; the homepage and existing assets are preserved. See [architecture](docs/JOURNAL_ARCHITECTURE.md), [authoring guide](docs/ADMIN_GUIDE.md#phase-3c3-journal), [schema](docs/DATABASE_SCHEMA.md#phase-3c3-journal), [validation and changed files](docs/VALIDATION.md#phase-3c3-validation--7-november-2026-myt) and [release requirements](docs/DEPLOYMENT.md#phase-3c3-journal-release). Phase 3D remains future work.

## Phase 3D.1 website settings and fixed page content

Admin → Website Settings manages approved public business/contact/brand/social values. Only Super Admin can configure global SEO, indexing, verification and consent-controlled analytics IDs. Admin → Website Content manages existing page slots and legal documents through immutable drafts, saved private previews, reviewed publication and revision reversion. Homepage copy falls back to the approved source without changing its structure, styling, imagery or motion. Dynamic content stays in its existing CMS modules. Legal pages start unpublished; no terms or business identities are invented/seeded. See [inventory/architecture](docs/SITE_CONTENT_ARCHITECTURE.md), [workflow](docs/ADMIN_GUIDE.md#phase-3d1-website-settings-and-content), [schema](docs/DATABASE_SCHEMA.md#phase-3d1-website-settings-and-content), [validation](docs/VALIDATION.md) and [release notes](docs/DEPLOYMENT.md#phase-3d1-website-settings-and-content-release). Notifications, payments, merge and deployment remain outside this milestone.

## Phase 3D.2 transactional communications

Admin → Communications adds private delivery history/attempts, fixed versioned templates, synthetic rendering, explicit preview/confirmation for manual customer messages, notification history/preferences and Super Admin routing. Existing enquiries and actual BookingManager confirmations/releases produce durable after-commit outbox records when approved rules are enabled. MYT follow-up reminders notify the current assigned business staff, never customers. Editor drafts cannot access customer messages. Email is disabled/unapproved by default with an independent environment fuse; tests use fake/array transports only. The homepage, private media, enquiry snapshots and booking/capacity invariants are preserved. Read the [lifecycle design](docs/COMMUNICATION_ARCHITECTURE.md), [operations and retention guide](docs/COMMUNICATION_OPERATIONS.md), [admin workflow](docs/ADMIN_GUIDE.md#phase-3d2-communications), [schema](docs/DATABASE_SCHEMA.md#phase-3d2-communication-schema) and [validation](docs/VALIDATION.md). Live provider verification, owner content/routing approval and deployment remain separate work.

## Phase 3D.3 audit and launch status

The stabilisation audit adds compatible security dependency updates, earlier private-route capability checks, staged response headers/trusted production Host handling, password-reset/session hardening, bounded registration/reset requests, safer media validation/logging, batched history queries and small verified accessibility/SEO corrections. Disposable MySQL 8.4.13 concurrency/deadlock and populated backup/restore procedures now supplement SQLite tests. The protected homepage main/header baseline and original photography remain intact; the intentional footer contrast correction is documented.

**This is not production launch approval.** Original homepage image transfer, the legacy empty enquiry-strip CTA, actual infrastructure/database version, authentic legal/content/privacy approvals, real backup operations and authorised provider/domain tests remain open gates. Read [final QA and risk register](docs/FINAL_QA_REPORT.md), [security](docs/SECURITY_AUDIT.md), [performance evidence](docs/PERFORMANCE_REPORT.md), [accessibility](docs/ACCESSIBILITY_AUDIT.md), [SEO](docs/SEO_AUDIT.md) and [launch checklist](docs/PRODUCTION_READINESS.md). No live email, production migration, DNS/provider change or deployment was performed.
