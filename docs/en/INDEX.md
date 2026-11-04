Google Analytics Basics
================================================================================

Adds Google Analytics (GA4 / gtag.js) or Google Tag Manager to your website.
We use this module so that when Google upgrades its JS code
we can upgrade this module and thereby all our websites.

Installation
-----------------------------------------------

1. `composer require sunnysideup/googleanalyticsbasics`
2. Run `dev/build?flush=all`.
3. In the CMS go to **Settings > Analytics** and set:
   - **Tracking code**: `G-XXXXXXXXXX` (GA4) or `GTM-XXXXXXX` (Tag Manager). Validated and upper-cased on save.
   - **Type**: auto-detect (default), gtag.js or Tag Manager.
   - **Loading style**:
     - *Always*: load immediately.
     - *After page load*: load once the page has loaded and the browser is idle.
     - *On first interaction* (default): load on first scroll / mouse move / touch / key press,
       or after `interaction_fallback_ms` so non-interacting visitors are still counted.
   - **Do not track logged-in CMS users**.

The script is added automatically to the `<head>` (no template change needed).
It only runs on live sites (or any site with `?testanalytics` in the URL).

Config fallbacks
-----------------------------------------------

See `_config/googleanalytics.yml.example`. Values set in the CMS win over yml.
