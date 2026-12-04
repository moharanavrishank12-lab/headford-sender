<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $given = (string) $request->bearerToken();
        $t = (string) config('sender.api_token');
        $pc = strlen($t) >= 20 && hash_equals($t, $given);
        // Sales Manager ka alag token: sirf GET /api/sync (padhna), aur kuch nahi
        $st = (string) config('sender.sales_api_token');
        $sales = ! $pc && strlen($st) >= 20 && hash_equals($st, $given) && $request->isMethod('GET') && $request->is('api/sync');
        if (! $pc && ! $sales) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}
