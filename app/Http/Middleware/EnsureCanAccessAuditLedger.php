<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCanAccessAuditLedger
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->canAccessAuditLedger()) {
            abort(403, 'Hanya petugas, auditor, atau administrator yang dapat mengakses ledger audit.');
        }

        return $next($request);
    }
}
