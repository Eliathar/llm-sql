<?php
// ChatbotHandler.php
declare(strict_types=1);
namespace App\Services\AgentHandlers;
use App\Services\LogService;

// TODO: implementar la lógica real del chatbot más adelante

class ChatbotHandler implements AgentResponseHandlerInterface {
    private LogService $log;

    public function __construct(LogService $log) {
        $this->log = $log;
    }

    public function handle(array $agentData, string $message, string $intent, string $sessionId): array {
        // Lógica de prueba: solo devolver la respuesta estática para validación
        $this->log->info("INFO-HANDLER: Clasificación OK. Respondiendo como chatbot (TEST).");
        $respuestaIA = "Para ayuda, dime cosas";
        
        return [
            'source'  => 'ia',
            'type'    => 'chatbot',
            'intent'  => 'chatbot',
            'summary' => $respuestaIA,
            'agent_raw' => $agentData,
            // Aquí en el futuro iría la respuesta real.
        ];
    }
}