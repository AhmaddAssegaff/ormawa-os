<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActivePeriod
{
    /**
     * Mutating workspace requests require an active period. Period-specific
     * immutability (old-period attachments etc.) is enforced by policies.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            $activePeriod = $request->attributes->get('activePeriod');
            if ($activePeriod === null) {
                abort(403, 'Tidak ada periode aktif untuk organisasi ini.');
            }
        }

        return $next($request);
    }
}
