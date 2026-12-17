<?php

/**
 * Serve Google Fonts from this site instead of Google's servers.
 *
 * The Typography options keep their Google Fonts URLs. The server downloads
 * the stylesheet and font files once into uploads/fonts-local/{hash}/ and the
 * page links that copy, so visitors' browsers never contact Google (no IP
 * transfer, no consent needed). A changed URL gets its own copy automatically.
 * If the download fails, no font stylesheet is printed (system fonts) and the
 * download is retried after RETRY_AFTER; Google is never used as a fallback.
 */

namespace Flynt\GoogleFontsLocal;

const DIRECTORY = 'fonts-local';
const RETRY_AFTER = HOUR_IN_SECONDS;
// A current browser user agent, so Google answers with woff2 files.
const USER_AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

/**
 * Print the stylesheet link for a Google Fonts URL, served from this site.
 *
 * @param string $googleUrl Google Fonts CSS URL from the Typography options.
 * @param string $id        id attribute of the link element.
 */
function printStylesheet($googleUrl, $id)
{
    $localUrl = getLocalStylesheetUrl($googleUrl);

    if ($localUrl) {
        printf("<link id='%s' href='%s' rel='stylesheet'>\n", esc_attr($id), esc_url($localUrl));
    }
}

/**
 * URL of the local copy of a Google Fonts stylesheet, creating it if needed.
 *
 * @param string $googleUrl
 * @return string Empty when no local copy exists and it could not be made.
 */
function getLocalStylesheetUrl($googleUrl)
{
    $googleUrl = html_entity_decode((string) $googleUrl);
    if (!isGoogleFontsUrl($googleUrl)) {
        return '';
    }

    $key = md5($googleUrl);
    $uploads = wp_get_upload_dir();
    $dir = trailingslashit($uploads['basedir']) . DIRECTORY . '/' . $key;
    $url = trailingslashit($uploads['baseurl']) . DIRECTORY . '/' . $key;
    $file = $dir . '/fonts.css';

    if (!is_file($file)) {
        if (get_transient('fonts_local_failed_' . $key) || !download($googleUrl, $dir, $file)) {
            return '';
        }
    }

    return $url . '/fonts.css?ver=' . filemtime($file);
}

function isGoogleFontsUrl($url)
{
    return (bool) preg_match('#^https://fonts\.googleapis\.com/css2?\?#', $url);
}

/**
 * Download the stylesheet and every font file it references, then write the
 * stylesheet with relative file names. Nothing is kept on partial failure.
 */
function download($googleUrl, $dir, $file)
{
    $failed = function () use ($googleUrl, $dir) {
        set_transient('fonts_local_failed_' . md5($googleUrl), 1, RETRY_AFTER);
        error_log('GoogleFontsLocal: could not download ' . $googleUrl);
        if (is_dir($dir)) {
            array_map('unlink', glob($dir . '/*') ?: []);
            rmdir($dir);
        }
        return false;
    };

    $css = fetch($googleUrl);
    if (!$css || !preg_match_all('#url\((https://fonts\.gstatic\.com/[^)\s]+)\)#', $css, $matches)) {
        return $failed();
    }

    if (!wp_mkdir_p($dir)) {
        return $failed();
    }

    foreach (array_unique($matches[1]) as $fontUrl) {
        $extension = pathinfo(wp_parse_url($fontUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'woff2';
        $name = md5($fontUrl) . '.' . sanitize_key($extension);
        $body = fetch($fontUrl);

        if (!$body || file_put_contents($dir . '/' . $name, $body) === false) {
            return $failed();
        }

        $css = str_replace($fontUrl, $name, $css);
    }

    if (file_put_contents($file, "/* Local copy of {$googleUrl} */\n" . $css) === false) {
        return $failed();
    }

    return true;
}

function fetch($url)
{
    $response = wp_remote_get($url, [
        'timeout' => 15,
        'user-agent' => USER_AGENT,
    ]);

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return '';
    }

    return wp_remote_retrieve_body($response);
}
