<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOwner
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || !$request->user()->isOwner()) {
            return response()->json([
                'message' => 'Akses ditolak. Hanya pemilik kos yang dapat melakukan aksi ini.'
            ], 403);
        }

        return $next($request);
    }
}
