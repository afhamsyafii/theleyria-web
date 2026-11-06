# Development and deployment notes

This feature branch has not been deployed. Publish/merge/deployment remain owner-controlled.

In the managed environment activate `export PATH=/workspace/tooling/bin:$PATH`. The retained runtime is PHP 8.4 with Composer. Run `composer install --prefer-dist --no-interaction`, `npm ci`, `php artisan migrate`, `npm run build` and `composer test`. If GitHub archive API access is denied, the environment's `/workspace/tooling/cache-composer.py` helper and `COMPOSER_CACHE_DIR=/workspace/tooling/composer-cache` use the exact locked archives through codeload.

Start locally with `php artisan serve --no-reload` (required for this workspace-local PHP runtime). Run `npm run dev` for hot reload, or remove a stale ignored `public/hot` file after verifying no Vite server is running to use built assets. The previous snapshot retained a stale hot file; no source change is needed for it.

Before production: approve content and legal policy, configure database and backups, set APP_ENV=production/APP_DEBUG=false and a secure APP_KEY, HTTPS and correct APP_URL, deploy only public/ as document root, run additive migrations with backups, configure workers if needed, set retention and access policy for enquiry data. Implement and verify the CMS/notifications before relying on this as the complete business workflow. No SMTP credentials are hardcoded or live email sent.

Optional browser regression: with Playwright available outside the application and Chromium installed, start the app on port 8000 and run `PLAYWRIGHT_MODULE=/path/to/playwright CHROMIUM_PATH=/path/to/chromium node tests/Browser/public-pages.cjs`. This checks eight pages at 320, 375, 768, 1024, 1440 and 1920px, mobile navigation, portfolio filtering/lightbox and FAQ search. The browser tooling is not an application dependency.

## Phase 3A application update

Apply additive migrations using `php artisan migrate --force` after backup and release review. Existing users receive no role automatically. Provision the owner from a trusted console using `php artisan staff:grant owner@example.com --role=super-admin --create` (hidden password prompt) or grant an existing verified owner-controlled account without `--create`. The command has no hardcoded credentials and sends no email. No production account is provisioned during development.

Keep session cookies secure over HTTPS and configure the mail transport for password resets. This phase reuses Breeze's session regeneration, password hashing, CSRF and per-email/IP login limiter. It does not claim MFA or verified live password-reset delivery. Configure personal-data backup/retention procedures and restrict CSV access. Application audit records must also be protected through database permissions/backups.

Concurrency tests execute independent PHP processes against temporary SQLite files. For MySQL/PostgreSQL production, run equivalent concurrency acceptance checks against the selected engine before deployment; this environment validates SQLite only.

Optional admin browser regression: use a freshly migrated **isolated** QA database, synthetic Super Admin and enquiry reference #1 dated 2027-06-12. Start a separate server on port 8001, set `ADMIN_TEST_EMAIL`, `ADMIN_TEST_PASSWORD` and optionally `ADMIN_TEST_URL`, `PLAYWRIGHT_MODULE`, `CHROMIUM_PATH`, then run `node tests/Browser/admin-phase3a.cjs`. It mutates synthetic notes/statuses/bookings and downloads CSV. Never point it at real customer records. Credentials stay in the local process environment; scripts do not print them.

## Phase 3B.1 media storage and processing

Required for uploads/tests: PHP GD with JPEG, PNG and WebP decoding/encoding, plus EXIF support. No application image-processing package was added. The managed instance was prepared with the matching verified Debian `php8.4-gd` package; another server must provision its corresponding PHP extension and restart PHP/FPM. Verify using `php --ri gd` and `php -r 'echo function_exists("exif_read_data") ? "EXIF ready" : "EXIF missing";'`. WebP is the delivery format; AVIF generation is not implemented.

Recommended PHP configuration for the advertised batch limit:

```ini
upload_max_filesize=20M
post_max_size=170M
max_file_uploads=20
memory_limit=512M
max_execution_time=180
```

Keep `max_file_uploads` above the application's eight-file limit so an excessive batch is rejected rather than silently truncated by PHP. Align reverse-proxy/FPM request limits and timeouts with the PHP limits. Processing is synchronous and bounded to 24MP; a production queue/isolated processing pool may be appropriate for large photography ingestion. A memory preflight rejects images that exceed the current process budget. The local runtime's upload/post/memory limits were adjusted outside the repository for validation; CLI config alone does not configure production FPM.

Default media root: `storage/app/media`, on the dedicated private `media` disk (`serve=false`, private visibility). Optional `MEDIA_STORAGE_ROOT` selects a different private local volume. Keep it outside every web-accessible directory and do not symlink it into `public/` or `storage/app/public`. `storage:link` must never expose this volume. Originals use generated directories and a non-user-selected `master` filename; derivative paths are generated server-side. The application has no master download route. Admin preview routes whitelist variants, enforce role gates, send nosniff/no-store headers and never return filesystem paths.

Back up the private media volume and database consistently, with restricted access, encryption and retention policies suitable for client photographs. Include masters, derivatives and manifests, test restores to private storage and verify master SHA-256 checksums. Upload-directory cleanup failures are logged by generated key; after storage failures, reconcile those keys against database records before any manual cleanup. Never bulk-delete an unknown directory or existing homepage assets.

Deletion commits a tombstone first so previews/selection become unavailable, then erases private files. Run `php artisan media:purge` to retry erasure after fixing storage permissions/capacity. Tombstones/audit history remain. Monitor storage space and failed cleanup logs. A process crash between file writes and metadata commit can leave private orphaned files requiring operator reconciliation; distributed/queued ingestion and automatic orphan reconciliation are not part of this milestone.

Future public delivery must be a separate policy-gated derivative endpoint tied to approved, published content references. Do not reuse the admin URLs or expose the private directory as a shortcut. Client approval alone is not publication.

Browser media QA: start a separate server on port 8002 with an isolated database and `MEDIA_STORAGE_ROOT`. Create synthetic Editor/Admin accounts, set `MEDIA_TEST_PASSWORD`, `MEDIA_TEST_IMAGE`, and optionally `MEDIA_TEST_URL`, `MEDIA_TEST_EDITOR`, `MEDIA_TEST_ADMIN`, `PLAYWRIGHT_MODULE`, `CHROMIUM_PATH` and `MEDIA_SCREENSHOT_DIR`; run `node tests/Browser/media-foundation.cjs`. It uploads, edits/selects/deletes synthetic photographs and must never target real records. Configure valid runtime upload limits first.

The public browser runner accepts `PUBLIC_TEST_URL` to point at an isolated active server (default remains port 8000). No application URL or deployment configuration is changed by that test option.

## Phase 3B.2 portfolio publication and revocation

Apply the additive portfolio migration after backup/review and before serving the new routes. Do not seed fake client collections. Upload and record client permission in the existing private library, create a category, save a draft and preview privately before an Admin publishes it. APP_URL must be the correct HTTPS canonical origin for absolute SEO, image and sitemap URLs. The sitemap is served dynamically at `/sitemap.xml`; submit it through the owner's search tooling after deployment.

Public derivatives are served only through `/photographs/{media}/{variant}`. The PublicMediaAccess resolver checks an actual approved/visible portfolio owner, its real media attachment and registry reference. Approval alone or an orphan reference grants nothing. A visible owner must be Published, due, in an active category, and have approved/nondeleted images with alt text for its cover, gallery and optional social image. Invalid/private/archived/revoked resources return 404; `master` and arbitrary variants are denied. Both masters and WebP files remain on the private disk: never expose that directory with storage:link, direct web-server aliases or CDN origins.

Successful portfolio listings, collection pages, historical-slug redirects, sitemap and public image responses send `Cache-Control: no-store, max-age=0`, `Surrogate-Control: no-store` and `Pragma: no-cache`. No ETag/conditional-304 shortcut bypasses policy checks. Unpublishing, archiving, category deactivation, deletion or media-approval revocation is evaluated on the next request, including old derivative URLs. Shared images can remain public through another visible owner; global withdrawal requires revoking image approval or withdrawing all owners.

Configure the reverse proxy/CDN to respect these headers and bypass caching for portfolio pages, sitemap and `/photographs/*`. Do not force edge/browser caching over this policy. If an earlier deployment has cached public derivatives, purge that cache as part of rollout; these application headers cannot erase already cached copies. No website can recall copies a visitor has already downloaded or captured. Public SEO crawler copies may also persist independently. These are delivery permissions, not DRM.

Scheduling is evaluated at query time; keep the server clock correct. Publication inputs/display are MYT and database timestamps are UTC. No additional queue or cron is required. The existing media-processing/backup requirements remain unchanged. Keep paired database/private-volume backups; collection deletion or rollback never erases original photographs.

SQLite competing-edit protection is tested in separate PHP processes. Validate row-lock/deadlock handling and proxy cache behaviour on the chosen production database/infrastructure before release. No hosted CI or production-engine result is inferred from local validation.

Portfolio browser QA: use isolated database/private storage on port 8003, synthetic Editor/Admin accounts and an active QA Weddings category with at least two approved photographs with alt text. Set PORTFOLIO_TEST_PASSWORD, optionally PORTFOLIO_TEST_URL/PLAYWRIGHT_MODULE/CHROMIUM_PATH/PORTFOLIO_SCREENSHOT_DIR, and run `node tests/Browser/portfolio-cms.cjs`. The test creates/publishes/unpublishes a synthetic collection and exercises category creation/deletion; never use real client records. The older public/media browser runners now support both an empty CMS listing and existing library images without deleting unrelated fixtures.


## Phase 3B.3 wedding story release

After backup/release approval, apply additive migration `2026_11_06_400000_create_wedding_stories` before serving the new story routes, build assets and clear/rebuild application/view caches as appropriate. No new application dependency or worker is required. Preserve the existing private volume and media ingestion/runtime limits. The migration has no fake story/client seeds. Rollback loses story/block/category/slug content and real story references while preserving original media and portfolio/business records; restore paired backups rather than assuming rollback can recover editorial work.

Extend proxy/CDN cache bypass to `/stories`, its query variants and `/stories/*`, alongside `/portfolio*`, `/photographs/*` and `/sitemap.xml`. Successful public story pages/listings/redirects use no-store, max-age=0, Surrogate-Control and Pragma headers. Private previews require staff authentication, noindex and private no-store. Honour these headers at every cache layer and purge pre-existing cached content when necessary. Withdrawal is evaluated on the next request; already downloaded images and third-party/crawler copies cannot be recalled.

PublicMediaAccess checks a real currently visible story attachment and matching story-FK registry reference, or a legitimate portfolio owner. Image approval alone is insufficient. Story visibility requires supported blocks, Admin content approval, active category, due Published/Scheduled status and approved/nondeleted images with alt text. Withdrawing a story/association must not alter portfolio publication or duplicate its files. Revoking image approval withdraws all owners depending on it; otherwise shared photographs may remain public through another visible owner. Masters remain private with no download route.

Keep the server clock synchronized; the MYT publication form stores UTC and visibility is query based. Review approved client content, privacy fields, free copy, URL slugs, alt text and sharing images before live publication. Validate canonical APP_URL, sitemap discovery, social previews and crawler behaviour on the actual HTTPS site. Staff creator identity stays private unless intentionally entered as public attribution.

Video URLs are parsed without remote fetching and converted to fixed YouTube privacy-enhanced/Vimeo dnt embeds. No player iframe is activated until visitor consent. Provider availability, actual playback and provider cookies/network behaviour still need live deployment checks; the browser suite mocks the allowed frame request and never plays a real film. If a deployment has a CSP, allow only the intended player hosts in frame-src after review.

Wedding Stories browser QA: use a fresh isolated SQLite database/private volume on port 8004, synthetic `editor@example.test` and `admin@example.test` accounts, active QA Stories and QA Weddings categories, three approved synthetic photographs and a published QA Linked Collection using only the first photograph. Set STORY_TEST_PASSWORD, optionally STORY_TEST_URL/PLAYWRIGHT_MODULE/CHROMIUM_PATH/STORY_SCREENSHOT_DIR; run `node tests/Browser/wedding-stories.cjs`. This creates/publishes/withdraws a synthetic story, tests all nine blocks and must never point at real records. For the separate portfolio regression, provide two additional newest synthetic images with no other visible owners: that runner specifically checks exclusive-image withdrawal. Shared-owner behaviour is independently covered in PHP and story browser tests.

Validate concurrency on the selected production database, proxy cache handling, real provider playback, physical touch devices and accessibility/performance before release. Local SQLite/Chromium results and GitHub PR creation do not imply deployment or hosted CI success. No mail, payment, notification, merge or deployment is part of this branch.


## Phase 3C.1 services and packages release

Review/merge/deployment remain owner controlled. Back up database and private media consistently before applying additive `2026_11_06_500000_create_services_packages_cms`, build assets and rebuild/clear caches as appropriate. No new application dependency, processing worker or scheduler is required. The local application SQLite database was backed up privately before its additive migration; browser fixtures use a different database and private volume. No live client content, accounts, offerings, prices or inclusions are seeded.

Set the correct HTTPS APP_URL and document root `public/`. Preserve private storage and extend existing cache bypass to `/services`, `/services/*`, `/packages`, `/packages/*` (including comparison/category/page queries), `/contact` and preselection queries, alongside the existing portfolio/story/image/sitemap rules. Successful public offerings and redirects use no-store/max-age=0, Surrogate-Control and Pragma; Contact also sends no-store. Private previews require staff login/noindex/private no-store. Withdrawal must be rechecked by the application on each request. Proxy/CDN override rules and already downloaded/third-party cached copies remain outside what application revocation can recall.

PublicMediaAccess checks actual service/package attachments plus the correct kind/owner ID and real offering FK. Its portfolio/story resolvers remain intact. Approval alone and orphan references are insufficient. All selected images need approval and alt text; revoking any withdraws the whole offering. Withdrawing an offering leaves legitimate shared images and other owners intact. Masters remain private without download endpoints. Use the same GD/WebP/EXIF/upload/backup requirements as earlier phases.

Prices are independently entered MYR/SGD DECIMAL(10,2) values. Verify amounts, business wording, visibility, image permissions and legal terms before publication. Exact/starting display and snapshots use decimal text; hidden/quotation configured prices never enter public metadata/comparison or snapshots. No exchange conversion, automatic final quote, availability promise, booking confirmation, payment or outbound communication is enabled.

Enquiry migration fields are nullable and do not change existing service/preferred-package strings. Current visible typed IDs and service/package membership are revalidated transactionally; the stored server snapshot preserves the customer's displayed selection through future edits/deletion. Back up and restrict access to this customer history. Rollback deletes new selection snapshots/relations and new CMS data while retaining earlier customer/business/media/portfolio/story rows/files, so preserve/restore history from paired backups if needed.

For browser QA, use an isolated database/private volume on port 8005, synthetic Admin/Editor accounts and active QA Services, QA Packages, QA Weddings and QA Stories categories. The story regression creates QA Wedding Story linked to QA Linked Collection. Before the Services/Packages runner, add two newest approved synthetic photos that no other visible owner uses. Set OFFERING_TEST_PASSWORD and optional OFFERING_TEST_URL/PLAYWRIGHT_MODULE/CHROMIUM_PATH/OFFERING_SCREENSHOT_DIR; run `node tests/Browser/services-packages.cjs`. It creates/mutates offerings/add-ons, submits one synthetic enquiry and checks historical pricing. Add two further exclusive photos before the portfolio withdrawal regression. Never run mutation suites against real clients or photographs; remove only their own isolated fixtures afterward.

Production database-engine decimal/locking behaviour, proxy/cache configuration, canonical/social crawler results, physical devices and full accessibility/performance audits still require deployment-specific verification. New SQLite tests cover two independent offering-edit races and preservation on rollback; they do not imply production-engine validation. Broader Phase 3C.2/3C.3/settings/notifications work is outside this milestone.
