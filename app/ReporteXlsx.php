<?php
/**
 * Exportador XLSX simple (sin dependencias externas).
 * Genera un libro con una o varias hojas, estilos básicos y anchos de columna.
 */
final class ReporteXlsx
{
    private $sheets = [];
    private $shared = [];
    private $sharedIndex = [];

    public function agregarHoja($nombre, array $headers, array $rows, array $widths = [])
    {
        $this->sheets[] = [
            'name' => $this->nombreHoja($nombre),
            'headers' => array_values($headers),
            'rows' => $rows,
            'widths' => $widths,
        ];
    }

    private function nombreHoja($nombre)
    {
        $nombre = preg_replace('/[\\\\\\/?*\\[\\]:]/', '', (string)$nombre);
        $nombre = trim($nombre);
        if ($nombre === '') $nombre = 'Hoja';
        if (mb_strlen($nombre, 'UTF-8') > 31) $nombre = mb_substr($nombre, 0, 31, 'UTF-8');
        return $nombre;
    }

    private function strIndex($value)
    {
        $value = texto_excel((string)$value);
        if (isset($this->sharedIndex[$value])) {
            return $this->sharedIndex[$value];
        }
        $idx = count($this->shared);
        $this->shared[] = $value;
        $this->sharedIndex[$value] = $idx;
        return $idx;
    }

    private function colLetter($n)
    {
        $s = '';
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $s = chr(65 + $m) . $s;
            $n = intdiv($n - 1, 26);
        }
        return $s;
    }

    private function xmlEscape($v)
    {
        return htmlspecialchars((string)$v, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function cell($col, $row, $value, $style = 0, $type = 'auto')
    {
        $ref = $this->colLetter($col) . $row;
        if ($type === 'number' || (is_numeric($value) && $type === 'auto' && $value !== '' && !preg_match('/^0[0-9]/', (string)$value))) {
            $num = (float)$value;
            // Evitar notación científica rara y conservar decimales razonables.
            $numStr = rtrim(rtrim(number_format($num, 6, '.', ''), '0'), '.');
            if ($numStr === '') $numStr = '0';
            return '<c r="' . $ref . '" s="' . (int)$style . '"><v>' . $numStr . '</v></c>';
        }
        $idx = $this->strIndex($value);
        return '<c r="' . $ref . '" t="s" s="' . (int)$style . '"><v>' . $idx . '</v></c>';
    }

    private function buildSheetXml($sheet)
    {
        $headers = $sheet['headers'];
        $rows = $sheet['rows'];
        $widths = $sheet['widths'];
        $colsXml = '';
        if ($widths) {
            $colsXml .= '<cols>';
            foreach ($widths as $i => $w) {
                $c = $i + 1;
                $ww = max(8, (float)$w);
                $colsXml .= '<col min="' . $c . '" max="' . $c . '" width="' . $this->xmlEscape(number_format($ww, 2, '.', '')) . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }
        $maxCol = max(1, count($headers));
        foreach ($rows as $r) { $maxCol = max($maxCol, count($r)); }
        $lastRef = $this->colLetter($maxCol) . (max(1, count($rows) + 1));

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $xml .= '<dimension ref="A1:' . $lastRef . '"/>';
        $xml .= '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="18"/>';
        $xml .= $colsXml;
        $xml .= '<sheetData>';
        // Header
        $xml .= '<row r="1" ht="22" customHeight="1">';
        foreach ($headers as $i => $h) {
            $xml .= $this->cell($i + 1, 1, $h, 1, 'string');
        }
        $xml .= '</row>';
        $rowNum = 2;
        foreach ($rows as $row) {
            $xml .= '<row r="' . $rowNum . '">';
            $colNum = 1;
            foreach ($row as $cell) {
                $isNum = is_int($cell) || is_float($cell);
                $style = 0;
                if (is_float($cell)) $style = 2; // porcentaje/decimal
                if (is_int($cell)) $style = 0;
                $xml .= $this->cell($colNum, $rowNum, $cell, $isNum ? $style : 0, $isNum ? 'number' : 'auto');
                $colNum++;
            }
            $xml .= '</row>';
            $rowNum++;
        }
        $xml .= '</sheetData>';
        $xml .= '<autoFilter ref="A1:' . $lastRef . '"/>';
        $xml .= '<pageMargins left="0.5" right="0.5" top="0.7" bottom="0.7" header="0.3" footer="0.3"/>';
        $xml .= '</worksheet>';
        return $xml;
    }

    public function descargar($filename)
    {
        if (!$this->sheets) {
            $this->agregarHoja('Reporte', ['Sin datos'], [['No hay información para exportar.']]);
        }
        // Preconstruir hojas para poblar shared strings.
        $sheetXmls = [];
        foreach ($this->sheets as $sheet) {
            $sheetXmls[] = $this->buildSheetXml($sheet);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'agx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/sharedStrings.xml', $this->sharedStringsXml());
        foreach ($sheetXmls as $i => $xml) {
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $xml);
        }
        $zip->addFromString('docProps/core.xml', $this->coreXml());
        $zip->addFromString('docProps/app.xml', $this->appXml());
        $zip->close();

        $data = file_get_contents($tmp);
        @unlink($tmp);

        $filename = preg_replace('/[^A-Za-z0-9._\-]/', '_', $filename);
        if (stripos($filename, '.xlsx') === false) $filename .= '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($data));
        header('Cache-Control: max-age=0, no-store');
        header('Pragma: public');
        echo $data;
        exit;
    }

    private function contentTypesXml()
    {
        $overrides = '';
        foreach ($this->sheets as $i => $s) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . ($i + 1) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $overrides
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . '<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            . '</Types>';
    }

    private function relsXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml()
    {
        $sheets = '';
        foreach ($this->sheets as $i => $s) {
            $sheets .= '<sheet name="' . $this->xmlEscape($s['name']) . '" sheetId="' . ($i + 1) . '" r:id="rId' . ($i + 1) . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView activeTab="0"/></bookViews>'
            . '<sheets>' . $sheets . '</sheets></workbook>';
    }

    private function workbookRelsXml()
    {
        $rels = '';
        $n = count($this->sheets);
        foreach ($this->sheets as $i => $s) {
            $rels .= '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . ($i + 1) . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($n + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $rels .= '<Relationship Id="rId' . ($n + 2) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels . '</Relationships>';
    }

    private function stylesXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="10"/><name val="Arial"/><family val="2"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Arial"/><family val="2"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0B6E3B"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' // 0 normal
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' // 1 header
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' // 2 número
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private function sharedStringsXml()
    {
        $count = count($this->shared);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" count="' . $count . '" uniqueCount="' . $count . '">';
        foreach ($this->shared as $s) {
            $preserve = (preg_match('/^\s|\s$/u', $s) || preg_match("/\n/", $s)) ? ' xml:space="preserve"' : '';
            $xml .= '<si><t' . $preserve . '>' . $this->xmlEscape($s) . '</t></si>';
        }
        $xml .= '</sst>';
        return $xml;
    }

    private function coreXml()
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>AULA DIGITAL UNOi - Reporte</dc:title>'
            . '<dc:creator>AULA DIGITAL UNOi</dc:creator>'
            . '<cp:lastModifiedBy>AULA DIGITAL UNOi</cp:lastModifiedBy>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:created>'
            . '<dcterms:modified xsi:type="dcterms:W3CDTF">' . $now . '</dcterms:modified>'
            . '</cp:coreProperties>';
    }

    private function appXml()
    {
        $names = '';
        foreach ($this->sheets as $s) {
            $names .= '<vt:lpstr>' . $this->xmlEscape($s['name']) . '</vt:lpstr>';
        }
        $count = count($this->sheets);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            . '<Application>AULA DIGITAL UNOi</Application>'
            . '<DocSecurity>0</DocSecurity><ScaleCrop>false</ScaleCrop>'
            . '<HeadingPairs><vt:vector size="2" baseType="variant"><vt:variant><vt:lpstr>Worksheets</vt:lpstr></vt:variant><vt:variant><vt:i4>' . $count . '</vt:i4></vt:variant></vt:vector></HeadingPairs>'
            . '<TitlesOfParts><vt:vector size="' . $count . '" baseType="lpstr">' . $names . '</vt:vector></TitlesOfParts>'
            . '<Company>COBACH Guerrero · Plantel 16 Acapulco</Company>'
            . '</Properties>';
    }
}
