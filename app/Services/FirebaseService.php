<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class FirebaseService
{
    private $auth;
    private $messaging;

    public function __construct()
    {
        $credentialsPath = base_path(
            env('FIREBASE_CREDENTIALS')
        );

        $factory = (new Factory)
            ->withServiceAccount($credentialsPath);

        $this->auth = $factory->createAuth();
        $this->messaging = $factory->createMessaging();
    }

    public function createCustomToken(string $uid): string
    {
        $token = $this->auth->createCustomToken($uid);

        return $token->toString();
    }

    public function sendNotification(
        string $deviceToken,
        string $title,
        string $body
    ): void {
        $message = CloudMessage::new()
            ->toToken($deviceToken)
            ->withNotification(
                Notification::create($title, $body)
            );

        $this->messaging->send($message);
    }
}
