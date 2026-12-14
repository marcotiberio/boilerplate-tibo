<?php

/**
 * Language switcher data from TranslatePress for the header and burger menus.
 */

namespace Flynt\LanguageSwitcher;

use Twig\TwigFunction;

/**
 * Current language plus the other published languages, each with a link to the current page.
 *
 * @return array{current: array, others: array}|null Null when TranslatePress is inactive or only one language is published.
 */
function getLanguages()
{
    if (!function_exists('trp_custom_language_switcher')) {
        return null;
    }

    global $TRP_LANGUAGE;

    $current = null;
    $others = [];

    foreach (trp_custom_language_switcher() as $code => $language) {
        $item = [
            'code' => $code,
            'label' => strtoupper($language['short_language_name']),
            'name' => $language['language_name'],
            'lang' => str_replace('_', '-', $code),
            'url' => $language['current_page_url'],
        ];

        if ($code === $TRP_LANGUAGE) {
            $current = $item;
        } else {
            $others[] = $item;
        }
    }

    if (!$current || empty($others)) {
        return null;
    }

    return [
        'current' => $current,
        'others' => $others,
    ];
}

add_filter('timber/twig', function ($twig) {
    $twig->addFunction(new TwigFunction('language_switcher', __NAMESPACE__ . '\getLanguages'));
    return $twig;
});

/**
 * The header renders its own language switch, so drop TranslatePress language items from theme menus,
 * plus a parent item (e.g. "Sprache") that only held them. Admin menus are left alone.
 */
add_filter('wp_get_nav_menu_items', function ($items) {
    if (is_admin() || empty($items)) {
        return $items;
    }

    $languageIds = [];
    $parentIds = [];
    foreach ($items as $item) {
        if (($item->object ?? '') === 'language_switcher') {
            $languageIds[] = (int) $item->ID;
            $parentIds[] = (int) $item->menu_item_parent;
        }
    }
    if (!$languageIds) {
        return $items;
    }

    // A parent goes only if every child is a language item
    $parentIds = array_filter(array_unique($parentIds), function ($parentId) use ($items, $languageIds) {
        foreach ($items as $item) {
            if ((int) $item->menu_item_parent === $parentId && !in_array((int) $item->ID, $languageIds, true)) {
                return false;
            }
        }
        return $parentId > 0;
    });

    $remove = array_merge($languageIds, $parentIds);
    return array_values(array_filter($items, function ($item) use ($remove) {
        return !in_array((int) $item->ID, $remove, true);
    }));
}, 20);
