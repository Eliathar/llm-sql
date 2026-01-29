<?php
// COMUNICACION CON EL AGENTE IA VIA REDIS
declare(strict_types=1);

namespace App\Services;

use Redis;
use App\Services\SchemaService; // Asegurarse de que el use existe para SchemaService
use App\Services\ChatHistoryService; // ¡Nuevo use!

/**
 * Servicio encargado de comunicarse con el agente de IA
 * a través de Redis (colabear peticiones/respuestas).
 * ...
 */
class AIClientService
{
    /**
     * Configuración de Redis/IA cargada desde Config/config.php.
     * @var array{redis: array{host:string,port:int}, ai: array{request_queue:string,response_queue:string,timeout_seconds:int}}
     */
    private array $config;

    /** @var Redis Conexión Redis (inyectada). */
    private Redis $redis;

    /** @var SchemaService Servicio de esquema de BBDD (inyectado). */
    private SchemaService $schemaService;

    /** @var ChatHistoryService Servicio de gestión de historial (inyectado). */
    private ChatHistoryService $historyService; // ¡Nueva Propiedad!

    /**
     * Constructor.
     * * Recibe todas las dependencias necesarias: Redis, SchemaService y HistoryService.
     * * @param Redis $redis Conexión a Redis ya establecida.
     * @param SchemaService $schemaService Servicio para obtener el esquema de la BD.
     * @param ChatHistoryService $historyService Servicio para gestionar la conversación.
     */
    public function __construct(
        Redis $redis, 
        SchemaService $schemaService, 
        ChatHistoryService $historyService
    )
    {
        // Carga de configuracion (host/puerto Redis, nombres de colas, timeout...)
        $this->config = require __DIR__ . '/../Config/config.php';

        // Asignacion de dependencias (NO HAY CONEXION AQUI, SE RECIBE CONECTADO)
        $this->redis         = $redis;
        $this->schemaService = $schemaService;
        $this->historyService = $historyService; // Asignacion de historial
        
        // Si la conexion a Redis se hiciera aqui, el constructor seria mas complejo
        // pero dado que se inyecta, se asume que ya esta conectado.
    }

    /**
     * Envia una pregunta al agente IA y espera una respuesta, incluyendo el historial.
     *
     * @param string $message Pregunta libre del usuario.
     * @param string $sessionId ID único de la sesión de chat (clave para el historial en Redis).
     *
     * @return array Respuesta del agente IA ya decodificada.
     */
    public function askAgent(string $message, string $sessionId): array
    {
        $queueReq = $this->config['ai']['request_queue'];
        $queueRes = $this->config['ai']['response_queue'];
        $timeout  = $this->config['ai']['timeout_seconds'];

        // 1. OBTENER HISTORIAL DE LA CONVERSACION
        // El historial se enviara para dar contexto al LLM.
        // Obtenicion del historial actual
        $conversationHistory = $this->historyService->getHistory($sessionId);

        // 2. AÑADIR LA PREGUNTA DEL USUARIO AL HISTORIAL PERMANENTE
        // La IA usara esto como el mensaje mas reciente, el resto como contexto.
        $this->historyService->addEntry($sessionId, 'user', ['message' => $message]); 

        // 3. VISTA DEL ESQUEMA
        $schemaView = $this->schemaService->getSchemaForAI();

        // 4. PAYLOAD FINAL que viaja a Python/LLM por Redis
        $payload = [
            'question'      => $message,
            'schema_view'   => $schemaView,
            'history'       => $conversationHistory, // Envia el contexto
        ];

        // LOGGING para DEBUG: Que se envia realmente a Redis
        // PARA VER SI EL HISTORIAL LLEGA VACIO O NO.
        $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        // NOTA: Si no hay un LogService inyectado aqui, usar error_log()
        // error_log('DEBUG-REDIS-PAYLOAD: ' . $payloadJson); 

        // 5. Enviar peticion a la cola de entrada del agente IA
        $this->redis->lPush($queueReq, $payloadJson);

        // 6. Esperar respuesta del agente IA en la cola de salida
        $result = $this->redis->brPop($queueRes, $timeout);

        // 7. Manejo de Timeout
        if ($result === null || $result === false) {
            return [
                'status'  => 'error',
                'message' => 'El agente IA no respondió a tiempo.',
            ];
        }

        // 8. Decodificacion
        $json = $result[1] ?? '';
        $data = json_decode($json, true);

        // 9. Validacion
        if (!is_array($data)) {
            return [
                'status'  => 'error',
                'message' => 'Respuesta IA inválida: ' . $json,
            ];
        }
        
        return $data;
    }
}