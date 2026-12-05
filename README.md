# Silverstripe googleanalyticsbasics module
[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-googleanalyticsbasics.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-googleanalyticsbasics)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-googleanalyticsbasics/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-googleanalyticsbasics/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-googleanalyticsbasics/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-googleanalyticsbasics?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/googleanalyticsbasics/version)](https://packagist.org/packages/sunnysideup/googleanalyticsbasics)
[![License](https://poser.pugx.org/sunnysideup/googleanalyticsbasics/license)](https://packagist.org/packages/sunnysideup/googleanalyticsbasics)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/googleanalyticsbasics/d/monthly)](https://packagist.org/packages/sunnysideup/googleanalyticsbasics)


## TL;DR

Adds Google Analytics 4 (gtag.js) or Google Tag Manager to a Silverstripe website.
Everything is set in the CMS (Settings > Analytics), with yml config as a fallback.

We use this module so that when Google changes its JS snippet
we can upgrade this module and thereby all our websites.

### Contents

1. [Quick start](#quick-start)
2. [How it works](#how-it-works)
3. [CMS settings](#cms-settings)
4. [Loading styles](#loading-styles)
5. [Consent mode and cookie banners](#consent-mode-and-cookie-banners)
6. [Google Tag Manager](#google-tag-manager)
7. [Content-Security-Policy](#content-security-policy)
8. [Yml config](#yml-config)
9. [Template variables and methods](#template-variables-and-methods)
10. [Testing](#testing)
11. [Troubleshooting](#troubleshooting)
12. [Upgrading](#upgrading)


### Quick start

1. `composer require sunnysideup/googleanalyticsbasics`
2. Run `dev/build?flush=all`.
3. In the CMS go to **Settings > Analytics** and enter your tracking code
   (e.g. `G-XXXXXXXXXX`). Save.
4. Done. No template changes are needed for GA4.
   (For Tag Manager, also see [Google Tag Manager](#google-tag-manager).)

Tracking only runs on live sites. See [Testing](#testing) to try it elsewhere.


### How it works

The module has two extensions.

**`GoogleAnalyticsSiteConfigExtension`** (on `SiteConfig`)

- Adds the fields below to a new **Analytics** tab in Settings.
- Cleans up the tracking code on save: removes spaces and upper-cases it.
- Rejects invalid codes. The code is printed inside a `<script>` tag,
  so only `G-`, `GTM-`, `AW-`, `UA-` or `DC-` followed by letters / numbers is accepted.

**`GoogleAnalyticsSTE`** (on `ContentController`)

- After a page controller has initialised (`onAfterInit`) it works out the settings
  and renders `templates/Includes/Analytics.ss`.
- The result is added to the `<head>` with `Requirements::insertHeadTags()`.
  It is added once per request, so there is no need to add anything to your page template.
- Nothing is output if any of these is true:
  - the site is not live (and `?testanalytics` is not in the URL),
  - there is no valid tracking code,
  - the visitor is a logged-in CMS user and "Do not track logged-in CMS users" is on.

**Order in which settings are found**

For the code, type and loading style:

1. the value in the CMS (Settings > Analytics),
2. otherwise the yml config (`main_code`, `default_type`, `default_load_style`),
3. otherwise the built-in default (type: auto-detect, loading style: after page load).

**What the generated script does**

1. Creates `window.dataLayer` and `window.gtag()`.
2. If consent mode is on, sets consent to "denied" by default (restoring a saved "granted" choice).
3. Queues the standard `gtag('js', ...)` and `gtag('config', ...)` calls (or the GTM start event).
   Because these are queued on the dataLayer, anything you push before the library arrives
   is replayed when it does.
4. Loads the Google library (`gtag/js` or `gtm.js`) using a dynamically added async `<script>`,
   at the time chosen by the [loading style](#loading-styles).


### CMS settings

Go to **Settings > Analytics**.

| Field | What it does |
|---|---|
| **Tracking code** | `G-XXXXXXXXXX` (GA4) or `GTM-XXXXXXX` (Tag Manager). Leave empty to turn tracking off (the yml `main_code` is then used, if set). |
| **Type** | *Auto-detect* (default; `GTM-` codes use Tag Manager, everything else uses gtag.js), *Google Analytics 4 (gtag.js)* or *Google Tag Manager*. |
| **Loading style** | When to load the Google library. See [Loading styles](#loading-styles). |
| **Do not track logged-in CMS users** | Skips tracking for anyone who has CMS access. On for new sites. Note: an existing SiteConfig record keeps the value it had before the module was upgraded (off). |
| **Consent mode** | *Off*, *Advanced* or *Basic*. See [Consent mode](#consent-mode-and-cookie-banners). |
| **Debug mode** | gtag.js only. Adds `debug_mode: true` so hits show in GA4 DebugView. Turn off when finished. |


### Loading styles

The Google library is around 50-100KB. It is loaded async so it never blocks rendering,
but loading it later can improve performance scores (e.g. Lighthouse Total Blocking Time).
The trade-off is accuracy: the later it loads, the more very short visits can be missed.

| Style | When the library loads | Use when |
|---|---|---|
| **Always** | Immediately, with a `preconnect` hint to speed it up. | Accuracy matters most. |
| **After page load** (default) | Once the page has loaded and the browser is idle (`requestIdleCallback`, max 4 seconds; 2 second timer in browsers without it). | Good balance. Nearly all visitors are still counted. |
| **On first interaction** | On the first scroll, mouse move, touch, click or key press. A fallback timer (`interaction_fallback_ms`, 3.5 seconds by default) loads it anyway so visitors who never interact are still counted. | Performance matters most. Very short visits may be missed. |

For *After page load* and *On first interaction* a `dns-prefetch` hint is added instead of `preconnect`.


### Consent mode and cookie banners

Use this if you have a cookie banner and want to follow [Google Consent Mode v2](https://developers.google.com/tag-platform/security/guides/consent).

| Mode | Behaviour |
|---|---|
| **Off** (default) | No consent handling. |
| **Advanced** | The library loads as normal, but `ad_storage`, `ad_user_data`, `ad_personalization` and `analytics_storage` are denied until the visitor consents. Google then models the missing data. |
| **Basic** | Nothing is loaded at all (no requests to Google) until the visitor consents. |

Connect your cookie banner by calling this in JavaScript:

```js
window.gaConsent(true);   // visitor accepted
window.gaConsent(false);  // visitor declined or withdrew consent
```

- The choice is saved in the browser (`localStorage`, key `ga_consent`),
  so on later pages consent is applied straight away.
- In *Basic* mode, `gaConsent(true)` loads the library immediately. On later visits
  with saved consent it loads at the normal time for the chosen loading style.
- `gaConsent` is defined by the inline script, which may load after your banner script.
  Either call it from a click handler (not at page start), or check that it exists:
  `window.gaConsent && window.gaConsent(true)`.
- This module does not provide a cookie banner. It only exposes `gaConsent`.


### Google Tag Manager

Use a `GTM-XXXXXXX` code (type: auto-detect or Google Tag Manager).

Google also asks for a `<noscript>` fallback straight after the opening `<body>` tag.
Add this to your Page template:

```html
<body class="$BodyClass">
    $GANoScript
```

It outputs nothing for GA4, when tracking is off and in *Basic* consent mode,
so it is safe to leave in place.

Debug mode does not apply to Tag Manager. Use GTM's own preview mode.


### Content-Security-Policy

If you send a `Content-Security-Policy` header that blocks inline scripts, the module can add a nonce
to its inline script and to the script it injects.

- **Static nonce:** set `csp_nonce` in yml (see below). Only use this if the nonce does not change per request.
- **Per-request nonce (recommended):** add an extension to `ContentController`:

```php
public function updateGANonce(&$nonce): void
{
    $nonce = $this->getOwner()->MyNonce();
}
```

Only base64 characters (`A-Z a-z 0-9 + / = _ -`) are accepted. Anything else is ignored.
Remember to allow `https://www.googletagmanager.com` and `https://*.google-analytics.com` in your policy.


### Yml config

The CMS settings win. The yml values are fallbacks, used when a field is empty. See `_config/googleanalytics.yml.example`.

```yaml
Sunnysideup\GoogleAnalyticsBasics\GoogleAnalyticsSTE:
  main_code: 'G-XXXXXXXXXX'          # used if no code is set in the CMS
  default_type: 'auto'               # auto | gtag | gtm
  default_load_style: 'idle'         # always | idle | interaction
  interaction_fallback_ms: 3500      # "interaction" style: load anyway after this long. 0 = never.
  csp_nonce: ''                      # static CSP nonce (see above)
```

Note: new SiteConfig records are created with `auto` and `idle` already filled in,
which then take priority over `default_type` and `default_load_style`.
Those two yml values only apply to records where the field is empty
(e.g. a SiteConfig that existed before the module was added).


### Template variables and methods

Available on the page controller (and therefore in page templates):

| Method | Returns |
|---|---|
| `GAMainIsOn` | Is tracking allowed for this request (live or `?testanalytics`, and not an excluded CMS user)? |
| `GAMainCode` | The validated tracking code, or an empty string. |
| `GAMainType` | `gtag`, `gtm` or an empty string. |
| `GAMainLoadStyle` | `always`, `idle` or `interaction`. |
| `GAConsentMode` | `off`, `advanced` or `basic`. |
| `GANoScript` | The GTM `<noscript>` snippet (see above). |
| `InsertGoogleAnalyticsAsHeadTag` | Adds the script to the head. Called automatically. Safe to call again. |

There are also helpers used by the template: `GAIsGtm`, `GALoadAlways`, `GALoadIdle`,
`GALoadInteraction`, `GAConsentOn`, `GAConsentBasic`, `GADebug`, `GANonce`,
`GAPreconnect`, `GAInteractionFallbackMs`.

Templates (override them in your theme at `templates/Includes/`):

- `Analytics.ss`: the head snippet.
- `AnalyticsNoScript.ss`: the GTM noscript snippet.
- `AnalyticsGTag.ss`: legacy; simply includes `Analytics`.


### Testing

Tracking is off unless the site is in live mode. To try it on dev / test, add `?testanalytics` to the URL:

    https://mysite.test/?testanalytics

View the page source and look for `<!-- Google tag (...) -->` in the `<head>`.
The comment shows the type, loading style and consent mode in use.

Notes:

- If "Do not track logged-in CMS users" is on, you will not see the script while logged in to the CMS.
  Use a private window.
- `?testanalytics` also works on the live site.
- To see data arrive in Google, turn on **Debug mode** (gtag.js) and open GA4 > Admin > DebugView.
  Hits sent with `?testanalytics` from a dev site are real hits, so use a test property if you can.


### Troubleshooting

| Problem | Check |
|---|---|
| Nothing in the page source | Is the site live (or is `?testanalytics` in the URL)? Is a valid code set in the CMS or yml? Are you logged in to the CMS with "Do not track logged-in CMS users" on? Flush (`?flush=all`) after changing yml. |
| Code is rejected in the CMS | It must look like `G-XXXXXXXXXX` or `GTM-XXXXXXX` (letters and numbers only). |
| "Unknown column ... GoogleAnalytics..." | Run `dev/build?flush=all` after installing or upgrading. |
| No data in GA | Interaction style: wait at least `interaction_fallback_ms`. Basic consent mode: nothing loads until `gaConsent(true)`. Ad blockers block Google's scripts. Check DebugView. |
| `window.gaConsent is not a function` | The inline script has not run yet (or tracking is off / consent mode is off). See the note under [Consent mode](#consent-mode-and-cookie-banners). |
| Script blocked by CSP | See [Content-Security-Policy](#content-security-policy). |


### Upgrading

- The old `use_simple`, `use_gtag` and `main_site_name` config options, `AnalyticsSimple.ss`
  and the legacy jQuery `trackDownloads.js` (old `_gaq` code) are gone.
  Downloads and outbound link clicks are measured by GA4 "enhanced measurement" (enable it in the GA4 data stream settings).
- If you used `<% include Analytics %>` in your template, remove it. The script is now added to the head automatically.
- Existing `main_code` yml values keep working as a fallback.
- Run `dev/build?flush=all` after upgrading to add the new SiteConfig fields.


## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/googleanalyticsbasics
```

### Configuration



In the `_config` folder you will find the `googleanalyticsbasics.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `googleanalyticsbasics.yml.example` files into your
`app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.  

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
