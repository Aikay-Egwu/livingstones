<?php

use App\Services\HtmlSanitizer;

/** Fresh sanitizer instance for each test. */
function sanitizer(): HtmlSanitizer
{
    return new HtmlSanitizer;
}

test('allowed formatting tags are preserved', function () {
    $clean = sanitizer()->clean('<p>Hello <strong>world</strong> and <em>friends</em></p>');

    expect($clean)->toBe('<p>Hello <strong>world</strong> and <em>friends</em></p>');
});

test('script tags and their contents are removed', function () {
    $clean = sanitizer()->clean('<p>Safe</p><script>alert("xss")</script>');

    expect($clean)->toBe('<p>Safe</p>')
        ->and($clean)->not->toContain('script')
        ->and($clean)->not->toContain('alert');
});

test('event handler attributes are stripped', function () {
    $clean = sanitizer()->clean('<p onclick="evil()">Hi</p><img src=x onerror="evil()">');

    expect($clean)->toBe('<p>Hi</p>')
        ->and($clean)->not->toContain('onclick')
        ->and($clean)->not->toContain('onerror');
});

test('javascript and data URLs are stripped from links', function () {
    $javascript = sanitizer()->clean('<a href="javascript:alert(1)">click</a>');
    $data = sanitizer()->clean('<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>');

    expect($javascript)->toBe('<a>click</a>')
        ->and($data)->toBe('<a>x</a>');
});

test('safe links keep their href', function () {
    $https = sanitizer()->clean('<a href="https://example.com">go</a>');
    $relative = sanitizer()->clean('<a href="/teachings">archive</a>');

    expect($https)->toBe('<a href="https://example.com">go</a>')
        ->and($relative)->toBe('<a href="/teachings">archive</a>');
});

test('unknown elements are unwrapped but keep their text', function () {
    $clean = sanitizer()->clean('<div><span>kept</span></div>');

    expect($clean)->toBe('kept');
});

test('style attributes are removed', function () {
    $clean = sanitizer()->clean('<p style="color:red">text</p>');

    expect($clean)->toBe('<p>text</p>');
});
