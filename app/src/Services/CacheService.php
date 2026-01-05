<?php
//CACHE EN REDIS
declare(strict_types=1);

namespace App\Services;

/**
 * Servicio simple de caché para el sistema LLM-SQL.
 * -------------------------------------------------------
 * Actualmente implementa una caché en memoria **estática**,
 * que solo vive durante la ejecución del proceso PHP.
 *
 * Limitaciones:
 *  - NO persiste entre peticiones.
 *  - NO funciona como una caché real en Apache/PHP-FPM.
 *
 * Este servicio es solo un stub temporal. La versión final
 * debería usar Redis real (ext-redis o Predis).
 */
class CacheService
{
    /**
     * Caché en memoria por proceso.
     *
     * @var array<string, string>
     */
    private static array $memoryCache = [];

    /**
     * Recupera una respuesta cacheada por su clave.
     *
     * @param string $key Clave única asociada a la consulta o prompt.
     *
     * @return string|null Respuesta cacheada o null si no existe.
     */
    public function getCachedAnswer(string $key): ?string
    {
        return self::$memoryCache[$key] ?? null;
    }

    /**
     * Almacena en caché una respuesta.
     *
     * @param string $key     Identificador único.
     * @param string $answer  Respuesta a guardar.
     *
     * @return void
     */
    public function storeAnswer(string $key, string $answer): void
    {
        self::$memoryCache[$key] = $answer;
    }
}

