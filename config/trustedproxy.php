<?php

// Reverse proxies whose forwarded headers (X-Forwarded-*) Laravel may trust.
// Set TRUSTED_PROXIES to the proxy IPs (or "*" if the app is never reached directly).
return [
    'proxies' => env('TRUSTED_PROXIES'),
];
