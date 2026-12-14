<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if (! $user->hasCompletedProfile()) {
            return redirect()->route('profile.complete');
        }

        if ($user->status === 'rejected') {
            return redirect()->route('account.rejected');
        }

        if ($user->status === 'pending') {
            return redirect()->route('account.pending');
        }

        return $next($request);
    }
}
