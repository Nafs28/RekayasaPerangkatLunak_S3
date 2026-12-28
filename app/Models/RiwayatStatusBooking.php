<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusBooking extends Model
{
    use HasFactory;

    protected $table = 'riwayat_status_booking';

    protected $primaryKey = 'id_riwayat';

    public $timestamps = false;

    protected $fillable = [
        'id_booking',
        'diubah_oleh',
        'status_sebelum',
        'status_sesudah',
        'catatan',
        'waktu_perubahan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_perubahan' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh', 'id_user');
    }
}
