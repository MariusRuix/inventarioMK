<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Producto;
use App\Models\LoteProducto;
use Carbon\Carbon;

class MaryKaySeeder extends Seeder
{
    public function run()
    {
        // SKU único para la prueba
        $skuPrueba = 'SKU-QA-FEFO';
        
        // Limpiamos datos previos de esta SKU
        $old = Producto::where('sku', $skuPrueba)->first();
        if ($old) {
            $old->lotes()->delete();
            $old->delete();
        }

        $producto = Producto::create([
            'sku' => $skuPrueba,
            'nombre' => 'Suero C+E TimeWise',
            'precio_venta_sugerido' => 850.00,
            'descripcion' => 'Producto cargado por QA para prueba FEFO'
        ]);

        // LOTE 1: Debe ser el primero en agotarse (vence en 1 mes)
        LoteProducto::create([
            'producto_id' => $producto->id,
            'codigo_lote' => 'QA-LOTE-EXPIRABLE',
            'fecha_vencimiento' => Carbon::now()->addMonth(),
            'stock_actual' => 5,
            'costo_adquisicion' => 425.00
        ]);

        // LOTE 2: Debe quedar con 9 unidades tras vender 6 (vence en 1 año)
        LoteProducto::create([
            'producto_id' => $producto->id,
            'codigo_lote' => 'QA-LOTE-SEGURO',
            'fecha_vencimiento' => Carbon::now()->addYear(),
            'stock_actual' => 10,
            'costo_adquisicion' => 400.00
        ]);
    }
}
