<?php
// FORMATEAR LOS RESULTADOS DE LA CONSULTA PARA MOSTRARLOS AL USUARIO

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Servicio responsable de transformar resultados tabulares (filas de BD)
 * en una estructura más cómoda para mostrar al usuario:
 *
 *  - Genera un resumen legible (summary).
 *  - Elimina/oculta columnas sensibles.
 *  - Limita el número de filas devueltas.
 *  - Determina la lista de columnas finales.
 *
 * Actualmente el ChatController está usando un “bypass” de este servicio
 * (utiliza directamente columnas + filas del QueryController). Cuando se
 * quiera reactivar este formateo avanzado, bastará con sustituir ese
 * bypass por una llamada a formatTabularResult().
 */
class ResultFormatterService
{
    /**
     * Servicio de log para registrar información y errores del formateo.
     */
    private LogService $log;

    /**
     * Constructor.
     *
     * Inicializa el servicio de logging.
     */
    public function __construct()
    {
        // Se inicializa el servicio de log para depurar el flujo interno.
        $this->log = new LogService();
    }
    
    /**
     * Formatea un resultado tabular para que sea más fácil de mostrar al usuario.
     *
     * - Genera un resumen (summary) en función del número de filas y tabla principal.
     * - Elimina u oculta columnas sensibles (password, tokens...).
     * - Determina la lista de columnas a partir de la primera fila válida.
     * - Limita el número de filas a un máximo configurable (por ahora 50).
     *
     * @param string                             $sql   Sentencia SQL ejecutada.
     * @param array<int,array<string,mixed>>     $rows  Filas devueltas por la BD.
     *
     * @return array{
     *     summary: string,
     *     columns: string[],
     *     rows: array<int,array<string,mixed>>
     * }
     *
     * @throws \RuntimeException Si se produce algún error interno de formateo.
     */
    public function formatTabularResult(string $sql, array $rows): array
    {
        // Inicializamos aqui para poder usarlo en el catch sin avisos.
        $rowCount = 0;

        try {
            $this->log->info('RPT-FMT-0: Inicio de formatTabularResult.'); // CHECKPOINT 0
            
            $rowCount = count($rows);

            // Detectamos la tabla principal (si la hay) para humanizar el resumen.
            $tableName = $this->extractMainTable($sql);

            if ($rowCount === 0) {
                $summary = $tableName
                    ? "No se han encontrado registros en la tabla '{$tableName}' para los criterios indicados."
                    : "No se han encontrado registros para los criterios indicados.";
            } elseif ($rowCount === 1) {
                $summary = $tableName
                    ? "Se ha encontrado 1 registro en la tabla '{$tableName}'."
                    : "Se ha encontrado 1 registro.";
            } else {
                $summary = $tableName
                    ? "Se han encontrado {$rowCount} registros en la tabla '{$tableName}'."
                    : "Se han encontrado {$rowCount} registros.";
            }

            $this->log->info(
                'RPT-FMT-1: Lógica de resumen terminada. Tabla: ' . ($tableName ?? 'N/A')
            ); // CHECKPOINT 1

            // Lista de columnas sensibles que NO queremos mostrar tal cual
            $sensitiveColumns = [
                'password',
                'token_recuperar_password',
                'token',
            ];

            $columns = [];

            if ($rowCount > 0) {
                // Limpiamos filas eliminando columnas sensibles
                foreach ($rows as $i => $row) {
                    foreach ($row as $col => $value) {
                        if (in_array($col, $sensitiveColumns, true)) {
                            // Opcion 1: eliminar completamente la columna de la visualizacion
                            unset($rows[$i][$col]);

                            // Opcion 2 (alternativa): enmascarar valor en la visualizacion
                            // $rows[$i][$col] = '[OCULTO]';
                        }
                    }
                }

                $this->log->info('RPT-FMT-2: Limpieza de columnas sensibles terminada.'); // CHECKPOINT 2

                // Recalcular columnas despues de limpiar.
                // Buscamos la primera fila no vacia para tomar sus claves.
                $baseRow = null;
                foreach ($rows as $row) {
                    if (!empty($row)) {
                        $baseRow = $row;
                        break;
                    }
                }
                
                if ($baseRow !== null) {
                    $columns = array_keys($baseRow);
                }

                $this->log->info(
                    'RPT-FMT-3: Determinación de columnas terminada. Columnas encontradas: ' . count($columns)
                ); // CHECKPOINT 3
            }

            // Limitamos numero de filas en la respuesta directa
            $maxRows = 50;
            if ($rowCount > $maxRows) {
                $rows = array_slice($rows, 0, $maxRows);
            }

            $this->log->info(
                'RPT-FMT-4: Antes de retornar. Filas finales: ' . count($rows)
            ); // CHECKPOINT 4

            return [
                'summary' => $summary,
                'columns' => $columns,
                'rows'    => $rows,
            ];

        } catch (Throwable $e) {
            // Generar un codigo de error único
            $errorCode = $this->log->generateErrorCode('FMT'); 
            
            // Registrar el error con mas detalle
            $this->log->logException($errorCode, $e, [
                'sql'      => $sql,
                'rowCount' => $rowCount,
                'message'  => 'Error durante el formateo de resultados tabulares.',
            ]);

            // Lanzar una excepcion generica para que sea capturada por el ChatController
            throw new \RuntimeException("Error de formateo (Code: {$errorCode})", 0, $e);
        }
    }

    /**
     * Intenta extraer el nombre de la tabla principal desde la sentencia SQL,
     * buscando el primer identificador después de la palabra FROM.
     *
     * @param string $sql Sentencia SQL original.
     *
     * @return string|null Nombre de la tabla principal (sin alias ni comillas)
     *                     o null si no se puede determinar.
     */
    private function extractMainTable(string $sql): ?string
    {
        $normalized = strtolower($sql);

        if (preg_match('/\bfrom\s+([`"\w\.]+)/', $normalized, $matches)) {
            $raw = $matches[1];
            $raw = trim($raw, "`\"");

            // Si viene con prefijo de esquema (schema.table), nos quedamos con la parte final.
            if (str_contains($raw, '.')) {
                $parts = explode('.', $raw);
                $raw   = end($parts);
            }

            return $raw;
        }

        return null;
    }
}
