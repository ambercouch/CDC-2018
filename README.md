Underscores and Inuit

JavaScript build (run from this theme directory with Node 10.24.1):

```sh
source ~/.nvm/nvm.sh
nvm use 10.24.1
npm run build:scripts
# Equivalent existing Gulp task:
npx --no-install gulp scripts
# Build elsewhere without replacing the active bundle:
CDC_JS_OUTPUT=/tmp/cdc-main.js npm run build:scripts
```

`scripts/build-javascript.js` owns the ordered input list and uses the declared,
lockfile-pinned Terser 5.24.0. Remodal comes from `remodal/dist/remodal.js`
(version 1.1.1). No dependency installation is required on this existing checkout.
For a fresh setup run `npm ci --no-audit --no-fund` first. Use npm / `package-lock.json`
as the build source of truth: the legacy `yarn.lock` still describes Remodal
0.6.3 and is not the supported build lockfile. Generated `dist/` assets remain
ignored and must be included explicitly in any future deployment.

Contextual service navigation
-----------------------------

The English Implant Denture and TMJ Syndrome pages retain their original parents,
content and clean URLs. Four menu/target pairs gain a `service_context` query before
`#main`: Prosthodontics/Implant Denture, Implants/Implant Denture,
Facial Aesthetics (Botox menu)/TMJ, and General Dentistry/TMJ. All other links keep
existing behaviour. The separate `/facial-aesthetics/botox/tmj/` page is untouched.

`lib/ac-service-navigation.php` resolves English pages by full path and menus by
slug, checks the existing registered primary-sidebar widgets, and restores only
the eligible widgets after Widget Logic has run. It never reads query context or
writes database values. Both eligible real menu groups occur in identical base
HTML. CSS and a blocking head script select the group before sidebar rendering.
Missing, invalid, array, duplicate or cross-service context falls back to the
parent group. No referrer, cookies or persistent storage are used. With JavaScript
disabled, parent menus remain expanded and usable even on mobile.

The context source `assets/js/service-context.js` builds to the ignored
`dist/js/service-context.js` alongside `dist/js/main.js`. The small scoped
`assets/css/service-context.css` is served directly. Context widgets use native
buttons, `aria-controls`, `aria-expanded` and `hidden` for collapsed menu lists;
other mobile menus are unchanged. The 800px breakpoint matches the theme.

Local regression checks (Node 24, shared browser tooling):

```sh
source ~/.nvm/nvm.sh
nvm use 24
node tests/service-navigation.cjs
# Optional: CDC_TEST_ORIGIN, CDC_TEST_OUTPUT, CDC_PLAYWRIGHT_PATH
```

The browser suite checks entry clicks, direct/invalid URLs, history, refresh,
new tabs, keyboard controls, responsive menus, no-JS fallback, clean canonical /
OG / schema URLs, unique managed IDs, `#main`, and repeated alternation using
exactly the same cached HTML bytes. It isolates third-party tracking/video while
retaining actual jQuery, fonts and reCAPTCHA. The existing `wp.customize` error is
recorded and excluded from the new-error assertion. Results and screenshots are
written under `/tmp/cdc-service-navigation-tests` by default. Read-only database
snapshots can be taken from the project root with:

```sh
ddev wp eval-file /var/www/html/web/wp-content/themes/CDC2014/tests/service-navigation-state.php
```

IDs in that snapshot helper are local observations; verify mappings before using
it elsewhere. No migration or Widget Logic changes are needed.

Deployment and cache verification checklist (not performed)
----------------------------------------------------------

- No database migration or Widget Logic changes are required. The Cloudways
  staging database is authoritative and must remain untouched, including Flamingo
  messages. Do not import, synchronise, restore or replace any database.
- Review the local diff separately from the recorded baseline. Back up the target
  theme, confirm its English page paths, menu slugs, widget assignments and
  Widget Logic. Do not duplicate or reparent pages.
- Build with Node 10.24.1 and the declared/locked dependencies. Include both ignored
  bundles (`dist/js/main.js` and `dist/js/service-context.js`), the new PHP/CSS,
  loader change and JavaScript source. Git alone does not include generated assets.
- Deploy to staging first only when authorised. Keep the selection script and
  its configuration blocking in the head, and the selection stylesheet before
  body paint. Inspect the delivered HTML after any Breeze/CDN combine, defer,
  delay or critical-CSS transformations; exclude these assets from those
  transformations if required, presenting exact setting changes before applying.
- Purge old page, minification, object and upstream/CDN caches through the
  authorised workflow. A late PHP cache header cannot fix an upstream cached
  response. Query-key isolation has not been established and is not required by
  this implementation.
- On confirmed cache MISS and HIT responses, alternate both contexts repeatedly
  for each clean target path, including invalid and missing context. Confirm both
  eligible groups exist in the HTML and that only the appropriate group appears
  without a wrong-menu flash. Test desktop/mobile, no-JS, keyboard, history,
  refresh, new tabs, all four entry links and one working `#main` target.
- Confirm content, parents, clean sitemap/OG/schema URLs and implant logo layout
  are unchanged. Verify query pages advertise the clean canonical. The existing
  two identical canonical tags are separate SEO debt; this feature adds no tags
  and disables no plugins. Canonicals are hints, not indexing guarantees.
- Check console/network errors with third-party services enabled. The existing
  `wp.customize` error, other mobile-menu visibility work and iPhone icon work
  remain outside this change. Re-run tests against staging and seek separate
  production authorisation; nothing here authorises deployment.

- For file-only rollback, back up the actual staging versions and record prior
  absence of all five runtime paths before release: `lib/ac-inuk.php`,
  `lib/ac-service-navigation.php`, `assets/css/service-context.css`,
  `dist/js/main.js` and `dist/js/service-context.js`. Restore the prior loader
  first, then the other backed-up files; remove only files recorded as absent
  before release. Purge page/minification/upstream caches and verify the prior
  navigation. Do not restore a database or replace the whole theme directory.
