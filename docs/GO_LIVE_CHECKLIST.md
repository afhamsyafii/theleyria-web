# Owner-controlled launch gate — NO-GO

13 November 2026 (MYT). Hostinger Premium is selected **but unpurchased**. `theleyria.com` is a candidate, not a verified available or owned domain. No external infrastructure, DNS, SMTP, live customer data or publication was changed. Completing local tests is not production authorisation.

## Required order and accountable decisions

| Gate | Evidence required | Responsible party | Current state |
| --- | --- | --- | --- |
| 1. Hosting suitability before purchase | Written confirmation of sustained CLI workers, automatic restart/supervision/monitoring, `pcntl`, minute cron, private sibling storage, root layout, quotas and exact DB engine/version | Owner + hosting operator/provider | **Blocked / unverified**; [matrix](HOSTING_COMPATIBILITY.md) |
| 2. Account/domain | Owner purchase decision, account/region/plan contract, domain registration/ownership and approved canonical origin | Owner | Not purchased/verified; no availability assertion |
| 3. Target-equivalent staging | Read-only CLI/web preflight, exact target DB version/SQL mode, disposable populated migration/locking/auth/media/queue/restore tests | Operator + engineer | MySQL 8.4 local evidence only; provider version unknown |
| 4. Release | Reviewed commit, PHP 8.2–8.4 CI, artifact/checksum/manifest, no-dev locked dependencies, assets, reviewed public-only layout | Reviewer + release operator | Local verification; actual host cutover not authorised |
| 5. Security/runtime | HTTPS/proxy trust, canonical redirects, secure sessions, private volumes/ACLs, key/config recovery, debug false, native array mail and false delivery fuse | Operator | No actual host evidence |
| 6. Operations/recovery | Supervisor restart/worker timeout, minute cron/locks, restricted logs/alerts, paired encrypted off-host backup + key recovery, measured restore/RPO/RTO | Named operator + owner | Provider solution/credentials/responsibilities not selected or tested |
| 7. Authentic content/legal | Checklist below, publication/permission review and business/legal sign-off | Owner | Pending; no fabricated content or automatic approval |
| 8. Human UAT | Physical devices + assistive technology + realistic approved copy/photo review | Owner + testers | Not performed; checklist below |
| 9. Separate launch decision | Written approval for exact release/origin/date, rollback responder, maintenance window, smoke/monitoring plan | Owner | **Not authorised by this task** |
| 10. Separate email decision | Approved provider/domain/SPF/DKIM/DMARC/sender/wording/test mailbox and explicit controlled send approval | Owner | No provider connected; live delivery stays false |

If Premium cannot meet a mandatory gate, reassess the plan before purchase. Do not replace supervised workers with an undocumented cron workaround or assume a Cloud-labelled plan grants daemon privileges. Do not put private application files in public_html to work around root restrictions.

## Authentic content and legal review

- [ ] Owner-approved real crew lineup photo: identities/permissions, image quality/crop/alt, approval separate from publication; no substitute real photo published by this phase.
- [ ] Every Portfolio/Wedding Story photograph, caption, name/date/venue and free prose has publication permission. Shared-media owners and withdrawal requests reviewed.
- [ ] Services/packages reflect current deliverables, dates, currencies, visible/quotation pricing and owner-approved terms; no fake prices or automatic booking promises.
- [ ] Testimonials are genuine and separately consented for text, identity and photo. Synthetic fixtures never leave isolated staging.
- [ ] Contact email, telephone/WhatsApp ownership, business name, operating location/service area, hours and legal entity details are correct. No placeholder business attributes/schema claims.
- [ ] Privacy Policy, Terms, Cookie Policy and retention/deletion process reflect actual processing, Malaysia/Singapore operations, processors, transfers, analytics/film consent and applicable requirements, reviewed by owner/adviser. Technical testing is not legal assurance.
- [ ] DB/backups/enquiry snapshots/private legal evidence/communication retention and redaction responsibilities approved. Third-party fonts/resources/film/analytics inventories and consent controls reviewed.
- [ ] Search Console/domain ownership/HTTPS/canonical sitemap approved only after actual origin exists; no indexing or verification claim from local tests.

## Human device / assistive technology UAT

Record tester, date, physical model, OS/browser/AT versions, fixture/content state and failures. Browser emulation does not substitute for these tasks.

- [ ] Physical iPhone Safari and Android Chrome: portrait/landscape, slow mobile connection, photo decode/crop, lightboxes, tap targets, menu/accordions/consent, contact validation/package preselection, WhatsApp handoff.
- [ ] Desktop Chrome/Firefox/Safari where available: keyboard-only menus/dialog focus/escape/return focus, editor ordering, 200% zoom/400% text/reflow, reduced motion.
- [ ] VoiceOver/Safari and NVDA/Firefox or Chrome: landmarks/headings, names/alt, form errors and announcements, accordions/dialog states, staff editors and notification controls.
- [ ] Contrast review of photograph overlays with authentic photos, focus states and all admin screens; zero automated homepage contrast findings is not complete WCAG conformance.
- [ ] Realistic, approved homepage content: repeat cold/warm mobile LCP/CLS and navigation interactions, confirm no clipping/overflow, then observe field data only after a separately approved launch. Previous lab spikes remain part of history.
- [ ] Owner signs off visually on the minimal text contrast corrections. Original photographic/DOM/performance/navigation/CMS contracts remain immutable.

## Go/no-go rule

Any unverified mandatory gate means **NO-GO**. Resolve hosting/worker/private-root and DB evidence first, then coherent backup/key recovery and operations, then content/legal/device approvals. Keep `COMMUNICATION_LIVE_DELIVERY=false`, `COMMUNICATION_TEST_TRANSPORT=false`, native/communications array mail and no provider credentials during prelaunch/rehearsals. A later email test or deployment requires separate explicit owner authorisation. Use [deployment](DEPLOYMENT_RUNBOOK.md), [restore](BACKUP_RESTORE_RUNBOOK.md) and [communication operations](COMMUNICATION_OPERATIONS.md); do not purchase, provision, register domains, change DNS or launch from this checklist automatically.
