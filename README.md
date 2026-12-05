# Mediciones — Control de glucosa felina

Aplicación web (pensada para el móvil) para registrar las curvas de glucosa de un gato diabético: sesiones de mediciones, dosis de insulina, peso, gráficas de evolución e informes en PDF para el veterinario.

## Stack

- **Backend:** Laravel 13 (PHP ≥ 8.3), Sanctum, MySQL, dompdf.
- **Frontend:** Vue 3 + Vue Router, Tailwind CSS 4, Vite. Es una SPA servida por Laravel desde el mismo dominio (`resources/views/app.blade.php`).

## Estructura

| Ruta                   | Contenido                                       |
| ---------------------- | ----------------------------------------------- |
| `app/Http/Controllers/Api` | Controladores de la API (auth, gato, sesiones, mediciones, pesos, informe PDF) |
| `app/Models`           | `Usuario`, `Gato`, `SesionGlucosa`, `MedicionGlucosa`, `RegistroPeso` |
| `routes/api.php`       | Endpoints protegidos con `auth:sanctum`         |
| `routes/web.php`       | Login/logout y fallback a la SPA                |
| `resources/js`         | Vistas, componentes, router y estado de Vue     |
| `tests`                | Tests de PHPUnit                                |

## Desarrollo local

Requisitos: PHP 8.3+, Composer, Node.js y un servidor MySQL.

```bash
composer install
cp .env.example .env        # y configura DB_* con tu MySQL local
php artisan key:generate
php artisan migrate
npm install
```

Para trabajar, en dos terminales:

```bash
php artisan serve
npm run dev
```

Tests: `composer test`

> `.env.example` trae SQLite por defecto. Este proyecto usa MySQL: cambia `DB_CONNECTION=mysql` y los datos de conexión.
