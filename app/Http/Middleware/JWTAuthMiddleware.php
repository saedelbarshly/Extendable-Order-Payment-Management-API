<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request and validate JWT token
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            // Check if Authorization header exists
            if (!$request->hasHeader('Authorization')) {
                return response()->json([
                    'message' => 'Authorization token not found.'
                ], 401);
            }

            // Attempt to authenticate the user from the token
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json([
                    'message' => 'Unauthenticated.'
                ], 401);
            }

            // Set the authenticated user in the request
            $request->setUserResolver(fn() => $user);

        } catch (TokenExpiredException $e) {
            return response()->json([
                'message' => 'Token has expired.'
            ], 401);

        } catch (TokenInvalidException $e) {
            return response()->json([
                'message' => 'Token is invalid.'
            ], 401);

        } catch (JWTException $e) {
            return response()->json([
                'message' => 'Authorization token not found.'
            ], 401);
        }

        return $next($request);
    }
}
