<?php declare(strict_types=1);

namespace App\Services;

// TODO: eliminar historial actual de chat, de php y de redis para evitar contaminaciones de historial

use Redis;

class ChatHistoryService
{
    private Redis $redis;
    private const HISTORY_PREFIX = 'chat:history:'; // Clave de Redis

    public function __construct(Redis $redis)
    {
        $this->redis = $redis;
    }

    // Obtener el historial completo para enviar al LLM
    public function getHistory(string $sessionId): array
    {
        $key = self::HISTORY_PREFIX . $sessionId;
        // La lista en Redis almacena mensajes JSON del tipo [{"role": "user", "content": "..."}, ...]
        $jsonEntries = $this->redis->lRange($key, 0, -1);
        
        $history = [];
        foreach ($jsonEntries as $json) {
            $decoded = json_decode($json, true);

            // Si viene corrupto / null, lo saltamos
            if (!is_array($decoded)) {
                continue;
            }

            // Normaliza mínimos SIEMPRE
            $role = isset($decoded['role']) && is_string($decoded['role'])
                ? $decoded['role']
                : 'unknown';

            $content = $decoded['content'] ?? '';

            // OJO: si content viene como array/dict/null, lo convertimos a string
            if (is_array($content)) {
                $content = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            } elseif (!is_string($content)) {
                $content = ($content === null) ? '' : (string)$content;
            }

            $history[] = [
                'role'    => $role,
                'content' => $content,
            ];
        }
        // Devolver en orden del LLM (Antiguo -> Nuevo)
        return array_reverse($history); 
    }

    // Añadir una nueva interacción (pregunta del usuario + respuesta del agente)
    public function addEntry(string $sessionId, string $role, mixed $content): void
    {
        $key = self::HISTORY_PREFIX . $sessionId;

         // Normalizar a texto "seguro" para el LLM
        $text = '';

        if (is_string($content)) {
            $text = $content;
        } elseif (is_array($content)) {
            // Texto final ya renderizado
            if (isset($content['summary']) && is_string($content['summary']) && trim($content['summary']) !== '') {
                $text = $content['summary'];
            }
            // Mensaje explícito del usuario
            elseif (isset($content['message']) && is_string($content['message'])) {
                $text = $content['message'];
            }
            // Respuesta simple (chatbot/help)
            elseif (isset($content['answer']) && is_string($content['answer'])) {
                $text = $content['answer'];
            }
            // Último recurso: no perder info
            else {
                $text = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
            }

        } elseif ($content !== null) {
            $text = (string)$content;
        }

        $entry = [
            'role'    => $role,
            'content' => $text,          // SIEMPRE string (lo que verá el LLM)
            'raw'     => is_array($content) ? $content : null, // opcional (debug)
        ];
        
        // Almacenar como JSON. Usamos lPush para que el historial nuevo esté al principio (index 0)
        // aunque luego lo invertimos al leer. Si el LLM prefiere el orden cronológico, usa rPush.
        $this->redis->lPush($key, json_encode($entry, JSON_UNESCAPED_UNICODE));
        
        // Opcional: Limitar la longitud del historial (para evitar sobrecargar al LLM)
        $this->redis->lTrim($key, 0, 19); // Mantiene solo las últimas 10 entradas (10 pares U/A)
    }

    public function clearHistory(string $sessionId): void
    {
        $key = self::HISTORY_PREFIX . $sessionId;
        $this->redis->del($key);
    }

}