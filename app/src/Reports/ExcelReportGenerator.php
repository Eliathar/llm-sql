<?php
// GENERAR INFORMES EN EXCEL
declare(strict_types=1);

// TODO: importar librerías necesarias para generación de Excel

namespace App\Reports;

/**
 * Generador de informes en Excel (.xlsx).
 *
 * @todo Implementar usando PhpSpreadsheet u otra librería similar.
 *       Este generador recibirá:
 *       - nombres de columnas
 *       - filas de datos
 *       y devolverá la ruta/URL del fichero Excel generado.
 */
class ExcelReportGenerator
{
    /**
     * Genera un informe Excel simple a partir de columnas y filas.
     *
     * @param string   $title   Título de la hoja.
     * @param string[] $columns Columnas.
     * @param array[]  $rows    Filas de datos.
     *
     * @return array{
     *     path: string,
     *     url: string
     * }
     */
    public function generateSimpleSheet(string $title, array $columns, array $rows): array
    {
        // @todo: implementar generación real de Excel
        // De momento es solo un stub.
        return [
            'path' => '',
            'url'  => '',
        ];
    }
}
