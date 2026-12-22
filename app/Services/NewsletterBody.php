<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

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
     * Convert the sanitised HTML body into a readable plain-text alternative.
     */
    public function plainText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementsByTagName('div')->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        $text = $this->renderText($root);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        return trim($text);
    }

    /**
     * Render a DOM subtree as readable plain text, keeping paragraph and list breaks.
     */
    private function renderText(DOMNode $node): string
    {
        $text = '';

        foreach ($node->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $text .= $child->nodeValue;

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);
            $inner = $this->renderText($child);

            $text .= match ($tag) {
                'br' => "\n",
                'p', 'h2', 'h3', 'h4' => trim($inner)."\n\n",
                'li' => '• '.trim($inner)."\n",
                'ul', 'ol' => trim($inner)."\n\n",
                'blockquote' => $this->quote(trim($inner)),
                'pre' => trim($inner)."\n\n",
                'hr' => "---\n\n",
                'a' => $this->linkText($child, trim($inner)),
                default => $inner,
            };
        }

        return $text;
    }

    /**
     * Prefix each line of a blockquote so it remains distinct in plain text.
     */
    private function quote(string $text): string
    {
        $lines = preg_split('/\R/', $text) ?: [];

        return '> '.implode("\n> ", $lines)."\n\n";
    }

    /**
     * Include the destination after a link label when it adds useful context.
     */
    private function linkText(DOMElement $anchor, string $label): string
    {
        $href = trim($anchor->getAttribute('href'));

        if ($href === '' || str_starts_with($href, '#') || $href === $label) {
            return $label;
        }

        if ($label === '') {
            return $href;
        }

        return $label.' ('.$href.')';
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
