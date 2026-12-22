<?php

use App\Services\HtmlSanitizer;
use App\Services\NewsletterBody;

test('newsletter html is converted to structured plain text', function () {
    $body = new NewsletterBody(new HtmlSanitizer);

    $text = $body->plainText(
        '<p>Hello <strong>friends</strong>,</p>'
        .'<p>Read <a href="https://example.com/news">the news</a>.</p>'
        .'<blockquote><p>Be still.</p></blockquote>'
        .'<ul><li>One</li><li>Two</li></ul>'
    );

    expect($text)
        ->toContain('Hello friends,')
        ->toContain('Read the news (https://example.com/news).')
        ->toContain('> Be still.')
        ->toContain("• One\n• Two")
        ->not->toContain('<p>');
});

test('empty newsletter html becomes empty plain text', function () {
    $body = new NewsletterBody(new HtmlSanitizer);

    expect($body->plainText(''))->toBe('');
});
