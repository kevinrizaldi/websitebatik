<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    use HasFactory, HasIdAlias;

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'pengguna_id',
        'kode_laporan',
        'jenis_laporan',
        'judul',
        'tanggal_mulai',
        'tanggal_akhir',
        'filter_status',
        'format',
        'total_baris',
        'total_pesanan',
        'total_pendapatan',
        'ringkasan',
        'catatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_akhir' => 'date',
        'total_baris' => 'integer',
        'total_pesanan' => 'integer',
        'total_pendapatan' => 'decimal:2',
        'ringkasan' => 'array',
    ];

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
}
