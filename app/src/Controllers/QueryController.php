<?php
// EJECUCION DE SQL SEGURA EN BBDD
declare(strict_types=1);

namespace App\Controllers;

use App\Services\DatabaseService;
use App\Services\SQLGuardService;
use App\Services\PermissionService;
use App\Services\LogService;
use PDO;
use Throwable;

/**
 * Controlador encargado de ejecutar sentencias SQL contra la base de datos
 * de forma segura.
 *
 * Responsabilidades:
 *  - Obtener una conexión PDO desde DatabaseService.
 *  - Validar sintáctica y semánticamente la sentencia SQL (vía SQLGuardService).
 *  - (Opcional) Comprobar permisos de ejecución (PermissionService).
 *  - Ejecutar la consulta y devolver columnas + filas.
 *  - Registrar errores con un código de error interno, sin filtrar detalles
 *    sensibles al usuario final.
 */
class QueryController
{
    /** @var DatabaseService Servicio de acceso a la base de datos (PDO). */
    private DatabaseService $db;

    /**
     * @var SQLGuardService Servicio que valida que la sentencia SQL sea segura
     *                      (solo SELECT, sin DDL/DML destructivo, etc.).
     */
    private SQLGuardService $sqlGuard;

    /**
     * @var PermissionService Servicio que podría validar permisos del usuario/rol
     *                        sobre la sentencia. Actualmente no se aplica, pero
     *                        queda preparado para futuros usos.
     */
    private PermissionService $perm;

    /** @var LogService Servicio de logging centralizado. */
    private LogService $log;

    /**
     * Constructor.
     *
     * Inicializa las dependencias necesarias para la ejecución de SQL.
     * La conexión PDO se obtiene en cada ejecución mediante DatabaseService
     * para poder capturar fallos de conexión dentro del try/catch.
     */
    public function __construct()
    {
        $this->db       = new DatabaseService();
        $this->sqlGuard = new SQLGuardService();
        $this->perm     = new PermissionService();
        $this->log      = new LogService();
        // Antes se inicializaba un PDO en el constructor; ahora se obtiene
        // en cada llamada a executeSql() para atrapar errores de conexión.
        // $this->pdo = $this->db->getConnection();
    }

    /**
     * Ejecuta una sentencia SQL de lectura y devuelve columnas y filas.
     *
     * Flujo:
     *  1. Obtiene la conexión PDO desde DatabaseService.
     *  2. Comprueba que realmente se ha obtenido una instancia de PDO.
     *  3. Limpia una versión de la SQL para uso en logs (backticks, comillas, ';').
     *  4. Valida la sentencia SQL con SQLGuardService (solo SELECT, etc.).
     *  5. Ejecuta la sentencia mediante PDO::query().
     *  6. Devuelve un array con dos elementos:
     *      - [0] => array<int,string>  lista de nombres de columnas.
     *      - [1] => array<int,array<string,mixed>> filas asociativas.
     *
     * En caso de error:
     *  - Se genera un código de error único (prefijo "DB").
     *  - Se registra el detalle en el log (incluyendo la SQL original).
     *  - Se lanza RuntimeException con un mensaje genérico que incluye el código.
     *
     * @param string $sql Sentencia SQL generada por la IA (o por otra capa).
     *
     * @return array{0: array<int,string>, 1: array<int,array<string,mixed>>}
     *               Primer elemento: columnas; segundo: filas.
     *
     * @throws \RuntimeException Si hay error de conexión, SQL inválida o fallo de ejecución.
     */
    public function executeSql(string $sql): array
    {
        try {
            /**
             * 1) Obtener PDO real desde DatabaseService.
             *    Lo obtenemos aquí para que cualquier fallo de conexión sea capturado
             *    inmediatamente por este bloque try/catch.
             */
            $pdo = $this->db->getConnection();

            // VERIFICACIÓN CRÍTICA:
            // Aseguramos que $pdo sea una instancia de PDO. Si DatabaseService falla
            // y devuelve otra cosa (null, otro objeto, etc.), lanzamos una excepción clara.
            if (!$pdo instanceof PDO) {
                $this->log->error(
                    'DB-CONN-FAIL: DatabaseService::getConnection() no devolvió una instancia de PDO. ' .
                    'Tipo devuelto: ' . (is_object($pdo) ? get_class($pdo) : gettype($pdo))
                );
                throw new \RuntimeException(
                    'Fallo al obtener la conexión PDO. El servicio de base de datos devolvió un objeto inválido.'
                );
            }

            /**
             * 2) Normalización / limpieza para logs:
             *    - Quitamos comillas envolventes (`...`, '...', "...")
             *    - Quitamos punto y coma final.
             *    Esta versión "limpia" se usa solo para mensajes de error y logging.
             */
            $sqlClean = trim($sql);

            if (
                (str_starts_with($sqlClean, '`') && str_ends_with($sqlClean, '`')) ||
                (str_starts_with($sqlClean, "'") && str_ends_with($sqlClean, "'")) ||
                (str_starts_with($sqlClean, '"') && str_ends_with($sqlClean, '"'))
            ) {
                $sqlClean = substr($sqlClean, 1, -1);
            }

            $sqlClean = rtrim($sqlClean);
            if (str_ends_with($sqlClean, ';')) {
                $sqlClean = substr($sqlClean, 0, -1);
            }
            $sqlClean = trim($sqlClean);

            /**
             * 3) Validación de seguridad de la sentencia SQL..
             *    sqlGuard->validate(...) debería encargarse de:
             *      - Asegurar que es un SELECT.
             *      - Bloquear DML/DDL peligrosos.
             *      - Aplicar reglas adicionales según el segundo parámetro (por ejemplo,
             *        modo estricto).
             */
            $this->sqlGuard->validate($sqlClean, true);

            // Para aplicar permisos en el futuro, este sería el lugar:
            // $this->perm->check($sqlClean);

            /**
             * 4) Ejecutar la consulta
             */
            $stmt = $pdo->query($sqlClean);

            if ($stmt === false) {
                // Si la consulta es sintácticamente correcta pero falla la ejecución,
                // PDO::errorInfo() nos da detalles.
                $errorInfo    = $pdo->errorInfo();
                $errorMessage = $errorInfo[2] ?? 'Error desconocido de consulta.';

                throw new \RuntimeException(
                    "La consulta SQL falló: {$sqlClean}. Error de DB: {$errorMessage}"
                );
            }

            $rows    = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $columns = array_keys($rows[0] ?? []);

            return [$columns, $rows];

        } catch (Throwable $e) {
            // Generamos un código de error único para este fallo de base de datos
            $errorCode = $this->log->generateErrorCode('DB');

            // Registramos la excepción con el código y la SQL original
            $this->log->logException($errorCode, $e, ['sql_original' => $sql]);

            // Lanzamos una excepción genérica para que la capa superior
            // devuelva un mensaje amigable al usuario
            throw new \RuntimeException(
                "No se pudo ejecutar la consulta. Código: {$errorCode}",
                0,
                $e
            );
        }
    }
}
