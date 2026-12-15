<?php

use Illuminate\Support\Facades\Route;

/*
| La aplicación es 100% RESTful y desacoplada: la raíz informa endpoints y documentación Swagger.
*/
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api/v1'),
    'health' => url('/api/v1/health'),
    'docs' => url('/api/docs'),
    'openapi' => url('/docs/openapi.yaml'),
]));

Route::get('/api/docs', function () {
    $specUrl = url('/docs/openapi.yaml');

    $html = <<<HTML
<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Decameron Hoteles API — Swagger UI</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css" />
  </head>
  <body>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
    <script>
      window.onload = function () {
        SwaggerUIBundle({
          url: "{$specUrl}",
          dom_id: "#swagger-ui",
          deepLinking: true,
        });
      };
    </script>
  </body>
</html>
HTML;

    return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
})->name('api.docs');
