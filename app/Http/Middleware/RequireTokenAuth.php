<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class RequireTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $header = $request->header('Authorization');
        if ($header && str_starts_with($header, 'Token ')) {
            $token = substr($header, 6);
            $accessToken = PersonalAccessToken::findToken($token);
            if ($accessToken) {
                Auth::login($accessToken->tokenable);
                return $next($request);
            }
        }
        return response()->json(['errors' => ['auth' => ['unauthorized']]], 401);
    }
}
