<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KendalaPengguna extends Model
{
    use HasFactory;

    // Nama tabel ditulis eksplisit (tunggal), tidak memakai pluralisasi otomatis Eloquent.
    protected $table = 'kendala_pengguna';

    protected $guarded = [];
}
