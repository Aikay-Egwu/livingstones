<?php

namespace App\Support;

/**
 * Loads the stylesheet shared by the HTML mail layouts.
 *
 * Laravel's Markdown mail renderer consumes the same file as its inline theme,
 * which keeps plain notification emails visually aligned with the bespoke
 * newsletter templates.
 */
final class MailTheme
{
    public static function css(): string
    {
        $path = resource_path('views/mail/themes/living-stones.css');

        return is_file($path) ? (string) file_get_contents($path) : '';
    }
}
