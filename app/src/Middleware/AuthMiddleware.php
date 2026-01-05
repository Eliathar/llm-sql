<?php
// GESTION DE SESION / JWT
declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware de autenticación.
 *
 * Este middleware está pensado para:
 *  - Validar que la petición lleva una sesión válida o un token JWT correcto.
 *  - Bloquear el acceso a rutas protegidas si el usuario no está autenticado.
 *
 * Estado actual:
 *  - No se está utilizando en el flujo principal.
 *  - No implementa comprobaciones reales todavía (es un punto de extensión futuro).
 *
 * Integración futura típica:
 *  - En un micro-framework / router propio, se podría hacer:
 *      $auth = new AuthMiddleware();
 *      $auth->check();
 *    antes de ejecutar los controladores que requieran autenticación.
 */
class AuthMiddleware
{
    /**
     * Punto de entrada del middleware de autenticación.
     *
     * Debería:
     *  - Leer cabeceras HTTP (Authorization: Bearer ...), cookies o sesión.
     *  - Validar el token JWT o la sesión contra la base de datos / Redis.
     *  - En caso de fallo, lanzar excepción o terminar la petición con 401/403.
     *
     * Estado actual:
     *  - Método vacío; no realiza ninguna comprobación.
     *
     * @return void
     */
    public function check(): void
    {
        // TODO: comprobar sesión o token JWT.
        // Ejemplo futuro:
        //  - Extraer token de Authorization.
        //  - Verificar firma y caducidad del JWT.
        //  - Cargar usuario y adjuntarlo al contexto de la petición.
    }
}
