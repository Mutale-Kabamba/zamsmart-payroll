<?php

namespace App\Http\Controllers;

use App\Services\Lenco\LencoPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives Lenco collection events (signature checked by VerifyLencoSignature). */
class LencoWebhookController extends Controller
{
    public function __invoke(Request $request, LencoPaymentService $payments): JsonResponse
    {
        $event = (string) $request->input('event');

        if (! in_array($event, ['collection.successful', 'collection.failed'], true) || ! is_array($request->input('data'))) {
            return response()->json(['status' => 'ignored']);
        }

        $result = $payments->apply($request->input('data'), 'webhook:'.$event);

        // Always 200 once the signature is good, so Lenco stops retrying; mismatches are logged as critical.
        return response()->json(['status' => $result]);
    }
}
