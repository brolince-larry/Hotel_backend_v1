<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
//use Illuminate\Notifications\Messages\VonageMessage; // or AfricasTalking for Kenya

class DeliveryNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $type,
        public string $message,
    ) {}

    public function via(object $notifiable): array
    {
        // Add 'vonage' for SMS, 'mail' for email, 'broadcast' for push
        return ['database']; // extend as needed
    }

    /**
     * Store notification in DB for polling / notification center.
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type'    => $this->type,
            'message' => $this->message,
        ];
    }

    /**
     * Vonage/Africa's Talking SMS — uncomment and configure as needed.
     */
    // public function toVonage(object $notifiable): VonageMessage
    // {
    //     return (new VonageMessage)->content($this->message)->from('SAVORY');
    // }
}
