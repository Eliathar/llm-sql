<?php
// CONTROL DE PERMISOS POR TABLA/COLUMNA
declare(strict_types=1);

namespace App\Services;

/**
 * Servicio responsable de validar si un usuario tiene permisos
 * para ejecutar una consulta SQL concreta.
 *
 * Actualmente NO está activo porque el proyecto aún no
 * implementa sistema de usuarios ni roles.
 *
 * En una futura integración corporativa:
 *  - Se analizará la SQL.
 *  - Se extraerán tablas y columnas utilizadas.
 *  - Se comparará con la matriz de permisos del usuario.
 *
 * Si un usuario intenta acceder a datos restringidos,
 * este servicio debe lanzar una excepción ANTES de ejecutar
 * la consulta real en la base de datos.
 */
class PermissionService
{
    /**
     * Punto de entrada para validación de permisos.
     *
     * @param string $sql Consulta SQL generada por el LLM.
     * @throws \RuntimeException Si el acceso no está permitido.
     */
    public function checkSql(string $sql): void
    {
        // TODO: analizar tablas/columnas y comparar con permisos del usuario.
        // Ejemplo:
        //   $tables = parse_sql_tables($sql);
        //   if (!$this->userCanAccess($tables)) {
        //       throw new RuntimeException("Acceso no permitido a las tablas solicitadas.");
        //   }
    }
}
