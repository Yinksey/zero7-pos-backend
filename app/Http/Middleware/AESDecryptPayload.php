<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AESDecryptPayload
{
    public function handle(Request $request, Closure $next): Response
    {
        // Skip decryption for certain routes
        if ($this->shouldSkip($request)) {
            return $next($request);
        }

        try {
            // dd($request->input('data'));
            $encryptedCardData = base64_decode($request->input('data'));
            
            logger()->debug('Encrypted card data received: ' . $encryptedCardData);

            if (!$encryptedCardData) {
                throw new \RuntimeException('No encrypted card data found in request');
            }

            $decrypted = $this->decryptPayload( $encryptedCardData, env('AES256_KEY'), env('AES256_IV'));

            // Replace request content with decrypted data
            $request->replace(
                json_decode($decrypted, true) ?? []
            );

        } catch (\Exception $e) {
            Log::error('Payload decryption failed: ' . $e->getMessage());
            return response()->json([
                'error' => 'Invalid request payload',
                'message' => $e->getMessage()
            ], 400);
        }

        return $next($request);
    }

    protected function decryptPayload(string $encryptedData, string $key, string $iv): string
    {
        $key = base64_decode($key);
        $iv = base64_decode($iv);

        if (strlen($key) !== 32) {
            throw new \RuntimeException('Invalid key length');
        }

        logger()->debug('Decrypting payload with key: ' . base64_encode($key) . ' and iv: ' . base64_encode($iv));
        
        $decrypted = openssl_decrypt( $encryptedData, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );

        if ($decrypted === false) {
            throw new \Exception(
                'Decryption failed: ' . openssl_error_string()
            );
        }

        logger()->debug('Decrypted payload: ' . $decrypted);
        return $decrypted;
    }

    protected function shouldSkip(Request $request): bool
    {
        return in_array($request->method(), ['GET', 'OPTIONS', 'HEAD']) ||
               $request->is('webhook/*');
    }
}