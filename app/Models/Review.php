<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class Review extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'ulasan';

    protected $primaryKey = 'id_ulasan';

    protected $fillable = [
        'pesanan_id',
        'kode_produk',
        'pengguna_id',
        'nama_pelanggan',
        'rating',
        'komentar',
        'tags',
        'foto',
        'status',
        // English compatibility aliases (mapped via mutators):
        'order_id',
        'produk_id',
        'product_id',
        'user_id',
        'customer_name',
        'comment',
        'photos',
        'image_path',
    ];

    protected $casts = [
        'rating' => 'integer',
        'foto' => 'array',
        'tags' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'kode_produk', 'kode_produk');
    }

    public function produk(): BelongsTo
    {
        return $this->product();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'pesanan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function getOrderIdAttribute(): mixed
    {
        return $this->attributes['pesanan_id'] ?? null;
    }

    public function setOrderIdAttribute(mixed $value): void
    {
        $this->attributes['pesanan_id'] = $value;
    }

    public function getUserIdAttribute(): mixed
    {
        return $this->attributes['pengguna_id'] ?? null;
    }

    public function setUserIdAttribute(mixed $value): void
    {
        $this->attributes['pengguna_id'] = $value;
    }

    public function getCustomerNameAttribute(): string
    {
        return (string) ($this->attributes['nama_pelanggan'] ?? '');
    }

    public function setCustomerNameAttribute(mixed $value): void
    {
        $this->attributes['nama_pelanggan'] = $value;
    }

    public function getCommentAttribute(): string
    {
        return (string) ($this->attributes['komentar'] ?? '');
    }

    public function setCommentAttribute(mixed $value): void
    {
        $this->attributes['komentar'] = $value;
    }

    public function getPhotosAttribute(): mixed
    {
        return $this->foto;
    }

    public function setPhotosAttribute(mixed $value): void
    {
        $this->foto = $value;
    }

    public function getProdukIdAttribute(): mixed
    {
        return $this->attributes['kode_produk'] ?? null;
    }

    public function setProdukIdAttribute(mixed $value): void
    {
        $this->attributes['kode_produk'] = $value;
    }

    public function getProductIdAttribute(): mixed
    {
        return $this->attributes['kode_produk'] ?? null;
    }

    public function setProductIdAttribute(mixed $value): void
    {
        $this->attributes['kode_produk'] = $value;
    }

    public function getImagePathAttribute(): ?string
    {
        $photos = $this->photos;

        return is_array($photos) && isset($photos[0]) ? (string) $photos[0] : null;
    }

    public function setImagePathAttribute(mixed $value): void
    {
        if (! empty($value) && empty($this->photos)) {
            $this->photos = [(string) $value];
        }
    }

    public function getPurchasedUkuranAttribute(): ?string
    {
        if (! $this->pesanan_id || ! $this->order) {
            return null;
        }

        $sizes = $this->order->items
            ->filter(fn (OrderItem $item): bool => (string) $item->kode_produk === (string) $this->kode_produk)
            ->map(fn (OrderItem $item): ?string => $item->ukuran)
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $sizes !== [] ? implode(', ', $sizes) : null;
    }
}
