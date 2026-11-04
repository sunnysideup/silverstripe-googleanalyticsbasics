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
     - *After page load* (default): load once the page has loaded and the browser is idle.
     - *On first interaction*: load on first scroll / mouse move / touch / click / key press,
       or after `interaction_fallback_ms` so non-interacting visitors are still counted.
   - **Do not track logged-in CMS users**.
   - **Consent mode**: *Off*, *Advanced* (script loads, storage denied until consent) or
     *Basic* (nothing loads until consent). Connect your cookie banner by calling
     `window.gaConsent(true)` on accept and `window.gaConsent(false)` on decline / withdraw.
     The choice is stored in `localStorage` (`ga_consent`).
   - **Debug mode** (gtag.js only): sends hits to GA4 DebugView.

Extras
-----------------------------------------------

- **Preconnect / dns-prefetch** hints are added automatically (preconnect only for the *Always* style).
- **Google Tag Manager `<noscript>` fallback**: add `$GANoScript` straight after the opening `<body>` tag in your Page template.
  It outputs nothing for GA4.
- **Content-Security-Policy nonce**: set the `csp_nonce` config, or implement `updateGANonce(&$nonce)` in an
  extension of `ContentController` to supply a per-request nonce.
- Downloads and outbound clicks are measured by GA4 "enhanced measurement" (enable it in GA4); the old
  jQuery `trackDownloads.js` has been removed.

The script is added automatically to the `<head>` (no template change needed).
It only runs on live sites (or any site with `?testanalytics` in the URL).

Config fallbacks
-----------------------------------------------

See `_config/googleanalytics.yml.example`. Values set in the CMS win over yml.
