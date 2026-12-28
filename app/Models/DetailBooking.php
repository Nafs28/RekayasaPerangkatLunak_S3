<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailBooking extends Model
{
    use HasFactory;

    protected $table = 'detail_booking';

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_booking',
        'id_slot',
        'harga_slot',
    ];

    protected function casts(): array
    {
        return [
            'harga_slot' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(JadwalSlot::class, 'id_slot', 'id_slot');
    }
}
