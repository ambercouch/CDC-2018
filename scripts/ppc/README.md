# CDC new private patient PPC landing page

Approved local review: https://cathedraldentalclinic.ddev.site/lp/new-patients/

See [DEPLOYMENT.md](DEPLOYMENT.md) for Daz's staging handoff, guarded migration commands, dependencies and rollback. No Cloudways deployment or Google Ads change is part of this source preparation.

## Source and dependencies

- `lib/ac-inuk.php`: loads `lib/ac-ppc.php`.
- `lib/ac-ppc.php`: isolated `cdc_ppc` content type at `/lp/`, template selection, robots/sitemap rules, directly served stylesheet, CF7 shortcode and local-only safeguards.
- `templates/ppc.php`: reusable simplified branded shell; footer links use site-relative paths, with no WordPress page IDs.
- `assets/css/ppc.css`: tracked, directly served CSS. No compilation or new dependency is required. Existing page content, menus and organic SEO settings are untouched.
- `scripts/ppc/new-patients.html`: initial approved campaign copy. After creation the destination WordPress editor is authoritative; reruns preserve its copy.
- `scripts/ppc/install.php`: selective bootstrap, exact destination-host guard, dry-run, unique source-form title lookup, collision checks, CF7 configuration validation and destination-generated record IDs.
- `tests/ppc/`: local integration, environment-boundary and browser tests.

Runtime: existing CDC2014 theme, PHP 8.3 / WordPress, Contact Form 7 (tested 6.2.2), existing GTM container and site integrations. No npm/Composer package changes. The old theme JS bundle is not required by this page; WordPress's bundled jQuery serves plugin dependencies on PPC requests. Existing theme generated assets remain necessary for the rest of the site and must be preserved.

Two existing, unversioned media files must already exist at the destination or be copied selectively: `/gallery/cathedral-dental-clinic/cathedral-dental-clinic_01.jpg` and `/wp-content/uploads/2018/02/CDC-logo-alpha.png`. The installer checks them before writing. Media fingerprints are recorded in the handoff.

## Database behaviour

The installer creates a marked `cdc_ppc` post and dedicated CF7 form using destination-generated IDs. `_cdc_ppc_campaign`, `_cdc_ppc_form`, `_cdc_ppc_form_id` and `_yoast_wpseo_meta-robots-noindex` tie them together. It copies destination mail routing from exactly one published form titled **Landing page form**, replacing subject/body/Reply-To for the short enquiry fields and disabling the second mail. An explicit title override is available for a verified destination. There are no local page/form IDs in runtime code or migration defaults.

Reruns preserve existing campaign content/title/excerpt and existing form configuration, add only missing bootstrap metadata, and refresh rewrite rules. Conflicting mappings, ambiguous source forms, missing pages/media or unmarked/unpublished slug collisions stop the script. It does not alter the source CF7 form, existing pages, menus, settings or submissions. Run one migration process at a time. If creation is interrupted, a marked form may remain; a rerun reuses it. Never import a database dump or replace destination records with a local export.

Local observations: campaign ID 69884 / form ID 69883. These are documentation only, not deployment inputs.

## Safety and tracking

Local detection uses `IS_DDEV_PROJECT`, WordPress environment type `local`, or the configured `home_url()` host ending `.ddev.site`; it does not trust request query parameters or HTTP Host headers. Only marked PPC forms get local mail/storage suppression and anti-spam bypass, including REST submissions. On local PPC pages, CSP blocks external requests; GTM is omitted, injected MonsterInsights/Matomo output and Smush CDN transforms are suppressed, and reCAPTCHA scripts are dequeued. Staging/production do not receive these local overrides. Local safety settings are not stored as deployable form options.

The migration validates a clone with `skip_mail` removed so local suppression cannot hide mail errors. Only the expected production-sender-versus-DDEV-domain check is excluded locally; full CF7 validation runs remotely. No real email is sent by migration or local browser tests.

Native CF7 `wpcf7mailsent` and standard telephone links are retained without a new conversion bridge or data-layer form values. GTM contents, consent behaviour, GA4 tags, Ads conversion triggers and Google forwarding-number replacement require destination validation. Existing tags must recognise the new destination-generated form ID and `/lp/` URL and must not duplicate conversions or capture contact/medical details.

## Tests

From the DDEV project root:

```sh
ddev wp eval-file /var/www/html/web/wp-content/themes/CDC2014/tests/ppc/migration.php
ddev exec php web/wp-content/themes/CDC2014/tests/ppc/environment.php ddev
ddev exec php web/wp-content/themes/CDC2014/tests/ppc/environment.php local
ddev exec php web/wp-content/themes/CDC2014/tests/ppc/environment.php staging
ddev exec php web/wp-content/themes/CDC2014/tests/ppc/environment.php production
```

From the theme directory:

```sh
source ~/.nvm/nvm.sh
nvm use 24
node tests/ppc/enquiry.mjs
node tests/ppc/exclusions.mjs
node tests/ppc/inspect.mjs
```

Browser tests default to the approved DDEV URL and `/tmp/cdc-ppc` output, creating that directory automatically. Optional `CDC_PPC_TEST_ORIGIN`, `CDC_PPC_TEST_OUTPUT` and `CDC_PLAYWRIGHT_PATH` override local tooling locations. HTTPS `.ddev.site` hosts are enforced: do not adapt the submission tests to a live mailbox. Migration integration fixtures use fresh IDs in a rolled-back local transaction. Standalone boundary tests verify DDEV/local suppression versus staging/production and preserve ordinary forms.

On 10 December 2026: fresh migration creation, no-write dry-run, idempotence, content preservation, wrong-host/missing-source/conflicting-mapping rejection and local safety tests passed. The approved local campaign also passed dry-run/rerun with the same IDs. PHP syntax passed. Form required fields, invalid email, acceptance, AJAX success and exactly one native success event passed. No console/JS/network/HTTP errors or external requests; no local mail delivery or Flamingo storage (record count remained 8,057). All content/form links returned 200. Images and input labels passed targeted checks; keyboard skip link worked; widths 320/390/768/1440 had no overflow. These are targeted accessibility checks, not a formal WCAG audit.

Robots meta/header are `noindex, follow`; local AdsBot returns 200. The active `/sitemap.xml`, `/page-sitemap.xml` and `/ac_corp_client-sitemap.xml` omit the campaign. No menu record, normal `get_pages()` listing or homepage link. Alternate core/Yoast sitemap indexes return pre-existing 404s. An unthrottled local load was about 0.23 seconds / 0.59 MB, not a production benchmark.

The original local legacy Gulp styles check passed with an existing autoprefixer grid warning. PPC CSS is directly served; this release does not require root `style.css`, `dist/`, `defs.svg` or a JS rebuild. Do not ship local ignored build output or unrelated chevron assets as part of PPC deployment.

## Approved content evidence

Rewritten from local approved About, Oral Examinations, Price Guide, Contact Details and Opening Times content: established 1968; examination £52; 166 Cathedral Road, Pontcanna, Cardiff CF11 9JD; 029 2038 2671; Mon–Thu 08:15–17:00, Fri 08:15–16:00, weekends closed. The Jake Young testimonial is an exact approved public comment from the existing Testimonials page. No award, NHS availability, guaranteed response-time, appointment or accessibility claim was invented.

DDEV content has been approved for staging. At campaign launch, confirm current examination pricing/additional imaging charges, opening hours, parking/access arrangements, privacy wording and paid-campaign testimonial use with the clinic. Live tracking and consent checks remain outstanding.
