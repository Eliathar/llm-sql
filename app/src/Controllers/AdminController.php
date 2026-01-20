<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\LogService;
use App\Services\AuditService;

/**
 * Controlador de administración del sistema LLM-SQL.
 *
 * Funcionalidades principales:
 *  - Ver y gestionar el log de la aplicación.
 *  - Marcar como "revisado" el log actual mediante snapshots.
 *  - Eliminar del log solo las entradas ya revisadas.
 *  - Borrar completamente el log.
 *  - Listar informes generados (HTML) en storage/reports.
 *  - Leer y guardar el prompt global del LLM.
 */
class AdminController
{
    /** @var LogService Servicio de logging interno (por si se necesitara). */
    private LogService $log;

    /** @var AuditService Servicio de audirtoria (por si se necesitara). */
    private AuditService $audit;

    /** Ruta del archivo principal de log de la aplicacion. */
    private const LOG_FILE      = __DIR__ . '/../../storage/logs/app.log';

    /**
     * Ruta del archivo snapshot del log.
     * Aquí se guarda una copia exacta del log en el momento en que el
     * administrador pulsa "Marcar log actual como revisado".
     */
    private const LOG_SNAPSHOT  = __DIR__ . '/../../storage/logs/app.log.snapshot';

    /** Directorio donde se almacenan los informes generados (HTML). */
    private const REPORTS_DIR   = __DIR__ . '/../../storage/reports/';

    /**
     * Archivo de texto que contiene el prompt del LLM.
     * Este fichero puede ser leído por la parte de IA (Python/PHP) para
     * inicializar el modelo con un "system prompt" configurable.
     */
    private const SYSTEM_PROMPT = __DIR__ . '/../../storage/prompts/sql_agent_prompt.txt';

    /**
     * Constructor.
     * Inicializa el servicio de logs por si se quiere registrar actividad
     * del panel de administración en el futuro.
     */
    public function __construct()
    {
        $this->log = new LogService();
        $this->audit = new AuditService();
    }

    /**
     * Devuelve el contenido completo del log como texto.
     *
     * @return string
     *   - Texto del log si existe.
     *   - Mensaje informativo si el archivo no existe o esta vacio.
     */
    public function getLog(): string
    {
        if (!file_exists(self::LOG_FILE)) {
            return "El archivo de log no existe aún en:\n" . self::LOG_FILE;
        }

        $content = file_get_contents(self::LOG_FILE);
        if ($content === false || $content === '') {
            return "El archivo de log está vacío.";
        }

        return $content;
    }

    /**
     * Devuelve el contenido completo del log de auditoría.
     *
     * Este log refleja las operaciones funcionales (consultas ejecutadas,
     * informes generados, etc.), separado del log tecnico/app.log.
     */
    public function getAuditLog(): string
    {
        return $this->audit->getAuditLog();
    }


    /**
     * Borra TODO el log de la aplicacion.
     * Tambien elimina el snapshot, porque deja de tener sentido.
     *
     * @return bool true si el log se vacia correctamente, false en caso de error.
     */
    public function clearLogAll(): bool
    {
        if (!is_dir(dirname(self::LOG_FILE))) {
            return false;
        }

        // Eliminamos tambien el snapshot, ya no tiene sentido conservarlo.
        if (file_exists(self::LOG_SNAPSHOT)) {
            @unlink(self::LOG_SNAPSHOT);
        }

        // Dejar el log en blanco.
        return file_put_contents(self::LOG_FILE, '') !== false;
    }

    /**
     * Guarda un snapshot con el contenido actual del log.
     *
     * Esto representa “lo que el administrador ha visto / revisado”.
     * Más adelante, clearSeenLog() usará esta copia para eliminar
     * del log principal solo la parte que ya estaba vista.
     *
     * @return bool true si el snapshot se guarda correctamente, false en caso contrario.
     */
    public function snapshotLog(): bool
    {
        if (!file_exists(self::LOG_FILE)) {
            return false;
        }

        $snapshotDir = dirname(self::LOG_SNAPSHOT);
        if (!is_dir($snapshotDir)) {
            mkdir($snapshotDir, 0775, true);
        }

        $content = file_get_contents(self::LOG_FILE);
        if ($content === false) {
            return false;
        }

        return file_put_contents(self::LOG_SNAPSHOT, $content) !== false;
    }

    /**
     * Elimina del log principal las entradas ya vistas (las que están en el snapshot).
     *
     * Implementación:
     *  - Compara el log actual con la copia snapshot.
     *  - Solo borra si el log actual empieza exactamente por el contenido del snapshot.
     *  - Si coincide, escribe en el log unicamente la parte “nueva”.
     *
     * @return bool
     *   true si se limpia correctamente,
     *   false si no hay log/snapshot o si el log cambió demasiado (no coincide).
     */
    public function clearSeenLog(): bool
    {
        if (!file_exists(self::LOG_FILE) || !file_exists(self::LOG_SNAPSHOT)) {
            return false;
        }

        $current  = file_get_contents(self::LOG_FILE);
        $snapshot = file_get_contents(self::LOG_SNAPSHOT);

        if ($current === false || $snapshot === false) {
            return false;
        }

        // Si el log actual NO empieza por el snapshot, algo ha cambiado de forma no esperada.
        if (!str_starts_with($current, $snapshot)) {
            return false;
        }

        // Nos quedamos solo con lo que viene despues del snapshot.
        $remaining = substr($current, strlen($snapshot));

        $ok = file_put_contents(self::LOG_FILE, $remaining) !== false;

        if ($ok) {
            // Eliminamos el snapshot, ya no sirve.
            @unlink(self::LOG_SNAPSHOT);
        }

        return $ok;
    }

    /**
     * Lista los informes generados en el directorio REPORTS_DIR.
     * Actualmente solo devuelve los archivos que terminen en ".html".
     *
     * @return string[] Lista de nombres de archivo (sin ruta).
     */
    public function listReports(): array
    {
        if (!is_dir(self::REPORTS_DIR)) {
            return [];
        }

        $files = scandir(self::REPORTS_DIR) ?: [];

        return array_values(array_filter(
            $files,
            static fn($f) =>
                !in_array($f, ['.', '..'], true)
                && in_array(
                pathinfo((string)$f, PATHINFO_EXTENSION),
                ['html', 'pdf'],
                true
            )
        ));
    }

    /**
     * Devuelve el prompt actual del LLM almacenado en SYSTEM_PROMPT.
     *
     * @return string
     *   Texto del prompt, o cadena vacía si todavía no se ha definido.
     */
    public function getPrompt(): string
    {
        if (!file_exists(self::SYSTEM_PROMPT)) {
            return "";
        }

        $text = file_get_contents(self::SYSTEM_PROMPT);
        return $text === false ? "" : (string)$text;
    }

    /**
     * Guarda el texto del prompt del LLM en SYSTEM_PROMPT.
     * Crea la carpeta de prompts si no existe.
     *
     * @param string $text Contenido completo del nuevo prompt.
     *
     * @return bool true si se guarda correctamente, false si falla.
     */
    public function savePrompt(string $text): bool
    {
        $dir = dirname(self::SYSTEM_PROMPT);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return file_put_contents(self::SYSTEM_PROMPT, $text) !== false;
    }

    public function getDefaultPrompt(): ?string
    {
        $defaultPath = __DIR__ . '/../../storage/prompts/sql_agent_prompt.default.txt';

        if (!file_exists($defaultPath)) {
            return null;
        }

        $content = file_get_contents($defaultPath);
        if ($content === false) {
            return null;
        }

        return $content;
    }
}
