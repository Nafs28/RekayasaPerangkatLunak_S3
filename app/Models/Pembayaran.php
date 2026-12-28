<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public const STATUS_MENUNGGU = 'MENUNGGU';
    public const STATUS_LUNAS = 'LUNAS';
    public const STATUS_GAGAL = 'GAGAL';
    public const STATUS_KEDALUWARSA = 'KEDALUWARSA';
    public const STATUS_REFUND = 'REFUND';
    public const STATUS_DITOLAK = 'DITOLAK';

    public const JENIS_DP = 'dp';
    public const JENIS_PELUNASAN = 'pelunasan';
    public const JENIS_PENUH = 'penuh';

    public const METODE_GATEWAY = 'gateway';
    public const METODE_TUNAI = 'tunai';
    public const METODE_MANUAL = 'manual';

    protected $fillable = [
        'id_booking',
        'id_petugas_konfirmasi',
        'id_transaksi_eksternal',
        'jenis_pembayaran',
        'metode_pembayaran',
        'kanal_pembayaran',
        'nominal',
        'mata_uang',
        'instruksi_bayar',
        'bukti_bayar_path',
        'referensi_penyedia',
        'catatan_verifikasi',
        'status_pembayaran',
        'is_anomali_late_payment',
        'waktu_bayar',
        'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'is_anomali_late_payment' => 'boolean',
            'waktu_bayar' => 'datetime',
            'expired_at' => 'datetime',
            'instruksi_bayar' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'id_booking', 'id_booking');
    }

    public function petugasKonfirmasi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas_konfirmasi', 'id_user');
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(LogWebhookPembayaran::class, 'id_pembayaran', 'id_pembayaran')->orderByDesc('diterima_pada');
    }

    public function isGateway(): bool
    {
        return $this->metode_pembayaran === self::METODE_GATEWAY;
    }

    public function isManualOrCash(): bool
    {
        return in_array($this->metode_pembayaran, [self::METODE_MANUAL, self::METODE_TUNAI], true);
    }

    public function channelLabel(): string
    {
        return match ($this->kanal_pembayaran) {
            'qris' => 'QRIS Instan',
            'bca_va' => 'BCA Virtual Account',
            'bni_va' => 'BNI Virtual Account',
            'bri_va' => 'BRI Virtual Account',
            'mandiri_va' => 'Mandiri Bill / VA',
            'transfer_manual' => 'Transfer Bank Manual (BCA)',
            'tunai' => 'Cash / Tunai di Lokasi',
            default => strtoupper(str_replace('_', ' ', (string) $this->kanal_pembayaran)),
        };
    }
}
