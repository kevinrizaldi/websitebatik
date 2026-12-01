<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'alamat';

    protected $primaryKey = 'id_alamat';

    protected $fillable = [
        'pengguna_id',
        'label_alamat',
        'penerima',
        'no_telepon',
        'alamat_lengkap',
        'detail_lainnya',
        'kota',
        'provinsi',
        'province_id',
        'city_id',
        'district_id',
        'kecamatan',
        'kode_pos',
        'latitude',
        'longitude',
        'is_utama',
        // English compatibility aliases (mapped via mutators):
        'user_id',
        'label',
        'recipient_name',
        'phone',
        'full_address',
        'city',
        'province',
        'district',
        'postal_code',
        'is_primary',
    ];

    protected $casts = [
        'is_utama' => 'boolean',
        'province_id' => 'integer',
        'city_id' => 'integer',
        'district_id' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    protected static function booted(): void
    {
        static::saving(function (Address $a): void {
            $a->attributes['label_alamat'] = $a->attributes['label_alamat'] ?? 'Rumah';
            $a->attributes['penerima'] = $a->attributes['penerima'] ?? '';
            $a->attributes['no_telepon'] = $a->attributes['no_telepon'] ?? '';
            $a->attributes['alamat_lengkap'] = $a->attributes['alamat_lengkap'] ?? '';
            $a->attributes['kota'] = $a->attributes['kota'] ?? '';
            $a->attributes['is_utama'] = (bool) ($a->attributes['is_utama'] ?? false);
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

    // ── Accessors & Mutators (English Compatibility) ───────────────────────────

    public function getDistrictAttribute(): ?string
    {
        return $this->attributes['kecamatan'] ?? null;
    }

    public function setDistrictAttribute(mixed $value): void
    {
        $this->attributes['kecamatan'] = $value;
    }

    public function getLabelAttribute(): string
    {
        return (string) ($this->attributes['label_alamat'] ?? 'Rumah');
    }

    public function setLabelAttribute(mixed $value): void
    {
        $this->attributes['label_alamat'] = $value;
    }

    public function getRecipientNameAttribute(): string
    {
        return (string) ($this->attributes['penerima'] ?? '');
    }

    public function setRecipientNameAttribute(mixed $value): void
    {
        $this->attributes['penerima'] = $value;
    }

    public function getPhoneAttribute(): string
    {
        return (string) ($this->attributes['no_telepon'] ?? '');
    }

    public function setPhoneAttribute(mixed $value): void
    {
        $this->attributes['no_telepon'] = $value;
    }

    public function getFullAddressAttribute(): string
    {
        return (string) ($this->attributes['alamat_lengkap'] ?? '');
    }

    public function setFullAddressAttribute(mixed $value): void
    {
        $this->attributes['alamat_lengkap'] = $value;
    }

    public function getCityAttribute(): string
    {
        return (string) ($this->attributes['kota'] ?? '');
    }

    public function setCityAttribute(mixed $value): void
    {
        $this->attributes['kota'] = $value;
    }

    public function getProvinceAttribute(): ?string
    {
        return $this->attributes['provinsi'] ?? null;
    }

    public function setProvinceAttribute(mixed $value): void
    {
        $this->attributes['provinsi'] = $value;
    }

    public function getPostalCodeAttribute(): ?string
    {
        return $this->attributes['kode_pos'] ?? null;
    }

    public function setPostalCodeAttribute(mixed $value): void
    {
        $this->attributes['kode_pos'] = $value;
    }

    public function getIsPrimaryAttribute(): bool
    {
        return (bool) ($this->attributes['is_utama'] ?? false);
    }

    public function setIsPrimaryAttribute(mixed $value): void
    {
        $this->attributes['is_utama'] = (bool) $value;
    }
}
