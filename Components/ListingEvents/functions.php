<?php

namespace Flynt\Components\ListingEvents;

use Flynt\FieldVariables;
use Flynt\Listings;
use Flynt\Utils\Options;

const POST_TYPE = 'tribe_events';
const FORMAT_TAXONOMY = 'tribe_events_cat';
const ATTENDANCE_TAXONOMY = 'event-attendance';

add_filter('Flynt/addComponentData?name=ListingEvents', function ($data) {
    $mode = $data['mode'] ?? 'teaser';
    $labels = $data['labels'] ?? [];
    $data['items'] = [];
    $data['filterGroups'] = [];

    // Requires The Events Calendar.
    if (!function_exists('tribe_get_events')) {
        return $data;
    }

    $events = tribe_get_events([
        'start_date' => 'now',
        'posts_per_page' => $mode === 'teaser' ? (int) ($data['count'] ?? 3) : -1,
        'eventDisplay' => 'list',
    ]);

    $data['items'] = array_map(function ($event) use ($labels) {
        $id = $event->ID;
        $format = Listings\getPostTerms($id, FORMAT_TAXONOMY);
        $attendance = Listings\getPostTerms($id, ATTENDANCE_TAXONOMY);
        $place = function_exists('tribe_get_city') ? tribe_get_city($id) : '';
        if (empty($place) && function_exists('tribe_get_venue')) {
            $place = tribe_get_venue($id);
        }
        $allDay = function_exists('tribe_event_is_all_day') && tribe_event_is_all_day($id);

        return [
            'title' => get_post_field('post_title', $id),
            'link' => get_permalink($id),
            'date' => tribe_get_start_date($id, false, 'j. F Y'),
            'dateTime' => tribe_get_start_date($id, false, 'Y-m-d'),
            'time' => $allDay ? '' : tribe_get_start_date($id, false, 'H:i') . ' ' . ($labels['timeSuffix'] ?? ''),
            'meta' => implode(' · ', array_filter(array_merge($format['names'], [wp_strip_all_tags((string) $place)]))),
            'excerpt' => Listings\getExcerpt($id, 25),
            'filterTerms' => [
                'format' => $format['slugs'],
                'attendance' => $attendance['slugs'],
            ],
        ];
    }, $events);

    if ($mode === 'archive') {
        $data['filterGroups'] = [
            Listings\getFilterGroup(FORMAT_TAXONOMY, 'format', $labels['filterFormat'] ?? ''),
            Listings\getFilterGroup(ATTENDANCE_TAXONOMY, 'attendance', $labels['filterAttendance'] ?? ''),
        ];
    }

    // Empty state links to the newsletter: the link set in the labels, else the /newsletter/ page
    $data['emptyLink'] = $labels['emptyLink'] ?? null;
    if (empty($data['emptyLink']['url'])) {
        $newsletter = get_page_by_path('newsletter');
        $data['emptyLink'] = $newsletter ? [
            'url' => get_permalink($newsletter),
            'title' => $labels['emptyLinkTitle'] ?? '',
            'target' => '',
        ] : null;
    }

    return $data;
});

function getACFLayout()
{
    return [
        'name' => 'ListingEvents',
        'label' => __('Listing: Events', 'flynt'),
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
                'label' => __('Mode', 'flynt'),
                'instructions' => __('Lists upcoming events from The Events Calendar.', 'flynt'),
                'name' => 'mode',
                'type' => 'button_group',
                'choices' => [
                    'teaser' => __('Teaser (next events)', 'flynt'),
                    'archive' => __('Archive (all upcoming, with filter)', 'flynt'),
                ],
                'default_value' => 'teaser',
                'wrapper' => [
                    'width' => 50,
                ],
            ],
            [
                'label' => __('Number of events', 'flynt'),
                'name' => 'count',
                'type' => 'number',
                'default_value' => 3,
                'min' => 1,
                'max' => 12,
                'conditional_logic' => [
                    [
                        [
                            'fieldPath' => 'mode',
                            'operator' => '==',
                            'value' => 'teaser',
                        ],
                    ],
                ],
                'wrapper' => [
                    'width' => 50,
                ],
            ],
            [
                'label' => __('Link to all events', 'flynt'),
                'name' => 'allLink',
                'type' => 'link',
                'return_format' => 'array',
                'conditional_logic' => [
                    [
                        [
                            'fieldPath' => 'mode',
                            'operator' => '==',
                            'value' => 'teaser',
                        ],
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
                    FieldVariables\getSectionTheme(),
                    FieldVariables\getDecoration(),
                ],
            ],
        ],
    ];
}

Options::addTranslatable('ListingEvents', [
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
        'sub_fields' => [
            [
                'label' => __('Register', 'flynt'),
                'name' => 'register',
                'type' => 'text',
                'default_value' => 'Anmelden',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Time Suffix', 'flynt'),
                'name' => 'timeSuffix',
                'type' => 'text',
                'default_value' => 'Uhr',
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Format', 'flynt'),
                'name' => 'filterFormat',
                'type' => 'text',
                'default_value' => 'Format',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Online / On site', 'flynt'),
                'name' => 'filterAttendance',
                'type' => 'text',
                'default_value' => 'Online / vor Ort',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: All', 'flynt'),
                'name' => 'filterAll',
                'type' => 'text',
                'default_value' => 'Alle',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Toggle', 'flynt'),
                'instructions' => __('Button that opens the filters.', 'flynt'),
                'name' => 'filterToggle',
                'type' => 'text',
                'default_value' => 'Filter',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('No Events (filtered)', 'flynt'),
                'instructions' => __('Shown when the filters match no event.', 'flynt'),
                'name' => 'noResults',
                'type' => 'text',
                'default_value' => 'Zurzeit sind keine Veranstaltungen geplant.',
                'required' => 1,
                'wrapper' => ['width' => 100],
            ],
            [
                'label' => __('No Events: Text', 'flynt'),
                'instructions' => __('Box shown when no events are planned at all.', 'flynt'),
                'name' => 'emptyText',
                'type' => 'textarea',
                'rows' => 2,
                'new_lines' => '',
                'default_value' => 'Gerade steht nichts im Kalender. Tragt euch in den Newsletter ein, dann erfahrt ihr als Erste von neuen Terminen.',
                'required' => 1,
                'wrapper' => ['width' => 50],
            ],
            [
                'label' => __('No Events: Button label', 'flynt'),
                'instructions' => __('Links to the page set below, else to /newsletter/.', 'flynt'),
                'name' => 'emptyLinkTitle',
                'type' => 'text',
                'default_value' => 'Newsletter abonnieren',
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('No Events: Button link', 'flynt'),
                'name' => 'emptyLink',
                'type' => 'link',
                'return_format' => 'array',
                'wrapper' => ['width' => 25],
            ],
        ],
    ],
]);
