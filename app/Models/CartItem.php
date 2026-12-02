<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * @property int $id_item_keranjang
 * @property int $id
 * @property int|null $user_id
 * @property string|null $session_id
 * @property int $produk_id
 * @property string|null $ukuran
 * @property int $qty
 * @property bool $selected
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 * @property-read Product|null $product
 * @property-read Product|null $produk
 *
 * @method static \Illuminate\Database\Eloquent\Builder|CartItem forCurrentVisitor()
 * @method static \Illuminate\Database\Eloquent\Builder|CartItem query()
 * @method static \Illuminate\Database\Eloquent\Builder|CartItem where($column, $operator = null, $value = null, $boolean = 'and')
 * @method static \Illuminate\Database\Eloquent\Builder|CartItem with($relations, $callback = null)
 * @method static CartItem create(array $attributes = [])
 *
 * @mixin Builder
 */
class CartItem extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'item_keranjang';

    protected $primaryKey = 'id_item_keranjang';

    protected $fillable = [
        'pengguna_id',
        'session_id',
        'produk_id',
        'ukuran',
        'qty',
        'selected',
        // English compatibility aliases (mapped via mutators):
        'user_id',
        'product_id',
        'size',
        'variant',
        'quantity',
    ];

    protected $casts = [
        'qty' => 'integer',
        'selected' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (CartItem $item): void {
            $item->attributes['qty'] = (int) ($item->attributes['qty'] ?? 1);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function getUserIdAttribute(): mixed
    {
        return $this->attributes['pengguna_id'] ?? null;
    }

    public function setUserIdAttribute(mixed $value): void
    {
        $this->attributes['pengguna_id'] = $value;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produk_id');
    }

    public function produk(): BelongsTo
    {
        return $this->product();
    }

    public function getProductIdAttribute(): mixed
    {
        return $this->attributes['produk_id'] ?? null;
    }

    public function setProductIdAttribute(mixed $value): void
    {
        $this->attributes['produk_id'] = $value;
    }

    public function getSizeAttribute(): ?string
    {
        return $this->attributes['ukuran'] ?? null;
    }

    public function setSizeAttribute(mixed $value): void
    {
        $this->attributes['ukuran'] = $value;
    }

    public function getVariantAttribute(): ?string
    {
        $ukuran = $this->attributes['ukuran'] ?? null;

        return $ukuran ? 'Ukuran: '.$ukuran : null;
    }

    public function setVariantAttribute(mixed $value): void
    {
        // Kolom varian sudah dihapus; abaikan agar kompatibilitas API lama tetap aman.
    }

    public function getQuantityAttribute(): int
    {
        return (int) ($this->attributes['qty'] ?? 1);
    }

    public function setQuantityAttribute(mixed $value): void
    {
        $this->attributes['qty'] = (int) $value;
    }

    /**
     * Scope query to current visitor (by user_id if logged in, or session_id).
     */
    public function scopeForCurrentVisitor(Builder $query): Builder
    {
        if (Auth::check()) {
            $sessionId = session()->getId();

            return $query->where(function ($q) use ($sessionId) {
                $q->where('pengguna_id', Auth::id())
                    ->orWhere('session_id', $sessionId);
            });
        }

        return $query->where('session_id', session()->getId());
    }
}
