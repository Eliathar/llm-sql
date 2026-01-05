<?php
// GESTION DE LOGS
declare(strict_types=1);

namespace App\Services;
/**
 * Servicio centralizado de logging de la aplicación.
 *
 * - Envía todas las entradas a `error_log()` (configurado en index.php / chat.php).
 * - Formatea cada línea con nivel, timestamp ISO 8601 y contexto en JSON.
 * - Permite generar códigos de error únicos para mostrarlos al usuario.
 *
 * NO escribe directamente en archivos; se apoya en la configuración
 * global de `error_log` (php.ini o `ini_set` en los front controllers).
 */
class LogService
{
    /**
     * Log de información general (mensajes de debug / flujo normal).
     *
     * @param string              $msg     Mensaje principal.
     * @param array<string,mixed> $context Contexto adicional opcional que se serializa a JSON.
     */
    public function info(string $msg, array $context = []): void
    {
        error_log($this->formatLogLine('[INFO]', $msg, $context));
    }

    /**
     * Log de error genérico (situaciones anómalas, pero no necesariamente excepciones).
     *
     * @param string              $msg     Mensaje principal.
     * @param array<string,mixed> $context Contexto adicional opcional.
     */
    public function error(string $msg, array $context = []): void
    {
        error_log($this->formatLogLine('[ERROR]', $msg, $context));
    }

    /**
     * Genera un identificador único de error que se puede devolver al usuario
     * y buscar luego en el log.
     *
     * Formato aproximado: PREFIX-YYYYMMDD-HHMMSS-XXXXXXXX
     * Ejemplo: DB-20251203-145712-5f2a9a3c
     *
     * @param string $prefix Prefijo del error (por ejemplo, "DB", "AGENT", "REPORT").
     */
    public function generateErrorCode(string $prefix = 'ERR'): string
    {
        // Ejemplo: DB-20251203-145712-5f2a9a
        return sprintf(
            '%s-%s-%s',
            $prefix,
            date('Ymd-His'),
            substr(bin2hex(random_bytes(4)), 0, 8)
        );
    }

    /**
     * Loguea una excepción con todos los detalles, SIN mostrarlos al usuario.
     *
     * @param string              $errorCode Código de error generado (para correlación).
     * @param \Throwable          $e         Excepción capturada.
     * @param array<string,mixed> $context   Contexto adicional (ej: ['sql' => ..., 'userId' => ...]).
     */
    public function logException(string $errorCode, \Throwable $e, array $context = []): void
    {
        $baseContext = [
            'errorCode' => $errorCode,
            'exception' => get_class($e),
            'message'   => $e->getMessage(),
            'file'      => $e->getFile(),
            'line'      => $e->getLine(),
            'trace'     => $e->getTraceAsString(),
        ];

        $this->error(
            sprintf('Exception [%s]: %s', $errorCode, $e->getMessage()),
            array_merge($baseContext, $context)
        );
    }

    /**
     * Formatea una línea de log con fecha ISO 8601 y contexto JSON.
     *
     * @param string              $level   Nivel de log, ej: "[INFO]" o "[ERROR]".
     * @param string              $msg     Mensaje principal.
     * @param array<string,mixed> $context Contexto adicional.
     *
     * @return string Línea lista para pasar a error_log().
     */
    private function formatLogLine(string $level, string $msg, array $context = []): string
    {
        $line = sprintf(
            '%s [%s] %s',
            $level,
            date('c'), // ISO 8601
            $msg
        );

        if (!empty($context)) {
            $line .= ' ' . json_encode(
                $context,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
        }

        return $line;
    }
}
