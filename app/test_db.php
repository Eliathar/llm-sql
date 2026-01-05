<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';


use App\Services\DatabaseService;

try {
    $db = new DatabaseService();
    // Ajustar con una tablaque exista en la BBDD
    //$rows = $db->fetchAll('SELECT * FROM ct_client LIMIT 5');

    $rows = $db->fetchAll('SELECT 1 AS ok');



    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    header('Content-Type: text/plain; charset=utf-8', true, 500);
    echo "Error: " . $e->getMessage();
}
