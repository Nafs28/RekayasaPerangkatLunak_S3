<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiBooking extends Model
{
    use HasFactory;

    protected $table = 'notifikasi_booking';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_booking',
        'kanal',
        'tujuan',
        'jenis_event',
        'judul',
        'pesan',
        'status_kirim',
        'dikirim_pada',
    ];

    protected function casts(): array
    {
        return [
            'dikirim_pada' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }
}
