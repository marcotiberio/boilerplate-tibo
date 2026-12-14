<?php

/**
 * Accordion helpers: split editor HTML into question/answer panels and build FAQPage JSON-LD.
 */

namespace Flynt\Accordion;

/**
 * Split editor HTML into parts. Every H3 starts a panel holding the content up to the next H3 or H2;
 * everything else (intro, H2s) stays plain HTML.
 *
 * @return array<int, array{type: string, html?: string, panels?: array}>
 */
function splitPanels($html)
{
    $chunks = preg_split('#(<h[23][^>]*>.*?</h[23]>)#is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $parts = [];
    $panel = null;

    $flushPanel = function () use (&$parts, &$panel) {
        if ($panel === null) {
            return;
        }
        $last = count($parts) - 1;
        if ($last >= 0 && $parts[$last]['type'] === 'panels') {
            $parts[$last]['panels'][] = $panel;
        } else {
            $parts[] = ['type' => 'panels', 'panels' => [$panel]];
        }
        $panel = null;
    };

    foreach ($chunks as $chunk) {
        if (preg_match('#^<h3[^>]*>(.*?)</h3>$#is', $chunk, $match)) {
            $flushPanel();
            $panel = ['title' => trim(wp_specialchars_decode(wp_strip_all_tags($match[1]), ENT_QUOTES)), 'content' => ''];
        } elseif ($panel !== null && !preg_match('#^<h2#i', $chunk)) {
            $panel['content'] .= $chunk;
        } else {
            $flushPanel();
            if (trim($chunk) !== '') {
                $parts[] = ['type' => 'html', 'html' => $chunk];
            }
        }
    }
    $flushPanel();

    return $parts;
}

/**
 * FAQPage JSON-LD from panels, so search engines and LLMs can read the questions and answers.
 *
 * @param array $panels [{title, content}]
 * @return string|null
 */
function getFaqSchema($panels)
{
    $questions = [];
    foreach ($panels as $panel) {
        $answer = trim(wp_kses($panel['content'] ?? '', ['a' => ['href' => []], 'br' => [], 'p' => [], 'strong' => [], 'em' => [], 'ul' => [], 'ol' => [], 'li' => []]));
        if (($panel['title'] ?? '') === '' || $answer === '') {
            continue;
        }
        $questions[] = [
            '@type' => 'Question',
            'name' => $panel['title'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
        ];
    }

    return $questions ? wp_json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $questions,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : null;
}
