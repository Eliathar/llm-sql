<?php
// HelpHandler.php
declare(strict_types=1);
namespace App\Services\AgentHandlers;

use App\Services\LogService;

class HelpHandler implements AgentResponseHandlerInterface
{
    private LogService $log;

    public function __construct(LogService $log)
    {
        $this->log = $log;
    }

    public function handle(array $agentData, string $message, string $intent, string $sessionId): array
    {
        $this->log->info("2.1. INFO-HANDLER: HelpHandler usando respuesta del worker (RAG).");

        // Si viene error del worker, mostrar explicito (si no, parece “incoherente”)
        if (($agentData['status'] ?? '') !== 'ok') {
            $msg = $agentData['message'] ?? 'Error desconocido del agente';
            return [
                'source'    => 'ia',
                'type'      => 'help',
                'intent'    => 'help',
                'summary'   => "Error del agente: {$msg}",
                'sources'   => [],
                'agent_raw' => $agentData,
            ];
            $this->log->info("2.2. INFO-HANDLER: HelpHandler detectó error del worker: {$msg}");
        }

        // Defensa: log si el worker devuelve type inesperado
        $workerType = $agentData['type'] ?? null;
        if (is_string($workerType) && $workerType !== 'help') {
            $this->log->info("2.3. INFO-HANDLER: HelpHandler recibió worker type inesperado: {$workerType}");
        }

        $respuesta = $agentData['answer'] ?? $agentData['summary'] ?? null;
        if (!is_string($respuesta) || trim($respuesta) === '') {
            $respuesta = "No tengo información suficiente para responder.";
        }
        $this->log->info("2.4. NFO-HANDLER: HelpHandler generó respuesta de ayuda: {$respuesta}");
        return [
            'source'    => 'ia',
            'type'      => 'help',
            'intent'    => 'help',
            'summary'   => $respuesta,
            'sources'   => is_array($agentData['sources'] ?? null) ? $agentData['sources'] : [],
            'agent_raw' => $agentData,
        ];
    }
}