<?php

namespace App\Services;

use App\Models\LoteProducto;
use App\Models\DetalleTransaccion;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    /**
     * Procesa la venta de un producto buscando lotes por FEFO.
     */
    public function processSale(int $productoId, int $cantidadRequerida, int $transaccionId)
    {
        return DB::transaction(function () use ($productoId, $cantidadRequerida, $transaccionId) {
            
            // 1. Obtener lotes con stock, ordenados por vencimiento (FEFO)
            // Usamos lockForUpdate para evitar condiciones de carrera
            $lotes = LoteProducto::where('producto_id', $productoId)
                ->where('stock_actual', '>', 0)
                ->orderBy('fecha_vencimiento', 'asc')
                ->lockForUpdate()
                ->get();

            if ($lotes->sum('stock_actual') < $cantidadRequerida) {
                throw new Exception("Stock insuficiente para procesar la venta.");
            }

            $restante = $cantidadRequerida;

            foreach ($lotes as $lote) {
                /** @var \App\Models\LoteProducto $lote */
                if ($restante <= 0) break;

                $cantidadADescontar = min($lote->stock_actual, $restante);

                // 2. Descontar del lote
                $lote->update([
                    'stock_actual' => $lote->stock_actual - $cantidadADescontar
                ]);

                // 3. Registrar en detalle vinculando al lote
                DetalleTransaccion::create([
                    'transaccion_id' => $transaccionId,
                    'lote_id' => $lote->id,
                    'cantidad' => $cantidadADescontar,
                    'precio_unitario' => $lote->producto->precio_venta_sugerido ?? 0,
                ]);

                $restante -= $cantidadADescontar;
            }

            return true;
        });
    }
}
