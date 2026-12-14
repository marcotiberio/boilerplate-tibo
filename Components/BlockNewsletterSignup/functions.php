<?php

namespace Flynt\Components\BlockNewsletterSignup;

use Flynt\FieldVariables;
use Flynt\Utils\Options;

// Builds the Mailchimp form target from the global form action URL.
// The form is our own markup (no Mailchimp scripts or styles) and is only
// rendered after consent, see templates/partials/_consent-embed.twig.
add_filter('Flynt/addComponentData?name=BlockNewsletterSignup', function ($data) {
    $action = Options::getGlobal('BlockNewsletterSignup', 'formAction');
    $data['formAction'] = '';
    $data['honeypotName'] = '';

    if ($action && preg_match('#^https://[a-z0-9.-]+\.list-manage\.com/subscribe/post#i', $action)) {
        $query = [];
        parse_str((string) wp_parse_url(html_entity_decode($action), PHP_URL_QUERY), $query);
        if (!empty($query['u']) && !empty($query['id'])) {
            $data['formAction'] = html_entity_decode($action);
            // Mailchimp's bot trap field: b_{u}_{id}, must stay empty
            $data['honeypotName'] = sprintf('b_%s_%s', $query['u'], $query['id']);
        }
    }

    $labels = is_array($data['labels'] ?? null) ? $data['labels'] : [];
    $data['labels'] = array_merge(getDefaultLabels(), array_filter($labels));

    return $data;
});

function getDefaultLabels()
{
    return [
        'email' => 'E-Mail-Adresse',
        'firstName' => 'Vorname (optional)',
        'submit' => 'Anmelden',
        'privacyNote' => 'Sie erhalten eine E-Mail, um die Anmeldung zu bestätigen. Der Newsletter wird über Mailchimp (Intuit Inc., USA) versendet. Abmelden können Sie sich jederzeit über den Link in jeder E-Mail.',
    ];
}

function getACFLayout()
{
    return [
        'name' => 'BlockNewsletterSignup',
        'label' => __('Block: Newsletter Signup', 'flynt'),
        'sub_fields' => [
            [
                'label' => __('Content', 'flynt'),
                'name' => 'contentTab',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ],
            FieldVariables\getLabel(),
            [
                'label' => __('Title', 'flynt'),
                'name' => 'title',
                'type' => 'text',
            ],
            [
                'label' => __('Content', 'flynt'),
                'name' => 'contentHtml',
                'type' => 'wysiwyg',
                'tabs' => 'visual',
                'toolbar' => 'basic',
                'delay' => 1,
                'media_upload' => 0,
            ],
            [
                'label' => __('Ask for first name', 'flynt'),
                'name' => 'showFirstName',
                'type' => 'true_false',
                'ui' => 1,
                'default_value' => 0,
                'instructions' => __('Only if the Mailchimp audience has an FNAME field.', 'flynt'),
            ],
            [
                'label' => __('Options', 'flynt'),
                'name' => 'optionsTab',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ],
            [
                'label' => '',
                'name' => 'options',
                'type' => 'group',
                'layout' => 'row',
                'sub_fields' => [
                    FieldVariables\getSectionTheme('sage'),
                ],
            ],
        ],
    ];
}

Options::addGlobal('BlockNewsletterSignup', [
    [
        'label' => __('Mailchimp Form Action URL', 'flynt'),
        'instructions' => __('Mailchimp → Audience → Signup forms → Embedded forms: copy the URL from action="…" (https://….list-manage.com/subscribe/post?u=…&id=…). Turn on double opt-in in the audience settings.', 'flynt'),
        'name' => 'formAction',
        'type' => 'url',
    ],
]);

Options::addTranslatable('BlockNewsletterSignup', [
    [
        'label' => '',
        'name' => 'labels',
        'type' => 'group',
        'sub_fields' => array_map(function ($name, $default) {
            return [
                'label' => ucfirst(preg_replace('/([A-Z])/', ' $1', $name)),
                'name' => $name,
                'type' => $name === 'privacyNote' ? 'textarea' : 'text',
                'rows' => 3,
                'placeholder' => $default,
                'instructions' => $name === 'privacyNote' ? __('A link to the privacy policy is added after this text.', 'flynt') : '',
                'wrapper' => ['width' => $name === 'privacyNote' ? 100 : 33],
            ];
        }, array_keys(getDefaultLabels()), getDefaultLabels()),
    ],
]);
