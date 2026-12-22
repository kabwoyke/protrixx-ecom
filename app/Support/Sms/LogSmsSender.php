<?php

namespace App\Support\Sms;

use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Log;

/** Sends nothing. For development, and until a shop chooses a provider. */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        // The order link gives access to an address, so it stays out of the log.
        Log::info('SMS not sent (log driver)', [
            'phone' => PhoneNumber::mask($phone),
            'message' => preg_replace('#https?://\S+#', '[link]', $message),
        ]);
    }
}
