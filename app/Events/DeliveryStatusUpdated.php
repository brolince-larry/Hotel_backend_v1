<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DeliveryStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Order  $order,
        public string $type,    // 'out_for_delivery' | 'arrived' | 'completed'
        public string $message,
    ) {}

    public function broadcastOn(): array
    {
        return [
            // Rider/kitchen/cashier dashboard channel
            new Channel('delivery-dashboard'),
            // Customer personal channel for their order
            new Channel("order.{$this->order->order_number}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'delivery.status.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'order_number'   => $this->order->order_number,
            'status'         => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'type'           => $this->type,
            'message'        => $this->message,
            'customer_name'  => $this->order->customer_name,
            'delivered_at'   => $this->order->delivered_at,
        ];
    }
}
