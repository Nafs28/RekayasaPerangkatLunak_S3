<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogWebhookPembayaran extends Model
{
    use HasFactory;

    protected $table = 'log_webhook_pembayaran';

    protected $primaryKey = 'id_log';

    public $timestamps = false;

    protected $fillable = [
        'id_pembayaran',
        'event_id',
        'signature_valid',
        'status_penyedia',
        'payload_json',
        'diterima_pada',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'diterima_pada' => 'datetime',
        ];
    }

    public function pembayaran(): BelongsTo
    {
        return $this->belongsTo(Pembayaran::class, 'id_pembayaran', 'id_pembayaran');
    }
}
