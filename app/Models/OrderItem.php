<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'item_pesanan';

    protected $primaryKey = 'id_item_pesanan';

    protected $fillable = [
        'pesanan_id',
        'produk_id',
        'nama_produk',
        'harga',
        'jumlah',
        'subtotal',
        // Compatibility aliases (mapped via mutators):
        'order_id',
        'product_id',
        'product_name',
        'produk_name',
        'price',
        'quantity',
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class, 'pesanan_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'produk_id');
    }

    public function produk()
    {
        return $this->product();
    }

    public function getOrderIdAttribute(): mixed
    {
        return $this->attributes['pesanan_id'] ?? null;
    }

    public function setOrderIdAttribute(mixed $value): void
    {
        $this->attributes['pesanan_id'] = $value;
    }

    public function getProductIdAttribute(): mixed
    {
        return $this->attributes['produk_id'] ?? null;
    }

    public function setProductIdAttribute(mixed $value): void
    {
        $this->attributes['produk_id'] = $value;
    }

    public function getProductNameAttribute(): string
    {
        return (string) ($this->attributes['nama_produk'] ?? '');
    }

    public function setProductNameAttribute(mixed $value): void
    {
        $this->attributes['nama_produk'] = $value;
    }

    public function getProdukNameAttribute(): string
    {
        return (string) ($this->attributes['nama_produk'] ?? '');
    }

    public function setProdukNameAttribute(mixed $value): void
    {
        $this->attributes['nama_produk'] = $value;
    }

    public function getPriceAttribute(): mixed
    {
        return $this->attributes['harga'] ?? 0;
    }

    public function setPriceAttribute(mixed $value): void
    {
        $this->attributes['harga'] = $value;
    }

    public function getQuantityAttribute(): int
    {
        return (int) ($this->attributes['jumlah'] ?? 1);
    }

    public function setQuantityAttribute(mixed $value): void
    {
        $this->attributes['jumlah'] = (int) $value;
    }
}
