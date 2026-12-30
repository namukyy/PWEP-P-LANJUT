<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kamar extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'kamar';

    protected $guarded = [];

    public const STATUS_TERSEDIA = 'Tersedia';
    public const STATUS_DIPESAN = 'Dipesan';
    public const STATUS_PENUH = 'Penuh';

    public function kost()
    {
        return $this->belongsTo(Kost::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
