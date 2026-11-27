<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

class ValidateAuthToken
{
    public function handle(Request $request, Closure $next, $strict = 'true'): Response
    {
        $strict = filter_var($strict, FILTER_VALIDATE_BOOL);

        $authHeader = $request->header('Authorization');

        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return $this->handleFailure($request, $next, $strict, 'Missing token');
        }

        $token = trim(str_replace('Bearer', '', $authHeader));

        try {
            $payload = JWT::decode(
                $token,
                new Key(config('jwt.public_key'), 'RS256')
            );
        } catch (Throwable $e) {
            return $this->handleFailure($request, $next, $strict, 'Invalid token');
        }

        /*
         |---------------------------------------------------
         | Validate required claims
         |---------------------------------------------------
         */
        if (
            empty($payload->sub) ||
            !is_numeric($payload->sub)
        ) {
            return $this->handleFailure($request, $next, $strict, 'Invalid user payload');
        }

        /*
         |---------------------------------------------------
         | Extract values
         |---------------------------------------------------
         */
        $userId = (int) $payload->sub;
        $scopes = [];
        $roles = [];

        if (!empty($payload->scopes) && is_array($payload->scopes)) {
            $scopes = $payload->scopes;
        } elseif (!empty($payload->permissions) && is_array($payload->permissions)) {
            // fallback if permissions are used instead
            $scopes = $payload->permissions;
        }

        if (!empty($payload->roles) && is_array($payload->roles)) {
            $roles = $payload->roles;
        }

        /*
         |---------------------------------------------------
         | Attach to request
         |---------------------------------------------------
         */
        $request->attributes->add([
            'user_id' => $userId,
            'roles' => $roles,
            'scopes'  => $scopes,
            'jwt'     => $payload, // 
        ]);

        return $next($request);
    }

    private function handleFailure(
        Request $request,
        Closure $next,
        bool $strict,
        string $message
    ): Response {
        if ($strict) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => $message,
            ], 401);
        }

        // non-strict → continue silently
        return $next($request);
    }
}
