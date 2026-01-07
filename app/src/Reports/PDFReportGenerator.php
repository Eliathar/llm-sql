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
    public function generateFromHtml(string $html): array
    {
        // @todo: implementar generación real de PDF
        // De momento, solo dejamos un stub para que el código compile.
        return [
            'path' => '',
            'url'  => '',
        ];
    }
}
