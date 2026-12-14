<?php

/**
 * Project region (Region): Schwarzwald, Baden-Württemberg, Oberrhein, D/F/CH.
 */

namespace Flynt\CustomTaxonomies;

function registerProjectRegionTaxonomy()
{
    $labels = [
        'name'          => _x('Regions', 'Taxonomy General Name', 'flynt'),
        'singular_name' => _x('Region', 'Taxonomy Singular Name', 'flynt'),
        'menu_name'     => __('Regions', 'flynt'),
        'all_items'     => __('All Regions', 'flynt'),
        'new_item_name' => __('New Region', 'flynt'),
        'add_new_item'  => __('Add New Region', 'flynt'),
        'edit_item'     => __('Edit Region', 'flynt'),
        'update_item'   => __('Update Region', 'flynt'),
        'view_item'     => __('View Region', 'flynt'),
        'search_items'  => __('Search Regions', 'flynt'),
        'not_found'     => __('Not Found', 'flynt'),
        'no_terms'      => __('No Regions', 'flynt'),
    ];
    $args = [
        'labels'            => $labels,
        'hierarchical'      => true,
        'public'            => true,
        'publicly_queryable' => false,
        'show_ui'           => true,
        'show_admin_column' => true,
        'show_in_nav_menus' => false,
        'show_tagcloud'     => false,
        'show_in_rest'      => true,
        'rewrite'           => false,
    ];

    register_taxonomy('project-region', ['project'], $args);
}

add_action('init', 'Flynt\\CustomTaxonomies\\registerProjectRegionTaxonomy');
