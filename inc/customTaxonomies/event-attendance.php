<?php

/**
 * Event attendance (Online / vor Ort) for The Events Calendar events.
 */

namespace Flynt\CustomTaxonomies;

function registerEventAttendanceTaxonomy()
{
    $labels = [
        'name'          => _x('Attendance', 'Taxonomy General Name', 'flynt'),
        'singular_name' => _x('Attendance', 'Taxonomy Singular Name', 'flynt'),
        'menu_name'     => __('Attendance', 'flynt'),
        'all_items'     => __('All Attendance', 'flynt'),
        'new_item_name' => __('New Attendance', 'flynt'),
        'add_new_item'  => __('Add New Attendance', 'flynt'),
        'edit_item'     => __('Edit Attendance', 'flynt'),
        'update_item'   => __('Update Attendance', 'flynt'),
        'view_item'     => __('View Attendance', 'flynt'),
        'search_items'  => __('Search Attendance', 'flynt'),
        'not_found'     => __('Not Found', 'flynt'),
        'no_terms'      => __('No Attendance', 'flynt'),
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

    register_taxonomy('event-attendance', ['tribe_events'], $args);
}

add_action('init', 'Flynt\\CustomTaxonomies\\registerEventAttendanceTaxonomy');
