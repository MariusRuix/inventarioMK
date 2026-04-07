# 🌸 Sistema de Inventario Mary Kay (InventarioMK)

Un sistema integral de gestión de inventarios y ventas diseñado específicamente para consultoras Mary Kay, enfocado en el seguimiento preciso de productos, lotes y fechas de caducidad.

![Portada del Proyecto](https://images.unsplash.com/photo-1596462502278-27bfdc4033c8?auto=format&fit=crop&q=80&w=1200&h=400)

## 🚀 Características Principales

- **Gestión de Lotes (FEFO):** Seguimiento inteligente de productos mediante el método *First Expired, First Out* (Lo primero en caducar, lo primero en salir).
- **Terminal de Ventas Reactiva:** Interfaz en tiempo real para el procesamiento de ventas rápidas con actualización automática de stock.
- **Servicio de Ventas Atómico:** Procesamiento seguro de transacciones para garantizar la integridad de los datos y el stock.
- **Catálogo de Productos:** Gestión detallada de productos Mary Kay, incluyendo categorías y precios.
- **Control de Clientes:** Base de datos de clientes para un seguimiento personalizado de ventas y preferencias.
- **Dashboard Administrativo:** Panel de control con métricas clave y alertas de caducidad.

## 🛠️ Stack Tecnológico

- **Backend:** [Laravel 12+](https://laravel.com)
- **Frontend:** [Vue.js 3](https://vuejs.org) + [Inertia.js](https://inertiajs.com)
- **Estilos:** [Tailwind CSS](https://tailwindcss.com)
- **Base de Datos:** MySQL / SQLite
- **Herramientas:** Vite, Composer, NPM

## 📋 Requisitos del Sistema

- PHP >= 8.2
- Node.js >= 18
- Composer
- Un servidor web (Laragon, XAMPP, Apache, etc.)

## ⚙️ Instalación y Configuración

1. **Clonar el repositorio:**
   ```bash
   git clone https://github.com/MariusRuix/inventarioMK.git
   cd inventarioMK
   ```

2. **Instalar dependencias de PHP:**
   ```bash
   composer install
   ```

3. **Instalar dependencias de Frontend:**
   ```bash
   npm install
   ```

4. **Configurar el entorno:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. **Configurar la base de datos:**
   - Edite el archivo `.env` con sus credenciales de base de datos.
   - Ejecute las migraciones y seeders:
   ```bash
   php artisan migrate --seed
   ```

6. **Iniciar el servidor de desarrollo:**
   ```bash
   # Terminal 1 (Servidor PHP)
   php artisan serve

   # Terminal 2 (Vite/Frontend)
   npm run dev
   ```

## 🏗️ Arquitectura del Sistema

El sistema implementa patrones modernos de Laravel:
- **Services:** Lógica de negocio encapsulada (ej. `SalesProcessingService`).
- **Repositories:** Gestión de acceso a datos para mantener los controladores limpios.
- **Policies:** Control de acceso robusto basado en roles.
- **Atomic Operations:** Uso de transacciones de base de datos para evitar inconsistencias en el inventario.

## 📄 Licencia

Este proyecto está bajo la licencia MIT.
