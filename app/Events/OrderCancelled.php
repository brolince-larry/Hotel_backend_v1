<?php
namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCancelled implements ShouldBroadcast
{
use Dispatchable, SerializesModels;

public $orderId;
public $message;

public function __construct(Order $order)
{
$this->orderId = $order->id;
$this->message = "Order #{$order->order_number} was cancelled.";
}

public function broadcastOn(): array
{
return [new PrivateChannel('sector.POS')];
}
}
