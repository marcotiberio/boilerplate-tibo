<?php

namespace Flynt\Components\ListingProjects;

use Flynt\FieldVariables;
use Flynt\Listings;
use Flynt\Utils\Options;
use Timber\Timber;

const POST_TYPE = 'project';

add_filter('Flynt/addComponentData?name=ListingProjects', function ($data) {
    $mode = $data['mode'] ?? 'teaser';
    $source = $data['source'] ?? 'latest';
    $ids = $mode === 'teaser' && $source === 'related'
        ? getRelatedProjectIds(get_the_ID())
        : Listings\getPostIds(POST_TYPE, $mode, $source, $data['projects'] ?? []);
    $labels = $data['labels'] ?? [];

    $data['items'] = array_map(function ($id) use ($labels) {
        $topic = Listings\getPostTerms($id, 'project-topic');
        $audience = Listings\getPostTerms($id, 'audience');
        $status = Listings\getPostTerms($id, 'project-status');
        $region = Listings\getPostTerms($id, 'project-region');
        $type = Listings\getPostTerms($id, 'project-type');
        $thumbnailId = get_post_thumbnail_id($id);

        return [
            'title' => get_post_field('post_title', $id),
            'link' => get_permalink($id),
            'linkLabel' => $labels['readMore'] ?? '',
            'image' => $thumbnailId ? Timber::get_image($thumbnailId) : null,
            'meta' => implode(' · ', array_merge($topic['names'], $audience['names'], $status['names'])),
            'keyFigure' => get_field('keyFigure', $id),
            'excerpt' => Listings\getExcerpt($id),
            'filterTerms' => [
                'topic' => $topic['slugs'],
                'audience' => $audience['slugs'],
                'status' => $status['slugs'],
                'region' => $region['slugs'],
                'type' => $type['slugs'],
            ],
        ];
    }, $ids);

    $data['filterGroups'] = $mode === 'archive' ? [
        Listings\getFilterGroup('project-topic', 'topic', $labels['filterTopic'] ?? ''),
        Listings\getFilterGroup('audience', 'audience', $labels['filterAudience'] ?? ''),
        Listings\getFilterGroup('project-status', 'status', $labels['filterStatus'] ?? ''),
        Listings\getFilterGroup('project-region', 'region', $labels['filterRegion'] ?? ''),
        Listings\getFilterGroup('project-type', 'type', $labels['filterType'] ?? ''),
    ] : [];

    return $data;
});

/**
 * Projects most like the given one: shared project type counts 3, topic 2, region 1.
 * Ties go to the newer project; the current project is left out.
 *
 * @return int[] Up to $count project IDs.
 */
function getRelatedProjectIds($postId, $count = 3)
{
    $weights = ['project-type' => 3, 'project-topic' => 2, 'project-region' => 1];
    $own = [];
    foreach (array_keys($weights) as $taxonomy) {
        $own[$taxonomy] = $postId ? wp_get_post_terms($postId, $taxonomy, ['fields' => 'ids']) : [];
        if (is_wp_error($own[$taxonomy])) {
            $own[$taxonomy] = [];
        }
    }

    $candidates = get_posts([
        'post_type' => POST_TYPE,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post__not_in' => $postId ? [$postId] : [],
        'no_found_rows' => true,
    ]);

    $scores = [];
    foreach ($candidates as $position => $id) {
        $score = 0;
        foreach ($weights as $taxonomy => $weight) {
            $terms = wp_get_post_terms($id, $taxonomy, ['fields' => 'ids']);
            if (!is_wp_error($terms)) {
                $score += $weight * count(array_intersect($own[$taxonomy], $terms));
            }
        }
        // get_posts returns newest first, so the position breaks ties
        $scores[$id] = [$score, -$position];
    }

    uasort($scores, function ($a, $b) {
        return $b <=> $a;
    });

    return array_slice(array_keys($scores), 0, $count);
}

function getACFLayout()
{
    return [
        'name' => 'ListingProjects',
        'label' => __('Listing: Projects', 'flynt'),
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
                'label' => __('Mode', 'flynt'),
                'name' => 'mode',
                'type' => 'button_group',
                'choices' => [
                    'teaser' => __('Teaser (3 projects)', 'flynt'),
                    'archive' => __('Archive (all, with filters)', 'flynt'),
                ],
                'default_value' => 'teaser',
                'wrapper' => [
                    'width' => 50,
                ],
            ],
            [
                'label' => __('Source', 'flynt'),
                'name' => 'source',
                'type' => 'button_group',
                'choices' => [
                    'latest' => __('Latest', 'flynt'),
                    'manual' => __('Hand-picked', 'flynt'),
                    'related' => __('Related (on a project page)', 'flynt'),
                ],
                'default_value' => 'latest',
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
                'label' => __('Projects', 'flynt'),
                'name' => 'projects',
                'type' => 'relationship',
                'post_type' => [POST_TYPE],
                'filters' => ['search', 'taxonomy'],
                'return_format' => 'id',
                'max' => 3,
                'conditional_logic' => [
                    [
                        [
                            'fieldPath' => 'mode',
                            'operator' => '==',
                            'value' => 'teaser',
                        ],
                        [
                            'fieldPath' => 'source',
                            'operator' => '==',
                            'value' => 'manual',
                        ],
                    ],
                ],
            ],
            [
                'label' => __('Link to all projects', 'flynt'),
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

Options::addTranslatable('ListingProjects', [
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
                'label' => __('Read More', 'flynt'),
                'name' => 'readMore',
                'type' => 'text',
                'default_value' => 'Mehr erfahren',
                'required' => 1,
                'wrapper' => ['width' => 50],
            ],
            [
                'label' => __('No Results', 'flynt'),
                'name' => 'noResults',
                'type' => 'text',
                'default_value' => 'Keine Projekte für diese Auswahl.',
                'required' => 1,
                'wrapper' => ['width' => 50],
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
                'label' => __('Filter: Topic', 'flynt'),
                'name' => 'filterTopic',
                'type' => 'text',
                'default_value' => 'Thema',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Audience', 'flynt'),
                'name' => 'filterAudience',
                'type' => 'text',
                'default_value' => 'Zielgruppe',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Status', 'flynt'),
                'name' => 'filterStatus',
                'type' => 'text',
                'default_value' => 'Status',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Region', 'flynt'),
                'name' => 'filterRegion',
                'type' => 'text',
                'default_value' => 'Region',
                'required' => 1,
                'wrapper' => ['width' => 25],
            ],
            [
                'label' => __('Filter: Project Type', 'flynt'),
                'name' => 'filterType',
                'type' => 'text',
                'default_value' => 'Projektart',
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
        ],
    ],
]);
