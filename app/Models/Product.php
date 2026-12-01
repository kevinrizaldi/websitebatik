<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory, HasIdAlias;

    public const LOW_STOCK_THRESHOLD = 10;

    protected $table = 'produk';

    protected $primaryKey = 'id_produk';

    protected $fillable = [
        'admin_id',
        'kategori_id',
        'nama',
        'jenis_produk',
        'sku',
        'kategori',
        'harga',
        'harga_coret',
        'stok',
        'berat',
        'status',
        'deskripsi',
        'material',
        'ukuran',
        'panduan_ukuran',
        'stok_ukuran',
        'gambar',
        'gambar_lainnya',
        'unggulan',
        // English compatibility aliases (mapped via mutators):
        'category_id',
        'name',
        'product_type',
        'category',
        'price',
        'stock',
        'weight',
        'description',
        'size',
        'size_stock',
        'image',
        'other_images',
        'is_featured',
    ];

    protected $casts = [
        'unggulan' => 'boolean',
        'harga' => 'decimal:2',
        'harga_coret' => 'decimal:2',
        'stok' => 'integer',
        'berat' => 'integer',
        'stok_ukuran' => 'array',
        'gambar_lainnya' => 'array',
    ];

    public static function statusForStock(int $stock): string
    {
        return match (true) {
            $stock <= 0 => 'Habis',
            $stock <= self::LOW_STOCK_THRESHOLD => 'Stok Menipis',
            default => 'Tersedia',
        };
    }

    protected static function booted(): void
    {
        static::saving(function (Product $p): void {
            $p->attributes['nama'] = $p->attributes['nama'] ?? '';
            $p->attributes['harga'] = $p->attributes['harga'] ?? 0;

            $stock = (int) ($p->attributes['stok'] ?? 0);
            $p->attributes['stok'] = $stock;
            $p->attributes['status'] = self::statusForStock($stock);

            $p->attributes['kategori'] = $p->attributes['kategori'] ?? '';

            $weight = (int) ($p->attributes['berat'] ?? 300);
            $p->attributes['berat'] = $weight > 0 ? $weight : 300;
        });
    }

    public function getWeightAttribute(): int
    {
        return (int) ($this->attributes['berat'] ?? 300);
    }

    public function setWeightAttribute(mixed $value): void
    {
        $weight = (int) $value;
        $this->attributes['berat'] = $weight > 0 ? $weight : 300;
    }

    public function decrement($column, $amount = 1, array $extra = [])
    {
        $col = $column === 'stock' ? 'stok' : $column;

        return parent::decrement($col, $amount, $extra);
    }

    public function increment($column, $amount = 1, array $extra = [])
    {
        $col = $column === 'stock' ? 'stok' : $column;

        return parent::increment($col, $amount, $extra);
    }

    // ── Relations ──────────────────────────────────────────────────────────────

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'kategori_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'produk_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'produk_id');
    }

    /**
     * Eager-load jumlah produk terjual (terjual_sum) dalam satu query,
     * sehingga grid kartu produk tidak memicu query per baris.
     */
    public function scopeWithTerjual(Builder $query): Builder
    {
        return $query->withSum([
            'orderItems as terjual_sum' => static fn ($items) => $items->whereHas(
                'order',
                static fn (Builder $order) => $order->paid()
            ),
        ], 'jumlah');
    }

    public function getIsFeaturedAttribute(): bool
    {
        return (bool) ($this->attributes['unggulan'] ?? false);
    }

    public function setIsFeaturedAttribute(mixed $value): void
    {
        $this->attributes['unggulan'] = (bool) $value;
    }

    public function kategoriRelasi(): BelongsTo
    {
        return $this->category();
    }

    public function ulasans(): HasMany
    {
        return $this->reviews();
    }

    // ── English Compatibility Accessors & Mutators ─────────────────────────────

    public function getNameAttribute(): string
    {
        return (string) ($this->attributes['nama'] ?? '');
    }

    public function setNameAttribute(mixed $value): void
    {
        $this->attributes['nama'] = $value;
    }

    public function getPriceAttribute(): mixed
    {
        return $this->attributes['harga'] ?? 0;
    }

    public function setPriceAttribute(mixed $value): void
    {
        $this->attributes['harga'] = $value;
    }

    public function getStockAttribute(): int
    {
        return (int) ($this->attributes['stok'] ?? 0);
    }

    public function setStockAttribute(mixed $value): void
    {
        $this->attributes['stok'] = (int) $value;
    }

    public function getCategoryIdAttribute(): mixed
    {
        return $this->attributes['kategori_id'] ?? null;
    }

    public function setCategoryIdAttribute(mixed $value): void
    {
        $this->attributes['kategori_id'] = $value;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->attributes['deskripsi'] ?? null;
    }

    public function setDescriptionAttribute(mixed $value): void
    {
        $this->attributes['deskripsi'] = $value;
    }

    public function getImageAttribute(): ?string
    {
        return $this->attributes['gambar'] ?? null;
    }

    public function setImageAttribute(mixed $value): void
    {
        $this->attributes['gambar'] = $value;
    }

    public function getSizeAttribute(): ?string
    {
        return $this->attributes['ukuran'] ?? null;
    }

    public function setSizeAttribute(mixed $value): void
    {
        $this->attributes['ukuran'] = $value;
    }

    public function getProductTypeAttribute(): ?string
    {
        return $this->attributes['jenis_produk'] ?? null;
    }

    public function setProductTypeAttribute(mixed $value): void
    {
        $this->attributes['jenis_produk'] = $value;
    }

    public function getSizeStockAttribute(): mixed
    {
        $raw = $this->attributes['stok_ukuran'] ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
        }

        return $raw;
    }

    public function setSizeStockAttribute(mixed $value): void
    {
        $this->attributes['stok_ukuran'] = is_array($value) ? json_encode($value) : $value;
    }

    public function getOtherImagesAttribute(): mixed
    {
        $raw = $this->attributes['gambar_lainnya'] ?? null;
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
        }

        return $raw;
    }

    public function setOtherImagesAttribute(mixed $value): void
    {
        $this->attributes['gambar_lainnya'] = is_array($value) ? json_encode($value) : $value;
    }

    // ── Helper Attributes ──────────────────────────────────────────────────────

    public function getCategoryNameAttribute(): string
    {
        return $this->category?->name ?? $this->kategoriRelasi?->nama_kategori ?? $this->category ?? $this->kategori ?? 'Koleksi Batik';
    }

    public function getAvgRatingAttribute(): float
    {
        if (array_key_exists('avg_rating', $this->attributes) && $this->attributes['avg_rating'] !== null) {
            return round((float) $this->attributes['avg_rating'], 1);
        }

        return round((float) ($this->reviews()->where('status', 'Disetujui')->avg('rating') ?: 0.0), 1);
    }

    public function getReviewsCountAttribute(): int
    {
        if (array_key_exists('approved_reviews_count', $this->attributes) && $this->attributes['approved_reviews_count'] !== null) {
            return (int) $this->attributes['approved_reviews_count'];
        }

        return (int) $this->reviews()->where('status', 'Disetujui')->count();
    }

    /**
     * Jumlah unit yang terjual (pesanan lunas / sedang diproses).
     *
     * Memakai nilai eager-loaded dari scope withTerjual bila tersedia;
     * null pada kolom agregat berarti belum ada penjualan, bukan berarti
     * datanya belum dimuat.
     */
    public function getTerjualAttribute(): int
    {
        if (array_key_exists('terjual_sum', $this->attributes)) {
            return (int) $this->attributes['terjual_sum'];
        }

        return (int) $this->orderItems()
            ->whereHas('order', static fn (Builder $order) => $order->paid())
            ->sum('jumlah');
    }

    public function getDiscountPercentageAttribute(): int
    {
        $crossedOutPrice = (float) ($this->harga_coret ?? 0);
        $currentPrice = (float) ($this->harga ?? 0);

        if ($crossedOutPrice <= $currentPrice || $crossedOutPrice <= 0) {
            return 0;
        }

        return (int) round((($crossedOutPrice - $currentPrice) / $crossedOutPrice) * 100);
    }

    public function getImageUrlAttribute(): string
    {
        $image = (string) ($this->image ?? $this->gambar ?? '');

        if (str_starts_with($image, 'http')) {
            return $image;
        }

        if ($image !== '' && file_exists(public_path($image))) {
            return asset($image);
        }

        if ($image !== '' && file_exists(storage_path('app/public/'.$image))) {
            return asset('storage/'.$image);
        }

        $haystack = strtolower(($this->category ?? $this->kategori ?? '').' '.($this->name ?? $this->nama ?? ''));

        if (str_contains($haystack, 'hampers') || str_contains($haystack, 'gift') || str_contains($haystack, 'box')) {
            return asset('images/beranda/gift-box.jpg');
        }

        if (str_contains($haystack, 'tas') || str_contains($haystack, 'tote') || str_contains($haystack, 'pouch')
            || str_contains($haystack, 'dompet') || str_contains($haystack, 'sling') || str_contains($haystack, 'passport')
            || str_contains($haystack, 'olahan') || str_contains($haystack, 'sisa')) {
            return asset('images/beranda/bags-accessories.jpg');
        }

        if (str_contains($haystack, 'blouse') || str_contains($haystack, 'dress') || str_contains($haystack, 'gamis')
            || str_contains($haystack, 'daster') || str_contains($haystack, 'wanita')) {
            return asset('images/beranda/woman-blouse.jpg');
        }

        if (str_contains($haystack, 'kain')) {
            return asset('images/beranda/cloth-fabric.jpg');
        }

        return asset('images/beranda/folded-shirts.jpg');
    }

    public function getGambarUrlAttribute(): string
    {
        return $this->image_url;
    }

    // ── Stock per Size Methods ─────────────────────────────────────────────────

    /**
     * @return array<string, int>
     */
    public function getSizeStockArray(): array
    {
        $sizeStock = $this->size_stock ?? $this->stok_ukuran;
        if (is_array($sizeStock) && ! empty($sizeStock)) {
            $result = [];
            foreach ($sizeStock as $size => $stock) {
                $result[(string) $size] = max(0, (int) $stock);
            }

            return $result;
        }

        $cat = (string) ($this->category ?? $this->kategori ?? '');
        $nm = (string) ($this->name ?? $this->nama ?? '');

        $isClothing = in_array($cat, ['Baju Batik', 'Seragam ASN', 'Wanita', 'Pria'])
            || str_contains(strtolower($nm), 'kemeja')
            || str_contains(strtolower($nm), 'blouse')
            || str_contains(strtolower($nm), 'dress')
            || str_contains(strtolower($nm), 'outer');

        $total = (int) ($this->stock ?? $this->stok ?? 0);

        if ($isClothing) {
            if ($total <= 0) {
                return ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0, 'XXL' => 0];
            }

            $base = intdiv($total, 5);
            $remainder = $total % 5;

            return [
                'S' => $base + ($remainder > 0 ? 1 : 0),
                'M' => $base + ($remainder > 1 ? 1 : 0),
                'L' => $base + ($remainder > 2 ? 1 : 0),
                'XL' => $base + ($remainder > 3 ? 1 : 0),
                'XXL' => $base,
            ];
        }

        return ['All Size' => max(0, $total)];
    }

    public function getStokUkuranArray(): array
    {
        return $this->getSizeStockArray();
    }

    public function getStockForSize(?string $size): int
    {
        $arr = $this->getSizeStockArray();

        if (empty($size) || ! isset($arr[$size])) {
            if (count($arr) === 1) {
                return (int) reset($arr);
            }

            return (int) (($this->stock ?? $this->stok) ?: array_sum($arr));
        }

        return (int) $arr[$size];
    }

    public function getStokForUkuran(?string $ukuran): int
    {
        return $this->getStockForSize($ukuran);
    }

    public function isSizeAvailable(?string $size): bool
    {
        return $this->getStockForSize($size) > 0;
    }

    public function isUkuranAvailable(?string $ukuran): bool
    {
        return $this->isSizeAvailable($ukuran);
    }

    public function decrementStockForSize(?string $size, int $qty): void
    {
        $arr = $this->getSizeStockArray();

        if ($size && isset($arr[$size])) {
            $arr[$size] = max(0, ((int) $arr[$size]) - $qty);
            $this->size_stock = $arr;
            $this->stok_ukuran = $arr;
            $newTotal = array_sum($arr);
            $this->stock = $newTotal;
            $this->stok = $newTotal;
        } else {
            $newTotal = max(0, ((int) ($this->stock ?? $this->stok ?? 0)) - $qty);
            $this->stock = $newTotal;
            $this->stok = $newTotal;
            $currentSizeStock = $this->size_stock ?? $this->stok_ukuran;
            if (! empty($currentSizeStock) && is_array($currentSizeStock)) {
                $firstKey = array_key_first($currentSizeStock);
                if ($firstKey !== null) {
                    $currentSizeStock[$firstKey] = max(0, ((int) $currentSizeStock[$firstKey]) - $qty);
                    $this->size_stock = $currentSizeStock;
                    $this->stok_ukuran = $currentSizeStock;
                }
            }
        }

        $totalStock = (int) ($this->stock ?? $this->stok);
        if ($totalStock == 0) {
            $this->status = 'Habis';
        } elseif ($totalStock <= 15) {
            $this->status = 'Stok Menipis';
        } else {
            $this->status = 'Tersedia';
        }

        $this->save();
    }

    public function decrementStokForUkuran(?string $ukuran, int $qty): void
    {
        $this->decrementStockForSize($ukuran, $qty);
    }

    public function incrementStockForSize(?string $size, int $qty): void
    {
        $arr = $this->getSizeStockArray();

        if ($size && isset($arr[$size])) {
            $arr[$size] = ((int) $arr[$size]) + $qty;
            $this->size_stock = $arr;
            $this->stok_ukuran = $arr;
            $newTotal = array_sum($arr);
            $this->stock = $newTotal;
            $this->stok = $newTotal;
        } else {
            $currentVal = ($this->stock !== null && $this->stok !== null) ? min((int) $this->stock, (int) $this->stok) : ((int) ($this->stok ?? $this->stock ?? 0));
            $newTotal = $currentVal + $qty;
            $this->stock = $newTotal;
            $this->stok = $newTotal;
            $currentSizeStock = $this->size_stock ?? $this->stok_ukuran;
            if (! empty($currentSizeStock) && is_array($currentSizeStock)) {
                $firstKey = array_key_first($currentSizeStock);
                if ($firstKey !== null) {
                    $currentSizeStock[$firstKey] = ((int) $currentSizeStock[$firstKey]) + $qty;
                    $this->size_stock = $currentSizeStock;
                    $this->stok_ukuran = $currentSizeStock;
                }
            }
        }

        $totalStock = (int) ($this->stock ?? $this->stok);
        if ($totalStock == 0) {
            $this->status = 'Habis';
        } elseif ($totalStock <= 15) {
            $this->status = 'Stok Menipis';
        } else {
            $this->status = 'Tersedia';
        }

        $this->save();
    }

    public function incrementStokForUkuran(?string $ukuran, int $qty): void
    {
        $this->incrementStockForSize($ukuran, $qty);
    }
}
