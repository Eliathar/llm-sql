<?php
// SqlQueryHandler.php
declare(strict_types=1);
namespace App\Services\AgentHandlers;

use App\Controllers\QueryController;
use App\Reports\ReportController;
use App\Services\LogService;
use App\Services\AuditService;
use App\Services\AIClientService;
use App\Services\ChatHistoryService;

class SqlQueryHandler implements AgentResponseHandlerInterface {
    // 1. DECLARACIÓN DE PROPIEDADES (Donde fallaba)
    private QueryController $queryController;
    private ReportController $reportController;
    private LogService $log; // <--- ¡Esto faltaba o estaba mal!
    private AuditService $auditService;
    private AIClientService $aiClient;
    private ChatHistoryService $historyService;

    

    public function __construct(
        QueryController $queryController,
        ReportController $reportController,
        LogService $log,
        AuditService $auditService,
        AIClientService $aiClient,
        ChatHistoryService $historyService
    ) {
        // 2. ASIGNACIÓN DE PROPIEDADES (Esto es lo que las inicializa)
        $this->queryController = $queryController;
        $this->reportController = $reportController;
        $this->log = $log; // <--- Aquí se asigna la instancia de LogService
        $this->auditService = $auditService;
        $this->aiClient = $aiClient;
        $this->historyService = $historyService;
    }

    public function handle(array $agentData, string $message, string $intent, string $sessionId): array {
        //$this->log->info('Pregunta usuario: ' . $message);
        $this->log->info('DEBUG-HANDLE-ENTRY: type=' . ($agentData['type'] ?? 'NO_TYPE') .
            ' intent_param=' . print_r($intent, true) .
            ' agent_intent=' . print_r(($agentData['intent'] ?? null), true)
        );


        // 1) Preguntar al agente IA
        //$agent = $this->aiClient->askAgent($message);

        // Asignamos la respuesta inyectada para que el resto del código funcione:
        $agent = $agentData;

        // 2) Validación básica de la respuesta de la IA
        if (!is_array($agent) || !isset($agent['status'])) {
            return [
                'source'    => 'ia',
                'agent_raw' => $agent,
                'message'   => 'Respuesta inesperada del agente IA.',
            ];
        }

        // Manejar el error de formato del LLM (ej. un error de seguridad devuelto en JSON)
        if ($agent['status'] !== 'ok') {
            return [
                'source'    => 'ia',
                'agent_raw' => $agent,
                'message'   => $agent['message'] ?? 'Error en el agente IA.',
            ];
        }

        $type = $agent['type'] ?? 'sql_query';

        // 3) Detección de intención simple:
        //    Si el mensaje contiene la palabra "informe", lo tratamos como informe.
        $lowerMsg = strtolower($message);
        $intentFromMsg   = str_contains($lowerMsg, 'informe') ? 'report' : 'query';
        $intent = $agent['intent'] ?? $intentFromMsg;

        // 4) Caso principal: la IA devuelve una consulta SQL
        if ($type === 'sql_query') {
            // Volcamos lo que nos ha mandado el worker IA para debug
            $this->log->info(
                'DEBUG-AGENT-RAW: ' . json_encode($agent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );

            // Sacar el campo "sql" del agente
            $sqlField = $agent['sql'] ?? null;

            if (!is_string($sqlField) || trim($sqlField) === '') {
                $this->log->error('AGENT-INVALID-SQL: Campo "sql" no es string o viene vacío.', [
                    'agent'    => $agent,
                    'tipo_sql' => gettype($sqlField),
                ]);

                return [
                    'source'    => 'ia',
                    'type'      => 'sql_query',
                    'intent'    => $intent,
                    'ok'        => false,
                    'error'     => 'La IA devolvió una consulta SQL inválida.',
                    'errorCode' => 'AGENT-INVALID-SQL',
                ];
            }

            // 3) Limpiar string
            $sql = trim($sqlField);

            // 4) DEFENSA: si el campo "sql" es un JSON (empieza por '{'),
            //    intentamos desempaquetar y extraer el "sql" interno.
            if ($sql !== '' && $sql[0] === '{') {
                $this->log->info('AGENT-SQL-JSON: detectado JSON en campo "sql". Intentando desempaquetar.');

                $decoded = json_decode($sql, true);
                if (is_array($decoded) && isset($decoded['sql']) && is_string($decoded['sql'])) {
                    $sql = trim($decoded['sql']);
                    $this->log->info('AGENT-SQL-JSON: desempaquetado correcto. SQL interna: ' . $sql);
                } else {
                    $this->log->error('AGENT-SQL-JSON-INVALID: no se pudo extraer "sql" del JSON interno.', [
                        'inner' => $decoded,
                    ]);
                }
            }

            // 5) Última comprobación
            if ($sql === '') {
                return [
                    'source'    => 'ia',
                    'type'      => 'sql_query',
                    'intent'    => $intent,
                    'agent_raw' => $agent,
                    'message'   => 'La IA no devolvió ninguna sentencia SQL.',
                ];
            }

            // 6) Ahora sí: log y ejecución
            $this->log->info('RPT-CHECKPOINT-0: SQL generada. A punto de ejecutar: ' . $sql);

            try {
                // Ejecutamos la SQL: devuelve [columns, rows]
                [$columns, $rows] = $this->queryController->executeSql($sql);

                // Auditoría funcional
                $this->auditService->logQuery($sql, [
                    'intent' => $intent,
                    'rows'   => count($rows),
                ]);

                // === CHECKPOINT 0.5: Datos obtenidos ===
                $this->log->info(
                    'RPT-CHECKPOINT-0.5: Datos obtenidos (Filas: ' . count($rows) .
                    ', Columnas: ' . count($columns) . ').'
                );

                $rawSummary = 'Resultados obtenidos desde la base de datos.';

                $formatted = [
                    'summary' => $rawSummary,
                    'columns' => $columns,
                    'rows'    => $rows,
                ];

                $this->log->info(
                    'RPT-CHECKPOINT-0.7: Bypass de formateo realizado. ' .
                    'Listo para generar informe o devolver consulta.'
                );

                // ==================================================
                //  Construir frase humana a partir de answer_template
                //  Ejemplo: "El nombre más común es {{name}}."
                // ==================================================
                $answerTemplate = $agent['answer_template'] ?? null;
                $humanAnswer    = null;

                if (is_string($answerTemplate) && $answerTemplate !== '' && !empty($rows)) {
                    $humanAnswer = $answerTemplate;

                    // Usamos la primera fila como fuente de valores
                    $firstRow = $rows[0];

                    foreach ($firstRow as $colName => $value) {
                        $placeholder = '{{' . $colName . '}}';
                        $humanAnswer = str_replace($placeholder, (string)$value, $humanAnswer);
                    }

                    // Si después de reemplazar quedan {{algo}}, los limpiamos
                    if (str_contains($humanAnswer, '{{')) {
                        $humanAnswer = preg_replace('/\{\{[^}]+\}\}/', '', $humanAnswer);
                        $humanAnswer = trim((string)$humanAnswer);
                    }
                    // LOG DE DEBUGGING - AÑADE ESTA LÍNEA
                    $this->log->info('TEMPLATE-DEBUG: Original="' . $answerTemplate . '" | Resultado="' . $humanAnswer . '"');
                }

                // Si hemos podido construir una frase humana, usamos esa como summary
                if ($humanAnswer !== null && $humanAnswer !== '') {
                    $formatted['summary'] = $humanAnswer;
                    $this->log->info('SUMMARY-FINAL: ' . $humanAnswer); // LOG ADICIONAL
                    $this->historyService->addEntry($sessionId, 'assistant', $formatted['summary']);
                }


                // ============================
                // MODO INFORME
                // ============================
                $this->log->info("DEBUG-REPORT: intent=" . print_r($intent, true) . " type=" . $type);
                $this->log->info('DEBUG-REPORT-CHECK: intent_is_report=' . (($intent === 'report') ? 'YES' : 'NO'));


                if ($intent === 'report') {
                    $meta = [
                        'company'    => 'Informe LLM-SQL',
                        'logo_path'  => null,
                        'title'      => 'Informe generado por IA',
                        'subtitle'   => substr($message, 0, 80),
                        'date_range' => 'Generado: ' . date('d-m-Y H:i'),
                    ];

                    #$summary = $formatted['summary'] ?? null;
                    #-------------------------------------------------------------------------------------
                    // ===============================
                    // SUMMARY ESPECÍFICO PARA INFORME
                    // ===============================
                    $rowsCount = is_array($formatted['rows'] ?? null) ? count($formatted['rows']) : 0;

                    // 1) Si el LLM trae un texto explícito para informes, úsalo (opcional futuro)
                    $summary = $agent['report_intro'] ?? null;

                    // 2) Si no existe, intenta usar answer_template SOLO si no tiene {{placeholders}}
                    if (!is_string($summary) || trim($summary) === '') {
                        $candidate = $agent['answer_template'] ?? null;

                        if (is_string($candidate) && trim($candidate) !== '' && !str_contains($candidate, '{{')) {
                            $summary = trim($candidate);
                        }
                    }

                    // 3) Si sigue vacío, usa una frase “humana” con variedad + conteo de filas
                    if (!is_string($summary) || trim($summary) === '') {
                        $variants = [
                            "Perfecto, aquí tienes el informe con el detalle completo.",
                            "Listo: he generado el informe con los datos solicitados.",
                            "He preparado un informe con el resultado completo.",
                            "Claro, aquí tienes el informe."
                        ];
                        $summary = $variants[array_rand($variants)];

                        if ($rowsCount > 0) {
                            $summary .= " (Filas: {$rowsCount})";
                        }
                    }

                    #-------------------------------------------------------------------------------------
                    $reportInfo = [
                        'url'    => 'Error al generar reporte',
                        'format' => 'error',
                    ];

                    try {
                        $this->log->info('RPT-CHECKPOINT-1: Llamando a ReportController::generateGenericReport.');
                        /*
                        $reportInfo = $this->reportController->generateGenericReport(
                            $meta,
                            $formatted['columns'],
                            $formatted['rows'],
                            $summary
                        );
                        */
                        $reportInfo = $this->reportController->generateGenericReportPdf(
                            $meta,
                            $formatted['columns'],
                            $formatted['rows'],
                            $summary
                        );

                        $this->log->info('DEBUG-REPORT-INFO: ' . json_encode($reportInfo, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));

                    } catch (\Throwable $e) {
                        $errorCode = $this->log->generateErrorCode('RPT');
                        $this->log->logException($errorCode, $e, [
                            'message' => 'Error durante la generación del reporte. Revisar ReportController.',
                            'sql'     => $sql,
                        ]);

                        $reportInfo['url']    = "Error de reporte (Code: {$errorCode})";
                        $reportInfo['format'] = 'error';
                    }
                    $this->log->info('DEBUG-REPORT-URL: ' . (is_array($reportInfo) && isset($reportInfo['url']) ? $reportInfo['url'] : 'NO_URL_KEY'));


                    $this->log->info(
                        'RPT-CHECKPOINT-2: ReportController terminó. URL: ' . ($reportInfo['url'] ?? 'N/A')
                    );

                    return [
                        'source'      => 'ia',
                        'type'        => 'report',
                        'intent'      => 'report',
                        'sql'         => $sql,
                        'summary'     => $summary,
                        'columns'     => $formatted['columns'],
                        'rows'        => $formatted['rows'],
                        'report_url'  => $reportInfo['url'],
                        'report_fmt'  => $reportInfo['format'],
                        'agent_raw'   => $agent,
                    ];
                }

                // ============================
                // MODO CONSULTA NORMAL
                // ============================
                return [
                    'source'          => 'ia',
                    'type'            => 'sql_query',
                    'intent'          => 'query',
                    'sql'             => $sql,
                    'summary'         => $formatted['summary'],
                    'columns'         => $formatted['columns'],
                    'rows'            => $formatted['rows'],
                    'answer'          => $humanAnswer,
                    'answer_template' => $agent['answer_template'] ?? null,
                    'agent_raw'       => $agent,
                ];

            } catch (\Throwable $e) {
                $errorCode = $this->log->generateErrorCode('APP');

                $this->log->logException($errorCode, $e, [
                    'sql'    => $sql ?? null,
                    'intent' => $intent ?? null,
                ]);

                return [
                    'source'    => 'ia',
                    'type'      => $type ?? 'unknown',
                    'intent'    => $intent ?? 'unknown',
                    'ok'        => false,
                    'error'     => 'Se ha producido un error al procesar tu petición. ' .
                                'Si el problema persiste, contacta con el administrador.',
                    'errorCode' => $errorCode,
                ];
            }
        }



        // 5) Tipo de respuesta no soportado todavía
        return [
            'source'    => 'ia',
            'type'      => $type,
            'intent'    => $intent,
            'agent_raw' => $agent,
            'message'   => 'Tipo de respuesta de IA no soportado todavía.',
        ];
    }
}