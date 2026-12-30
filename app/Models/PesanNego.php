<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PesanNego extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'pesan_nego';

    protected $guarded = [];

    public function kost()
    {
        return $this->belongsTo(Kost::class);
    }
}
