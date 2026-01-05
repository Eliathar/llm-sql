<?php
declare(strict_types=1);

/**
 * ============================================================================
 * Archivo de configuración general del sistema LLM-SQL
 * ============================================================================
 *
 * Este archivo devuelve un array asociativo con la configuración utilizada por
 * servicios clave del sistema, especialmente:
 *
 *   - Redis: usado como cola de comunicación entre PHP y el servicio de IA.
 *   - AI: configuración de colas y timeout para procesamiento de consultas.
 *
 * IMPORTANTE:
 *   Este archivo se carga desde App\Services\AIClientService y otros
 *   componentes que dependen de la comunicación con Redis. Por tanto,
 *   si se modifica alguna key, debe actualizarse en dichos servicios.
 *
 *   No contiene credenciales sensibles —para eso se usa .env—,
 *   sino parámetros estáticos de infraestructura.
 *
 * @return array{
 *     redis: array{
 *         host: string,
 *         port: int
 *     },
 *     ai: array{
 *         request_queue: string,
 *         response_queue: string,
 *         timeout_seconds: int
 *     }
 * }
 */

return [
    // ----------------------------------------------------------------------
    // Configuración de Redis
    // ----------------------------------------------------------------------
    'redis' => [
        /** Host donde corre Redis (normalmente 127.0.0.1 en desarrollo). */
        'host' => '127.0.0.1',

        /** Puerto TCP estándar de Redis. */
        'port' => 6379,
    ],

    // ----------------------------------------------------------------------
    // Configuración del sistema de IA / colas
    // ----------------------------------------------------------------------
    'ai' => [
        /**
         * Cola donde PHP empuja las peticiones para el worker de IA.
         * El servicio Python escucha esta cola.
         */
        'request_queue'   => 'ai_requests',

        /**
         * Cola donde el worker IA devuelve las respuestas ya procesadas.
         * PHP hace "BRPOP" esperando la respuesta.
         */
        'response_queue'  => 'ai_responses',

        /**
         * Tiempo máximo (en segundos) que PHP esperará una respuesta
         * antes de considerar que la IA está caída o saturada.
         */
        'timeout_seconds' => 30,
    ],
];
