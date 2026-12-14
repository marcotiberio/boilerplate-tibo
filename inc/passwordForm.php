<?php

/**
 * Branded form for password protected posts, replacing the WordPress default.
 */

namespace Flynt\PasswordForm;

use Timber\Timber;

add_filter('the_password_form', function ($output, $post = null) {
    $post = get_post($post);
    if (!$post) {
        return $output;
    }

    // WordPress sets this cookie after a submit; if the form still shows, the password was wrong
    $hasError = isset($_COOKIE['wp-postpass_' . COOKIEHASH]);

    return Timber::compile('templates/partials/_password-form.twig', [
        'action' => site_url('wp-login.php?action=postpass', 'login_post'),
        'redirect' => get_permalink($post),
        'inputId' => 'pwbox-' . $post->ID,
        'hasError' => $hasError,
        'labels' => [
            // German defaults like the rest of the theme; TranslatePress handles other languages
            'eyebrow' => 'Geschützter Inhalt',
            // Raw title, without the "Protected:" prefix
            'title' => $post->post_title,
            'intro' => 'Dieser Inhalt ist passwortgeschützt. Bitte geben Sie das Passwort ein, um ihn anzuzeigen.',
            'password' => 'Passwort',
            'submit' => 'Freischalten',
            'error' => 'Das Passwort ist nicht korrekt. Bitte versuchen Sie es erneut.',
        ],
    ]);
}, 10, 2);
