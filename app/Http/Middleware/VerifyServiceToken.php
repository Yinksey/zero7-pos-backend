<?php
namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;

class VerifyServiceToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('X-Service-Token');

        if (!$token) {
            return response()->json(['message' => 'No token provided'], 401);
        }

        try {

            $publicKey = config('jwt.public_key');

            $decoded = JWT::decode($token, new Key($publicKey, 'RS256'));

            // Validate standard claims
            if ($decoded->iss !== env('JWT_ISSUER')) {
                return response()->json(['message' => 'Invalid issuer'], 401);
            }

            // Attach the token payload to request for later use
            $request->attributes->set('service_jwt', (array)$decoded);

            return $next($request);
        } catch (\Firebase\JWT\ExpiredException $e) {
            return response()->json(['message' => 'Token expired'], 401);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Invalid token: ' . $e->getMessage()], 401);
        }
    }
}
