<?php

use Illuminate\Support\Facades\Route;

use App\Models\Producto;
use App\Models\Cliente;

Route::get('/', function () {
    $productos = Producto::with('lotes')->get()->map(function(Producto $p) {
        return $p->append('total_stock');
    });
    
    $cliente = Cliente::first();
    
    return view('welcome', compact('productos', 'cliente'));
});
