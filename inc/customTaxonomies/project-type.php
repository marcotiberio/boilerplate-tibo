<?php

/**
 * Project type (Projektart): Analyse & Vorstudie, Strategie, Solution Circle, Pilot, Netzwerk & Veranstaltungen.
 */

namespace Flynt\CustomTaxonomies;

function registerProjectTypeTaxonomy()
{
    $labels = [
        'name'          => _x('Project Types', 'Taxonomy General Name', 'flynt'),
        'singular_name' => _x('Project Type', 'Taxonomy Singular Name', 'flynt'),
        'menu_name'     => __('Project Types', 'flynt'),
        'all_items'     => __('All Project Types', 'flynt'),
        'new_item_name' => __('New Project Type', 'flynt'),
        'add_new_item'  => __('Add New Project Type', 'flynt'),
        'edit_item'     => __('Edit Project Type', 'flynt'),
        'update_item'   => __('Update Project Type', 'flynt'),
        'view_item'     => __('View Project Type', 'flynt'),
        'search_items'  => __('Search Project Types', 'flynt'),
        'not_found'     => __('Not Found', 'flynt'),
        'no_terms'      => __('No Project Types', 'flynt'),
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

    register_taxonomy('project-type', ['project'], $args);
}

add_action('init', 'Flynt\\CustomTaxonomies\\registerProjectTypeTaxonomy');
