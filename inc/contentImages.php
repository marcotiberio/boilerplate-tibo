<?php

/**
 * Images inserted through the text editor.
 *
 * The layout stretches every content image to the column width, so an image
 * inserted at a small size (e.g. "Medium", 300px) is blurry. Serve such
 * images at "Large" with a fresh srcset, and default the insert dialog to
 * "Large" so new images start out sharp.
 */

namespace Flynt\ContentImages;

const TARGET_SIZE = 'large';
const SMALL_SIZES = ['thumbnail', 'medium', 'medium_large'];

add_filter('pre_option_image_default_size', function () {
    return TARGET_SIZE;
});

// Templates escape wysiwyg output with wp_kses_post, which drops srcset/sizes
// by default. Keep them so browsers can pick the sharpest fitting file.
add_filter('wp_kses_allowed_html', function ($tags, $context) {
    if ($context === 'post' && isset($tags['img'])) {
        $tags['img']['srcset'] = true;
        $tags['img']['sizes'] = true;
    }

    return $tags;
}, 10, 2);

// Runs inside wp_filter_content_tags(), which ACF also applies to wysiwyg fields.
add_filter('wp_content_img_tag', function ($image, $context, $attachmentId) {
    if (!$attachmentId || !preg_match('/\bsize-(' . implode('|', SMALL_SIZES) . ')\b/', $image, $match)) {
        return $image;
    }

    $large = wp_get_attachment_image_src($attachmentId, TARGET_SIZE);
    if (!$large) {
        return $image;
    }

    [$src, $width, $height] = $large;

    // Drop the old size's attributes, then let WordPress rebuild srcset/sizes.
    $image = preg_replace('/\s(srcset|sizes|width|height)="[^"]*"/', '', $image);
    $image = preg_replace('/\ssrc="[^"]*"/', sprintf(' src="%s" width="%d" height="%d"', esc_url($src), $width, $height), $image);
    $image = str_replace($match[0], 'size-' . TARGET_SIZE, $image);

    return wp_image_add_srcset_and_sizes($image, wp_get_attachment_metadata($attachmentId), $attachmentId);
}, 10, 3);
