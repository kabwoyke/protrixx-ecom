<?php

namespace App\Http\Controllers\Payments;

use App\Domain\Payments\CallbackData;
use App\Domain\Payments\PaymentLog;
use App\Http\Controllers\Controller;
use App\Jobs\ProcessStkCallback;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Records what arrived and answers at once. Nothing here changes a payment or an order. */
class StkCallbackController extends Controller
{
    public function __invoke(Request $request, string $secret): JsonResponse
    {
        $expected = (string) config('mpesa.callback_secret');

        abort_unless($expected !== '' && hash_equals($expected, $secret), 404);

        $payload = $request->json()->all();

        if (strlen($request->getContent()) <= 16_384 && CallbackData::from($payload)) {
            $log = PaymentLog::query()->create(['direction' => 'in', 'payload' => $payload, 'ip' => $request->ip()]);

            ProcessStkCallback::dispatch($log->id);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
