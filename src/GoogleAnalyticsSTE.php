<?php

namespace Sunnysideup\GoogleAnalyticsBasics;

use SilverStripe\CMS\Controllers\ContentController;
use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Config;
use SilverStripe\Core\Extension;
use SilverStripe\ORM\FieldType\DBHTMLText;
use SilverStripe\Security\Permission;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\View\Requirements;

/**
 * Class \Sunnysideup\GoogleAnalyticsBasics\GoogleAnalyticsSTE
 *
 * Settings come from the SiteConfig (Settings > Analytics) and fall back to
 * the yml config (main_code, default_type, default_load_style).
 *
 * @property ContentController|GoogleAnalyticsSTE $owner
 */
class GoogleAnalyticsSTE extends Extension
{
    /**
     * Fallback code, used when none is set in the CMS.
     */
    private static ?string $main_code = null;

    /**
     * Fallbacks, used when not set in the CMS.
     */
    private static string $default_type = GoogleAnalyticsSiteConfigExtension::TYPE_AUTO;

    private static string $default_load_style = GoogleAnalyticsSiteConfigExtension::LOAD_IDLE;

    /**
     * For the "interaction" load style: load anyway after this many milliseconds
     * so visitors who do not interact are still counted. Set to 0 to disable.
     */
    private static int $interaction_fallback_ms = 3500;

    /**
     * Nonce for a Content-Security-Policy. Better still: set it dynamically
     * by implementing updateGANonce(&$nonce) in an extension of ContentController.
     */
    private static ?string $csp_nonce = null;

    protected static $inserted = false;

    public function GAMainIsOn(): bool
    {
        if (isset($_GET['testanalytics'])) {
            return true;
        }
        if (!(Director::isLive())) {
            return false;
        }
        if ($this->siteConfigValue('GoogleAnalyticsExcludeCmsUsers', true) && Permission::check('CMS_ACCESS')) {
            return false;
        }

        return true;
    }

    public function GAMainCode(): string
    {
        $code = GoogleAnalyticsSiteConfigExtension::normalise_code(
            (string) $this->siteConfigValue('GoogleAnalyticsCode', '')
        );
        if ($code === '') {
            $code = GoogleAnalyticsSiteConfigExtension::normalise_code(
                (string) Config::inst()->get(GoogleAnalyticsSTE::class, 'main_code')
            );
        }

        // the code is output inside a script tag, so never output anything unexpected.
        return GoogleAnalyticsSiteConfigExtension::is_valid_code($code) ? $code : '';
    }

    /**
     * 'gtm'  => Google Tag Manager container (GTM-XXXXXXX)
     * 'gtag' => GA4 / gtag.js (G-XXXXXXX, also AW-, UA-, DC-)
     * ''     => no / invalid code
     */
    public function GAMainType(): string
    {
        $code = $this->getOwner()->GAMainCode();
        if ($code === '') {
            return '';
        }
        $type = (string) $this->siteConfigValue('GoogleAnalyticsType', '');
        if (!$type) {
            $type = (string) Config::inst()->get(GoogleAnalyticsSTE::class, 'default_type');
        }
        if ($type === GoogleAnalyticsSiteConfigExtension::TYPE_GTM || $type === GoogleAnalyticsSiteConfigExtension::TYPE_GTAG) {
            return $type;
        }

        return str_starts_with($code, 'GTM-') ? GoogleAnalyticsSiteConfigExtension::TYPE_GTM : GoogleAnalyticsSiteConfigExtension::TYPE_GTAG;
    }

    /**
     * 'always' | 'idle' | 'interaction'
     */
    public function GAMainLoadStyle(): string
    {
        $style = (string) $this->siteConfigValue('GoogleAnalyticsLoadStyle', '');
        if (!$style) {
            $style = (string) Config::inst()->get(GoogleAnalyticsSTE::class, 'default_load_style');
        }
        $valid = [
            GoogleAnalyticsSiteConfigExtension::LOAD_ALWAYS,
            GoogleAnalyticsSiteConfigExtension::LOAD_IDLE,
            GoogleAnalyticsSiteConfigExtension::LOAD_INTERACTION,
        ];

        return in_array($style, $valid, true) ? $style : GoogleAnalyticsSiteConfigExtension::LOAD_IDLE;
    }

    public function GAInteractionFallbackMs(): int
    {
        return max(0, (int) Config::inst()->get(GoogleAnalyticsSTE::class, 'interaction_fallback_ms'));
    }

    public function GALoadAlways(): bool
    {
        return $this->getOwner()->GAMainLoadStyle() === GoogleAnalyticsSiteConfigExtension::LOAD_ALWAYS;
    }

    public function GALoadIdle(): bool
    {
        return $this->getOwner()->GAMainLoadStyle() === GoogleAnalyticsSiteConfigExtension::LOAD_IDLE;
    }

    public function GALoadInteraction(): bool
    {
        return $this->getOwner()->GAMainLoadStyle() === GoogleAnalyticsSiteConfigExtension::LOAD_INTERACTION;
    }

    /**
     * 'off' | 'advanced' | 'basic'
     */
    public function GAConsentMode(): string
    {
        $mode = (string) $this->siteConfigValue('GoogleAnalyticsConsentMode', '');
        $valid = [
            GoogleAnalyticsSiteConfigExtension::CONSENT_ADVANCED,
            GoogleAnalyticsSiteConfigExtension::CONSENT_BASIC,
        ];

        return in_array($mode, $valid, true) ? $mode : GoogleAnalyticsSiteConfigExtension::CONSENT_OFF;
    }

    public function GAConsentOn(): bool
    {
        return $this->getOwner()->GAConsentMode() !== GoogleAnalyticsSiteConfigExtension::CONSENT_OFF;
    }

    /**
     * Basic consent mode: nothing is loaded until the visitor consents.
     */
    public function GAConsentBasic(): bool
    {
        return $this->getOwner()->GAConsentMode() === GoogleAnalyticsSiteConfigExtension::CONSENT_BASIC;
    }

    public function GADebug(): bool
    {
        return (bool) $this->siteConfigValue('GoogleAnalyticsDebug', false)
            && $this->getOwner()->GAMainType() === GoogleAnalyticsSiteConfigExtension::TYPE_GTAG;
    }

    /**
     * Nonce for the inline script (Content-Security-Policy). Empty if none.
     */
    public function GANonce(): string
    {
        $nonce = (string) Config::inst()->get(GoogleAnalyticsSTE::class, 'csp_nonce');
        $this->getOwner()->extend('updateGANonce', $nonce);

        // only accept base64 / base64url characters, as it is output in a script and an attribute.
        return preg_match('/^[A-Za-z0-9+\/=_-]+$/', (string) $nonce) ? (string) $nonce : '';
    }

    /**
     * Only worth a preconnect if we load straight away.
     */
    public function GAPreconnect(): bool
    {
        $owner = $this->getOwner();

        return $owner->GALoadAlways() && !$owner->GAConsentBasic();
    }

    /**
     * Google Tag Manager <noscript> fallback. Add $GANoScript right after the opening <body> tag.
     * Outputs nothing for any other type.
     */
    public function GANoScript(): ?DBHTMLText
    {
        $owner = $this->getOwner();
        if ($owner->GAMainIsOn() && $owner->GAMainCode() && $owner->GAIsGtm() && !$owner->GAConsentBasic()) {
            return $owner->renderWith('Includes/AnalyticsNoScript');
        }

        return null;
    }

    public function GAIsGtm(): bool
    {
        return $this->getOwner()->GAMainType() === GoogleAnalyticsSiteConfigExtension::TYPE_GTM;
    }

    public function onAfterInit()
    {
        $this->InsertGoogleAnalyticsAsHeadTag();
    }

    public function InsertGoogleAnalyticsAsHeadTag(): void
    {
        if (self::$inserted) {
            return;
        }
        self::$inserted = true;
        $owner = $this->getOwner();
        if ($owner->GAMainIsOn() && $owner->GAMainCode()) {
            Requirements::insertHeadTags($owner->renderWith('Includes/Analytics'), 'GoogleAnalyticsSTE');
        }
    }

    protected function siteConfigValue(string $field, mixed $default = null): mixed
    {
        $siteConfig = SiteConfig::current_site_config();
        if ($siteConfig && $siteConfig->hasField($field)) {
            $value = $siteConfig->getField($field);

            return $value === null ? $default : $value;
        }

        return $default;
    }
}
