<?php

namespace App\Http\Service;

use Illuminate\Http\Request;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseNotifService
{
    protected $messaging;

    public function __construct(Messaging $messaging)
    {
        $this->messaging = $messaging;
    }

    public function send(string $token, string $title, string $body)
    {
        // Validation can be handled before calling this service method

        $message = CloudMessage::withTarget(
            'token',
            $token
        )->withNotification(
            Notification::create(
                $title,
                $body
            )
        );

        $result = $this->messaging->send($message);

        return $result;
    }
}