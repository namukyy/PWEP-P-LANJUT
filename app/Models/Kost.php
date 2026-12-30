<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kost extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'kost';

    protected $guarded = [];

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function kamars(): HasMany
    {
        return $this->hasMany(Kamar::class);
    }

    public function pesanNegos(): HasMany
    {
        return $this->hasMany(PesanNego::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Selaraskan status kost dengan status kamar-kamarnya.
     */
    public function syncStatusFromKamars(): void
    {
        $total = $this->kamars()->count();
        $tersedia = $this->kamars()->where('status', 'Tersedia')->count();

        $this->status = ($total > 0 && $tersedia === 0) ? 'Penuh' : 'Tersedia';
        $this->save();
    }
}
