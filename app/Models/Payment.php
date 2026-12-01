<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    // ── Payment attempt status constants ──────────────────────────────────────
    const STATUS_PENDING = 'pending';

    const STATUS_PAID = 'paid';

    const STATUS_FAILED = 'failed';

    const STATUS_CANCELLED = 'cancelled';

    const STATUS_EXPIRED = 'expired';

    const STATUS_REPLACED = 'replaced';

    protected $fillable = [
        'pesanan_id',
        'midtrans_order_id',
        'snap_token',
        'snap_redirect_url',
        'status_pembayaran',
        'metode_pembayaran',
        'transaction_id',
        'detail_pembayaran',
        'jumlah_bayar',
        'kedaluwarsa_pada',
        'tanggal_bayar',
        'payment_response',
        // English compatibility aliases (mapped via mutators):
        'order_id',
        'status',
        'payment_type',
        'payment_details',
        'gross_amount',
        'expires_at',
        'paid_at',
        'raw_notification',
    ];

    protected $casts = [
        'jumlah_bayar' => 'decimal:2',
        'detail_pembayaran' => 'array',
        'payment_response' => 'array',
        'kedaluwarsa_pada' => 'datetime',
        'tanggal_bayar' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Payment $p): void {
            $p->attributes['status_pembayaran'] = $p->attributes['status_pembayaran'] ?? 'pending';
            $p->attributes['jumlah_bayar'] = $p->attributes['jumlah_bayar'] ?? 0;
        });
    }

    /**
     * An attempt is reusable if it is pending, has a snap_token, and has not yet expired.
     */
    public function isReusable(): bool
    {
        return $this->status_pembayaran === self::STATUS_PENDING
            && ! empty($this->snap_token)
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    /**
     * The order this payment attempt belongs to.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'pesanan_id');
    }

    public function getOrderIdAttribute(): mixed
    {
        return $this->attributes['pesanan_id'] ?? null;
    }

    public function setOrderIdAttribute(mixed $value): void
    {
        $this->attributes['pesanan_id'] = $value;
    }

    public function getPaymentDetailsAttribute(): mixed
    {
        return $this->detail_pembayaran;
    }

    public function setPaymentDetailsAttribute(mixed $value): void
    {
        $this->detail_pembayaran = $value;
    }

    public function getExpiresAtAttribute(): mixed
    {
        return $this->kedaluwarsa_pada;
    }

    public function setExpiresAtAttribute(mixed $value): void
    {
        $this->kedaluwarsa_pada = $value;
    }

    // ── English Compatibility Accessors & Mutators ─────────────────────────────

    public function getPaymentTypeAttribute(): ?string
    {
        return $this->attributes['metode_pembayaran'] ?? null;
    }

    public function setPaymentTypeAttribute(mixed $value): void
    {
        $this->attributes['metode_pembayaran'] = $value;
    }

    public function getStatusAttribute(): string
    {
        return (string) ($this->attributes['status_pembayaran'] ?? 'pending');
    }

    public function setStatusAttribute(mixed $value): void
    {
        $this->attributes['status_pembayaran'] = $value;
    }

    public function getGrossAmountAttribute(): mixed
    {
        return $this->attributes['jumlah_bayar'] ?? 0;
    }

    public function setGrossAmountAttribute(mixed $value): void
    {
        $this->attributes['jumlah_bayar'] = $value;
    }

    public function getPaidAtAttribute(): mixed
    {
        return $this->tanggal_bayar;
    }

    public function setPaidAtAttribute(mixed $value): void
    {
        $this->attributes['tanggal_bayar'] = $value;
    }

    public function getRawNotificationAttribute(): mixed
    {
        return $this->payment_response;
    }

    public function setRawNotificationAttribute(mixed $value): void
    {
        $this->attributes['payment_response'] = is_array($value) ? json_encode($value) : $value;
    }
}
