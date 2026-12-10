# Daz — CDC PPC staging deployment

Deploy the PPC commit supplied in the handoff from **ambercouch/CDC-2018**, branch **development**. This source preparation does not deploy Cloudways or production. All PPC changes are in one commit based on the then-current remote development tip; the unrelated local chevron commit and dirty files are excluded.

## Cloudways steps

1. Confirm the intended **staging application**, hostname and existing Deployment via Git configuration. `.ambercouch/cloudways-deploy.json` is absent: the Cloudways application/repository/path contract is unverified. Verify the configured repository is `ambercouch/CDC-2018`, branch is `development`, and deployment path points to the active CDC2014 theme. Do not infer a path from this repository or change the application to production.
2. Take private backups of the affected theme paths and targeted records, and note which feature files were absent. Preserve the existing theme's ignored generated assets and dependencies; do not replace the whole theme with a bare clone or run `git clean`.
3. Use the existing staging **Deployment via Git** workflow. Confirm the deployed commit equals the supplied PPC commit (or explicitly review any later commits). Verify delivery of `lib/ac-inuk.php`, `lib/ac-ppc.php`, `templates/ppc.php`, `assets/css/ppc.css`, and both files needed for migration: `scripts/ppc/install.php`, `scripts/ppc/new-patients.html`.
4. Verify PHP 8.3 and Contact Form 7 are available. The feature requires no new plugins, packages or build. Check the two existing image files below and published service/team/policy/contact pages. Verify the destination's unique published **Landing page form** routing privately. Configure a staging mail sink before testing submissions, and ensure local-environment flags are not mistakenly enabled in staging.
5. Via SSH, change to the **verified WordPress webroot** (the directory containing `wp-load.php`). Run the guarded dry-run and migration below. Run one installer at a time; retain the returned destination record IDs in the release record. Do not import, synchronise or replace a database.
6. Purge authorised page/object/CDN/minification caches. Validate cache MISS and HIT, CF7/Smush behaviour and the full page before announcing completion. Production requires separate authorisation.

## Database commands

Replace the hostname placeholder with the independently verified staging hostname, without scheme or path. Commands are run from the WordPress webroot; set `--path` explicitly if WP-CLI is run elsewhere. The source form title lookup must have one exact published match; if its verified title differs, set `CDC_PPC_SOURCE_FORM_TITLE` to that title instead of supplying any local ID.

```sh
CDC_STAGING_HOST='REPLACE_WITH_VERIFIED_STAGING_HOST'

# No-write preflight: checks destination, source form, required pages/media and CF7 config.
CDC_PPC_EXPECTED_HOST="$CDC_STAGING_HOST" CDC_PPC_DRY_RUN=1 \
  wp eval-file wp-content/themes/CDC2014/scripts/ppc/install.php

# Create only the marked campaign/form and their bootstrap metadata; refresh rewrites.
CDC_PPC_EXPECTED_HOST="$CDC_STAGING_HOST" \
  wp eval-file wp-content/themes/CDC2014/scripts/ppc/install.php

# Repeat: same IDs, existing destination content/form configuration preserved.
CDC_PPC_EXPECTED_HOST="$CDC_STAGING_HOST" \
  wp eval-file wp-content/themes/CDC2014/scripts/ppc/install.php
```

The installer aborts on missing/ambiguous prerequisites or conflicts instead of overwriting records. Reruns preserve edits to campaign content/title/excerpt and form configuration. A dry-run does not create posts, metadata or rewrite rules. The actual installer refreshes rewrite rules. No source CF7 form, existing page, menu, submission or organic SEO option is replaced. Keep any real submissions during rollback.

## Assets outside Git

No new compiled assets, vendor files, npm installation or Gulp build are required. The tracked `assets/css/ppc.css` is the served stylesheet. Preserve existing `style.css`, `dist/`, `assets/images/defs.svg`, `node_modules/` and `assets/vendor/` needed by the rest of the site.

These reused media are outside the theme repository. If absent on staging, copy only the missing file from the approved CDC local project, retaining its path. Do not overwrite an existing different image without reviewing it. The installer stops if either file is missing.

| Relative to WordPress webroot | SHA-256 of approved local file |
| --- | --- |
| `gallery/cathedral-dental-clinic/cathedral-dental-clinic_01.jpg` | `b3a1141934e7c6d29b1eb614396bea1b22d05bf70c2951f9e0586b77f12450fd` |
| `wp-content/uploads/2018/02/CDC-logo-alpha.png` | `300a8679706282b47857f3186d09867fc3a9ed2eb3d14646d6d45399786de4fa` |

## Post-deployment validation

- `/lp/new-patients/` returns 200 with the approved full desktop/mobile design, images, one H1, correct metadata, telephone links and working outgoing links. Compare with DDEV and capture full-page screenshots. Check keyboard access, labels and console/network errors.
- Form validates empty fields/email/acceptance; with a test mailbox, success shows confirmation and emits exactly one native `wpcf7mailsent`. Confirm intended mail delivery and Flamingo behaviour, and no impact on existing forms/pages. Do not run the local submission test script against staging.
- Confirm `noindex, follow` in HTML and HTTP header; exclude campaign from active XML sitemaps, menus, breadcrumbs and automated listings. Confirm eventual public destination permits AdsBot through robots/WAF and authentication. Keep normal staging access protection until explicitly preparing a public campaign URL.
- In GTM Preview/Tag Assistant, check consent accepted/declined, GA4 measurement, existing Ads conversion listener recognition of the NEW form ID/URL, one conversion per success, no conversion on invalid submissions, no duplicate form events, and telephone/Google forwarding-number replacement. Ensure no contact details or medical data are sent to analytics/ads. Use the approved testing workflow to avoid production conversions. GTM or Ads changes need separate authorisation.
- Recheck cache MISS/HIT and optimisation plugins, especially logo dimensions, hero loading, CF7/reCAPTCHA and number replacement. Confirm no local CSP/mail-suppression/anti-spam bypass is active remotely.

## Outstanding dependencies

Cloudways application/path and configured deployment contract need verification. Destination mail routing/SMTP, source form title, required published page paths and media must be present. GTM contents, real consent controls, GA4/Ads/forwarding-number behaviour were not verifiable from the local source and require staging checks. DDEV content was approved for staging; clinic pricing/hours/access/privacy/testimonial details should be current before an advertising launch.

Rollback: unpublish the newly created marked campaign first; remove its new marked CF7 form only if unused. Restore the previous loader and backed-up files; remove feature files only where recorded as previously absent. Refresh rewrites and authorised caches. Preserve all other database content and any genuine enquiries. Do not restore an entire database.
