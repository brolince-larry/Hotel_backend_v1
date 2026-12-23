<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'table_number',
        'total_price',
        'handled_by',
        'cancelled_by',
        'cancelled_at',
        'status',
        'payment_status',
        'paid_at',
    ];

    protected $casts = [
        'total_price'   => 'decimal:2',
        'paid_at'       => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($order) {
            // Generate a shorter, readable Order Number instead of a long UUID
            if (!$order->order_number) {
                $order->order_number = 'SAV-' . strtoupper(Str::random(6));
            }
        });
    }

    /**
     * Mutator to normalize phone number to 254... format
     * This trims leading 0, +, or spaces and prepends 254 if needed.
     */
    public function setCustomerPhoneAttribute($value)
    {
        $phone = preg_replace('/[^0-9]/', '', $value); // remove non-numeric chars

        if (str_starts_with($phone, '0')) {
            $phone = '254' . substr($phone, 1);
        } elseif (str_starts_with($phone, '7') || str_starts_with($phone, '1')) {
            $phone = '254' . $phone;
        }

        $this->attributes['customer_phone'] = $phone;
    }

    /* Relationships */
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function cashier(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
    public function payment(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(Payment::class); }

    /* Business Logic */
    public function totalPrice(): void
    {
        $total = $this->items()->selectRaw('SUM(price * quantity) as total')->value('total') ?? 0;
        $this->updateQuietly(['total_price' => $total]);
    }

    public function canBeCancelled(): bool
    {
        return $this->created_at->diffInMinutes(now()) <= 2
            && !in_array($this->status, ['completed','cancelled']);
    }

    public function cancel($by = 'customer'): void
    {
        if (!$this->canBeCancelled()) throw new \Exception('Cancellation window expired');
        $this->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $by]);
        event(new \App\Events\OrderCancelled($this));
    }

    public function markAsPaid(): void
    {
        $this->update(['payment_status' => 'paid', 'paid_at' => now()]);
        foreach ($this->items as $item) {
            $item->food?->incrementPopularity($item->quantity);
        }
    }
}
