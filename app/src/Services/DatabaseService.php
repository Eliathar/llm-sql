<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Servicio centralizado para gestionar la conexión PDO a la base de datos.
 *
 * Lee la configuración desde variables de entorno (`DB_HOST`, `DB_DATABASE`,
 * `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`) y expone:
 *
 *  - getConnection(): para obtener la conexión única (Singleton simple).
 *  - fetchAll(): helper para consultas de solo lectura.
 *
 * Esta clase no se encarga de lógica de negocio, solo de la conectividad.
 */
class DatabaseService
{
    /**
     * Conexión PDO única del sistema.
     *
     * @var PDO|null
     */
    private static ?PDO $staticPdo = null;

    /**
     * Constructor vacío por diseño (la conexión se maneja en getConnection / initConnection).
     */
    public function __construct()
    {
        // Preparado para futuras inyecciones.
    }
    
    /**
     * Obtiene la conexión PDO del sistema.
     *
     * Si no existe, se crea. Si existe, se reutiliza.
     *
     * @return PDO
     * @throws RuntimeException Si no se puede inicializar la conexión.
     */
    public function getConnection(): PDO
    {
        if (self::$staticPdo === null) {
            self::initConnection();
        }

        return self::$staticPdo;
    }

    /**
     * Inicializa la conexión PDO leyendo las variables de entorno definidas en `.env`.
     *
     * IMPORTANTE: este método asume que el front controller (index.php, chat.php, etc.)
     * ya ha cargado el archivo `.env` en `$_ENV`.
     *
     * @throws RuntimeException Si faltan parámetros o la conexión falla.
     */
    private static function initConnection(): void
    {
        // --- 1) Carga de variables de entorno ---
        $host    = $_ENV['DB_HOST']     ?? 'localhost';
        $db      = $_ENV['DB_DATABASE'] ?? '';
        $user    = $_ENV['DB_USERNAME'] ?? '';
        $pass    = $_ENV['DB_PASSWORD'] ?? '';
        $port    = $_ENV['DB_PORT']     ?? '3306';
        $charset = 'utf8mb4';

        // --- 2) Validaciones previas ---
        if ($db === '') {
            throw new RuntimeException("ERROR: Falta la variable DB_DATABASE en el entorno.");
        }
        if ($user === '' || $pass === '') {
            throw new RuntimeException("ERROR: Credenciales de BD inválidas (username/password vacíos).");
        }

        // --- 3) DSN seguro ---
        $dsn = "mysql:host={$host};port={$port};dbname={$db};charset={$charset}";

        try {
            // --- 4) Creación real de la conexión ---
            self::$staticPdo = new PDO(
                $dsn,
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

                    // Sin emulación → seguridad real contra inyección SQL
                    PDO::ATTR_EMULATE_PREPARES   => false,

                    // Garantiza UTF-8 completo
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
                ]
            );

        } catch (PDOException $e) {
            throw new RuntimeException(
                'Error al conectar con la base de datos (PDO): ' . $e->getMessage(),
                (int)$e->getCode(),
                $e
            );
        }
    }

    /**
     * Ejecuta una consulta SQL (simple o preparada) y devuelve todas las filas asociativas.
     *
     * Es un *helper* usado por SchemaService y puede ser útil en otros módulos.
     *
     * @param string $sql    Consulta SQL.
     * @param array  $params Parámetros opcionales para consultas preparadas.
     *
     * @return array<int,array<string,mixed>>  Lista de filas asociativas.
     * @throws RuntimeException Si la consulta falla.
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        $pdo = $this->getConnection();
        $stmt = $pdo->prepare($sql);

        if (!$stmt->execute($params)) {
            throw new RuntimeException("La consulta SQL falló: $sql");
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
