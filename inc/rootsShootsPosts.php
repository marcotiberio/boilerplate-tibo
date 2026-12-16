<?php

/**
 * Roots & Shoots group articles are evergreen profiles, not news:
 * they show no publish date and no "Alle News" back link.
 */

namespace Flynt\RootsShootsPosts;

use Twig\TwigFunction;

const CATEGORY = 'root-shoots';

/**
 * Whether a post is a Roots & Shoots group article.
 *
 * @param int|\WP_Post|\Timber\Post|null $post Defaults to the current post.
 * @return bool
 */
function isRootsShootsPost($post = null)
{
    $postId = is_object($post) ? (int) $post->ID : (int) $post;

    return has_category(CATEGORY, $postId ?: null);
}

add_filter('timber/twig', function ($twig) {
    // {% if post.date and showPostDate(post) %}
    $twig->addFunction(new TwigFunction('showPostDate', function ($post) {
        return !isRootsShootsPost($post);
    }));

    return $twig;
});
