<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class ProductManagementController extends Controller
{
    /**
     * Crea un producto y su lote inicial en una sola transacción atómica.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre'                => 'required|string|max:255',
            'sku'                   => 'required|string|unique:productos,sku',
            'descripcion'           => 'nullable|string',
            'precio_venta_sugerido' => 'required|numeric|min:0',
            'codigo_lote'           => 'required|string|unique:lote_productos,codigo_lote',
            'fecha_vencimiento'     => 'required|date|after:today',
            'cantidad'              => 'required|integer|min:1',
            'costo_adquisicion'     => 'required|numeric|min:0',
        ]);

        try {
            return DB::transaction(function () use ($request) {
                // 1. Crear el producto
                $producto = Producto::create([
                    'nombre'                => $request->nombre,
                    'sku'                   => $request->sku,
                    'descripcion'           => $request->descripcion,
                    'precio_venta_sugerido' => $request->precio_venta_sugerido,
                ]);

                // 2. Crear el primer lote (obligatorio)
                $producto->lotes()->create([
                    'codigo_lote'       => $request->codigo_lote,
                    'fecha_vencimiento' => $request->fecha_vencimiento,
                    'stock_actual'      => $request->cantidad,
                    'costo_adquisicion' => $request->costo_adquisicion,
                    'fecha_ingreso'     => now(),
                ]);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Producto y stock inicial registrados con éxito.',
                    'data'    => $producto->append('total_stock')
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Fallo al registrar el producto: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Reabastece un producto existente añadiendo un nuevo lote.
     */
    public function addBatch(Request $request)
    {
        $request->validate([
            'producto_id'       => 'required|exists:productos,id',
            'codigo_lote'       => 'required|string|unique:lote_productos,codigo_lote',
            'fecha_vencimiento' => 'required|date|after:today',
            'cantidad'          => 'required|integer|min:1',
            'costo_adquisicion' => 'required|numeric|min:0',
        ]);

        try {
            $producto = Producto::findOrFail($request->producto_id);

            $producto->lotes()->create([
                'codigo_lote'       => $request->codigo_lote,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'stock_actual'      => $request->cantidad,
                'costo_adquisicion' => $request->costo_adquisicion,
                'fecha_ingreso'     => now(),
            ]);

            return response()->json([
                'status'  => 'success',
                'message' => 'Stock reabastecido con éxito.',
                'data'    => $producto->append('total_stock')
            ], 201);
            
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Fallo al reabastecer stock: '.$e->getMessage()
            ], 400);
        }
    }
}
