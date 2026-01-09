<?php
/**
 * Chat LLM-SQL (front controller web)
 *
 * Punto de entrada de la interfaz web tipo chat.
 * - Carga el autoloader de Composer y las variables de entorno (.env).
 * - Mantiene un historial de conversación en sesión con TTL.
 * - Llama a App\Controllers\ChatController para procesar cada mensaje.
 * - Renderiza un pequeño chat HTML donde se muestran preguntas y respuestas.
 *
 * Requisitos:
 * - PHP 8.1+
 * - Sesiones habilitadas
 * - Composer (vendor/autoload.php)
 * - Paquete vlucas/phpdotenv para Dotenv\Dotenv
 */

declare(strict_types=1);
$autoload = __DIR__ . '/../../../vendor/autoload.php'; // /home/natro/proyectos/vendor/autoload.php
if (!file_exists($autoload)) {
    throw new RuntimeException("Composer autoload no encontrado en: $autoload");
}
require_once $autoload;


// Redirigir todos los errores a storage/logs/app.log
ini_set('error_log', __DIR__ . '/../storage/logs/app.log');

ini_set('session.gc_maxlifetime', 600); // 30 min inactividad
session_set_cookie_params(600);
session_start();


date_default_timezone_set('Europe/Madrid');

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use App\Controllers\ChatController;
use App\Services\ChatHistoryService;
use App\Services\SessionService;
use App\services\AIClientService;
use Redis;

// Cargar .env sólo si aún no hay DB_DATABASE en $_ENV
if (!isset($_ENV['DB_DATABASE'])) {
    $dotenv = Dotenv::createImmutable(dirname(__DIR__));
    $dotenv->safeLoad();
}

// Inicializar historial en sesión
if (!isset($_SESSION['chat_history'])) {
    /** @var array<int, array{timestamp:string, ts?:int, message:string, response:array}> $_SESSION['chat_history'] */
    $_SESSION['chat_history'] = [];
}

$controller = new ChatController();
/** @var string|null $error */
$error = null;


// Limpiar historial si se pulsa "Limpiar chat"
/*
if (isset($_GET['clear']) && $_GET['clear'] === '1') {
    $_SESSION['chat_history'] = [];
    $controller->clearChat();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}*/

// Limpiar historial si se pulsa "Limpiar chat"
if (isset($_GET['clear']) && $_GET['clear'] === '1') {

    $oldSessionId = session_id();

    // 1) Borra Redis usando el controller (que sí tiene los servicios)
    $controller->clearChat($oldSessionId);

    // 2) Limpia sesión PHP + cookie y destruye
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    session_destroy();

    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}


/// Procesar envio del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = trim($_POST['message'] ?? '');

    if ($input !== '') {
        try {
            $response = $controller->handleMessage($input);

            $now = time();

            $_SESSION['chat_history'][] = [
                'timestamp' => date('Y-m-d H:i:s', $now), // legible
                'ts'        => $now,                       // epoch para calculos
                'message'   => $input,
                'response'  => $response,
            ];

        } catch (\Throwable $e) {
            // Log exacto para poder ver el problema real en storage/logs/app.log o en la consola
            error_log(sprintf(
                '[CHAT-PHP] %s in %s:%d',
                $e->getMessage(),
                $e->getFile(),
                $e->getLine()
            ));
            $error = 'Se ha producido un error al procesar tu petición. Revisa los logs para más detalles.';
        }
    }
}

// TTL del historial de chat.
// Ajustar este valor para que coincida con el TTL de Redis que ese este usando.
$ttlSeconds = 3600; // por ejemplo, 1 hora

$now = time();

$_SESSION['chat_history'] = array_values(array_filter(
    $_SESSION['chat_history'],
    static function (array $turn) use ($now, $ttlSeconds): bool {
        // Intentamos usar 'ts'; si no esta (mensajes antiguos), parseamos 'timestamp'
        $ts = $turn['ts'] ?? null;

        if ($ts === null && isset($turn['timestamp'])) {
            $parsed = strtotime($turn['timestamp']);
            $ts = $parsed !== false ? $parsed : $now;
        }

        return ($now - (int)$ts) <= $ttlSeconds;
    }
));

/** @var array<int, array{timestamp:string, ts?:int, message:string, response:array}> $history */
$history = $_SESSION['chat_history'];

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Chat LLM-SQL</title>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .app-container {
            max-width: 960px;
            margin: 0 auto;
            padding: 16px;
        }
        h1 {
            margin-top: 0;
        }
        .chat-box {
            background: #ffffff;
            border-radius: 8px;
            padding: 16px;
            max-height: 70vh;
            overflow-y: auto;
            border: 1px solid #ddd;
        }
        .message-block {
            margin-bottom: 16px;
        }
        .message-meta {
            font-size: 0.8rem;
            color: #777;
            margin-bottom: 4px;
        }
        .bubble-user {
            background: #e3f2fd;
            border-radius: 8px;
            padding: 8px 12px;
            margin-bottom: 4px;
        }
        .bubble-bot {
            background: #f1f8e9;
            border-radius: 8px;
            padding: 8px 12px;
            margin-top: 4px;
        }
        .bubble-error {
            background: #ffebee;
            border-radius: 8px;
            padding: 8px 12px;
            margin-top: 4px;
            color: #b71c1c;
        }
        .bubble-bot small {
            display: block;
            color: #666;
            margin-top: 4px;
        }
        form.chat-form {
            margin-top: 16px;
            display: flex;
            gap: 8px;
        }
        form.chat-form textarea {
            flex: 1;
            resize: vertical;
            min-height: 60px;
            padding: 8px;
            font-family: inherit;
        }
        form.chat-form button {
            padding: 8px 16px;
            font-size: 1rem;
            cursor: pointer;
        }
        .toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }
        .toolbar a {
            font-size: 0.85rem;
            color: #555;
            text-decoration: none;
        }
        .toolbar a:hover {
            text-decoration: underline;
        }
        .report-link {
            display: inline-block;
            margin-top: 6px;
        }
        .json-preview {
            font-family: "SFMono-Regular", Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-size: 0.8rem;
            background: #fafafa;
            border-radius: 4px;
            padding: 6px 8px;
            margin-top: 4px;
            border: 1px solid #eee;
            max-height: 180px;
            overflow: auto;
        }
        details {
            margin-top: 4px;
        }
    </style>
</head>
<body>
<div class="app-container">
    <h1>Chat LLM-SQL</h1>
    <div class="toolbar">
        <div>
            <strong>Back-end:</strong> PHP + IA (Ollama/OpenAI) + MariaDB
        </div>
        <div>
            <a href="?clear=1">Limpiar chat</a>
        </div>
    </div>

    <?php if ($error !== null): ?>
        <div class="bubble-error">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="chat-box">
        <?php if (empty($history)): ?>
            <p style="color:#777; font-size:0.9rem;">
                Aún no hay mensajes. Escribe una pregunta sobre la base de datos (por ejemplo:
                <em>"Dame una consulta SQL para listar todos los clientes"</em> o
                <em>"Hazme un informe de clientes"</em>).
            </p>
        <?php else: ?>
            <?php foreach ($history as $turn): ?>
                <?php
                $ts   = $turn['timestamp'] ?? '';
                $msg  = $turn['message'] ?? '';
                $resp = $turn['response'] ?? [];
                $type   = $resp['type']   ?? 'unknown';
                $intent = $resp['intent'] ?? 'unknown';
                ?>
                <div class="message-block">
                    <div class="message-meta">
                        <?= htmlspecialchars($ts, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <!-- Mensaje del usuario -->
                    <div class="bubble-user">
                        <strong>Tú:</strong><br>
                        <?= nl2br(htmlspecialchars($msg, ENT_QUOTES, 'UTF-8')) ?>
                    </div>

                    <!-- Respuesta del sistema -->
                    <?php if (($resp['ok'] ?? true) === false): ?>
                        <!-- Caso de error global -->
                        <div class="bubble-error">
                            <strong>Agente:</strong><br>
                            <?= htmlspecialchars($resp['error'] ?? 'Error desconocido.', ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($resp['errorCode'] ?? '')): ?>
                                <br><small>Código de error: <?= htmlspecialchars($resp['errorCode'], ENT_QUOTES, 'UTF-8') ?></small>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($type === 'report'): ?>
                        <!-- Informe generado -->
                        <div class="bubble-bot">
                            <strong>Agente (informe):</strong><br>
                            <?php if (!empty($resp['summary'] ?? '')): ?>
                                <?= nl2br(htmlspecialchars($resp['summary'], ENT_QUOTES, 'UTF-8')) ?>
                            <?php else: ?>
                                Se ha generado un informe con los datos solicitados.
                            <?php endif; ?>

                            <?php
                            $reportUrl = $resp['report_url'] ?? null;
                            if (!empty($reportUrl)) :
                            ?>
                                <div class="report-link">
                                    <a href="<?= htmlspecialchars($reportUrl, ENT_QUOTES, 'UTF-8') ?>"
                                          target="_blank" rel="noopener noreferrer">
                                        Abrir informe en una nueva ventana
                                    </a>
                                    <br>
                                    <a href="<?= htmlspecialchars($reportUrl, ENT_QUOTES, 'UTF-8') ?>"
                                          target="_blank" rel="noopener noreferrer">
                                        Descargar informe
                                    </a>
                                </div>
                            <?php else: ?>
                                <small>No se ha podido generar la URL del informe. Revisa logs.</small>
                            <?php endif; ?>

                            <!-- Solo para debug y pruebas, permite mostrar el json en la respuesta -->
                            <?php /* 
                            <details>
                                <summary>Ver detalles de la respuesta</summary>
                                <div class="json-preview">
                                    <pre><?= htmlspecialchars(json_encode($resp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre>
                                </div>
                            </details>
                            */ ?>

                        </div>
                    <?php else: ?>
                        <!-- Consulta normal / respuesta tabular -->
                        <div class="bubble-bot">
                            <strong>Agente:</strong><br>

                            <?php
                            // Preferimos 'answer' si viene, si no, usamos 'summary'
                            $answerText = $resp['answer'] ?? ($resp['summary'] ?? '');
                            ?>

                            <?php if ($answerText !== ''): ?>
                                <?= nl2br(htmlspecialchars($answerText, ENT_QUOTES, 'UTF-8')) ?>
                            <?php else: ?>
                                Respuesta recibida del agente IA.
                            <?php endif; ?>                            

                            <?php
                            $columns = $resp['columns'] ?? [];
                            $rows    = $resp['rows']    ?? [];
                            ?>

                            <?php if (!empty($columns) && !empty($rows)): ?>
                                <details>
                                    <summary>Ver tabla (máx. 10 filas)</summary>
                                    <div style="margin-top:6px; max-height:200px; overflow:auto;">
                                        <table border="1" cellspacing="0" cellpadding="4" style="border-collapse:collapse; font-size:0.8rem; background:#fff;">
                                            <thead>
                                            <tr>
                                                <?php foreach ($columns as $col): ?>
                                                    <th><?= htmlspecialchars((string)$col, ENT_QUOTES, 'UTF-8') ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php
                                            $maxRows = 10;
                                            $count   = 0;
                                            foreach ($rows as $r) :
                                                if ($count >= $maxRows) {
                                                    break;
                                                }
                                                $count++;
                                                ?>
                                                <tr>
                                                    <?php foreach ($columns as $col): ?>
                                                        <td><?= htmlspecialchars((string)($r[$col] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                        <?php if (count($rows) > $maxRows): ?>
                                            <small>Mostrando solo las primeras <?= $maxRows ?> filas.</small>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            <?php endif; ?>
                            
                            <!-- Solo para debug y pruebas, permite mostrar el json en la respuesta -->
                            <?php /*
                            <details>
                                <summary>Ver JSON completo</summary>
                                <div class="json-preview">
                                    <pre><?= htmlspecialchars(json_encode($resp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?></pre>
                                </div>
                            </details>
                            */ ?>

                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Formulario de entrada -->
    <form id="chat-form" class="chat-form" method="post" action="">
    <textarea id="chat-input"
              name="message"
              placeholder="Escribe tu pregunta sobre la base de datos..."></textarea>
    <button type="submit">Enviar</button>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('chat-form');
        const textarea = document.getElementById('chat-input');
        const chatBox  = document.querySelector('.chat-box');

       // Vaciar el textarea al cargar la página y enfocar
        if (textarea) {
            textarea.value = '';
            textarea.focus();

            // Enviar con Enter (Shift+Enter = salto de línea)
            textarea.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' && !event.shiftKey) {
                    event.preventDefault();
                    if (textarea.value.trim() !== '' && form) {
                        form.submit();
                    }
                }
            });
        }

        // Aquí forzamos que el historial se vea por el final
        if (chatBox) {
            chatBox.scrollTop = chatBox.scrollHeight;
        }
    });
    </script>

</div>
</body>
</html>
