<?php
/**
 * Generador de reportes PDF (carta, vertical) con FPDF + Arial embebida.
 */
require_once RAIZ . '/lib/fpdf/fpdf.php';

class ReportePdf extends FPDF
{
    public $tituloReporte = 'Reporte';
    public $subtituloReporte = '';
    public $periodoEtiqueta = '';
    public $pieTexto = '';

    public function __construct()
    {
        parent::__construct('P', 'mm', 'Letter');
        $this->SetMargins(15, 18, 15);
        $this->SetAutoPageBreak(true, 18);
        $this->AliasNbPages();
        $this->SetTitle(texto_pdf('AULA DIGITAL UNOi - Reporte'));
        $this->SetAuthor(texto_pdf('AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco'));
    }

    public function configurarFuente()
    {
        // FPDF 1.9 busca por defecto en lib/fpdf/font/ (junto a fpdf.php).
        // Nuestras fuentes están ahí como arial*.json + .z.
        $this->AddFont('Arial', '', 'arial.json');
        $this->AddFont('Arial', 'B', 'arialbd.json');
        $this->AddFont('Arial', 'I', 'ariali.json');
        $this->AddFont('Arial', 'BI', 'arialbi.json');
    }

    public function Header()
    {
        // Banda superior
        $this->SetFillColor(11, 110, 59);
        $this->Rect(0, 0, 216, 8, 'F');
        $this->SetFillColor(47, 165, 101);
        $this->Rect(0, 8, 216, 1.2, 'F');

        // Logotipo institucional
        $logo = RAIZ . '/assets/img/logos/cobach-guerrero-pdf.jpg';
        $xLogo = 15;
        $yLogo = 11.2;
        $wLogo = 36;
        if (is_file($logo)) {
            $this->Image($logo, $xLogo, $yLogo, $wLogo);
            $xText = $xLogo + $wLogo + 4;
        } else {
            $this->SetFillColor(11, 110, 59);
            $this->RoundedRect($xLogo, $yLogo, 12, 14, 2, 'F');
            $this->SetFont('Arial', 'B', 4.5);
            $this->SetTextColor(255, 255, 255);
            $this->SetXY($xLogo, $yLogo + 10.2);
            $this->Cell(12, 3, texto_pdf('COBACH'), 0, 0, 'C');
            $xText = 30;
        }

        // Textos institucionales
        $this->SetXY($xText, 11.5);
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(11, 110, 59);
        $this->Cell(110, 4, texto_pdf('COLEGIO DE BACHILLERES DEL ESTADO DE GUERRERO'), 0, 1, 'L');
        $this->SetX($xText);
        $this->SetFont('Arial', '', 7.5);
        $this->SetTextColor(82, 96, 109);
        $this->Cell(110, 3.8, texto_pdf('PLANTEL 16 ACAPULCO · AULA DIGITAL UNOi'), 0, 1, 'L');
        $this->SetX($xText);
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(27, 36, 48);
        $this->Cell(110, 5.5, texto_pdf($this->tituloReporte), 0, 1, 'L');
        $this->SetX($xText);
        $this->SetFont('Arial', '', 7.5);
        $this->SetTextColor(82, 96, 109);
        $sub = $this->subtituloReporte;
        if ($this->periodoEtiqueta !== '') {
            $sub .= ($sub !== '' ? ' · ' : '') . 'Corte: ' . $this->periodoEtiqueta;
        }
        $this->Cell(110, 4, texto_pdf($sub), 0, 1, 'L');

        // Bloque derecho
        $this->SetXY(140, 14);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(82, 96, 109);
        $this->Cell(61, 3.5, texto_pdf('Profra. Ma. Ada Galeana Bautista'), 0, 1, 'R');
        $this->SetX(140);
        $this->Cell(61, 3.5, texto_pdf('Generado: ' . date('d/m/Y H:i')), 0, 1, 'R');
        $this->SetX(140);
        $this->Cell(61, 3.5, texto_pdf('Ciclo escolar ' . config('ciclo_escolar')), 0, 1, 'R');

        $this->SetDrawColor(228, 231, 235);
        $this->Line(15, 34, 201, 34);
        $this->Ln(8);
    }

    public function Footer()
    {
        $this->SetY(-14);
        $this->SetDrawColor(228, 231, 235);
        $this->Line(15, $this->GetY(), 201, $this->GetY());
        $this->Ln(2);
        $this->SetFont('Arial', '', 7);
        $this->SetTextColor(123, 135, 148);
        $texto = $this->pieTexto !== '' ? $this->pieTexto : 'AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco · Documento de uso educativo interno';
        $this->Cell(130, 4, texto_pdf($texto), 0, 0, 'L');
        $this->Cell(56, 4, texto_pdf('Página ' . $this->PageNo() . ' de {nb}'), 0, 0, 'R');
    }

    public function RoundedRect($x, $y, $w, $h, $r, $style = '')
    {
        $k = $this->k;
        $hp = $this->h;
        $op = ($style === 'F') ? 'f' : (($style === 'FD' || $style === 'DF') ? 'B' : 'S');
        $MyArc = 4 / 3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
        $xc = $x + $w - $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r; $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
        $xc = $x + $r; $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    private function _Arc($x1, $y1, $x2, $y2, $x3, $y3)
    {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1 * $this->k, ($h - $y1) * $this->k, $x2 * $this->k, ($h - $y2) * $this->k, $x3 * $this->k, ($h - $y3) * $this->k));
    }

    public function seccion($titulo, $sub = '')
    {
        if ($this->GetY() > 240) $this->AddPage();
        $this->Ln(1);
        $this->SetFont('Arial', 'B', 10.5);
        $this->SetTextColor(27, 36, 48);
        $this->Cell(0, 6, texto_pdf($titulo), 0, 1, 'L');
        if ($sub !== '') {
            $this->SetFont('Arial', '', 8);
            $this->SetTextColor(82, 96, 109);
            $this->Cell(0, 4.5, texto_pdf($sub), 0, 1, 'L');
        }
        $this->SetDrawColor(185, 227, 203);
        $this->SetLineWidth(0.4);
        $this->Line(15, $this->GetY() + 1, 55, $this->GetY() + 1);
        $this->SetLineWidth(0.2);
        $this->Ln(4);
    }

    public function kpis($items)
    {
        $n = max(1, count($items));
        $wTotal = 186;
        $gap = 4;
        $w = ($wTotal - ($gap * ($n - 1))) / $n;
        $x0 = 15;
        $y = $this->GetY();
        $h = 22;
        if ($y + $h > 265) { $this->AddPage(); $y = $this->GetY(); }
        foreach (array_values($items) as $i => $it) {
            $x = $x0 + ($i * ($w + $gap));
            $this->SetFillColor(255, 255, 255);
            $this->SetDrawColor(228, 231, 235);
            $this->RoundedRect($x, $y, $w, $h, 2.5, 'DF');
            $this->SetFillColor(240, 249, 244);
            $this->Rect($x, $y, $w, 1.5, 'F');
            $this->SetXY($x + 3, $y + 3.5);
            $this->SetFont('Arial', '', 6.8);
            $this->SetTextColor(82, 96, 109);
            $this->Cell($w - 6, 3.5, texto_pdf(mb_strtoupper((string)$it['label'], 'UTF-8')), 0, 2, 'L');
            $this->SetX($x + 3);
            $this->SetFont('Arial', 'B', 16);
            $this->SetTextColor(11, 110, 59);
            $this->Cell($w - 6, 8, texto_pdf((string)$it['valor']), 0, 2, 'L');
            $this->SetX($x + 3);
            $this->SetFont('Arial', '', 6.5);
            $this->SetTextColor(123, 135, 148);
            $this->Cell($w - 6, 3.5, texto_pdf((string)($it['nota'] ?? '')), 0, 0, 'L');
        }
        $this->SetY($y + $h + 5);
    }

    public function tabla($headers, $rows, $widths, $aligns = null, $opts = [])
    {
        $aligns = $aligns ?: array_fill(0, count($headers), 'L');
        $rowH = isset($opts['rowH']) ? (float)$opts['rowH'] : 7;
        $fontSize = isset($opts['fontSize']) ? (float)$opts['fontSize'] : 8;
        $this->SetFont('Arial', 'B', 7.5);
        $this->SetFillColor(11, 110, 59);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(11, 110, 59);
        foreach ($headers as $i => $h) {
            $this->Cell($widths[$i], 7.5, texto_pdf($h), 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetFont('Arial', '', $fontSize);
        $this->SetTextColor(42, 53, 66);
        $fill = false;
        foreach ($rows as $row) {
            if ($this->GetY() > 255) {
                $this->SetFont('Arial', 'B', 7.5);
                $this->SetFillColor(11, 110, 59);
                $this->SetTextColor(255, 255, 255);
                $this->SetDrawColor(11, 110, 59);
                foreach ($headers as $i => $h) {
                    $this->Cell($widths[$i], 7.5, texto_pdf($h), 1, 0, 'C', true);
                }
                $this->Ln();
                $this->SetFont('Arial', '', $fontSize);
                $this->SetTextColor(42, 53, 66);
            }
            $maxLines = 1;
            foreach ($row as $i => $cell) {
                $maxLines = max($maxLines, $this->NbLines($widths[$i], texto_pdf((string)$cell)));
            }
            $hRow = max($rowH, $maxLines * ($fontSize * 0.45 + 1.8));
            $x = $this->GetX();
            $y = $this->GetY();
            foreach ($row as $i => $cell) {
                $this->SetXY($x, $y);
                $this->SetFillColor($fill ? 247 : 255, $fill ? 250 : 255, $fill ? 248 : 255);
                $this->SetDrawColor(228, 231, 235);
                $this->Cell($widths[$i], $hRow, '', 1, 0, 'L', true);
                $this->SetXY($x + 1.5, $y + 1.2);
                $this->MultiCell($widths[$i] - 3, ($fontSize * 0.45 + 1.5), texto_pdf((string)$cell), 0, $aligns[$i]);
                $x += $widths[$i];
            }
            $this->SetY($y + $hRow);
            $fill = !$fill;
        }
        $this->Ln(2);
    }

    public function NbLines($w, $txt)
    {
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', (string)$txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
        $sep = -1; $i = 0; $j = 0; $l = 0; $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") { $i++; $sep = -1; $j = $i; $l = 0; $nl++; continue; }
            if ($c == ' ') $sep = $i;
            $l += isset($cw[$c]) ? $cw[$c] : 500;
            if ($l > $wmax) {
                if ($sep == -1) { if ($i == $j) $i++; }
                else $i = $sep + 1;
                $sep = -1; $j = $i; $l = 0; $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }

    public function barraProgreso($x, $y, $w, $h, $porcentaje, $color = [11, 110, 59])
    {
        $this->SetFillColor(228, 231, 235);
        $this->RoundedRect($x, $y, $w, $h, $h / 2, 'F');
        $p = max(0, min(100, (float)$porcentaje));
        $ww = ($w * $p) / 100;
        if ($ww > 0.5) {
            $this->SetFillColor($color[0], $color[1], $color[2]);
            $this->RoundedRect($x, $y, max($h, $ww), $h, $h / 2, 'F');
        }
    }

    public function graficaLineas($series, $x, $y, $w, $h)
    {
        // Marco
        $this->SetFillColor(255, 255, 255);
        $this->SetDrawColor(228, 231, 235);
        $this->Rect($x, $y, $w, $h, 'DF');
        if (!$series) {
            $this->SetFont('Arial', '', 8); $this->SetTextColor(123,135,148);
            $this->SetXY($x, $y + ($h/2) - 3); $this->Cell($w, 6, texto_pdf('Sin datos de evolución.'), 0, 0, 'C');
            return;
        }
        $padL = 14; $padR = 6; $padT = 10; $padB = 12;
        $gx = $x + $padL; $gy = $y + $padT; $gw = $w - $padL - $padR; $gh = $h - $padT - $padB;
        // grid
        $this->SetDrawColor(234, 236, 239); $this->SetLineWidth(0.2);
        for ($g = 0; $g <= 5; $g++) {
            $yy = $gy + $gh - ($g * 20 / 100 * $gh);
            $this->Line($gx, $yy, $gx + $gw, $yy);
            $this->SetFont('Arial', '', 6);
            $this->SetTextColor(123, 135, 148);
            $this->SetXY($x + 1, $yy - 2);
            $this->Cell($padL - 3, 4, ($g * 20) . '%', 0, 0, 'R');
        }
        $n = count($series);
        $step = $n > 1 ? $gw / ($n - 1) : $gw;
        $ptsA = []; $ptsB = [];
        foreach ($series as $i => $p) {
            $px = $n > 1 ? $gx + ($i * $step) : $gx + ($gw / 2);
            $av = max(0, min(100, (float)$p['avance']));
            $al = max(0, min(100, (float)$p['alcance']));
            $ptsA[] = [$px, $gy + $gh - ($av / 100 * $gh)];
            $ptsB[] = [$px, $gy + $gh - ($al / 100 * $gh)];
            $this->SetFont('Arial', '', 6);
            $this->SetTextColor(82, 96, 109);
            $this->SetXY($px - 10, $gy + $gh + 1.5);
            $this->Cell(20, 4, texto_pdf((string)$p['corto']), 0, 0, 'C');
        }
        // lineas
        $this->SetLineWidth(0.7); $this->SetDrawColor(11, 110, 59);
        for ($i = 1; $i < count($ptsA); $i++) $this->Line($ptsA[$i-1][0], $ptsA[$i-1][1], $ptsA[$i][0], $ptsA[$i][1]);
        $this->SetLineWidth(0.6); $this->SetDrawColor(130, 140, 150);
        for ($i = 1; $i < count($ptsB); $i++) {
            $this->DashedLine($ptsB[$i-1][0], $ptsB[$i-1][1], $ptsB[$i][0], $ptsB[$i][1], 1.5, 1);
        }
        foreach ($ptsA as $pt) { $this->SetFillColor(11,110,59); $this->Ellipse($pt[0], $pt[1], 1.2, 1.2, 'F'); }
        foreach ($ptsB as $pt) { $this->SetFillColor(130,140,150); $this->Ellipse($pt[0], $pt[1], 1.0, 1.0, 'F'); }
        // leyenda
        $this->SetFillColor(11,110,59); $this->Rect($gx, $y + 2.5, 4, 1.8, 'F');
        $this->SetFont('Arial', '', 6.5); $this->SetTextColor(82,96,109); $this->SetXY($gx + 5, $y + 1.2); $this->Cell(18, 4, texto_pdf('Avance'), 0, 0, 'L');
        $this->SetFillColor(130,140,150); $this->Rect($gx + 25, $y + 2.5, 4, 1.8, 'F');
        $this->SetXY($gx + 30, $y + 1.2); $this->Cell(18, 4, texto_pdf('Alcance'), 0, 0, 'L');
        $this->SetLineWidth(0.2);
    }

    public function graficaBarras($items, $x, $y, $w, $h)
    {
        $this->SetFillColor(255,255,255); $this->SetDrawColor(228,231,235); $this->Rect($x, $y, $w, $h, 'DF');
        if (!$items) {
            $this->SetFont('Arial','',8); $this->SetTextColor(123,135,148);
            $this->SetXY($x, $y + ($h/2)-3); $this->Cell($w,6,texto_pdf('Sin datos.'),0,0,'C'); return;
        }
        $padL=14;$padR=6;$padT=10;$padB=16;
        $gx=$x+$padL; $gy=$y+$padT; $gw=$w-$padL-$padR; $gh=$h-$padT-$padB;
        $this->SetDrawColor(234,236,239); $this->SetLineWidth(0.2);
        for ($g=0;$g<=5;$g++){ $yy=$gy+$gh-($g*20/100*$gh); $this->Line($gx,$yy,$gx+$gw,$yy);
            $this->SetFont('Arial','',6); $this->SetTextColor(123,135,148); $this->SetXY($x+1,$yy-2); $this->Cell($padL-3,4,($g*20).'%',0,0,'R'); }
        $n=count($items); $group=$gw/max(1,$n); $barW=min(16,$group*0.28); $gap=2;
        foreach ($items as $i=>$it) {
            $cx=$gx+($i*$group)+($group/2);
            $av=max(0,min(100,(float)$it['avance'])); $al=max(0,min(100,(float)$it['alcance']));
            $ha=$av/100*$gh; $hl=$al/100*$gh;
            $x1=$cx-$barW-($gap/2); $x2=$cx+($gap/2);
            $this->SetFillColor(11,110,59); $this->Rect($x1,$gy+$gh-$ha,$barW,max(0,$ha),'F');
            $this->SetFillColor(170,181,192); $this->Rect($x2,$gy+$gh-$hl,$barW,max(0,$hl),'F');
            $this->SetFont('Arial','B',5.5); $this->SetTextColor(11,110,59);
            $this->SetXY($x1-1,$gy+$gh-$ha-3.5); $this->Cell($barW+2,3,number_format($av,0).'%',0,0,'C');
            $this->SetTextColor(102,113,125);
            $this->SetXY($x2-1,$gy+$gh-$hl-3.5); $this->Cell($barW+2,3,number_format($al,0).'%',0,0,'C');
            $nombre=(string)$it['nombre']; if(mb_strlen($nombre,'UTF-8')>18) $nombre=mb_substr($nombre,0,16,'UTF-8').'..';
            $this->SetFont('Arial','',6); $this->SetTextColor(82,96,109);
            $this->SetXY($cx-($group/2), $gy+$gh+1.5); $this->Cell($group,4,texto_pdf($nombre),0,0,'C');
        }
        $this->SetFillColor(11,110,59); $this->Rect($gx,$y+2.5,4,2,'F');
        $this->SetFont('Arial','',6.5); $this->SetTextColor(82,96,109); $this->SetXY($gx+5,$y+1.2); $this->Cell(16,4,texto_pdf('Avance'),0,0,'L');
        $this->SetFillColor(170,181,192); $this->Rect($gx+24,$y+2.5,4,2,'F');
        $this->SetXY($gx+29,$y+1.2); $this->Cell(16,4,texto_pdf('Alcance'),0,0,'L');
    }

    public function graficaDona($items, $x, $y, $w, $h)
    {
        $this->SetFillColor(255,255,255); $this->SetDrawColor(228,231,235); $this->Rect($x,$y,$w,$h,'DF');
        $total = 0; foreach ($items as $it) $total += (int)$it['total'];
        $cx = $x + 38; $cy = $y + ($h/2) + 2; $r = 24; $rIn = 14;
        $map = ['alcanzado'=>[11,110,59],'en_proceso'=>[143,163,154],'no_iniciado'=>[213,220,226]];
        if ($total <= 0) {
            $this->SetDrawColor(228,231,235); $this->SetLineWidth(4);
            $this->Ellipse($cx,$cy,$r,$r,'D'); $this->SetLineWidth(0.2);
            $this->SetFont('Arial','',7); $this->SetTextColor(123,135,148);
            $this->SetXY($cx-12,$cy-3); $this->Cell(24,6,texto_pdf('Sin datos'),0,0,'C');
        } else {
            // Aproximación de dona con sectores (polígonos) para FPDF.
            $start = -M_PI/2;
            foreach ($items as $it) {
                $val = (int)$it['total']; if ($val <= 0) continue;
                $frac = $val/$total; $ang = $frac * 2 * M_PI;
                $color = isset($map[$it['estado']]) ? $map[$it['estado']] : [200,200,200];
                $this->SetFillColor($color[0],$color[1],$color[2]);
                $this->Sector($cx,$cy,$r,$start,$start+$ang,'F');
                $start += $ang;
            }
            // agujero
            $this->SetFillColor(255,255,255);
            $this->Ellipse($cx,$cy,$rIn,$rIn,'F');
            $this->SetFont('Arial','B',12); $this->SetTextColor(27,36,48);
            $this->SetXY($cx-12,$cy-5); $this->Cell(24,6,(string)$total,0,0,'C');
            $this->SetFont('Arial','',5.5); $this->SetTextColor(123,135,148);
            $this->SetXY($cx-12,$cy+1); $this->Cell(24,4,texto_pdf('EVAL.'),0,0,'C');
        }
        // leyenda
        $lx = $x + 82; $ly = $y + 14;
        foreach ($items as $it) {
            $color = isset($map[$it['estado']]) ? $map[$it['estado']] : [200,200,200];
            $this->SetFillColor($color[0],$color[1],$color[2]);
            $this->Rect($lx, $ly, 3.5, 3.5, 'F');
            $this->SetFont('Arial','B',7.5); $this->SetTextColor(27,36,48);
            $this->SetXY($lx+5, $ly-0.5); $this->Cell(45,4,texto_pdf($it['etiqueta']),0,0,'L');
            $this->SetFont('Arial','',7); $this->SetTextColor(82,96,109);
            $this->SetXY($lx+5, $ly+3.8); $this->Cell(45,4,texto_pdf($it['total'] . ' (' . number_format((float)$it['porcentaje'],1) . '%)'),0,0,'L');
            $ly += 16;
        }
    }

    public function Sector($xc, $yc, $r, $a, $b, $style='FD', $cw=true, $o=90)
    {
        $d0 = $a; $d1 = $b;
        if ($cw) { $d = $b; $b = $o - $a; $a = $o - $d; } else { $b += $o; $a += $o; }
        $a = ($a%360)+360; $b = ($b%360)+360;
        if ($a > $b) $b += 360;
        $b = $b/360*2*M_PI; $a = $a/360*2*M_PI;
        $d = $b-$a; if ($d == 0) $d = 2*M_PI;
        $k = $this->k; $hp = $this->h;
        $MyArc = 4/3*(1-cos($d/2))/sin($d/2);
        $this->_out(sprintf('%.2F %.2F m', ($xc)*$k, ($hp-$yc)*$k));
        $this->_out(sprintf('%.2F %.2F l', ($xc+$r*cos($a))*$k, ($hp-($yc-$r*sin($a)))*$k));
        for ($i=1; $i<=ceil($d/(M_PI/2)); $i++) {
            $a2 = $a + $d/$i;
            $x1 = $xc+$r*cos($a)+$MyArc*$r*cos($a-M_PI/2);
            $y1 = $yc-$r*sin($a)-$MyArc*$r*sin($a-M_PI/2);
            $x2 = $xc+$r*cos($a2)-$MyArc*$r*cos($a2-M_PI/2);
            $y2 = $yc-$r*sin($a2)+$MyArc*$r*sin($a2-M_PI/2);
            $xe = $xc+$r*cos($a2);
            $ye = $yc-$r*sin($a2);
            $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x1*$k, ($hp-$y1)*$k, $x2*$k, ($hp-$y2)*$k, $xe*$k, ($hp-$ye)*$k));
            $a = $a2;
        }
        $op = ($style=='F') ? 'f' : (($style=='FD'||$style=='DF') ? 'b' : 's');
        $this->_out($op);
    }

    public function DashedLine($x1, $y1, $x2, $y2, $dash=2, $gap=2)
    {
        $dist = sqrt(pow($x2-$x1,2) + pow($y2-$y1,2));
        if ($dist == 0) return;
        $nx = ($x2-$x1)/$dist; $ny = ($y2-$y1)/$dist;
        $pos = 0; $draw = true;
        while ($pos < $dist) {
            $len = $draw ? $dash : $gap;
            $end = min($pos + $len, $dist);
            if ($draw) $this->Line($x1+$nx*$pos, $y1+$ny*$pos, $x1+$nx*$end, $y1+$ny*$end);
            $pos = $end; $draw = !$draw;
        }
    }

    public function Ellipse($x, $y, $rx, $ry, $style='D')
    {
        $op = ($style=='F') ? 'f' : (($style=='FD'||$style=='DF') ? 'B' : 'S');
        $lx=4/3*(M_SQRT2-1)*$rx; $ly=4/3*(M_SQRT2-1)*$ry;
        $k=$this->k; $h=$this->h;
        $this->_out(sprintf('%.2F %.2F m', ($x+$rx)*$k, ($h-$y)*$k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', ($x+$rx)*$k, ($h-($y-$ly))*$k, ($x+$lx)*$k, ($h-($y-$ry))*$k, $x*$k, ($h-($y-$ry))*$k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', ($x-$lx)*$k, ($h-($y-$ry))*$k, ($x-$rx)*$k, ($h-($y-$ly))*$k, ($x-$rx)*$k, ($h-$y)*$k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', ($x-$rx)*$k, ($h-($y+$ly))*$k, ($x-$lx)*$k, ($h-($y+$ry))*$k, $x*$k, ($h-($y+$ry))*$k));
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', ($x+$lx)*$k, ($h-($y+$ry))*$k, ($x+$rx)*$k, ($h-($y+$ly))*$k, ($x+$rx)*$k, ($h-$y)*$k));
        $this->_out($op);
    }
}
