<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolPasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->doitChangerMotDePasse()) {
            return $next($request);
        }

        $autorisees = ['password.premiere', 'password.premiere.update', 'logout'];
        if (in_array($request->route()?->getName(), $autorisees, true)) {
            return $next($request);
        }

        return redirect()->route('password.premiere');
    }
}
