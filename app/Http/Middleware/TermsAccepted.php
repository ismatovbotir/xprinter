<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When a new terms version is published, the owner must accept it before using the cabinet.
 * Staff keep working; the layout shows them a banner asking the owner to accept.
 */
class TermsAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->isOwner() && $user->company?->needsTermsAcceptance()) {
            return redirect()->route('marketplace.terms.show');
        }

        return $next($request);
    }
}
