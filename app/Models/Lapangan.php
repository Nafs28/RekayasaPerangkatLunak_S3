<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    protected $primaryKey = 'id_lapangan';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $fillable = [
        'nama_lapangan',
        'jenis_lapangan',
        'deskripsi',
        'fasilitas',
        'gambar',
        'harga_per_jam',
        'jam_buka',
        'jam_tutup',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'harga_per_jam' => 'decimal:2',
            'fasilitas' => 'array',
        ];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(JadwalSlot::class, 'id_lapangan', 'id_lapangan');
    }
}
