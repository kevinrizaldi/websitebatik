<?php

namespace App\Models;

use App\Models\Concerns\HasIdAlias;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    use HasFactory, HasIdAlias;

    public const UPDATED_AT = null;

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'jenis_laporan',
        'judul',
        'tanggal_mulai',
        'tanggal_akhir',
        'filter_status',
        'format',
        'total_pesanan',
        'total_pendapatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_akhir' => 'date',
        'total_pesanan' => 'integer',
        'total_pendapatan' => 'decimal:2',
    ];
}
