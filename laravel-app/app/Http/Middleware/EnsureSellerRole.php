<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSellerRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->isSeller() || !$user->sellerProfile) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Seller account authentication required.'], 403);
            }

            return redirect('/seller/login')->with('error', 'Seller account authentication required.');
        }
        return $next($request);
    }
}
