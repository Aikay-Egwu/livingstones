<?php

namespace App\Services;

use DOMDocument;
use DOMElement;

/**
 * Prepares newsletter HTML for delivery: it sanitizes the stored rich text and
 * rewrites outgoing links so clicks can be attributed to a single recipient.
 */
class NewsletterBody
{
    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    /**
     * Return a safe subset of the supplied HTML.
     */
    public function sanitize(string $html): string
    {
        return $this->sanitizer->clean($html);
    }

    /**
     * Rewrite every external link so clicks route through the tracking URL.
     *
     * The original destination is preserved in a `url` query parameter, which
     * the tracking controller validates against the allowed schemes.
     */
    public function trackLinks(string $html, string $clickBase): string
    {
        if ($html === '' || $clickBase === '') {
            return $html;
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ($document->getElementsByTagName('a') as $anchor) {
            $href = $anchor->getAttribute('href');

            // Only absolute http(s) links are worth tracking.
            if (! preg_match('#^https?://#i', $href)) {
                continue;
            }

            $separator = str_contains($clickBase, '?') ? '&' : '?';
            $anchor->setAttribute('href', $clickBase.$separator.'url='.rawurlencode($href));
        }

        $root = $document->getElementsByTagName('div')->item(0);

        if (! $root instanceof DOMElement) {
            return $html;
        }

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= (string) $document->saveHTML($child);
        }

        return trim($output);
    }
}
