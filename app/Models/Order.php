<?php

namespace App\Models;

use App\Events\OrderCancelled;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Order extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_email',   // NEW: for receipt notifications
        'order_type',       // NEW: 'dine_in' or 'delivery'
        'table_number',     // Nullable for delivery
        'delivery_address', // NEW
        'latitude',         // NEW: for Mapbox
        'longitude',        // NEW: for Mapbox
        'delivery_fee',     // NEW: Transport Tax
        'total_price',
        'handled_by',
        'cancelled_by',
        'cancelled_at',
        'status',
        'payment_status',
        'paid_at',
    ];

    protected $casts = [
        'total_price'  => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'latitude'     => 'float',
        'longitude'    => 'float',
        'paid_at'      => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    /* ── Boot ── */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (! $order->order_number) {
                $order->order_number = 'SAV-' . strtoupper(Str::random(6));
            }
        });
    }

    /* ── Phone normalizer ── */
    public function setCustomerPhoneAttribute(string $value): void
    {
        $phone = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (str_starts_with($phone, '7') || str_starts_with($phone, '1')) {
            $phone = '254' . $phone;
        }
        $this->attributes['customer_phone'] = $phone;
    }

    /* ── Relationships ── */
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function cashier(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
    public function notifications(): HasMany { return $this->hasMany(OrderNotification::class); }

    /* ── Business logic ── */

    /**
     * OPTIMIZED: Recalculates total including the Transport Tax (delivery_fee).
     */
    public function recalculateTotal(): void
    {
        $itemsSubtotal = $this->items()
            ->selectRaw('SUM(price * quantity) as total')
            ->value('total') ?? 0;

        // Final Total = Food + Transport Tax
        $finalTotal = $itemsSubtotal + ($this->delivery_fee ?? 0);

        $this->updateQuietly(['total_price' => $finalTotal]);
    }


    public function getCoordinatesAttribute(): array
    {
        return [
            'lng' => $this->longitude,
            'lat' => $this->latitude
        ];
    }

    public function canBeCancelled(): bool
    {
        return $this->created_at->diffInMinutes(now()) <= 2
            && ! in_array($this->status, ['completed', 'cancelled', 'ready', 'out_for_delivery']);
    }

    public function cancel(string $by = 'customer'): void
    {
        if (! $this->canBeCancelled()) {
            throw new \Exception('Cancellation window has expired or order is already being prepared.');
        }

        $this->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $by,
        ]);

        event(new OrderCancelled($this));
    }

    public function markAsPaid(): void
    {
        $this->update(['payment_status' => 'paid', 'paid_at' => now()]);

        foreach ($this->items as $item) {
            $item->food?->incrementPopularity($item->quantity);
        }
    }
}
