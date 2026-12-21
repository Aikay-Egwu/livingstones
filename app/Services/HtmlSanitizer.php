<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Strips disallowed markup and attributes from rich-text teaching content.
 *
 * The allowlist is intentionally small: only text-formatting and link tags
 * survive. Anything else is unwrapped (its text kept) or dropped entirely,
 * so an attacker cannot inject scripts, event handlers, or dangerous URLs.
 */
class HtmlSanitizer
{
    /** Tags that are kept as-is. */
    private const ALLOWED = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'blockquote', 'code', 'pre', 'h2', 'h3', 'h4', 'hr', 'a',
    ];

    /** Tags whose contents are discarded completely, not just unwrapped. */
    private const STRIP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'];

    /** Attributes that may survive, keyed by tag. */
    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title'],
    ];

    /**
     * Return a safe subset of the supplied HTML.
     */
    public function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;

        // Suppress parse warnings and avoid injecting an html/body wrapper.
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

        $this->sanitizeChildren($root);

        // Reassemble the wrapper's children into a plain HTML string.
        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= (string) $document->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Walk a node's children, keeping allowed markup and removing the rest.
     */
    private function sanitizeChildren(DOMNode $node): void
    {
        // Snapshot the children first because the tree is mutated below.
        $children = iterator_to_array($node->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            // Dangerous elements go away along with everything inside them.
            if (in_array($tag, self::STRIP_WITH_CONTENT, true)) {
                $node->removeChild($child);

                continue;
            }

            // Unknown-but-harmless elements are unwrapped to keep their text.
            if (! in_array($tag, self::ALLOWED, true)) {
                $this->sanitizeChildren($child);
                $this->unwrap($child);

                continue;
            }

            $this->cleanAttributes($child, $tag);
            $this->sanitizeChildren($child);
        }
    }

    /**
     * Drop every attribute except the allowlisted, safe ones for the tag.
     */
    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRIBUTES[$tag] ?? [];

        // Collect names first: removing while iterating skips siblings.
        $names = [];

        foreach ($element->attributes as $attribute) {
            $names[] = $attribute->nodeName;
        }

        foreach ($names as $name) {
            $lower = strtolower($name);

            if (! in_array($lower, $allowed, true)) {
                $element->removeAttribute($name);

                continue;
            }

            if ($lower === 'href' && ! $this->isSafeUrl($element->getAttribute($lower))) {
                $element->removeAttribute($name);
            }
        }
    }

    /**
     * Replace an element with its own children.
     */
    private function unwrap(DOMElement $element): void
    {
        $parent = $element->parentNode;

        if (! $parent instanceof DOMNode) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    /**
     * Allow relative links plus http, https, and mailto only.
     */
    private function isSafeUrl(string $url): bool
    {
        $url = trim($url);

        if ($url === '') {
            return false;
        }

        // Relative paths and in-page anchors are safe.
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);

        if (! is_string($scheme)) {
            return false;
        }

        return in_array(strtolower($scheme), ['http', 'https', 'mailto'], true);
    }
}
