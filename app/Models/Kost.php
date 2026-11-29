<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kost extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function kamars()
    {
        return $this->hasMany(Kamar::class);
    }

    public function pesanNegos()
    {
        return $this->hasMany(PesanNego::class);
    }
}
