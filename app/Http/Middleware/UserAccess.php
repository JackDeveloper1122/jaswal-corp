<?php

namespace App\Http\Middleware;

use App\Support\RoleRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UserAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, $userType): Response
    {
        if (auth()->user()->type == $userType) {
            return $next($request);
        }
        else {
            // An emailed link opened while signed in as a different role: take
            // them to their own dashboard rather than a dead error page.
            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect(RoleRedirect::dashboardUrl(auth()->user()))
                    ->with('link_notice', 'That link is for a different account. Sign in with the account the email was sent to if you need to open it.');
            }

            abort(403, 'Unauthorized action.');
        }
    }
}
