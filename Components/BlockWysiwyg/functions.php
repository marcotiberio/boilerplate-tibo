<?php

namespace Flynt\Components\BlockWysiwyg;

use Flynt\Accordion;
use Flynt\FieldVariables;

// Legacy: blocks saved with the old "accordion" display style still render as an accordion
// until `wp cbf migrate-accordions` turns them into Accordion (FAQ) blocks.
add_filter('Flynt/addComponentData?name=BlockWysiwyg', function ($data) {
    if (($data['options']['displayStyle'] ?? '') === 'accordion') {
        $data['parts'] = Accordion\splitPanels($data['contentHtml'] ?? '');
        $panels = array_merge(...array_map(function ($part) {
            return $part['panels'] ?? [];
        }, $data['parts'] ?: [[]]));
        $data['faqSchema'] = Accordion\getFaqSchema($panels);
    }
    return $data;
});

function getACFLayout()
{
    return [
        'name' => 'blockWysiwyg',
        'label' => __('Block: Text Editor', 'flynt'),
        'sub_fields' => [
            [
                'label' => __('General', 'flynt'),
                'name' => 'generalTab',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ],
            [
                'label' => __('Text position', 'flynt'),
                'name' => 'textPosition',
                'type' => 'button_group',
                'choices' => [
                    'left' => sprintf('<i class=\'dashicons dashicons-align-left\' title=\'%1$s\'></i>', __('Text on the left (half-width)', 'flynt')),
                    'center_narrow' => sprintf('<i class=\'dashicons dashicons-align-center\' title=\'%1$s\'></i>', __('Text centered (narrow)', 'flynt')),
                    'center_full' => sprintf('<i class=\'dashicons dashicons-menu-alt3\' title=\'%1$s\'></i>', __('Text centered (full-width)', 'flynt')),
                    'right' => sprintf('<i class=\'dashicons dashicons-align-right\' title=\'%1$s\'></i>', __('Text on the right (half-width)', 'flynt'))
                ],
                'default_value' => 'center_narrow',
            ],
            [
                'label' => __('Content', 'flynt'),
                'name' => 'contentHtml',
                'type' => 'wysiwyg',
                'tabs' => 'visual,text',
                'delay' => 1,
                'media_upload' => 1,
                'required' => 1,
            ],
            [
                'label' => __('Button', 'flynt'),
                'name' => 'buttonLink',
                'type' => 'link',
                'required' => 0,
                'wrapper' => [
                    'width' => 100
                ],
            ],
            // [
            //     'label' => __('Form', 'flynt'),
            //     'name' => 'formTab',
            //     'type' => 'tab',
            //     'placement' => 'top',
            //     'endpoint' => 0
            // ],
            // [
            //     'label' => __('Form', 'flynt'),
            //     'name' => 'formHtml',
            //     'type' => 'wysiwyg',
            //     'tabs' => 'visual',
            //     'delay' => 1,
            //     'media_upload' => 0,
            //     'required' => 0,
            // ],
            [
                'label' => __('Options', 'flynt'),
                'name' => 'optionsTab',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0
            ],
            [
                'label' => '',
                'name' => 'options',
                'type' => 'group',
                'layout' => 'row',
                'sub_fields' => [
                    [
                        'label' => __('Display style', 'flynt'),
                        'instructions' => __('"Facts bar": forest band with a list of facts in columns, e.g. under a project header. Write each fact as a list item: bold label, line break, value.  For FAQs use the "Accordion (FAQ)" block.', 'flynt'),
                        'name' => 'displayStyle',
                        'type' => 'button_group',
                        'choices' => [
                            'default' => __('Default', 'flynt'),
                            'facts' => __('Facts bar', 'flynt'),
                        ],
                        'default_value' => 'default',
                        'wrapper' => [
                            'width' => 100
                        ],
                    ],
                    FieldVariables\getColorBackground(),
                    [
                        'label' => __('Sticky text?', 'flynt'),
                        'name' => 'stickyText',
                        'type' => 'true_false',
                        'default_value' => 0,
                        'ui' => 1,
                        'wrapper' => [
                            'width' => 100
                        ],
                    ],
                ]
            ]
        ]
    ];
}
