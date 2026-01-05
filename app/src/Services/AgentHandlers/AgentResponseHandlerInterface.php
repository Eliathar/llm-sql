<?php
// AgentResponseHandlerInterface.php
declare(strict_types=1);

namespace App\Services\AgentHandlers;

interface AgentResponseHandlerInterface {
    // El $intent se pasa para que el Handler (ej. SqlQueryHandler) sepa si debe generar un reporte.
    public function handle(array $agentData, string $message, string $intent, string $sessionId): array;
}