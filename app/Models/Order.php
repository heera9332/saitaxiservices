<?php

namespace App\Models;

use App\Enums\OrderPaymentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'order_number',
    'order_key',
    'parent_order_id',
    'type',
    'status',
    'currency',
    'subtotal_amount',
    'discount_amount',
    'tax_amount',
    'shipping_amount',
    'total_amount',
    'customer_id',
    'booking_id',
    'billing_email',
    'payment_method',
    'payment_method_title',
    'payment_status',
    'transaction_id',
    'customer_note',
    'ip_address',
    'user_agent',
    'created_via',
    'date_paid_at',
    'date_completed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => OrderPaymentStatus::class,
            'subtotal_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'date_paid_at' => 'datetime',
            'date_completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            if (empty($order->order_number)) {
                do {
                    $code = 'ORD-'.strtoupper(Str::random(8));
                } while (static::query()->where('order_number', $code)->exists());

                $order->order_number = $code;
            }

            if (empty($order->order_key)) {
                $order->order_key = 'wc_order_'.Str::random(24);
            }
        });
    }

    /** @return BelongsTo<Order, $this> */
    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return HasMany<OrderAddress, $this> */
    public function addresses(): HasMany
    {
        return $this->hasMany(OrderAddress::class);
    }

    /** @return HasOne<OrderAddress, $this> */
    public function billingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('address_type', 'billing');
    }

    /** @return HasOne<OrderAddress, $this> */
    public function shippingAddress(): HasOne
    {
        return $this->hasOne(OrderAddress::class)->where('address_type', 'shipping');
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<OrderMeta, $this> */
    public function meta(): HasMany
    {
        return $this->hasMany(OrderMeta::class);
    }

    /** @return HasMany<OrderNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest()->latest('id');
    }

    public function getMeta(string $key, ?string $default = null): ?string
    {
        $record = $this->relationLoaded('meta')
            ? $this->meta->firstWhere('meta_key', $key)
            : $this->meta()->where('meta_key', $key)->first();

        return $record?->meta_value ?? $default;
    }

    public function setMeta(string $key, ?string $value): OrderMeta
    {
        return $this->meta()->updateOrCreate(
            ['meta_key' => $key],
            ['meta_value' => $value],
        );
    }

    public function addNote(string $content, ?User $author = null, bool $isCustomerNote = false): OrderNote
    {
        return $this->notes()->create([
            'author_id' => $author?->id,
            'author_name' => $author?->name ?? 'System',
            'content' => $content,
            'is_customer_note' => $isCustomerNote,
        ]);
    }
}
