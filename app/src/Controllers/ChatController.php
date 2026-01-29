<?php
// FLUJO PRINCIPAL DE CONVERSACION
declare(strict_types=1);

namespace App\Controllers;

use Redis;
use App\Services\AIClientService;
use App\Services\CacheService;
use App\Services\LogService;
use App\Services\ResultFormatterService;
use App\Controllers\QueryController;
use App\Reports\ReportController;
use App\Services\AuditService;
use App\Services\AgentHandlers\AgentHandlerFactory;
use App\Services\ChatHistoryService;
use App\Services\SchemaService;
use App\Service\Logger;


/**
 * Controlador principal del flujo de conversación.
 *
 * Responsabilidades:
 *  - Recibir la pregunta del usuario (texto libre).
 *  - Llamar al agente de IA (AIClientService) para obtener:
 *      - tipo de respuesta (sql_query, etc.)
 *      - SQL generada
 *      - plantilla de respuesta, etc.
 *  - Ejecutar la SQL contra la base de datos (QueryController).
 *  - Formatear el resultado y:
 *      - devolverlo como consulta normal, o
 *      - generar un informe (ReportController) y devolver el enlace.
 *  - Registrar logs y códigos de error para diagnóstico.
 */
class ChatController
{
    /** @var AIClientService Servicio que se comunica con la IA via Redis. */
    private AIClientService $aiClient;

    /**
     * @var CacheService Servicio de caché (actualmente puede no usarse en todos
     *      los flujos, pero se deja preparado para futuros usos).
     */
    private CacheService $cache;

    /** @var LogService Servicio de logging centralizado. */
    private LogService $log;

    /** @var QueryController Controlador que ejecuta SQL contra la BBDD. */
    private QueryController $queryController;

    /**
     * @var ResultFormatterService Servicio para formatear resultados tabulares.
     *        Actualmente se está haciendo bypass parcial, pero queda listo
     *        para usarse si se decide refinar más la salida.
     */
    private ResultFormatterService $formatter;

    /** @var ReportController Controlador especializado en generación de informes HTML. */
    private ReportController $reportController;

    private AuditService $audit; 

    private AgentHandlerFactory $agentHandlerFactory;

    private ChatHistoryService $historyService;
    private SchemaService $schemaService;

    /**
     * Constructor.
     *
     * Inicializa todos los servicios necesarios para gestionar la conversación:
     * IA, cache, logs, ejecución de consultas y generación de informes.
     */
    public function __construct()
    {
        $config = require __DIR__ . '/../Config/config.php';
        $redisConfig = $config['redis'];

        // 1. INICIALIZACION DE DEPENDENCIAS BASE
        $redis = new Redis();
        // Conexion/configuracion de Redis.
        // Usar pconnect si se quiere persistencia, o connect si no.
        $redis->connect(
            $redisConfig['host'], 
            $redisConfig['port']
        );

        // 2. INICIALIZACION DE SERVICIOS INDEPENDIENTES
        $this->log               = new LogService();
        $this->queryController   = new QueryController();
        $this->reportController  = new ReportController();
        $this->audit             = new AuditService();
        $this->cache             = new CacheService(); // No se usa para historial, pero se mantiene.
        $this->formatter         = new ResultFormatterService();
        
        // SERVICIOS CLAVE PARA LA IA
        $this->schemaService     = new SchemaService([]);
        $this->historyService    = new ChatHistoryService($redis);
        
        // 3. INICIALIZACION DE AIClientService (DEBE HACERSE SOLO UNA VEZ CON TODAS LAS DEPENDENCIAS)
        $this->aiClient          = new AIClientService($redis, $this->schemaService, $this->historyService); 

        $this->log->info('RPT-DEBUG-C1: Antes de inicializar ReportController.');
        $this->log->info('RPT-DEBUG-C2: ReportController inicializado.');

        // 4. INICIALIZAR LA FACTORY
        $this->agentHandlerFactory = new AgentHandlerFactory(
            $this->queryController,
            $this->reportController,
            $this->log,
            $this->audit,
            $this->aiClient,
            // Si hay mas Handlers que necesiten el HistoryService, inyectarlo aqui:
            $this->historyService 
        );
    }

    //Implementar el factory aqui, sustituyendo handleMessage
    /**
     * 
     * Maneja un mensaje de usuario y devuelve la respuesta estructurada.
     *
     * Flujo general:
     *  1. Loguea la pregunta.
     *  2. Llama a la IA para obtener instrucciones (sql_query, etc.).
     *  3. Si la IA devuelve SQL:
     *      - Ejecuta la SQL mediante QueryController.
     *      - Según la intencion detectada ("report" o "query"),
     *        genera un informe o devuelve los datos tabulares.
     *  4. Si ocurre cualquier error, se genera un codigo de error y
     *     se devuelve un mensaje generico al usuario.
     *
     * Estructura tipica de respuesta en caso de exito (consulta normal):
     *  [
     *      'source'    => 'ia',
     *      'type'      => 'sql_query',
     *      'intent'    => 'query',
     *      'sql'       => 'SELECT ...',
     *      'summary'   => 'Se han encontrado X registros...',
     *      'columns'   => [...],
     *      'rows'      => [...],
     *      'agent_raw' => [...], // respuesta cruda del agente
     *  ]
     *
     * Estructura tipica de respuesta en modo informe:
     *  [
     *      'source'      => 'ia',
     *      'type'        => 'report',
     *      'intent'      => 'report',
     *      'sql'         => 'SELECT ...',
     *      'summary'     => 'Se han encontrado X registros...',
     *      'columns'     => [...],
     *      'rows'        => [...],
     *      'report_url'  => '/reports/report_YYYYMMDD_HHMMSS.html',
     *      'report_fmt'  => 'html',
     *      'agent_raw'   => [...],
     *  ]
     *
     * En caso de error:
     *  [
     *      'source'    => 'ia',
     *      'type'      => 'sql_query',
     *      'intent'    => 'query',
     *      'ok'        => false,
     *      'error'     => 'Mensaje genérico para el usuario...',
     *      'errorCode' => 'APP-YYYYMMDD-HHMMSS-xxxxxxx',
     *  ]
     *
     * @param string $message Pregunta en lenguaje natural del usuario.
     *
     * @return array Respuesta estructurada para consumo por la capa web / API.
     */

    public function handleMessage(string $message): array
    {
        // Obtener la pregunta y la SESION
        $message = trim($message); 
        $sessionId = session_id() ?: 'default_session';
        if ($message === '') {
            return ['ok'=>false, 'error'=>'Mensaje vacío'];
        }

        $this->log->info('SESSION_ID: ' . (session_id() ?: 'NO_SESSION'));


        $this->log->info('Pregunta usuario: ' . $message);

        // Usar la sesión al llamar a la IA
        $agent = $this->aiClient->askAgent($message, $sessionId);
        

        // Validación basica de la respuesta de la IA
        if (!is_array($agent) || !isset($agent['status'])) {
            $this->log->info('Validacion');
            return [
                'source'    => 'ia',
                'agent_raw' => $agent,
                'message'   => 'Respuesta inesperada del agente IA.',
            ];
        }

        // Manejar el error de formato del LLM (ej. un error de seguridad devuelto en JSON)
        if ($agent['status'] !== 'ok') {
            $this->log->info('Manejo error llm');
            $this->log->error('DEBUG-AGENT-ERROR-RAW: ' . json_encode($agent, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
            return [
                'source'    => 'ia',
                'agent_raw' => $agent,
                'message'   => $agent['message'] ?? 'Error en el agente IA. Revisar logs.',
            ];
        }

        // Obtener el tipo de acción y manejar el 'intent' local si es necesario.
        // **NOTA CLAVE:** Mantenemos la detección de 'intent' (informe) aquí, 
        // pues es lógica del Controller antes de la ejecución.
        // Tipo devuelto por IA (si falta, asumimos help como fallback seguro)
        $type = $agent['type'] ?? null;

        // Normaliza
        if (!is_string($type) || $type === '') {
            $type = 'help';
        }
        // Defensa: si el type no es conocido, loguear y forzar help
        $allowed = ['sql_query','report','help'];
        if (!in_array($type, $allowed, true)) {
            $this->log->error('Type IA desconocido', ['type'=>$type, 'agent'=>$agent]);
            $type = 'help'; // Forzar help para manejar el error adecuadamente
        }

        
        $lowerMsg = strtolower($message);
        $intentFromMsg  = str_contains($lowerMsg, 'informe') ? 'report' : 'query';
        
        // Si la IA devolvió un 'intent' para afinar la respuesta (opcional), usarlo.
        // Solo acepta intent string; si viene array, ignóralo.
        $intent = (isset($agent['intent']) && is_string($agent['intent']))
            ? $agent['intent']
            : $intentFromMsg;

        $this->log->info("1. Tipo IA: {$type}, Intent: {$intent}");

        // ** COMIENZO DE LA DELEGACIÓN DE ESTRATEGIA (Strategy Pattern) **

        try {
            // Pedir a la fábrica el manejador de la estrategia
            $handler = $this->agentHandlerFactory->createHandler($type);
            $this->log->info('2. manejador estrategia: ' . get_class($handler));

            // Ejecutar la estrategia con todos los datos necesarios
            // La ejecución está totalmente delegada.
            $response = $handler->handle($agent, $message, $intent, $sessionId);
            $this->log->info('3. ejecucion estrategia');

            // ==================================================
            // HISTORIAL DE CONVERSACIÓN (CRÍTICO)
            // ==================================================

            // 1) Guardar mensaje del usuario
            /*
            $this->historyService->addEntry(
                $sessionId,
                'user',
                $message
            );*/

            // 2) Construir texto humano del assistant
            #$assistantText = 'OK';
            $assistantText =
                $response['summary']
                ?? $response['answer']
                ?? $response['message']
                ?? $response['question']          // clarification
                ?? $response['answer_template']   // sql_query (al menos algo)
                ?? 'OK';
            $this->log->info('4. construccion texto assistant', ['text' => $assistantText]);
            
            /*
            if (($response['type'] ?? '') === 'report') {
                $assistantText = 'He generado un informe.';
                if (!empty($response['report_url'])) {
                    $assistantText .= ' URL: ' . $response['report_url'];
                }
            } elseif (!empty($response['summary'])) {
                $assistantText = $response['summary'];
            } elseif (!empty($response['message'])) {
                $assistantText = $response['message'];
            }
            */

            // 3) Guardar respuesta del assistant
            /*
            $this->historyService->addEntry(
                $sessionId,
                'assistant',
                $assistantText
            );*/

            // ==================================================

            // 6) Devolver el resultado final
            return $response;

        } catch (\Throwable $e) {
            // Manejo centralizado de errores de ejecución (ej. fallo de DB, fallo de ReportController)
            $errorCode = $this->log->generateErrorCode('STRATEGY');

            $this->log->logException($errorCode, $e, [
                'message' => 'Error en la ejecución de la estrategia.',
                'type'    => $type,
                'agent_raw' => $agent,
            ]);

            return [
                'source'    => 'ia',
                'type'      => $type,
                'ok'        => false,
                'error'     => 'Se ha producido un error al procesar tu petición.',
                'errorCode' => $errorCode,
            ];
        }
    }
    public function clearChat(string $sessionId): void
    {
        $this->historyService->clearHistory($sessionId);
    }

}
