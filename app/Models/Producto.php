<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = ['sku', 'nombre', 'descripcion', 'precio_venta_sugerido'];

    /**
     * Relación con Lotes
     */
    public function lotes()
    {
        return $this->hasMany(LoteProducto::class);
    }

    /**
     * Accesor para stock_total (Suma de lotes)
     */
    public function getTotalStockAttribute(): int
    {
        return $this->lotes()->sum('stock_actual');
    }
}
