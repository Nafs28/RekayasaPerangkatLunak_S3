<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    protected $table = 'booking';

    protected $primaryKey = 'id_booking';

    public const STATUS_SEMENTARA = 'sementara';
    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_TERKONFIRMASI = 'terkonfirmasi';
    public const STATUS_DIBATALKAN = 'dibatalkan';
    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'kode_booking',
        'id_petugas',
        'nama_pelanggan',
        'no_telepon',
        'email_pelanggan',
        'catatan',
        'total_harga',
        'status_booking',
        'batas_waktu_bayar',
    ];

    protected function casts(): array
    {
        return [
            'total_harga' => 'decimal:2',
            'batas_waktu_bayar' => 'datetime',
        ];
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailBooking::class, 'id_booking', 'id_booking');
    }

    public function slots(): BelongsToMany
    {
        return $this->belongsToMany(JadwalSlot::class, 'detail_booking', 'id_booking', 'id_slot')
            ->withPivot('harga_slot')
            ->orderBy('jam_mulai');
    }

    public function pembayarans(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_booking', 'id_booking')->latest('id_pembayaran');
    }

    public function latestPembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'id_booking', 'id_booking')->latestOfMany('id_pembayaran');
    }

    public function pembatalanRefund(): HasOne
    {
        return $this->hasOne(PembatalanRefund::class, 'id_booking', 'id_booking');
    }

    public function riwayatStatuses(): HasMany
    {
        return $this->hasMany(RiwayatStatusBooking::class, 'id_booking', 'id_booking')->orderByDesc('waktu_perubahan')->orderByDesc('id_riwayat');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(NotifikasiBooking::class, 'id_booking', 'id_booking')->orderByDesc('dikirim_pada')->orderByDesc('id_notifikasi');
    }

    public function totalPaid(): float
    {
        return (float) $this->pembayarans()
            ->where('status_pembayaran', Pembayaran::STATUS_LUNAS)
            ->sum('nominal');
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->total_harga - $this->totalPaid(), 2));
    }

    public function isPaidInFull(): bool
    {
        return $this->remainingAmount() <= 0.01 && $this->totalPaid() > 0;
    }

    public function canRequestCancellation(): bool
    {
        if (in_array($this->status_booking, [self::STATUS_DIBATALKAN, self::STATUS_EXPIRED], true)) {
            return false;
        }

        return ! $this->pembatalanRefund()->exists();
    }

    public function statusLabel(): string
    {
        return match ($this->status_booking) {
            self::STATUS_SEMENTARA => 'Menunggu Pembayaran',
            self::STATUS_MENUNGGU_KONFIRMASI => 'Menunggu Konfirmasi',
            self::STATUS_TERKONFIRMASI => 'Terkonfirmasi',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            self::STATUS_EXPIRED => 'Kedaluwarsa',
            default => ucfirst((string) $this->status_booking),
        };
    }
}
