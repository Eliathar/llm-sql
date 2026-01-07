<?php
// AgentHandlerFactory.php
declare(strict_types=1);

namespace App\Services\AgentHandlers;

// TODO: implementar los modos chatbot y help
use App\Controllers\QueryController;
use App\Reports\ReportController;
use App\Services\LogService;
use App\Services\AuditService;
use App\Services\AIClientService;
use App\Services\AgentHandlers\SqlQueryHandler;
use App\Services\AgentHandlers\ChatbotHandler;
use App\Services\AgentHandlers\HelpHandler;
use App\Services\AgentHandlers\InfoHandler;
use App\Services\AgentHandlers\AgentResponseHandlerInterface;
use App\Services\ChatHistoryService;

class AgentHandlerFactory {
    private QueryController $queryController;
    private ReportController $reportController;
    private LogService $log;
    private AuditService $auditService;
    private AIClientService $aiClient;
    private ChatHistoryService $historyService;

    
    // Añadir otras dependencias para HelpHandler/InfoHandler

    public function __construct(QueryController $qc, ReportController $rc, LogService $log, AuditService $auditService, AIClientService $aiClient, ChatHistoryService $historyService /*, ... */) {
        $this->queryController = $qc;
        $this->reportController = $rc;
        $this->log = $log;
        $this->auditService = $auditService;
        $this->aiClient = $aiClient;
        $this->historyService = $historyService;
    }

    public function createHandler(string $type): AgentResponseHandlerInterface {
        switch ($type) {
            case 'sql_query':
            case 'report':
                return new SqlQueryHandler($this->queryController, $this->reportController, $this->log, $this->auditService, $this->aiClient, $this->historyService);

            case 'chatbot':
                return new ChatbotHandler($this->log); 

            //case 'info':
                // DocFinderService o similar aquí?
            //    return new InfoHandler($this->log);
            
            case 'help':
                return new HelpHandler($this->log); 

            default:
                // Si la IA devuelve un tipo no mapeado, manejamos el error aquí.
                throw new \InvalidArgumentException("Tipo de respuesta de IA no soportado: " . $type);
        }
    }
}