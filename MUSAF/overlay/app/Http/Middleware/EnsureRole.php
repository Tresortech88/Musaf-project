<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        abort_unless($u && $u->status === 'active' && in_array($u->role->value, $roles, true), 403, 'Accès réservé.');
        return $next($request);
    }
}
