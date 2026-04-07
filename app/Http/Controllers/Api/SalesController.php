<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Transaccion;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Exception;

class SalesController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * Procesa una venta completa de múltiples productos.
     */
    public function store(Request $request)
    {
        // Validación de datos
        $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'productos' => 'required|array',
            'productos.*.id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // 1. Crear el encabezado de la venta (Transacción)
                $transaccion = Transaccion::create([
                    'cliente_id' => $request->cliente_id,
                    'fecha' => now(),
                    'tipo' => 'VENTA',
                    'subtotal' => 0,
                    'total' => 0,
                    'estado' => 'COMPLETADA',
                ]);

                // 2. Procesar cada producto con el Service (FEFO)
                foreach ($request->productos as $productData) {
                    $this->inventoryService->processSale(
                        $productData['id'],
                        $productData['cantidad'],
                        $transaccion->id
                    );
                }

                // 3. Calcular totales finales de la transacción
                $totalVenta = DB::table('detalle_transacciones')
                    ->where('transaccion_id', $transaccion->id)
                    ->select(DB::raw('SUM(cantidad * precio_unitario) as total'))
                    ->first()->total;

                $transaccion->update([
                    'subtotal' => $totalVenta,
                    'total' => $totalVenta,
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Venta procesada con éxito aplicando FEFO.',
                    'data' => [
                        'transaccion_id' => $transaccion->id,
                        'total' => $totalVenta
                    ]
                ], 201);
            });

        } catch (Exception $e) {
            // El rollback es automático al usar DB::transaction
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 400);
        }
    }
}
