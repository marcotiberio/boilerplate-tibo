<?php

namespace Flynt\Components\BlockAccordionDefault;

use Flynt\Accordion;
use Flynt\FieldVariables;

add_filter('Flynt/addComponentData?name=BlockAccordionDefault', function ($data) {
    $data['panels'] = array_map(function ($panel) {
        return [
            'title' => $panel['panelTitle'] ?? '',
            'content' => $panel['panelContent'] ?? '',
        ];
    }, $data['accordionPanels'] ?: []);
    $data['faqSchema'] = !empty($data['options']['faqSchema']) ? Accordion\getFaqSchema($data['panels']) : null;

    return $data;
});

function getACFLayout()
{
    return [
        'name' => 'BlockAccordionDefault',
        'label' => __('Block: Accordion (FAQ)', 'flynt'),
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
                'label' => __('Description', 'flynt'),
                'name' => 'description',
                'type' => 'wysiwyg',
                'tabs' => 'visual',
                'toolbar' => 'basic',
                'media_upload' => 0,
                'delay' => 1,
            ],
            [
                'label' => __('Panels', 'flynt'),
                'name' => 'panelsTab',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ],
            [
                'label' => __('Panels', 'flynt'),
                'instructions' => __('One panel per question. Closed by default; opening one closes the others.', 'flynt'),
                'name' => 'accordionPanels',
                'type' => 'repeater',
                'layout' => 'block',
                'min' => 1,
                'button_label' => __('Add Panel', 'flynt'),
                'sub_fields' => [
                    [
                        'label' => __('Question / Title', 'flynt'),
                        'name' => 'panelTitle',
                        'type' => 'text',
                        'required' => 1,
                    ],
                    [
                        'label' => __('Answer / Content', 'flynt'),
                        'name' => 'panelContent',
                        'type' => 'wysiwyg',
                        'tabs' => 'visual',
                        'toolbar' => 'basic',
                        'media_upload' => 0,
                        'delay' => 1,
                        'required' => 1,
                    ],
                ],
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
                    FieldVariables\getSectionTheme('mist'),
                    FieldVariables\getDecoration(),
                    [
                        'label' => __('FAQ structured data', 'flynt'),
                        'instructions' => __('Adds FAQPage schema for search engines. Use it for one FAQ block per page only.', 'flynt'),
                        'name' => 'faqSchema',
                        'type' => 'true_false',
                        'ui' => 1,
                        'default_value' => 1,
                    ],
                ],
            ],
        ],
    ];
}
