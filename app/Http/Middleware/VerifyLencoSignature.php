<?php

namespace App\Http\Middleware;

use App\Services\Lenco\LencoClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/** Only webhooks signed by Lenco get through: HMAC-SHA512 of the raw body, keyed with SHA-256(secret key). */
class VerifyLencoSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $signature = (string) $request->header('X-Lenco-Signature', '');

        if (blank(config('services.lenco.secret_key'))) {
            abort(503, 'Lenco is not configured.');
        }

        $expected = hash_hmac('sha512', $request->getContent(), LencoClient::webhookKey());

        if ($signature === '' || ! hash_equals($expected, strtolower($signature))) {
            Log::warning('Rejected Lenco webhook with an invalid signature', ['ip' => $request->ip()]);
            abort(401, 'Invalid Lenco webhook signature.');
        }

        return $next($request);
    }
}
