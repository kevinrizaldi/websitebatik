<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasIdAlias, Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'google_id',
        'avatar',
        'no_telepon',
        'jenis_kelamin',
        'tanggal_lahir',
        'fcm_token',
        'password',
        'kode_pengguna',
        'peran',
        // English compatibility aliases (mapped via mutators):
        'name',
        'phone',
        'user_code',
        'customer_code',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->kode_pengguna)) {
                $user->kode_pengguna = self::generateKodePengguna((string) ($user->peran ?? 'customer'));
            }
        });
    }

    /**
     * Resolve role prefix for kode_pengguna.
     */
    public static function roleCodePrefix(?string $role): string
    {
        return match (strtolower(trim((string) $role))) {
            'admin' => 'ADM',
            default => 'CST',
        };
    }

    /**
     * Generate a unique kode_pengguna for this user.
     * Format: {ADM|CST}-{Ymd}-{6 random chars}
     */
    public static function generateKodePengguna(string $role = 'customer'): string
    {
        $prefix = self::roleCodePrefix($role);

        do {
            $code = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(6));
        } while (self::where('kode_pengguna', $code)->exists());

        return $code;
    }

    /**
     * Backward-compatible alias for generateKodePengguna('customer').
     */
    public static function generateCustomerCode(): string
    {
        return self::generateKodePengguna('customer');
    }

    public static function generateUserCode(string $role = 'customer'): string
    {
        return self::generateKodePengguna($role);
    }

    public function getInitialsAttribute(): string
    {
        $nameParts = preg_split('/\s+/u', trim($this->name), -1, PREG_SPLIT_NO_EMPTY);

        if ($nameParts === false) {
            return '';
        }

        $initials = array_map(
            static fn (string $part): string => mb_substr($part, 0, 1),
            array_slice($nameParts, 0, 2)
        );

        return mb_strtoupper(implode('', $initials));
    }

    public function getProfilePhotoUrlAttribute(): ?string
    {
        $avatar = $this->attributes['avatar'] ?? null;
        $avatarDirectory = 'avatars/'.$this->getKey().'/';

        if (! is_string($avatar) || ! str_starts_with($avatar, $avatarDirectory)) {
            return null;
        }

        return Storage::disk('public')->url($avatar);
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class, 'pengguna_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'pengguna_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class, 'pengguna_id');
    }

    public function alamats(): HasMany
    {
        return $this->addresses();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'pengguna_id');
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

    public function getPhoneAttribute(): ?string
    {
        return $this->attributes['no_telepon'] ?? null;
    }

    public function setPhoneAttribute(mixed $value): void
    {
        $this->attributes['no_telepon'] = $value;
    }

    public function getRoleAttribute(): string
    {
        return (string) ($this->attributes['peran'] ?? 'customer');
    }

    public function setRoleAttribute(mixed $value): void
    {
        $this->attributes['peran'] = $value;
    }

    public function getUserCodeAttribute(): ?string
    {
        return $this->attributes['kode_pengguna'] ?? null;
    }

    public function setUserCodeAttribute(mixed $value): void
    {
        $this->attributes['kode_pengguna'] = $value;
    }

    public function getCustomerCodeAttribute(): ?string
    {
        return $this->attributes['kode_pengguna'] ?? null;
    }

    public function setCustomerCodeAttribute(mixed $value): void
    {
        $this->attributes['kode_pengguna'] = $value;
    }

    /**
     * Send the email verification notification using our custom branded template.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * Send the password reset notification using our custom branded template.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
