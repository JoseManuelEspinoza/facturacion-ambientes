<?php
namespace Controladores;

/**
 * MP-003 (perfectivo): genera un archivo Excel .xlsx real (Office Open XML) sin librerias
 * externas, solo con ZipArchive. A diferencia del antiguo ".xls" (una tabla HTML con otra
 * extension), Excel 2016+ lo abre sin la advertencia de "formato y extension no coinciden".
 *
 * Uso: ExportadorXlsx::enviar('reporte.xlsx', 'Ventas', $encabezados, $filas, $columnasConTotal);
 *  - $filas: arreglo de arreglos (string o numero)
 *  - $columnasConTotal: indices (desde 0) de las columnas numericas que llevan SUMA al final
 */
class ExportadorXlsx
{
    public static function generar(string $hoja, string $titulo, array $encabezados, array $filas, array $columnasConTotal = []): string
    {
        $xml = function ($v) { return htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $col = function (int $i) { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) { $s = chr(65 + ($i - 1) % 26) . $s; } return $s; };
        $celda = function ($ref, $valor, $estilo = 0) use ($xml) {
            if (is_int($valor) || is_float($valor)) {
                return "<c r=\"$ref\" s=\"" . ($estilo ?: 2) . "\"><v>$valor</v></c>";
            }
            return "<c r=\"$ref\" t=\"inlineStr\" s=\"$estilo\"><is><t>" . $xml($valor) . "</t></is></c>";
        };

        $n = count($encabezados);
        $ultimaCol = $col($n - 1);
        $filasXml = '<row r="1">' . $celda('A1', $titulo, 3) . '</row>';
        $r = 3;
        $filasXml .= "<row r=\"$r\">";
        foreach ($encabezados as $i => $e) { $filasXml .= $celda($col($i) . $r, $e, 1); }
        $filasXml .= '</row>';
        $primera = $r + 1;
        foreach ($filas as $fila) {
            $r++;
            $filasXml .= "<row r=\"$r\">";
            foreach (array_values($fila) as $i => $v) { $filasXml .= $celda($col($i) . $r, $v); }
            $filasXml .= '</row>';
        }
        $ultima = $r;
        // Fila de totales con formulas SUMA (RF03): Excel las recalcula si se editan los datos
        $r += 1;
        $filasXml .= "<row r=\"$r\">" . $celda("A$r", 'TOTAL', 1);
        foreach ($columnasConTotal as $i) {
            $c = $col($i);
            $formula = $ultima >= $primera ? "SUM({$c}{$primera}:{$c}{$ultima})" : '0';
            $filasXml .= "<c r=\"$c$r\" s=\"4\"><f>$formula</f></c>";
        }
        $filasXml .= '</row>';

        $anchos = '';
        for ($i = 0; $i < $n; $i++) { $anchos .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="18" customWidth="1"/>'; }

        $archivos = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . $xml(mb_substr($hoja, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            // Estilos: 0 normal, 1 encabezado en negrita con fondo, 2 numero 0.00, 3 titulo grande, 4 total numero en negrita
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="14"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9EAD3"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="5"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><dimension ref="A1:' . $ultimaCol . $r . '"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $anchos . '</cols><sheetData>' . $filasXml . '</sheetData><autoFilter ref="A3:' . $ultimaCol . max(3, $ultima) . '"/></worksheet>',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($archivos as $nombre => $contenido) { $zip->addFromString($nombre, $contenido); }
        $zip->close();
        $binario = file_get_contents($tmp);
        unlink($tmp);
        return $binario;
    }

    public static function enviar(string $nombreArchivo, string $hoja, string $titulo, array $encabezados, array $filas, array $columnasConTotal = []): void
    {
        $binario = self::generar($hoja, $titulo, $encabezados, $filas, $columnasConTotal);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($binario));
        echo $binario;
    }
}
