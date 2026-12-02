<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use App\Services\Midtrans\MidtransService;
use App\Support\OrderStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\Log;

/**
 * @property int $id_pesanan
 * @property int $id
 * @property string $code
 * @property string $customer_name
 * @property string $phone
 * @property string $address
 * @property float $total_price
 * @property string $payment_method
 * @property string $status
 *
 * @method static Order create(array $attributes = [])
 * @method static \Illuminate\Database\Eloquent\Builder|Order query()
 * @method static \Illuminate\Database\Eloquent\Builder|Order where($column, $operator = null, $value = null, $boolean = 'and')
 *
 * @mixin Builder
 */
class Order extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    // ── Order status constants ────────────────────────────────────────────────
    const STATUS_UNPAID = OrderStatus::WAITING_FOR_PAYMENT;

    const STATUS_WAITING = OrderStatus::WAITING_FOR_PAYMENT;

    const STATUS_WAITING_PROCESS = OrderStatus::WAITING_FOR_PROCESSING;

    const STATUS_PROCESSING = OrderStatus::PROCESSING;

    const STATUS_PAID = OrderStatus::WAITING_FOR_PROCESSING;

    const STATUS_SHIPPED = OrderStatus::SHIPPED;

    const STATUS_COMPLETED = OrderStatus::COMPLETED;

    const STATUS_CANCELLED = OrderStatus::CANCELLED;

    /** Hours a new payment deadline lasts (can be overridden in config). */
    const DEFAULT_DEADLINE_HOURS = 24;

    // ── Payment status constants ──────────────────────────────────────────────
    const PAYMENT_PENDING = 'pending';

    const PAYMENT_PAID = 'paid';

    const PAYMENT_FAILED = 'failed';

    const PAYMENT_CANCELLED = 'cancelled';

    const PAYMENT_EXPIRED = 'expired';

    const PAYMENT_SUCCESS_STATUSES = [self::PAYMENT_PAID, 'settlement', 'capture'];

    const PAYMENT_FAILED_STATUSES = [self::PAYMENT_FAILED, self::PAYMENT_CANCELLED, self::PAYMENT_EXPIRED];

    /**
     * Order statuses that count towards the "units sold" figures.
     *
     * Kept in one place so the storefront and the admin dashboard report
     * the same numbers.
     *
     * @var string[]
     */
    const STATUSES = OrderStatus::ALL;

    const PAID_STATUSES = OrderStatus::PAID;

    const ACTIVE_STATUSES = OrderStatus::ACTIVE;

    const CANCELLED_STATUSES = [self::STATUS_CANCELLED];

    const STATUS_TRANSITIONS = OrderStatus::TRANSITIONS;

    protected $fillable = [
        'pengguna_id',
        'kode_pesanan',
        'nama_pelanggan',
        'alamat',
        'no_telepon',
        'total_harga',
        'ongkos_kirim',
        'metode_pembayaran',
        'status',
        'no_resi',
        'status_pembayaran',
        'tanggal_bayar',
        'batas_pembayaran',
        'tanggal_pengajuan_batal',
        // English compatibility aliases (mapped via mutators):
        'user_id',
        'code',
        'customer_name',
        'address',
        'phone',
        'total_price',
        'shipping_cost',
        'payment_method',
        'payment_proof',
        'tracking_number',
        'payment_status',
        'payment_type',
        'paid_at',
        'payment_deadline',
        'cancel_requested_at',
        'raw_notification',
        'midtrans_order_id',
        'snap_token',
        'transaction_id',
        'bukti_pembayaran',
        'tipe_pembayaran',
        'notifikasi_mentah',
    ];

    protected $casts = [
        'total_harga' => 'decimal:2',
        'ongkos_kirim' => 'decimal:2',
        'tanggal_bayar' => 'datetime',
        'batas_pembayaran' => 'datetime',
        'tanggal_pengajuan_batal' => 'datetime',
    ];

    /**
     * The set of payment statuses considered final (no further transitions).
     *
     * @return string[]
     */
    public static function finalPaymentStatuses(): array
    {
        return [
            self::PAYMENT_PAID,
            self::PAYMENT_FAILED,
            self::PAYMENT_CANCELLED,
            self::PAYMENT_EXPIRED,
        ];
    }

    /**
     * Scope a query to orders that count towards the "units sold" figures:
     * either already paid or already moving through fulfilment.
     */
    public function scopePaid(Builder $query): Builder
    {
        return self::constrainPaidOrders($query);
    }

    public function scopePaymentPending(Builder $query): Builder
    {
        return $query
            ->where('pesanan.status', self::STATUS_UNPAID)
            ->where(function ($query): void {
                $query->whereNull('pesanan.status_pembayaran')
                    ->orWhere('pesanan.status_pembayaran', self::PAYMENT_PENDING);
            });
    }

    public function scopePaymentFailed(Builder $query): Builder
    {
        return $query->where(function ($query): void {
            $query->whereIn('pesanan.status_pembayaran', self::PAYMENT_FAILED_STATUSES)
                ->orWhereIn('pesanan.status', self::CANCELLED_STATUSES);
        });
    }

    public static function constrainPaidOrders(Builder|QueryBuilder $query, string $table = 'pesanan'): Builder|QueryBuilder
    {
        return $query
            ->whereNotIn("{$table}.status", self::CANCELLED_STATUSES)
            ->where(function ($query) use ($table): void {
                $query->whereIn("{$table}.status_pembayaran", self::PAYMENT_SUCCESS_STATUSES)
                    ->orWhere(function ($legacyPaid) use ($table): void {
                        $legacyPaid->whereIn("{$table}.status", self::PAID_STATUSES)
                            ->where(function ($payment) use ($table): void {
                                $payment->whereNull("{$table}.status_pembayaran")
                                    ->orWhereNotIn("{$table}.status_pembayaran", self::PAYMENT_FAILED_STATUSES);
                            });
                    });
            });
    }

    public function isCountedAsPaid(): bool
    {
        if (in_array($this->status, self::CANCELLED_STATUSES, true)) {
            return false;
        }

        if (in_array($this->payment_status, self::PAYMENT_SUCCESS_STATUSES, true)) {
            return true;
        }

        if (in_array($this->payment_status, self::PAYMENT_FAILED_STATUSES, true)) {
            return false;
        }

        return in_array($this->status, self::PAID_STATUSES, true);
    }

    public function getStatusAttribute(mixed $value): ?string
    {
        return $value === null ? null : OrderStatus::normalize((string) $value);
    }

    public function setStatusAttribute(mixed $value): void
    {
        $this->attributes['status'] = $value === null ? null : OrderStatus::normalize((string) $value);
    }

    /**
     * Whether the current payment_status is a final state.
     */
    public function isPaymentFinal(): bool
    {
        return in_array($this->payment_status, self::finalPaymentStatuses(), true);
    }

    /**
     * Whether the payment_deadline has passed (null deadline = never expires).
     */
    public function isPastDeadline(): bool
    {
        return $this->payment_deadline !== null && $this->payment_deadline->isPast();
    }

    /**
     * Get the effective payment deadline for this order.
     */
    public function getEffectivePaymentDeadline(): Carbon
    {
        $activePayment = $this->payments()
            ->whereNotNull('kedaluwarsa_pada')
            ->latest('id_pembayaran')
            ->first();

        if ($activePayment && $activePayment->expires_at !== null) {
            return $activePayment->expires_at;
        }

        if ($this->payment_deadline !== null) {
            return $this->payment_deadline;
        }

        $deadlineHours = max(1, (int) config('midtrans.payment_deadline_hours', self::DEFAULT_DEADLINE_HOURS));

        return $this->created_at ? $this->created_at->copy()->addHours($deadlineHours) : now()->addHours($deadlineHours);
    }

    /**
     * Whether the payment time for this order has expired.
     */
    public function isPaymentExpired(): bool
    {
        if ($this->payment_status === self::PAYMENT_EXPIRED) {
            return true;
        }

        if ($this->status !== self::STATUS_UNPAID) {
            return false;
        }

        return $this->getEffectivePaymentDeadline()->isPast();
    }

    /**
     * Cancel this order due to payment expiration and restore inventory.
     */
    public function markAsExpired(): void
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return;
        }

        if ($this->status !== self::STATUS_UNPAID) {
            return;
        }

        $this->status = self::STATUS_CANCELLED;
        $this->payment_status = self::PAYMENT_EXPIRED;
        $this->save();

        // Expire pending payments locally and on Midtrans to prevent phantom payments
        $pendingPayments = $this->payments()
            ->where('status_pembayaran', Payment::STATUS_PENDING)
            ->get();

        foreach ($pendingPayments as $p) {
            $p->status = Payment::STATUS_EXPIRED;
            $p->save();

            try {
                app(MidtransService::class)->cancelTransaction($p->midtrans_order_id);
            } catch (\Throwable $e) {
                Log::info("Midtrans cancel for payment {$p->id} on order {$this->code} skipped/already settled: ".$e->getMessage());
            }
        }

        // Restore product stock
        foreach ($this->items as $item) {
            if ($item->produk) {
                $extractedUkuran = null;
                if (preg_match('/\((S|M|L|XL|XXL|All Size)\)$/i', (string) $item->produk_name, $m)) {
                    $extractedUkuran = strtoupper($m[1]);
                }
                $item->produk->incrementStokForUkuran($extractedUkuran, $item->quantity);
            }
        }

        // Send cancellation notification to user
        if ($this->user) {
            try {
                $this->user->notify(new \App\Notifications\OrderStatusNotification(
                    $this,
                    'Kadaluarsa'
                ));
            } catch (\Throwable $e) {
                // Silently ignore if notification sending fails
            }
        }
    }

    /**
     * The most recent pending payment attempt for this order.
     */
    public function activePayment(): ?Payment
    {
        return $this->payments()
            ->where('status_pembayaran', Payment::STATUS_PENDING)
            ->whereNotNull('snap_token')
            ->where('snap_token', '!=', '')
            ->latest('id_pembayaran')
            ->first();
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'pesanan_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->payment();
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'pesanan_id')->latestOfMany('id_pembayaran');
    }

    public function pengiriman(): HasOne
    {
        return $this->shipment();
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class, 'pesanan_id');
    }

    /**
     * Get or create pengiriman relation
     */
    public function getOrInitPengiriman(): Shipment
    {
        return $this->shipment ?: $this->shipment()->create([
            'ekspedisi' => 'JNE Reguler',
            'no_resi' => $this->no_resi,
            'status_pengiriman' => $this->status === self::STATUS_SHIPPED
                ? 'Dikirim'
                : ($this->status === self::STATUS_COMPLETED ? 'Diterima' : 'Menunggu Pengiriman'),
        ]);
    }

    /** @return HasMany<Payment> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'pesanan_id');
    }

    /** @return HasMany<Review> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'pesanan_id');
    }

    // ── English Compatibility Accessors & Mutators ─────────────────────────────

    public function getUserIdAttribute(): mixed { return $this->attributes['pengguna_id'] ?? null; }
    public function setUserIdAttribute(mixed $v): void { $this->attributes['pengguna_id'] = $v; }

    public function getCodeAttribute(): string { return (string) ($this->attributes['kode_pesanan'] ?? ''); }
    public function setCodeAttribute(mixed $v): void { $this->attributes['kode_pesanan'] = $v; }

    public function getCustomerNameAttribute(): string { return (string) ($this->attributes['nama_pelanggan'] ?? ''); }
    public function setCustomerNameAttribute(mixed $v): void { $this->attributes['nama_pelanggan'] = $v; }

    public function getAddressAttribute(): string { return (string) ($this->attributes['alamat'] ?? ''); }
    public function setAddressAttribute(mixed $v): void { $this->attributes['alamat'] = $v; }

    public function getPhoneAttribute(): string { return (string) ($this->attributes['no_telepon'] ?? ''); }
    public function setPhoneAttribute(mixed $v): void { $this->attributes['no_telepon'] = $v; }

    public function getTotalPriceAttribute(): mixed { return $this->attributes['total_harga'] ?? 0; }
    public function setTotalPriceAttribute(mixed $v): void { $this->attributes['total_harga'] = $v; }

    public function getShippingCostAttribute(): mixed { return $this->attributes['ongkos_kirim'] ?? 0; }
    public function setShippingCostAttribute(mixed $v): void { $this->attributes['ongkos_kirim'] = $v; }

    public function getPaymentStatusAttribute(): ?string { return $this->attributes['status_pembayaran'] ?? null; }
    public function setPaymentStatusAttribute(mixed $v): void { $this->attributes['status_pembayaran'] = $v; }

    public function getPaidAtAttribute(): mixed { return $this->tanggal_bayar; }
    public function setPaidAtAttribute(mixed $v): void { $this->tanggal_bayar = $v; }

    public function getPaymentDeadlineAttribute(): mixed { return $this->batas_pembayaran; }
    public function setPaymentDeadlineAttribute(mixed $v): void { $this->batas_pembayaran = $v; }

    public function getCancelRequestedAtAttribute(): mixed { return $this->tanggal_pengajuan_batal; }
    public function setCancelRequestedAtAttribute(mixed $v): void { $this->tanggal_pengajuan_batal = $v; }

    public function getPaymentMethodAttribute(): ?string { return $this->attributes['metode_pembayaran'] ?? null; }
    public function setPaymentMethodAttribute(mixed $v): void { $this->attributes['metode_pembayaran'] = $v; }

    public function getTrackingNumberAttribute(): ?string { return $this->attributes['no_resi'] ?? null; }
    public function setTrackingNumberAttribute(mixed $v): void { $this->attributes['no_resi'] = $v; }
}
