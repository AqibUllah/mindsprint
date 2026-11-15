<?php

namespace App\Services;

use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class GuestIdentity
{
    /**
     * Return a stable, non-reversible identifier for this browser.
     * The encrypted HTTP-only cookie survives browser restarts, unlike a
     * short-lived server session. Clearing cookies or using another browser
     * creates a new guest identity; preventing that requires account-level identity.
     */
    public function tokenHash(): string
    {
        $token = request()->cookie('mindsprint_visitor')
            ?: session()->get('mindsprint.visitor_token');

        if (! is_string($token) || $token === '') {
            $token = (string) Str::uuid();
        }

        session()->put('mindsprint.visitor_token', $token);

        Cookie::queue(cookie(
            'mindsprint_visitor',
            $token,
            60 * 24 * 365,
            '/',
            null,
            request()->isSecure(),
            true,
            false,
            'lax',
        ));

        return hash_hmac('sha256', $token, (string) config('app.key'));
    }
}
