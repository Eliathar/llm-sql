<?php
// HISTORIAL DE CONSULTAS/INFORMES
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use RuntimeException;

class AuditService
{
    private const AUDIT_FILE = __DIR__ . '/../../storage/logs/audit.log';

    /**
     * Registra una operación SQL o de sistema (como generación de reportes)
     * en un log separado de auditoría.
     *
     * @param string              $sqlOrTag Texto identificador:
     *                                      - una sentencia SQL real
     *                                      - o una etiqueta tipo 'GENERATED_REPORT'
     * @param array<string,mixed> $meta     Metadatos adicionales (intent, filas, fichero, etc.)
     */
    public function logQuery(string $sqlOrTag, array $meta = []): void
    {
        $dir = \dirname(self::AUDIT_FILE);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('No se pudo crear el directorio de auditoría: ' . $dir);
        }

        $now = new DateTimeImmutable('now');

        $record = [
            'timestamp' => $now->format('Y-m-d H:i:s'),
            'sql'       => $sqlOrTag,
            'meta'      => $meta,
        ];

        $line = json_encode($record, JSON_UNESCAPED_UNICODE) . PHP_EOL;

        @file_put_contents(self::AUDIT_FILE, $line, FILE_APPEND);
    }

    /**
     * Devuelve TODO el contenido del log de auditoría como texto.
     * Pensado para el panel de administración.
     *
     * @return string
     */
    public function getAuditLog(): string
    {
        if (!file_exists(self::AUDIT_FILE)) {
            return "El archivo de auditoría no existe todavía en:\n" . self::AUDIT_FILE;
        }

        $content = file_get_contents(self::AUDIT_FILE);
        if ($content === false || $content === '') {
            return "El archivo de auditoría está vacío.";
        }

        return $content;
    }
}
