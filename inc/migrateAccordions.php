<?php

/**
 * WP-CLI: wp cbf migrate-accordions [--dry-run]
 *
 * Turns Text Editor blocks saved with the old "accordion" display style into Accordion (FAQ) blocks.
 * A leading Heading 2 becomes the title, other text before the first question the description,
 * every Heading 3 with its text a panel. Run once per site after the theme update.
 */

namespace Flynt\MigrateAccordions;

use Flynt\Accordion;

if (!defined('WP_CLI') || !WP_CLI) {
    return;
}

const FIELD = 'pageComponents';
const NEW_LAYOUT = 'BlockAccordionDefault';

/**
 * Convert matching rows.
 *
 * ## OPTIONS
 *
 * [--dry-run]
 * : List the blocks that would change, change nothing.
 */
function migrate($args, $assocArgs)
{
    $dryRun = !empty($assocArgs['dry-run']);
    $postIds = get_posts([
        'post_type' => 'any',
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_key' => FIELD,
    ]);
    $count = 0;

    foreach ($postIds as $postId) {
        $layouts = get_post_meta($postId, FIELD, true);
        if (!is_array($layouts)) {
            continue;
        }
        foreach ($layouts as $index => $layout) {
            $prefix = FIELD . '_' . $index . '_';
            if ($layout !== 'blockWysiwyg' || get_post_meta($postId, $prefix . 'options_displayStyle', true) !== 'accordion') {
                continue;
            }

            $converted = convert(get_post_meta($postId, $prefix . 'contentHtml', true));
            $count++;
            \WP_CLI::log(sprintf(
                '%s #%d "%s", block %d: %d questions%s',
                $dryRun ? 'Would convert' : 'Converting',
                $postId,
                get_the_title($postId),
                $index,
                count($converted['panels']),
                $converted['title'] !== '' ? ', title "' . $converted['title'] . '"' : ''
            ));
            if (!$dryRun) {
                writeRow($postId, $index, $layouts, $converted);
                $layouts[$index] = NEW_LAYOUT;
            }
        }
    }

    \WP_CLI::success(sprintf('%d block(s) %s.', $count, $dryRun ? 'would be converted' : 'converted'));
}

/**
 * Split the editor HTML into title, description and panels.
 */
function convert($html)
{
    $title = '';
    $description = '';
    $panels = [];

    foreach (Accordion\splitPanels($html) as $part) {
        if ($part['type'] === 'panels') {
            $panels = array_merge($panels, $part['panels']);
            continue;
        }
        if ($title === '' && empty($panels) && preg_match('#^\s*<h2[^>]*>(.*?)</h2>\s*$#is', $part['html'], $match)) {
            $title = trim(wp_specialchars_decode(wp_strip_all_tags($match[1]), ENT_QUOTES));
            continue;
        }
        // Text between or after questions is kept in the description rather than lost
        $description .= $part['html'];
    }

    return ['title' => $title, 'description' => trim($description), 'panels' => $panels];
}

/**
 * Replace the row's meta with an Accordion (FAQ) block. ACF reads rows by meta name; the
 * underscore meta holds the field key, which follows ACFComposer's naming.
 */
function writeRow($postId, $index, $layouts, $converted)
{
    $prefix = FIELD . '_' . $index . '_';
    $keyPrefix = 'field_' . FIELD . '_' . FIELD . '_' . NEW_LAYOUT . '_';

    foreach (array_keys(get_post_meta($postId)) as $key) {
        if (preg_match('/^_?' . preg_quote($prefix, '/') . '(?!acf_hide_layout)/', $key)) {
            delete_post_meta($postId, $key);
        }
    }

    $layouts[$index] = NEW_LAYOUT;
    update_post_meta($postId, FIELD, $layouts);

    $set = function ($name, $value, $key) use ($postId, $prefix, $keyPrefix) {
        update_post_meta($postId, $prefix . $name, $value);
        update_post_meta($postId, '_' . $prefix . $name, $keyPrefix . $key);
    };
    $set('label', '', 'label');
    $set('title', $converted['title'], 'title');
    $set('description', $converted['description'], 'description');
    $set('accordionPanels', count($converted['panels']), 'accordionPanels');
    foreach ($converted['panels'] as $i => $panel) {
        $set("accordionPanels_{$i}_panelTitle", $panel['title'], 'accordionPanels_panelTitle');
        $set("accordionPanels_{$i}_panelContent", trim($panel['content']), 'accordionPanels_panelContent');
    }
    $set('options_sectionTheme', 'mist', 'options_sectionTheme');
    $set('options_decoration', 'none', 'options_decoration');
    $set('options_faqSchema', 1, 'options_faqSchema');
}

\WP_CLI::add_command('cbf migrate-accordions', __NAMESPACE__ . '\migrate');
