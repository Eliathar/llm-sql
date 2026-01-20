<?php
declare(strict_types=1);

namespace App\Reports;

use App\Services\LogService;
use App\Services\AuditService;
use Throwable;
use Exception;

/**
 * Controlador responsable de generar informes HTML genéricos
 * a partir de datos tabulares (columnas + filas).
 *
 * - Usa una plantilla PHP (report_base.php) para renderizar el HTML.
 * - Escribe el archivo en un directorio de reportes accesible al servidor web.
 * - Devuelve una URL pública para que el front pueda abrir el informe.
 *
 * El objetivo es que se pueda integrar fácilmente en cualquier interfaz
 * (por ejemplo, un chat que abra el informe en una nueva ventana/pestaña).
 */
class ReportController
{
    /**
     * Servicio de logging para registrar información y errores de generación de informes.
     */
    private LogService $log;
    
    /**
     * Directorio donde se guardan los archivos HTML generados.
     * Debe existir y tener permisos de escritura.
     *
     */
   private const REPORTS_DIR = __DIR__ . '/../../storage/reports/';

    /**
     * URL base pública para acceder a los reportes.
     * Normalmente se configurará para apuntar a donde el servidor web sirve los archivos.
     */
    private const REPORTS_URL = '/reports/';

    /**
     * Directorio donde reside el archivo de plantilla 'report_base.php'.
     * Esta plantilla se encarga de pintar la tabla y el HTML del informe.
     */
    private const TEMPLATE_DIR = __DIR__ . '/../../Templates/reports/';

    //Servicio de auditoria para registrar consultas de informes generados.
    private AuditService $audit;

    /**
     * Constructor.
     *
     * Inicializa el servicio de log.
     */
    public function __construct()
    {
        $this->log = new LogService();
        $this->audit = new AuditService(); 
    }
    
    /**
     * Genera un informe HTML genérico a partir de datos tabulares.
     *
     * Flujo:
     *  - Verifica que el directorio de reportes existe y es escribible.
     *  - Renderiza el HTML usando la plantilla report_base.php.
     *  - Escribe el archivo en disco con un nombre basado en la fecha/hora.
     *  - Devuelve la URL pública y el formato ("html").
     *
     * Si ocurre cualquier error (permisos, plantilla inexistente, error de escritura...),
     * se registra en logs con un código de error "RPT-..." y la URL devuelta será null.
     *
     * @param array<string,mixed>      $meta     Metadatos del reporte (empresa, título, fechas, etc.).
     * @param array<int,string>        $columns  Nombres de las columnas.
     * @param array<int,array<string,mixed>> $rows  Filas de datos (array de arrays asociativos).
     * @param string|null              $summary  Resumen textual opcional.
     *
     * @return array{url: ?string, format: string}
     */
    public function generateGenericReport(array $meta, array $columns, array $rows, ?string $summary): array
    {
        $reportUrl = null;
        
        try {
            // ==========================================================
            // 0. VERIFICACIÓN DE PERMISOS DE ESCRITURA (CRUCIAL)
            // ==========================================================
            if (!is_dir(self::REPORTS_DIR)) {
                throw new Exception(
                    'ERROR_DIR: El directorio de reportes no existe: ' . self::REPORTS_DIR
                );
            }

            if (!is_writable(self::REPORTS_DIR)) {
                throw new Exception(
                    'ERROR_PERMISO: El directorio de reportes no tiene permisos de escritura: ' .
                    self::REPORTS_DIR
                );
            }

            // 1. Generar la cadena de HTML usando el template externo
            $htmlContent = $this->renderHtml($meta, $columns, $rows, $summary);
            
            if (empty(trim($htmlContent))) {
                // Esta excepción es muy improbable gracias a las comprobaciones internas de renderHtml
                throw new Exception(
                    "ERROR_RENDER_EMPTY: La plantilla 'report_base.php' devolvió una cadena vacía inesperadamente."
                );
            }
            
            // 2. Definir nombre de archivo (basado en fecha/hora)
            $filename  = 'report_' . date('Ymd_His') . '.html';
            $fullPath  = self::REPORTS_DIR . $filename;
            $reportUrl = self::REPORTS_URL . $filename;

            // 3. Escribir el archivo
            $bytesWritten = @file_put_contents($fullPath, $htmlContent);

            if ($bytesWritten === false) {
                $ioError = error_get_last()['message'] ?? 'Error desconocido de IO';
                $this->log->error('Fallo al escribir el archivo de reporte.', [
                    'path'  => $fullPath,
                    'error' => $ioError,
                ]);
                
                throw new Exception(
                    "ERROR_ESCRITURA: Fallo al escribir el reporte en {$fullPath}. Error: {$ioError}"
                );
            }

            // Registrar exito en audit.log ===
            $this->audit->logQuery('GENERATED_REPORT', [
                'file'      => $filename,
                'rows'      => count($rows),
                'columns'   => count($columns),
                'title'     => $meta['title'] ?? '',
                'timestamp' => date('Y-m-d H:i:s'),
            ]);

        } catch (Throwable $e) {
            // Captura CUALQUIER error y lo registra con un codigo RPT-...
            $errorCode = $this->log->generateErrorCode('RPT');
            $this->log->logException($errorCode, $e, [
                'meta'    => $meta,
                'message' => $e->getMessage(),
            ]);
            $reportUrl = null;
        }

        return [
            'url'    => $reportUrl,
            'format' => 'html',
        ];
    }

    /**
     * Renderiza el contenido del template 'report_base.php' usando output buffering.
     *
     * Variables que se exponen dentro de la plantilla:
     *  - $meta
     *  - $columns
     *  - $rows
     *  - $summary
     *
     * Utiliza un pequeño "marcador" HTML para detectar si el require falló
     * (por ejemplo, por un error fatal dentro de report_base.php).
     *
     * @param array<string,mixed>      $meta
     * @param array<int,string>        $columns
     * @param array<int,array<string,mixed>> $rows
     * @param string|null              $summary
     *
     * @return string HTML completo del informe.
     *
     * @throws Exception Si el template no existe o falla al ejecutarse.
     */
    private function renderHtml(array $meta, array $columns, array $rows, ?string $summary): string
    {
        $templateBaseName = 'report_base.php';
        $templatePath     = self::TEMPLATE_DIR;

        // Ruta principal
        $templateFile = $templatePath . $templateBaseName;
        
        if (!file_exists($templateFile)) {
            // Intentamos la ruta en minusculas (ej: 'templates' en lugar de 'Templates')
            $templatePathLower = str_ireplace('Templates', 'templates', $templatePath);
            $templateFileLower = $templatePathLower . $templateBaseName;
            
            if (file_exists($templateFileLower)) {
                $templateFile = $templateFileLower;
            } else {
                // Fallo critico: el template no existe en ninguna de las rutas probadas
                $this->log->error('Template de reporte no encontrado.', [
                    'path_original' => $templateFile,
                    'path_minuscula'=> $templateFileLower,
                ]);

                throw new Exception(
                    'ERROR_TEMPLATE: Archivo de plantilla no encontrado: ' . $templateFile .
                    ' (Revisa la ruta y la capitalización de la carpeta).'
                );
            }
        }

        // Variables disponibles en el scope del template (report_base.php)
        $templateData = [
            'meta'    => $meta,
            'columns' => $columns,
            'rows'    => $rows,
            'summary' => $summary,
        ];

        // 1. Iniciar buffer de salida
        ob_start();
        
        // 2. Extraer variables para que esten disponibles en el scope del require
        extract($templateData);
        
        // Marcador de diagnostico: nos ayuda a saber si el require no llego a ejecutarse bien
        echo "<!-- START RENDER CHECK -->";
        
        // 3. Incluir y ejecutar el template
        require $templateFile;
        
        // 4. Capturar el contenido y limpiar el buffer
        $content = ob_get_clean() ?: '';
        
        // Si el contenido capturado es SOLO el marcador, el 'require' fallo silenciosamente
        if (trim($content) === "<!-- START RENDER CHECK -->") {
            throw new Exception(
                "ERROR_REQUIRE_FAILED: La plantilla fue encontrada ({$templateFile}) pero falló al ejecutarse. " .
                "Revisa report_base.php en busca de errores de sintaxis o uso de variables no definidas."
            );
        }
        
        return $content;
    }

    public function generateGenericReportPdf(array $meta, array $columns, array $rows, ?string $summary): array
    {
        $pdfUrl = null;

        try {
            // mismas validaciones que ya haces (dir exists + writable)
            if (!is_dir(self::REPORTS_DIR)) {
                throw new Exception('ERROR_DIR: No existe: ' . self::REPORTS_DIR);
            }
            if (!is_writable(self::REPORTS_DIR)) {
                throw new Exception('ERROR_PERMISO: No escribible: ' . self::REPORTS_DIR);
            }

            $htmlContent = $this->renderHtml($meta, $columns, $rows, $summary);

            $generator = new PDFReportGenerator(self::REPORTS_DIR, self::REPORTS_URL);
            $pdfInfo = $generator->generateFromHtml($htmlContent);

            $pdfUrl = $pdfInfo['url'] ?? null;

            $this->audit->logQuery('GENERATED_REPORT_PDF', [
                'file'      => basename($pdfInfo['path'] ?? ''),
                'rows'      => count($rows),
                'columns'   => count($columns),
                'title'     => $meta['title'] ?? '',
                'timestamp' => date('Y-m-d H:i:s'),
            ]);

            return [
                'url'    => $pdfUrl,
                'format' => 'pdf',
            ];

        } catch (Throwable $e) {
            $errorCode = $this->log->generateErrorCode('RPT');
            $this->log->logException($errorCode, $e, [
                'meta'    => $meta,
                'message' => $e->getMessage(),
            ]);

            return [
                'url'    => null,
                'format' => 'pdf',
            ];
        }
    }

}
