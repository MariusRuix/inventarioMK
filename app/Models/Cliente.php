<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $fillable = ['nombre', 'telefono', 'email', 'cumpleanos'];

    public function transacciones()
    {
        return $this->hasMany(Transaccion::class);
    }
}
