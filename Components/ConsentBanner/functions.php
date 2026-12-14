<?php

/**
 * Consent banner and gate for third-party content.
 *
 * Nothing from outside the site loads before the visitor opts in: oEmbeds,
 * the newsletter form and (later) analytics are rendered inert and only
 * inserted once the matching category is granted. The choice is stored in a
 * first-party cookie (see consent.js).
 */

namespace Flynt\Components\ConsentBanner;

use Flynt\Utils\Options;
use Twig\TwigFunction;

/**
 * Default German texts. Saved option values override them; empty ones fall back.
 */
function getDefaultLabels()
{
    return [
        'title' => 'Datenschutz-Einstellungen',
        'introHtml' => '<p>Wir setzen nur technisch notwendige Cookies. Externe Inhalte wie Videos (YouTube, Vimeo) und das Newsletter-Formular (Mailchimp) laden wir erst, wenn Sie zustimmen. Dabei werden Daten wie Ihre IP-Adresse an die Anbieter übertragen, teilweise in die USA. Ihre Auswahl können Sie jederzeit über „Cookie-Einstellungen“ im Footer ändern.</p>',
        'acceptAll' => 'Alle akzeptieren',
        'rejectAll' => 'Nur notwendige',
        'settings' => 'Einstellungen',
        'save' => 'Auswahl speichern',
        'necessaryTitle' => 'Notwendig',
        'necessaryText' => 'Speichert Ihre Datenschutz-Auswahl. Immer aktiv.',
        'externalTitle' => 'Externe Medien und Dienste',
        'externalText' => 'Videos von YouTube und Vimeo sowie das Newsletter-Formular von Mailchimp.',
        'privacyLink' => 'Datenschutzerklärung',
        'imprintLink' => 'Impressum',
        'footerLink' => 'Cookie-Einstellungen',
        'placeholderText' => 'Dieser Inhalt wird von %service% bereitgestellt. Mit „Inhalt laden“ stimmen Sie zu, dass externe Medien geladen und dabei Daten an die Anbieter übertragen werden.',
        'placeholderButton' => 'Inhalt laden',
    ];
}

/**
 * Labels plus links and version, for the banner and every consent placeholder.
 */
function getConsentData()
{
    static $data = null;
    if ($data !== null) {
        return $data;
    }

    $saved = Options::getTranslatable('ConsentBanner', 'labels');
    $labels = getDefaultLabels();
    foreach (is_array($saved) ? $saved : [] as $key => $value) {
        if (!empty($value)) {
            $labels[$key] = $value;
        }
    }

    $version = (int) Options::getGlobal('ConsentBanner', 'consentVersion');

    $data = [
        'labels' => $labels,
        'version' => max(1, $version),
        'privacyUrl' => getPrivacyUrl(),
        'imprintUrl' => Options::getTranslatable('ConsentBanner', 'imprintPage') ?: getPageUrlBySlug('impressum'),
    ];

    return $data;
}

function getPrivacyUrl()
{
    $url = Options::getTranslatable('ConsentBanner', 'privacyPage');
    if (!$url) {
        $url = get_privacy_policy_url();
    }
    return $url ?: getPageUrlBySlug('datenschutz');
}

function getPageUrlBySlug($slug)
{
    $page = get_page_by_path($slug);
    return $page ? get_permalink($page) : '';
}

/**
 * Readable provider name for an embed, shown in the placeholder.
 */
function getServiceName($html)
{
    if (preg_match('#youtube(-nocookie)?\.com|youtu\.be#i', $html)) {
        return 'YouTube';
    }
    if (preg_match('#vimeo\.com#i', $html)) {
        return 'Vimeo';
    }
    if (preg_match('#<iframe[^>]+src=["\']https?://([^/"\']+)#i', $html, $matches)) {
        return $matches[1];
    }
    return __('einem externen Anbieter', 'flynt');
}

add_filter('Flynt/addComponentData?name=ConsentBanner', function ($data) {
    return array_merge($data, getConsentData());
});

add_filter('timber/twig', function ($twig) {
    $twig->addFunction(new TwigFunction('consent_data', __NAMESPACE__ . '\getConsentData'));
    $twig->addFunction(new TwigFunction('consent_service', __NAMESPACE__ . '\getServiceName'));
    return $twig;
});

// The Events Calendar embeds Google Maps on venue and event pages by default. Keep it off.
add_filter('tribe_get_option_embedGoogleMaps', '__return_false');

Options::addGlobal('ConsentBanner', [
    [
        'label' => __('Consent Version', 'flynt'),
        'instructions' => __('Raise this number when the services or texts change. Every visitor is then asked again.', 'flynt'),
        'name' => 'consentVersion',
        'type' => 'number',
        'min' => 1,
        'default_value' => 1,
    ],
]);

$labelFields = [];
foreach (getDefaultLabels() as $name => $default) {
    $isHtml = substr($name, -4) === 'Html';
    $labelFields[] = [
        'label' => ucfirst(preg_replace('/([A-Z])/', ' $1', $name)),
        'name' => $name,
        'type' => $isHtml ? 'wysiwyg' : 'text',
        'placeholder' => $isHtml ? '' : $default,
        'instructions' => $isHtml ? __('Leave empty for the default text.', 'flynt') : ($name === 'placeholderText' ? __('%service% is replaced with the provider name.', 'flynt') : ''),
        'tabs' => 'visual',
        'toolbar' => 'basic',
        'media_upload' => 0,
        'delay' => 1,
        'wrapper' => ['width' => $isHtml || $name === 'placeholderText' ? 100 : 50],
    ];
}

Options::addTranslatable('ConsentBanner', [
    [
        'label' => __('Links', 'flynt'),
        'name' => 'linksTab',
        'type' => 'tab',
        'placement' => 'top',
        'endpoint' => 0,
    ],
    [
        'label' => __('Privacy Policy Page', 'flynt'),
        'instructions' => __('Empty: the privacy page set in Settings → Privacy, else /datenschutz/.', 'flynt'),
        'name' => 'privacyPage',
        'type' => 'page_link',
        'post_type' => ['page'],
        'allow_null' => 1,
        'wrapper' => ['width' => 50],
    ],
    [
        'label' => __('Imprint Page', 'flynt'),
        'instructions' => __('Empty: /impressum/.', 'flynt'),
        'name' => 'imprintPage',
        'type' => 'page_link',
        'post_type' => ['page'],
        'allow_null' => 1,
        'wrapper' => ['width' => 50],
    ],
    [
        'label' => __('Labels', 'flynt'),
        'name' => 'labelsTab',
        'type' => 'tab',
        'placement' => 'top',
        'endpoint' => 0,
    ],
    [
        'label' => '',
        'name' => 'labels',
        'type' => 'group',
        'sub_fields' => $labelFields,
    ],
]);
