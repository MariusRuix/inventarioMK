<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoteProducto extends Model
{
    protected $table = 'lote_productos';
    protected $fillable = ['producto_id', 'codigo_lote', 'fecha_vencimiento', 'stock_actual', 'costo_adquisicion', 'fecha_ingreso'];

    /**
     * Relación con Producto
     */
    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
