<?php

namespace App\Support\Sms;

/** Implement this for an SMS provider and name the class in config/shop.php. Throw when sending fails. */
interface SmsSender
{
    public function send(string $phone, string $message): void;
}
