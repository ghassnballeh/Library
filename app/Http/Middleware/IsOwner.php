<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsOwner
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if($request->user()->role !='owner')
            {
                return response()->json([
                    'success' => false,
                    'message' =>'Unauthorized',
                ],403);
            }
        return $next($request);
    }
}
