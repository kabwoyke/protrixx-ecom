<?php

namespace App\Notifications\Channels;

use App\Support\Sms\SmsSender;
use Illuminate\Notifications\Notification;

class SmsChannel
{
    public function __construct(private SmsSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $phone = $notifiable->routeNotificationFor('sms', $notification);

        if ($phone && method_exists($notification, 'toSms')) {
            $this->sender->send($phone, $notification->toSms($notifiable));
        }
    }
}
