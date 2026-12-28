<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PembatalanRefund extends Model
{
    use HasFactory;

    protected $table = 'pembatalan_refund';

    protected $primaryKey = 'id_refund';

    public const PERSETUJUAN_MENUNGGU = 'menunggu';
    public const PERSETUJUAN_DISETUJUI = 'disetujui';
    public const PERSETUJUAN_DITOLAK = 'ditolak';

    public const METODE_GATEWAY = 'gateway';
    public const METODE_MANUAL = 'manual';
    public const METODE_TANPA_REFUND = 'tanpa_refund';

    public const REFUND_MENUNGGU = 'MENUNGGU';
    public const REFUND_DISETUJUI = 'DISETUJUI';
    public const REFUND_DIPROSES = 'DIPROSES';
    public const REFUND_BERHASIL = 'BERHASIL';
    public const REFUND_DITOLAK = 'DITOLAK';
    public const REFUND_GAGAL = 'GAGAL';

    protected $fillable = [
        'id_booking',
        'id_pembayaran',
        'diproses_oleh',
        'alasan_pembatalan',
        'catatan_penolakan',
        'bukti_refund_path',
        'catatan_refund',
        'status_persetujuan',
        'metode_refund',
        'id_refund_penyedia',
        'nominal_refund',
        'status_refund',
        'diproses_pada',
    ];

    protected function casts(): array
    {
        return [
            'nominal_refund' => 'decimal:2',
            'diproses_pada' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh', 'id_user');
    }
}
