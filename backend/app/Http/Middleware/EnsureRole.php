<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['message' => 'غير مصرح'], 401);
        }
        if (empty($roles) || $user->hasRole($roles)) {
            return $next($request);
        }
        return response()->json(['message' => 'ليس لديك صلاحية للوصول إلى هذا المورد'], 403);
    }
}
