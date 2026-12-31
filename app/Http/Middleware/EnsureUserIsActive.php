<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Reject API tokens held by other roles or by users whose account has been deactivated.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user?->role_id === Role::USER, 401);
        abort_unless($user->isActive(), 403, 'Your account is inactive.');
        abort_if($user->isExpired(), 403, 'Your validity has expired. Please contact support.');

        return $next($request);
    }
}
