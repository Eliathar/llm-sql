<?php
// GENERACION DE REPORTES PDF/EXCEL
declare(strict_types=1);

namespace App\Services;

/**
 * Servicio de generación de reportes en distintos formatos (PDF, Excel, etc.).
 *
 * NOTA:
 *   - De momento sólo existe un método de ejemplo que devuelve una ruta simulada.
 *   - La idea futura es:
 *       - Recibir datos tabulares (columnas + filas) y metadatos del informe.
 *       - Generar un PDF real (usando Dompdf/TCPDF/wkhtmltopdf o similar).
 *       - Guardarlo en storage/reports y devolver la ruta pública.
 *       - (Opcional) Añadir métodos análogos para Excel/CSV.
 */
class ReportService
{
    /**
     * Genera un PDF de ejemplo y devuelve la ruta pública simulada.
     *
     * Pensado como stub mientras no se implemente la generación real de PDF.
     * En el futuro podría tener una firma del estilo:
     *
     *   generatePdf(array $meta, array $columns, array $rows): string
     *
     * @return string Ruta (simulada) al PDF generado.
     */
    public function generateDummyPdf(): string
    {
        // TODO: generar PDF real y guardarlo en storage/reports.
        // De momento devolvemos una ruta simulada.
        return '/storage/reports/ejemplo.pdf';
    }
}
