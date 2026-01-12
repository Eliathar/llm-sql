<?php
declare(strict_types=1);

/**
 * Panel de Administración de LLM-SQL.
 * ----------------------------------------------------------
 * Este archivo actúa como endpoint público para el panel de
 * administración del sistema. Permite:
 *
 *  - Visualizar el log completo de la aplicación.
 *  - Marcar un snapshot del log como "revisado".
 *  - Eliminar únicamente las entradas previamente marcadas.
 *  - Borrar por completo el archivo de log.
 *  - Editar y guardar el prompt global del LLM.
 *  - Listar informes generados por el sistema.
 *
 * Este archivo NO contiene lógica de negocio: delega toda la
 * funcionalidad en `App\Controllers\AdminController` y sirve
 * únicamente como capa de interfaz (HTML + procesamiento POST).
 *
 * Rutas de archivos importantes:
 *  - storage/logs/app.log
 *  - storage/admin/log_snapshot.json
 *  - storage/prompts/system_prompt.txt
 *  - storage/reports/
 *
 * Requisitos:
 *  - PHP 8.1+
 *  - Sesión habilitada
 *  - Permisos de escritura en storage/
 */

ini_set('error_log', __DIR__ . '/../storage/logs/app.log');

require __DIR__ . '/../../vendor/autoload.php';



use App\Controllers\AdminController;

session_start();

/** @var AdminController $admin Controlador que gestiona la lógica administrativa */
$admin   = new AdminController();

/** @var string|null $message Mensaje de estado para mostrar en la interfaz */
$message = null;

// Carga inicial (antes del POST para que exista $promptText)
$promptText = $admin->getPrompt();

/* ============================================================
 *  PROCESAMIENTO DE ACCIONES POST
 * ============================================================
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Acción: marcar snapshot del log
    if (isset($_POST['snapshot_log'])) {
        if ($admin->snapshotLog()) {
            $message = "Snapshot creado. Estas entradas se consideran revisadas.";
        } else {
            $message = "No se pudo crear el snapshot (¿log vacío o inexistente?).";
        }
    }

    // Acción: eliminar entradas ya revisadas
    if (isset($_POST['clear_seen'])) {
        if ($admin->clearSeenLog()) {
            $message = "Entradas revisadas eliminadas. Se conservan sólo las nuevas.";
        } else {
            $message = "No se pudieron eliminar las entradas revisadas (quizá el log cambió demasiado o no hay snapshot).";
        }
    }

    // Acción: borrar TODO el log
    if (isset($_POST['clear_all'])) {
        if ($admin->clearLogAll()) {
            $message = "Log borrado completamente.";
        } else {
            $message = "No se pudo borrar el log.";
        }
    }

    // Acción: guardar el prompt del LLM
    if (isset($_POST['save_prompt'])) {
        $admin->savePrompt($_POST['prompt'] ?? '');
        $message = "Prompt actualizado.";
    }

    // Acción: cargar prompt por defecto (sin guardar)
    if (isset($_POST['load_default_prompt'])) {
        $default = $admin->getDefaultPrompt();
        if ($default !== null) {
            $promptText = $default; // <- rellena el textarea en pantalla
            $message = "Prompt por defecto cargado (aún no guardado).";
        } else {
            $message = "No se pudo cargar el prompt por defecto (¿falta el archivo?).";
        }
    }
}

/* ============================================================
 *  CARGA DE DATOS PARA MOSTRAR EN LA INTERFAZ
 * ============================================================
 */

/** @var string $log Contenido actual del archivo de log */
$log = $admin->getLog();

/** @var string[] $reports Lista de nombres de archivos HTML/PDF generados */
$reports = $admin->listReports();

/** @var string $promptText Prompt actual guardado para el LLM */
// $promptText = $admin->getPrompt();

/** @var string $auditLog Contenido actual del archivo de auditoría */
$auditLog   = $admin->getAuditLog();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <style>
        body { font-family:sans-serif; background:#f5f5f5; padding:20px; margin:0; }
        .container { max-width:1000px; margin:0 auto; background:#fff; padding:20px; border-radius:8px; }
        textarea { width:100%; min-height:150px; }
        pre { background:#111; color:#0f0; padding:10px; max-height:400px; overflow:auto; font-size:12px; }
        button { padding:6px 12px; margin-top:5px; }
        .btn-row form { display:inline-block; margin-right:8px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Panel de Administración</h1>

    <?php if ($message): ?>
        <p style="color:green;"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <h2>Log de la aplicación</h2>

    <div class="btn-row">
        <form method="post">
            <button type="submit" name="snapshot_log">Marcar log actual como revisado</button>
        </form>
        <form method="post">
            <button type="submit" name="clear_seen">Eliminar entradas revisadas</button>
        </form>
        <form method="post" onsubmit="return confirm('¿Seguro que quieres borrar TODO el log?');">
            <button type="submit" name="clear_all">Borrar TODO el log</button>
        </form>
    </div>

    <pre><?= htmlspecialchars($log, ENT_QUOTES, 'UTF-8') ?></pre>
    <hr>

    <h2>Log de auditoría (consultas e informes)</h2>
    <pre style="background:#222; color:#0ff;"><?= htmlspecialchars($auditLog, ENT_QUOTES, 'UTF-8') ?></pre>

    <hr>

    <h2>Prompt del LLM</h2>
    <form method="post">
        <textarea name="prompt"><?= htmlspecialchars($promptText, ENT_QUOTES, 'UTF-8') ?></textarea><br>
        <button type="submit" name="save_prompt">Guardar Prompt</button>

        <button type="submit"
            name="load_default_prompt"
            onclick="return confirm('Esto cargará el prompt por defecto en el editor (NO se guardará hasta que pulses Guardar). ¿Continuar?');">
            Restaurar default (solo cargar)
        </button>
    </form>

    <hr>

    <h2>Informes generados</h2>
    <ul>
        <?php foreach ($reports as $r): ?>
            <li>
                <a href="/reports/<?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>" target="_blank">
                    <?= htmlspecialchars($r, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
        <?php endforeach; ?>
        <?php if (empty($reports)): ?>
            <li><em>No hay informes aún.</em></li>
        <?php endif; ?>
    </ul>
</div>
</body>
</html>
