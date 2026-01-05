<?php
// LIMITE DE PETICIONES HACIA IA
declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware para limitación de peticiones (rate limiting).
 *
 * Objetivo:
 *  - Evitar abusos o sobrecarga de la IA / base de datos
 *    imponiendo un límite de peticiones por usuario, IP o sesión.
 *
 * Estado actual:
 *  - No implementa ninguna lógica.
 *  - No está conectado todavía al flujo de entrada de peticiones.
 */
class RateLimitMiddleware
{
    /**
     * Punto de comprobación de límite de peticiones.
     *
     * Idea de implementación futura:
     *  - Identificar al cliente (IP, usuario, API key, etc.).
     *  - Registrar contador en Redis o BBDD con ventana temporal (ej. 1 minuto).
     *  - Si supera el umbral permitido, lanzar excepción o devolver error 429.
     *
     * @return void
     */
    public function check(): void
    {
        // TODO: limitar número de peticiones por usuario / minuto.
        // Ejemplo futuro con Redis:
        //  - clave: rate:{ip}:{minuto}
        //  - valor: número de peticiones
    }
}

