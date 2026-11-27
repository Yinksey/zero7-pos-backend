<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SignatureHelper;

class VerifyServiceSignature
{
    // app/Http/Middleware/VerifyServiceSignature.php
    public function handle(Request $request, Closure $next)
    {
        $serviceId = $request->header('X-Service-Id');
        $signature = base64_decode($request->header('X-Service-Signature'));
        $timestamp = $request->header('X-Service-Timestamp');
        $kid = $request->header('X-Service-Kid');

        $payload = base64_decode($request->header('X-Payload'));

        abort_if(abs(time() - $timestamp) > 60, 401);


        $key = SignatureHelper::getPublicKey($serviceId, $kid);
        abort_if(!$key, 401);

        $data = hash(
            'sha256',
            $payload . $timestamp,
            true
        );

        $valid = openssl_verify(
            $data,
            $signature,
            base64_decode($key),
            OPENSSL_ALGO_SHA256
        );

        abort_unless($valid === 1, 401);

        $request->attributes->set('service_id', $serviceId);

        $request->merge(json_decode($payload, true) ?? []);

        return $next($request);
    }

}
