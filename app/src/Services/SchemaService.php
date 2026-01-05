<?php
/*
AUTOMATIZACION DE LECTURA DE ESQUEMA DE BBDD PARA IA
Pregunta a information_schema.columns usando DatabaseService
Construye una estructura schema_view con tablas + columnas + tipos
Opcionalmente puede filtrar por whitelist de tablas

- Acceso a todas las tablas: pasar allowedTables = [] (por defecto).
- Para limitar:
    new SchemaService(['ct_client', 'otra_tabla']);
*/
declare(strict_types=1);

namespace App\Services;

/**
 * Servicio encargado de leer el esquema de la base de datos
 * (tablas + columnas + tipos) desde information_schema y construir
 * una vista simplificada para enviar al LLM.
 *
 * Usos típicos:
 *
 *   // Todas las tablas del esquema actual
 *   $schemaService = new SchemaService();
 *
 *   // Solo algunas tablas (whitelist)
 *   $schemaService = new SchemaService(['ct_client', 'ct_sales']);
 *
 *   $schemaView = $schemaService->getSchemaForAI();
 *
 * Estructura devuelta:
 *
 * [
 *   'tables' => [
 *       'ct_client' => [
 *           'columns' => [
 *               'id_client' => 'int',
 *               'name'      => 'varchar',
 *               ...
 *           ]
 *       ],
 *       ...
 *   ]
 * ]
 */
class SchemaService
{
    /** @var DatabaseService Servicio de acceso a la BD (PDO helper). */
    private DatabaseService $db;

    /**
     * Lista de tablas permitidas para la IA (whitelist).
     * Si el array está vacío, se incluyen todas las tablas del esquema actual.
     *
     * @var string[]
     */
    private array $allowedTables;

    /**
     * @param string[] $allowedTables Lista opcional de tablas permitidas para la IA.
     *                                Si está vacía, se exponen todas las tablas
     *                                del esquema actual (DATABASE()).
     */
    public function __construct(array $allowedTables = [])
    {
        $this->db = new DatabaseService();
        $this->allowedTables = $allowedTables;
    }

    /**
     * Devuelve una vista del esquema (schema_view) apta para enviar al agente IA.
     *
     * Consulta information_schema.columns de la base de datos actual (DATABASE())
     * y construye una estructura compacta con tablas + columnas + tipo SQL.
     *
     * Si se definió una whitelist en $allowedTables, solo esas tablas
     * aparecerán en el resultado.
     *
     * @return array{
     *     tables: array<string, array{
     *         columns: array<string,string>
     *     }>
     * }
     */
    public function getSchemaForAI(): array
    {
        // Leemos columnas de todas las tablas del esquema actual.
        $rows = $this->db->fetchAll(
            'SELECT table_name, column_name, data_type 
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
             ORDER BY table_name, ordinal_position'
        );

        $schema = ['tables' => []];

        foreach ($rows as $row) {
            $table  = $row['table_name'];
            $column = $row['column_name'];
            $type   = $row['data_type'];

            // Si hay whitelist y la tabla no está incluida, la saltamos
            if (!empty($this->allowedTables) && !in_array($table, $this->allowedTables, true)) {
                continue;
            }

            if (!isset($schema['tables'][$table])) {
                $schema['tables'][$table] = [
                    'columns' => [],
                ];
            }

            $schema['tables'][$table]['columns'][$column] = $type;
        }

        return $schema;
    }
}
