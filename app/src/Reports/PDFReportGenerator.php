<?php
// GENERAR INFORMES EN PDF
declare(strict_types=1);

namespace App\Reports;

// TODO: importar librerías necesarias para generación de PDF

/**
 * Generador de informes en PDF.
 *
 * @todo Implementar usando una librería tipo mPDF, TCPDF o DOMPDF.
 *       Este generador recibirá normalmente:
 *       - una plantilla HTML renderizada
 *       - o datos tabulares ($columns, $rows)
 *       y devolverá la ruta/URL del fichero PDF generado.
 */
use Mpdf\Mpdf;
class PDFReportGenerator
{
    /**
     * Genera un informe PDF a partir de HTML.
     *
     * @param string $html Contenido HTML del informe.
     *
     * @return array{
     *     path: string,
     *     url: string
     * }
     */
    private string $outputDir;
    private string $publicBaseUrl;

    public function __construct(string $outputDir, string $publicBaseUrl)
    {
        $this->outputDir = rtrim($outputDir, '/') . '/';
        $this->publicBaseUrl = rtrim($publicBaseUrl, '/') . '/';
    }

    public function generateFromHtml(string $html, string $filenamePrefix = 'report_'): array
    {
        if (!is_dir($this->outputDir)) {
            mkdir($this->outputDir, 0775, true);
        }

        $filename = $filenamePrefix . date('Ymd_His') . '.pdf';
        $fullPath = $this->outputDir . $filename;

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => sys_get_temp_dir(), // evita problemas de permisos en /tmp raro
        ]);

        $mpdf->WriteHTML($html);
        $mpdf->Output($fullPath, \Mpdf\Output\Destination::FILE);

        return [
            'path' => $fullPath,
            'url'  => $this->publicBaseUrl . $filename,
        ];
    }
}
