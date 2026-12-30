<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentLog extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'payment_log';

    // Log hanya menyimpan waktu dibuat, tanpa kolom updated_at.
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
