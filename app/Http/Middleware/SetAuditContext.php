<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAuditContext
{
    /**
     * Expose the signed-in user to the database triggers that write audit rows.
     */
    public function handle(Request $request, Closure $next): Response
    {
        set_audit_context($request->user()?->id);

        return $next($request);
    }
}
