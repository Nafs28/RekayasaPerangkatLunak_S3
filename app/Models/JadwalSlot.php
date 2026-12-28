<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalSlot extends Model
{
    use HasFactory;

    protected $table = 'jadwal_slot';

    protected $primaryKey = 'id_slot';

    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_DITAHAN = 'ditahan';
    public const STATUS_TERISI = 'terisi';

    protected $fillable = [
        'id_lapangan',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'harga_slot',
        'status_slot',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'harga_slot' => 'decimal:2',
        ];
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'id_lapangan', 'id_lapangan');
    }

    public function detailBookings(): HasMany
    {
        return $this->hasMany(DetailBooking::class, 'id_slot', 'id_slot');
    }

    public function isAvailable(): bool
    {
        return $this->status_slot === self::STATUS_TERSEDIA;
    }

    public function startDateTime(): Carbon
    {
        $dateStr = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y-m-d') : (string) $this->tanggal;

        return Carbon::parse($dateStr.' '.$this->jam_mulai);
    }

    public function formattedRange(): string
    {
        return substr((string) $this->jam_mulai, 0, 5).' - '.substr((string) $this->jam_selesai, 0, 5);
    }
}
