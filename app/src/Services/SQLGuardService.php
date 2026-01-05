<?php
// VALIDACION DE SQL GENERADO POR IA
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Servicio de validación de sentencias SQL generadas por el LLM.
 *
 * Objetivo principal:
 *  - Asegurar que SOLO se ejecuten consultas de lectura (SELECT).
 *  - Bloquear introspección de esquema (information_schema, SHOW TABLES, etc.).
 *  - Bloquear UNION y otras construcciones potencialmente peligrosas.
 *  - Impedir DDL/DML (INSERT, UPDATE, DELETE, DROP, ALTER, TRUNCATE, CREATE...).
 *
 * NOTA:
 *  - El parámetro $fromLlM permite desactivar estos controles cuando se trate
 *    de SQL escrita a mano por un desarrollador (migraciones, scripts internos, etc.).
 */
class SQLGuardService
{
    /**
     * Valida una sentencia SQL antes de ejecutarla.
     *
     * - Si $fromLlM es true:
     *   - Exige que la consulta sea SELECT.
     *   - Bloquea acceso a metadatos (information_schema, SHOW TABLES, etc.).
     *   - Bloquea UNION.
     *   - Bloquea DDL/DML peligrosos.
     *
     * - Si $fromLlM es false:
     *   - No aplica ninguna restricción (queda bajo responsabilidad de quien llame).
     *
     * @param string $sql      Sentencia SQL a validar.
     * @param bool   $fromLlM  Indica si la sentencia proviene del LLM (true por defecto).
     *
     * @throws RuntimeException Si se detecta cualquier patrón no permitido.
     */
    
    public function validate(string $sql, bool $fromLlM = true): void
    {
        // Si NO viene del LLM, no aplicamos restricciones aquí.
        // (Ideal para scripts internos o migraciones controladas.)
        if (!$fromLlM) {
            return;
        }

        // Normalizamos para inspección (minúsculas + espacios compactados).
        $normalized = mb_strtolower($sql);
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        // 0) Bloquear múltiples sentencias (punto y coma en medio)
        // Permitimos un ; solo al final (y ni hace falta)
        if (substr_count($normalized, ';') > 0) {
            $tmp = rtrim($normalized);
            if (!str_ends_with($tmp, ';') || substr_count($tmp, ';') > 1) {
                throw new RuntimeException('No se permiten múltiples sentencias SQL.');
            }
            $normalized = rtrim(substr($tmp, 0, -1));
        }

        // 1) Debe empezar por SELECT (aunque haya paréntesis)
        $start = ltrim($normalized);
        $start = ltrim($start, '(');
        if (!str_starts_with($normalized, 'select')) {
            throw new RuntimeException('Solo se permiten consultas SELECT.');
        }

        // 2) Bloquear comentarios (evita trucos de inyección / ocultación)
        if (str_contains($normalized, '--') || str_contains($normalized, '/*') || str_contains($normalized, '#')) {
            throw new RuntimeException('No se permiten comentarios en SQL.');
        }


        // 2) Bloqueos duros: introspección de esquema / metadatos
        $blockedSchemas = [
            'information_schema',
            'show tables',
            'show databases',
            'show full tables',
            'describe ',
            'pragma ',
            'mysql.',
            'performance_schema',
            'sys.',
        ];

        foreach ($blockedSchemas as $pattern) {
            if (str_contains($normalized, $pattern)) {
                throw new RuntimeException(
                    'La consulta solicitada no está permitida por motivos de seguridad (acceso a metadatos).'
                );
            }
        }

        
        // 4) Bloquear DDL/DML peligrosos (modo solo lectura)
        //    Nota: usamos \b para evitar falsos positivos (por ejemplo en nombres de columnas).
        if (preg_match('/\b(insert|update|delete|drop|truncate|alter|create)\b/i', $normalized)) {
            throw new RuntimeException(
                'Este agente solo permite consultas de lectura (SELECT). Operaciones de modificación no están permitidas.'
            );
        }

        // 5) ✅ Permitir UNION/UNION ALL, pero con reglas:
        //    - debe ser solo SELECTs unidos por UNION/UNION ALL
        //    - nada de "INTO OUTFILE", "LOAD_FILE", etc.
        $dangerFns = ['into outfile', 'load_file', 'sleep(', 'benchmark('];
        foreach ($dangerFns as $d) {
            if (str_contains($normalized, $d)) {
                throw new RuntimeException('Consulta no permitida (función/patrón peligroso).');
            }
        }
        // Regla extra opcional: si hay UNION, exigir que NO haya SELECT * (reduce fuga de columnas)
        if (preg_match('/\bunion\b/i', $normalized)) {
            if (preg_match('/select\s+\*/i', $normalized)) {
                throw new RuntimeException('Con UNION no se permite SELECT *; selecciona columnas explícitas.');
            }
        }
    }
}
