<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\LoteProducto;
use Illuminate\Database\Seeder;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Cliente predeterminado para ventas rápidas
        Cliente::updateOrCreate(
            ['email' => 'publico@mk.com'],
            ['nombre' => 'Venta al Público', 'telefono' => '0000000000']
        );

        // 2. Productos oficiales de Mary Kay
        $productosData = [
            ['sku' => '10-1234', 'nombre' => 'Set Milagroso TimeWise', 'precio' => 1200.0],
            ['sku' => '10-5678', 'nombre' => 'Desmaquillante de Ojos bifásico', 'precio' => 350.0],
            ['sku' => '11-0011', 'nombre' => 'Base TimeWise 3D', 'precio' => 290.0],
            ['sku' => '15-2233', 'nombre' => 'Labial Matte Poppy Please', 'precio' => 210.0],
            ['sku' => '20-4455', 'nombre' => 'Fragancia Cityscape', 'precio' => 650.0],
        ];

        foreach ($productosData as $data) {
            $producto = Producto::updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'nombre' => $data['nombre'],
                    'precio_venta_sugerido' => $data['precio'],
                    'descripcion' => 'Línea premium de cuidado personal MK.'
                ]
            );

            // Lote A: 10 unidades, vence en 2 meses (Para alertas de caducidad)
            LoteProducto::create([
                'producto_id' => $producto->id,
                'codigo_lote' => $data['sku'] . '-A-EXP',
                'fecha_vencimiento' => Carbon::now()->addMonths(2),
                'stock_actual' => 10,
                'costo_adquisicion' => $data['precio'] * 0.5,
                'fecha_ingreso' => Carbon::now()->subMonths(1),
            ]);

            // Lote B: 20 unidades, vence en 18 meses (Stock nuevo)
            LoteProducto::create([
                'producto_id' => $producto->id,
                'codigo_lote' => $data['sku'] . '-B-NEW',
                'fecha_vencimiento' => Carbon::now()->addMonths(18),
                'stock_actual' => 20,
                'costo_adquisicion' => $data['precio'] * 0.5,
                'fecha_ingreso' => Carbon::now(),
            ]);
        }
    }
}
