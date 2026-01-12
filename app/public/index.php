<?php
/**
 * Front controller JSON para la API LLM-SQL.
 *
 * - Expone un endpoint sencillo (GET/POST "message") para integraciones externas.
 * - Devuelve siempre JSON (health check si no se pasa mensaje).
 * - Carga configuración desde .env de forma manual en $_ENV.
 *
 * Pensado para:
 *   - Llamadas desde otros servicios (backend de la empresa, Postman, etc.).
 *   - Comprobación rápida de que el servicio está "vivo".
 */
declare(strict_types=1);


// Log de errores a fichero centralizado
ini_set('error_log', __DIR__ . '/../storage/logs/app.log');

// Zona horaria por defecto
date_default_timezone_set('Europe/Madrid');

// --- Carga manual del archivo .env ---
// Útil cuando no se quiere depender de Dotenv en este endpoint concreto.
$dotenvPath = __DIR__ . '/../.env';
if (file_exists($dotenvPath)) {
    $lines = file($dotenvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    if ($lines !== false) {
        foreach ($lines as $line) {
            $line = trim($line);

            // Saltar comentarios y líneas vacías
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (strpos($line, '=') !== false) {
                [$key, $value] = explode('=', $line, 2);
                $key   = trim($key);
                $value = trim($value);

                if ($key !== '') {
                    // No pisamos variables de entorno ya definidas (por si vienen del sistema)
                    if (!isset($_ENV[$key])) {
                        $_ENV[$key] = $value;
                    }
                }
            }
        }
    }
}



require __DIR__ . '/../vendor/autoload.php';


use App\Controllers\ChatController;

// Ruta simple para pruebas / API JSON
$controller = new ChatController();

/** @var string|null $input */
$input = $_POST['message'] ?? $_GET['message'] ?? null;

if ($input === null || trim($input) === '') {
    // Respuesta básica de "health check" o info de la API
    $response = [
        'status'  => 'ok',
        'service' => 'llm-sql',
        'message' => 'API viva. Envía el parámetro "message" por GET o POST para hacer una consulta.',
    ];
} else {
    $response = $controller->handleMessage(trim($input));
}


header('Content-Type: application/json; charset=utf-8');
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
