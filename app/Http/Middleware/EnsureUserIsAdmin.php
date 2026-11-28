<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request continue only if the logged-in user is an admin.
 * Used on the dashboard pages (web.php) and on the admin API (api.php).
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAdmin()) {
            // API requests get JSON, browser pages get the 403 error page.
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden. Admins only.'], 403);
            }

            abort(403, 'Admins only.');
        }

        return $next($request);
    }
}
