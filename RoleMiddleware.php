<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     * Usage: middleware('role:admin') or middleware('role:company')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles)) {
            return response()->json([
                'status'  => false,
                'message' => 'غير مصرح لك بالوصول إلى هذا المورد.',
            ], 403);
        }

        // Extra check: company must be active/approved
        if ($user->role === 'company' && $user->status !== 'active') {
            return response()->json([
                'status'  => false,
                'message' => 'حسابك كشركة في انتظار الموافقة أو تم تعليقه.',
            ], 403);
        }

        return $next($request);
    }
}
