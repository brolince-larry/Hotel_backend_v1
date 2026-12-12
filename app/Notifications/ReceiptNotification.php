<?php

namespace App\Notifications;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ReceiptNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Order $order;

    /**
     * Create a new notification instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        // Generate PDF receipt
        $verificationUrl = URL::temporarySignedRoute(
            'api.orders.verify',
            now()->addHours(4),
            ['order' => $this->order->order_number]
        );

        $qrcode = base64_encode(QrCode::format('svg')->size(150)->errorCorrection('H')
            ->generate($verificationUrl));

        $pdf = Pdf::loadView('pdfs.receipt', [
            'order' => $this->order->load(['items.food']),
            'qrcode' => $qrcode,
        ]);

        return (new MailMessage)
            ->subject("Your Savory Receipt - Order {$this->order->order_number}")
            ->greeting("Hello {$this->order->customer_name}!")
            ->line('Thank you for your order. Your payment has been received and your order has been completed.')
            ->line("Order Number: {$this->order->order_number}")
            ->line("Total Amount: KES " . number_format($this->order->total_price, 2))
            ->attachData($pdf->output(), "Savory-Receipt-{$this->order->order_number}.pdf", [
                'mime' => 'application/pdf',
            ])
            ->line('Please find your receipt attached.')
            ->salutation('Thank you for choosing Savory!');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_number' => $this->order->order_number,
            'message' => 'Your receipt has been sent to your email.',
        ];
    }
}
