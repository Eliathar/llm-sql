<?php
// MANEJO DE SESIONES PHP (wrapper básico)
declare(strict_types=1);

namespace App\Services;

/**
 * Servicio encargado de inicializar sesiones PHP.
 *
 * Por ahora este servicio actúa como una abstracción mínima alrededor de
 * session_start(), pero está preparado para ampliarse en el futuro para:
 *
 *  - gestionar sesiones de usuario (admin / visor),
 *  - migrar sesiones a Redis,
 *  - almacenar metadatos de sesión,
 *  - implementar cierres de sesión centralizados,
 *  - agregar validación adicional del entorno.
 *
 * Actualmente solo asegura que la sesión esté iniciada.
 */
class SessionService
{
    /**
     * Inicia la sesión si aún no está activa.
     *
     * Uso típico:
     *     $session = new SessionService();
     *     $session->start();
     *
     * Se usa en endpoints como chat.php y admin.php que requieren estado.
     *
     * @return void
     */
    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}
