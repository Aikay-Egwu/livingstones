<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Records newsletter engagement for a single recipient: opens are tracked with
 * an invisible pixel and clicks with a redirect that validates its target.
 */
class NewsletterTrackingController extends Controller
{
    /**
     * Record the open and return a 1x1 transparent pixel.
     */
    public function open(string $token): Response
    {
        $send = NewsletterSend::where('token', $token)->first();

        // Only the first open is timestamped.
        if ($send !== null && $send->opened_at === null) {
            $send->update(['opened_at' => now()]);
        }

        // A 1x1 transparent GIF; the literal is always valid so the cast is safe.
        $pixel = (string) base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);

        return response($pixel, 200, [
            'Content-Type' => 'image/gif',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Record the click and redirect the recipient to the original destination.
     */
    public function click(Request $request, string $token): RedirectResponse
    {
        $send = NewsletterSend::where('token', $token)->first();

        if ($send !== null && $send->clicked_at === null) {
            $send->update(['clicked_at' => now()]);
        }

        return redirect()->away($this->destination($request->string('url')->toString()));
    }

    /**
     * Only allow safe absolute http(s) destinations; anything else falls back
     * to the site root so the redirect can never be abused as an open redirect.
     */
    private function destination(string $url): string
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        if ($url !== '' && is_string($scheme) && in_array(strtolower($scheme), ['http', 'https'], true)) {
            return $url;
        }

        return url('/');
    }
}
