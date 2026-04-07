<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetalleTransaccion extends Model
{
    protected $table = 'detalle_transacciones';
    protected $fillable = ['transaccion_id', 'lote_id', 'cantidad', 'precio_unitario', 'descuento_aplicado'];

    public function transaccion()
    {
        return $this->belongsTo(Transaccion::class);
    }

    public function lote()
    {
        return $this->belongsTo(LoteProducto::class, 'lote_id');
    }
}
