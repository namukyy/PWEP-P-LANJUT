<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'booking';

    protected $guarded = [];

    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_MENUNGGU_KONFIRMASI = 'menunggu_konfirmasi';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REFUNDED = 'refunded';

    public const STATUSES = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_CONFIRMED,
        self::STATUS_COMPLETED,
        self::STATUS_EXPIRED,
        self::STATUS_CANCELLED,
        self::STATUS_REJECTED,
        self::STATUS_REFUNDED,
    ];

    /**
     * Booking yang masih mengikat kamar. Selama salah satu status ini ada,
     * kamar tidak boleh dilepas atau diubah statusnya secara manual.
     */
    public const STATUS_AKTIF = [
        self::STATUS_PENDING_PAYMENT,
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_CONFIRMED,
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date',
            'durasi_bulan' => 'integer',
            'harga_sewa' => 'integer',
            'nominal_dp' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kost(): BelongsTo
    {
        return $this->belongsTo(Kost::class);
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }
}
