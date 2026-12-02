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
        'kode_produk',
        'nama_produk',
        'harga',
        'jumlah',
        'subtotal',
        // Compatibility aliases (mapped via mutators):
        'order_id',
        'produk_id',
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
        return $this->belongsTo(Product::class, 'kode_produk', 'kode_produk');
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

    public function getUkuranAttribute(): ?string
    {
        $known = $this->relationLoaded('produk') && $this->produk
            ? array_keys($this->produk->getSizeStockArray())
            : null;

        return self::extractSizeFromProductName($this->nama_produk, $known);
    }

    public function extractPurchasedSize(): ?string
    {
        $known = $this->produk ? array_keys($this->produk->getSizeStockArray()) : null;

        return self::extractSizeFromProductName($this->nama_produk, $known);
    }

    /**
     * Extract purchased size label from trailing "(...)" in OrderItem nama_produk,
     * skipping quantity suffixes such as "(2x)".
     *
     * @param  array<int, string>|null  $knownSizes
     */
    public static function extractSizeFromProductName(?string $productName, ?array $knownSizes = null): ?string
    {
        if (! preg_match('/\(([^()]+)\)\s*$/', trim((string) $productName), $matches)) {
            return null;
        }

        $candidate = trim($matches[1]);
        if ($candidate === '' || preg_match('/^\d+\s*(x|pcs)$/i', $candidate) === 1) {
            return null;
        }

        if (is_array($knownSizes) && $knownSizes !== []) {
            foreach ($knownSizes as $knownSize) {
                if (strcasecmp($knownSize, $candidate) === 0) {
                    return (string) $knownSize;
                }
            }
        }

        return match (strtoupper($candidate)) {
            'S', 'M', 'L', 'XL', 'XXL' => strtoupper($candidate),
            'ALL SIZE' => 'All Size',
            default => mb_strlen($candidate) <= 50 ? $candidate : null,
        };
    }
}
