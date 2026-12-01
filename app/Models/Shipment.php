<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Shipment extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'pengiriman';

    protected $primaryKey = 'id_pengiriman';

    protected $fillable = [
        'pesanan_id',
        'ekspedisi',
        'no_resi',
        'tanggal_kirim',
        'status_pengiriman',
        'catatan',
        // English compatibility aliases (mapped via mutators):
        'order_id',
        'courier',
        'tracking_number',
        'shipped_at',
        'shipping_status',
        'notes',
    ];

    protected $casts = [
        'tanggal_kirim' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Shipment $s): void {
            $s->attributes['ekspedisi'] = $s->attributes['ekspedisi'] ?? 'JNE Reguler';
            $s->attributes['status_pengiriman'] = $s->attributes['status_pengiriman'] ?? 'Menunggu Pengiriman';
        });
    }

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

    // ── English Compatibility Accessors & Mutators ─────────────────────────────

    public function getCourierAttribute(): string
    {
        return (string) ($this->attributes['ekspedisi'] ?? 'JNE Reguler');
    }

    public function setCourierAttribute(mixed $value): void
    {
        $this->attributes['ekspedisi'] = $value;
    }

    public function getTrackingNumberAttribute(): ?string
    {
        return $this->attributes['no_resi'] ?? null;
    }

    public function setTrackingNumberAttribute(mixed $value): void
    {
        $this->attributes['no_resi'] = $value;
    }

    public function getShippedAtAttribute(): mixed
    {
        return $this->tanggal_kirim;
    }

    public function setShippedAtAttribute(mixed $value): void
    {
        $this->attributes['tanggal_kirim'] = $value;
    }

    public function getShippingStatusAttribute(): string
    {
        return (string) ($this->attributes['status_pengiriman'] ?? 'Menunggu Pengiriman');
    }

    public function setShippingStatusAttribute(mixed $value): void
    {
        $this->attributes['status_pengiriman'] = $value;
    }

    public function getNotesAttribute(): ?string
    {
        return $this->attributes['catatan'] ?? null;
    }

    public function setNotesAttribute(mixed $value): void
    {
        $this->attributes['catatan'] = $value;
    }
}
