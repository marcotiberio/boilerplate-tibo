<?php

/**
 * Project fields outside the page components: the key figure shown on project cards.
 * The field key matches the one already stored with existing project content.
 */

namespace Flynt\FieldGroups;

add_action('acf/init', function () {
    acf_add_local_field_group([
        'key' => 'group_projectKeyFigure',
        'title' => __('Project', 'flynt'),
        'fields' => [
            [
                'key' => 'field_projectKeyFigure',
                'label' => __('Key figure', 'flynt'),
                'instructions' => __('Short highlight under the title on project cards, e.g. "12 Partner aus 3 Ländern".', 'flynt'),
                'name' => 'keyFigure',
                'type' => 'text',
            ],
        ],
        'location' => [
            [
                [
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'project',
                ],
            ],
        ],
        'position' => 'normal',
        'menu_order' => 20,
        'style' => 'default',
    ]);
});
