<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mary Kay - Terminal de Ventas</title>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 antialiased">
    <div id="app">
        <!-- Pasamos datos serializados al componente Vue -->
        <sales-terminal 
            :productos='@json($productos)' 
            :cliente-id="{{ $cliente->id ?? 0 }}"
        ></sales-terminal>
    </div>
</body>
</html>
