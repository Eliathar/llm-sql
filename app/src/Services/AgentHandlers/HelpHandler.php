<?php
// HelpHandler.php
declare(strict_types=1);
namespace App\Services\AgentHandlers;
use App\Services\LogService;

// TODO: implementar la lógica real de ayuda
class HelpHandler implements AgentResponseHandlerInterface {
    private LogService$log;

    public function __construct(LogService $log) {
        $this->log = $log;
    }

    public function handle(array $agentData, string $message, string $intent, string $sessionId): array {
        // Lógica de prueba: solo devolver la respuesta estática para validación
        $this->log->info("INFO-HANDLER: Clasificación OK. Respondiendo como servicio de ayuda en base a documentacion (TEST).");
        $respuesta = "Para ayuda, por favor visita nuestra wiki en https://en.wikipedia.org/wiki/De_La_Soul.";
        
        return [
            'source'  => 'ia',
            'type'    => 'help',
            'intent'  => 'help',
            'summary' => $respuesta,
            'agent_raw' => $agentData,
            // Aquí en el futuro iría la respuesta real.
        ];
    }
}