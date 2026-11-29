<?php

namespace Sunnysideup\GoogleAnalyticsBasics;

use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\CheckboxField;
use SilverStripe\Forms\DropdownField;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\TextField;
use SilverStripe\Core\Validation\ValidationResult;

/**
 * Adds Google Analytics settings to the SiteConfig.
 *
 * @property SiteConfig|GoogleAnalyticsSiteConfigExtension $owner
 * @property ?string $GoogleAnalyticsCode
 * @property ?string $GoogleAnalyticsType
 * @property ?string $GoogleAnalyticsLoadStyle
 * @property bool $GoogleAnalyticsExcludeCmsUsers
 * @property ?string $GoogleAnalyticsConsentMode
 * @property bool $GoogleAnalyticsDebug
 */
class GoogleAnalyticsSiteConfigExtension extends Extension
{
    public const TYPE_AUTO = 'auto';

    public const TYPE_GTAG = 'gtag';

    public const TYPE_GTM = 'gtm';

    public const LOAD_ALWAYS = 'always';

    public const LOAD_IDLE = 'idle';

    public const LOAD_INTERACTION = 'interaction';

    public const CONSENT_OFF = 'off';

    public const CONSENT_ADVANCED = 'advanced';

    public const CONSENT_BASIC = 'basic';

    /**
     * Accepted formats: G-XXXX (GA4), GTM-XXXX (Tag Manager), AW-XXXX (Ads), UA-XXXX-Y, DC-XXXX.
     * This is deliberately strict because the code ends up inside a <script> tag.
     */
    public const CODE_PATTERN = '/^(G|GTM|AW|UA|DC)-[A-Z0-9]+(-[0-9]+)?$/';

    private static $db = [
        'GoogleAnalyticsCode' => 'Varchar(30)',
        'GoogleAnalyticsType' => 'Varchar(10)',
        'GoogleAnalyticsLoadStyle' => 'Varchar(15)',
        'GoogleAnalyticsExcludeCmsUsers' => 'Boolean',
        'GoogleAnalyticsConsentMode' => 'Varchar(10)',
        'GoogleAnalyticsDebug' => 'Boolean',
    ];

    private static $defaults = [
        'GoogleAnalyticsType' => self::TYPE_AUTO,
        'GoogleAnalyticsLoadStyle' => self::LOAD_IDLE,
        'GoogleAnalyticsExcludeCmsUsers' => true,
        'GoogleAnalyticsConsentMode' => self::CONSENT_OFF,
        'GoogleAnalyticsDebug' => false,
    ];

    public static function normalise_code(?string $code): string
    {
        return strtoupper(preg_replace('/\s+/', '', (string) $code));
    }

    public static function is_valid_code(?string $code): bool
    {
        return (bool) preg_match(self::CODE_PATTERN, (string) $code);
    }

    public function updateCMSFields(FieldList $fields)
    {
        $fields->addFieldsToTab(
            'Root.Analytics',
            [
                TextField::create(
                    'GoogleAnalyticsCode',
                    'Tracking code'
                )->setDescription(
                    'e.g. G-XXXXXXXXXX (Google Analytics 4) or GTM-XXXXXXX (Google Tag Manager). '
                    . 'Leave empty to turn off tracking. Tracking only runs on the live site.'
                ),
                DropdownField::create(
                    'GoogleAnalyticsType',
                    'Type',
                    [
                        self::TYPE_AUTO => 'Auto-detect from code',
                        self::TYPE_GTAG => 'Google Analytics 4 (gtag.js)',
                        self::TYPE_GTM => 'Google Tag Manager',
                    ]
                ),
                DropdownField::create(
                    'GoogleAnalyticsLoadStyle',
                    'Loading style',
                    [
                        self::LOAD_ALWAYS => 'Always - load immediately (most accurate, slowest)',
                        self::LOAD_IDLE => 'After page load - load once the page is ready and the browser is idle',
                        self::LOAD_INTERACTION => 'On first interaction - load when the visitor scrolls, moves the mouse, '
                            . 'touches, clicks or presses a key (or after a short delay). Fastest page load.',
                    ]
                ),
                CheckboxField::create(
                    'GoogleAnalyticsExcludeCmsUsers',
                    'Do not track logged-in CMS users'
                ),
                DropdownField::create(
                    'GoogleAnalyticsConsentMode',
                    'Consent mode',
                    [
                        self::CONSENT_OFF => 'Off - no consent handling',
                        self::CONSENT_ADVANCED => 'Advanced - load, but deny storage until consent is given',
                        self::CONSENT_BASIC => 'Basic - do not load anything until consent is given',
                    ]
                )->setDescription(
                    'For use with a cookie banner. When consent is given call '
                    . 'window.gaConsent(true) (and window.gaConsent(false) to withdraw it). '
                    . "The choice is remembered in the visitor's browser."
                ),
                CheckboxField::create(
                    'GoogleAnalyticsDebug',
                    'Debug mode (gtag.js only)'
                )->setDescription('Sends hits to GA4 DebugView. Turn off when finished.'),
            ]
        );
    }

    public function updateValidate(ValidationResult $result)
    {
        $code = self::normalise_code($this->getOwner()->GoogleAnalyticsCode);
        if ($code !== '' && !self::is_valid_code($code)) {
            $result->addFieldError(
                'GoogleAnalyticsCode',
                'Please enter a valid code, e.g. G-XXXXXXXXXX or GTM-XXXXXXX.'
            );
        }
    }

    public function onBeforeWrite()
    {
        $owner = $this->getOwner();
        $owner->GoogleAnalyticsCode = self::normalise_code($owner->GoogleAnalyticsCode);
    }
}
