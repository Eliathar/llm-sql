<?php
// GESTION DE PETICIONES CROSS DOMAIN (CORS)
declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware para gestión de CORS (Cross-Origin Resource Sharing).
 *
 * Objetivo:
 *  - Configurar las cabeceras HTTP necesarias cuando:
 *      - La API se consuma desde un dominio distinto (por ejemplo, panel web en otro host).
 *      - Se hagan peticiones AJAX desde una SPA externa.
 *
 * Estado actual:
 *  - No se usa en el flujo principal.
 *  - No aplica ninguna cabecera todavía (punto de extensión futuro).
 */
class CORSMiddleware
{
    /**
     * Aplica cabeceras CORS a la respuesta actual.
     *
     * Ejemplos de cabeceras típicas (para implementar más adelante):
     *  - Access-Control-Allow-Origin
     *  - Access-Control-Allow-Methods
     *  - Access-Control-Allow-Headers
     *
     * @return void
     */
    public function apply(): void
    {
        // TODO: configurar cabeceras CORS si hace falta.
        // Ejemplo futuro:
        // header('Access-Control-Allow-Origin: https://tudominio.com');
        // header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        // header('Access-Control-Allow-Headers: Content-Type, Authorization');
    }
}

