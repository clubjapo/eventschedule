<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireClubJapoAdmin
{
    /**
     * Keep the organiser application private while ClubJapo Events is in its
     * initial, administrator-only phase. This deliberately applies only when
     * ClubJapo SSO is enabled, leaving normal self-hosted installations intact.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('clubjapo.enabled') || $request->user()?->isAdmin()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['error' => 'El acceso de organizadores todavía no está disponible.'], 403);
        }

        return redirect()->route('clubjapo.access.pending');
    }
}
