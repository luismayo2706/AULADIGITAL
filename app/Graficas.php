<?php
/**
 * Generador de gráficas SVG (servidor) para web y PDF.
 * Paleta institucional: verde/gris/blanco. Sin dependencias externas.
 */
final class Graficas
{
    /** Formatea número para SVG/atributos. */
    private static function n($v, $d = 2)
    {
        return number_format((float)$v, $d, '.', '');
    }

    /** Paleta de series. */
    private static function colores()
    {
        return [
            'verde'    => '#0B6E3B',
            'verde2'   => '#2FA565',
            'verde3'   => '#7CCB9C',
            'gris'     => '#52606D',
            'gris2'    => '#9AA5B1',
            'gris3'    => '#CBD2D9',
            'fondo'    => '#F7F9FA',
            'linea'    => '#E4E7EB',
            'texto'    => '#52606D',
            'titulo'   => '#1B2430',
        ];
    }

    /**
     * Gráfica de líneas: evolución de avance y alcance por periodo.
     * $serie: [['corto'=>..., 'avance'=>.., 'alcance'=>..], ...]
     */
    public static function lineas(array $serie, $ancho = 760, $alto = 320, $titulo = '')
    {
        $c = self::colores();
        if (!$serie) {
            return self::vacio($ancho, $alto, 'Sin datos para mostrar la evolución.');
        }
        $m = ['l' => 58, 'r' => 24, 't' => 28, 'b' => 44];
        $iw = $ancho - $m['l'] - $m['r'];
        $ih = $alto - $m['t'] - $m['b'];
        $maxY = 100.0;
        $n = count($serie);
        $step = $n > 1 ? $iw / ($n - 1) : $iw;

        $sx = function ($i) use ($m, $step, $n, $iw) {
            return $n > 1 ? $m['l'] + ($i * $step) : $m['l'] + ($iw / 2);
        };
        $sy = function ($v) use ($m, $ih, $maxY) {
            $v = max(0, min($maxY, (float)$v));
            return $m['t'] + $ih - (($v / $maxY) * $ih);
        };

        $out = [];
        $out[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $ancho . ' ' . $alto . '" class="chart-svg" role="img" aria-label="' . e($titulo ?: 'Evolución de avance y alcance') . '">';
        $out[] = '<rect x="0" y="0" width="' . $ancho . '" height="' . $alto . '" rx="0" fill="#FFFFFF"/>';

        // Rejilla y etiquetas Y
        for ($g = 0; $g <= 5; $g++) {
            $val = $g * 20;
            $yy = $sy($val);
            $out[] = '<line x1="' . self::n($m['l']) . '" y1="' . self::n($yy) . '" x2="' . self::n($ancho - $m['r']) . '" y2="' . self::n($yy) . '" stroke="' . ($g === 0 ? '#CBD2D9' : '#EAECEF') . '" stroke-width="1"/>';
            $out[] = '<text x="' . self::n($m['l'] - 10) . '" y="' . self::n($yy + 4) . '" text-anchor="end" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">' . $val . '%</text>';
        }

        // Áreas y líneas
        $ptsAv = [];
        $ptsAl = [];
        foreach ($serie as $i => $p) {
            $ptsAv[] = self::n($sx($i)) . ',' . self::n($sy($p['avance']));
            $ptsAl[] = self::n($sx($i)) . ',' . self::n($sy($p['alcance']));
        }
        $baseY = self::n($sy(0));
        $areaAv = self::n($sx(0)) . ',' . $baseY . ' ' . implode(' ', $ptsAv) . ' ' . self::n($sx($n - 1)) . ',' . $baseY;
        $areaAl = self::n($sx(0)) . ',' . $baseY . ' ' . implode(' ', $ptsAl) . ' ' . self::n($sx($n - 1)) . ',' . $baseY;
        $out[] = '<polygon points="' . $areaAv . '" fill="' . $c['verde'] . '" fill-opacity="0.08"/>';
        $out[] = '<polygon points="' . $areaAl . '" fill="' . $c['gris'] . '" fill-opacity="0.05"/>';
        $out[] = '<polyline points="' . implode(' ', $ptsAv) . '" fill="none" stroke="' . $c['verde'] . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>';
        $out[] = '<polyline points="' . implode(' ', $ptsAl) . '" fill="none" stroke="' . $c['gris'] . '" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="7 5"/>';

        foreach ($serie as $i => $p) {
            $x = $sx($i);
            $ya = $sy($p['avance']);
            $yl = $sy($p['alcance']);
            $out[] = '<line x1="' . self::n($x) . '" y1="' . self::n($m['t']) . '" x2="' . self::n($x) . '" y2="' . self::n($m['t'] + $ih) . '" stroke="#F1F3F5" stroke-width="1"/>';
            $out[] = '<circle cx="' . self::n($x) . '" cy="' . self::n($ya) . '" r="4.5" fill="#FFFFFF" stroke="' . $c['verde'] . '" stroke-width="2.5"/>';
            $out[] = '<circle cx="' . self::n($x) . '" cy="' . self::n($yl) . '" r="3.8" fill="#FFFFFF" stroke="' . $c['gris'] . '" stroke-width="2"/>';
            $out[] = '<text x="' . self::n($x) . '" y="' . self::n($alto - 12) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">' . e($p['corto']) . '</text>';
            // valor del último punto
            if ($i === $n - 1) {
                $out[] = '<text x="' . self::n($x - 8) . '" y="' . self::n($ya - 10) . '" text-anchor="end" font-family="Arial,Helvetica,sans-serif" font-size="11" font-weight="700" fill="' . $c['verde'] . '">' . e(pct($p['avance'])) . '</text>';
                $out[] = '<text x="' . self::n($x - 8) . '" y="' . self::n($yl + 18) . '" text-anchor="end" font-family="Arial,Helvetica,sans-serif" font-size="11" font-weight="700" fill="' . $c['gris'] . '">' . e(pct($p['alcance'])) . '</text>';
            }
        }

        // Leyenda
        $lx = $m['l'] + 8;
        $ly = 14;
        $out[] = '<line x1="' . self::n($lx) . '" y1="' . self::n($ly) . '" x2="' . self::n($lx + 22) . '" y2="' . self::n($ly) . '" stroke="' . $c['verde'] . '" stroke-width="3" stroke-linecap="round"/>';
        $out[] = '<circle cx="' . self::n($lx + 11) . '" cy="' . self::n($ly) . '" r="3.5" fill="#fff" stroke="' . $c['verde'] . '" stroke-width="2"/>';
        $out[] = '<text x="' . self::n($lx + 28) . '" y="' . self::n($ly + 4) . '" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">Avance</text>';
        $out[] = '<line x1="' . self::n($lx + 90) . '" y1="' . self::n($ly) . '" x2="' . self::n($lx + 112) . '" y2="' . self::n($ly) . '" stroke="' . $c['gris'] . '" stroke-width="2.5" stroke-dasharray="6 4"/>';
        $out[] = '<circle cx="' . self::n($lx + 101) . '" cy="' . self::n($ly) . '" r="3" fill="#fff" stroke="' . $c['gris'] . '" stroke-width="2"/>';
        $out[] = '<text x="' . self::n($lx + 118) . '" y="' . self::n($ly + 4) . '" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">Alcance</text>';

        $out[] = '</svg>';
        return implode('', $out);
    }

    /**
     * Gráfica de barras agrupadas por materia (avance y alcance).
     * $items: [['nombre'=>..., 'avance'=>..., 'alcance'=>...], ...]
     */
    public static function barras(array $items, $ancho = 760, $alto = 320, $titulo = '')
    {
        $c = self::colores();
        if (!$items) {
            return self::vacio($ancho, $alto, 'Sin materias para graficar.');
        }
        $m = ['l' => 58, 'r' => 24, 't' => 28, 'b' => 56];
        $iw = $ancho - $m['l'] - $m['r'];
        $ih = $alto - $m['t'] - $m['b'];
        $n = count($items);
        $group = $iw / max(1, $n);
        $barW = min(54, $group * 0.28);
        $gap = 8;
        $out = [];
        $out[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $ancho . ' ' . $alto . '" class="chart-svg" role="img" aria-label="' . e($titulo ?: 'Avance y alcance por materia') . '">';
        $out[] = '<rect x="0" y="0" width="' . $ancho . '" height="' . $alto . '" fill="#FFFFFF"/>';

        for ($g = 0; $g <= 5; $g++) {
            $val = $g * 20;
            $yy = $m['t'] + $ih - ($val / 100 * $ih);
            $out[] = '<line x1="' . self::n($m['l']) . '" y1="' . self::n($yy) . '" x2="' . self::n($ancho - $m['r']) . '" y2="' . self::n($yy) . '" stroke="' . ($g === 0 ? '#CBD2D9' : '#EAECEF') . '" stroke-width="1"/>';
            $out[] = '<text x="' . self::n($m['l'] - 10) . '" y="' . self::n($yy + 4) . '" text-anchor="end" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">' . $val . '%</text>';
        }

        foreach ($items as $i => $it) {
            $cx = $m['l'] + ($i * $group) + ($group / 2);
            $a = max(0, min(100, (float)$it['avance']));
            $al = max(0, min(100, (float)$it['alcance']));
            $ha = ($a / 100) * $ih;
            $hl = ($al / 100) * $ih;
            $x1 = $cx - $barW - ($gap / 2);
            $x2 = $cx + ($gap / 2);
            $y1 = $m['t'] + $ih - $ha;
            $y2 = $m['t'] + $ih - $hl;
            $out[] = '<rect x="' . self::n($x1) . '" y="' . self::n($y1) . '" width="' . self::n($barW) . '" height="' . self::n(max(0, $ha)) . '" rx="6" fill="' . $c['verde'] . '"/>';
            $out[] = '<rect x="' . self::n($x2) . '" y="' . self::n($y2) . '" width="' . self::n($barW) . '" height="' . self::n(max(0, $hl)) . '" rx="6" fill="#AAB5C0"/>';
            $out[] = '<text x="' . self::n($x1 + $barW / 2) . '" y="' . self::n($y1 - 6) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="10" font-weight="700" fill="' . $c['verde'] . '">' . self::n($a, 0) . '%</text>';
            $out[] = '<text x="' . self::n($x2 + $barW / 2) . '" y="' . self::n($y2 - 6) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="10" font-weight="700" fill="#66717D">' . self::n($al, 0) . '%</text>';

            $nombre = (string)$it['nombre'];
            $nombre = mb_strlen($nombre, 'UTF-8') > 22 ? (mb_substr($nombre, 0, 20, 'UTF-8') . '...') : $nombre;
            $out[] = '<text x="' . self::n($cx) . '" y="' . self::n($alto - 20) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">' . e($nombre) . '</text>';
        }

        $lx = $m['l'] + 8; $ly = 14;
        $out[] = '<rect x="' . self::n($lx) . '" y="' . self::n($ly - 8) . '" width="12" height="12" rx="3" fill="' . $c['verde'] . '"/>';
        $out[] = '<text x="' . self::n($lx + 18) . '" y="' . self::n($ly + 2) . '" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">Avance</text>';
        $out[] = '<rect x="' . self::n($lx + 80) . '" y="' . self::n($ly - 8) . '" width="12" height="12" rx="3" fill="#AAB5C0"/>';
        $out[] = '<text x="' . self::n($lx + 98) . '" y="' . self::n($ly + 2) . '" font-family="Arial,Helvetica,sans-serif" font-size="11" fill="' . $c['texto'] . '">Alcance</text>';
        $out[] = '</svg>';
        return implode('', $out);
    }

    /**
     * Dona de distribución por estado.
     * $items: [['estado'=>..., 'etiqueta'=>..., 'total'=>..., 'porcentaje'=>...], ...]
     */
    public static function dona(array $items, $ancho = 320, $alto = 260, $centroTexto = '')
    {
        $c = self::colores();
        $total = 0;
        foreach ($items as $it) { $total += (int)$it['total']; }
        $cx = 130; $cy = 130; $r = 92; $inner = 58;
        $colores = [
            'alcanzado'   => $c['verde'],
            'en_proceso'  => '#8FA39A',
            'no_iniciado' => '#D5DCE2',
        ];
        $out = [];
        $out[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $ancho . ' ' . $alto . '" class="chart-svg" role="img" aria-label="Distribución de metas por estado" style="max-width:' . $ancho . 'px">';
        if ($total <= 0) {
            $out[] = '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="none" stroke="#E4E7EB" stroke-width="' . ($r - $inner) . '"/>';
            $out[] = '<text x="' . $cx . '" y="' . ($cy + 5) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="13" fill="#7B8794">Sin datos</text>';
            $out[] = '</svg>';
            return implode('', $out);
        }

        $start = -90.0;
        $circ = 2 * M_PI * $r;
        $anillo = $r - $inner;
        $radioMedio = $inner + ($anillo / 2);
        // Fondo
        $out[] = '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . self::n($radioMedio) . '" fill="none" stroke="#EEF1F3" stroke-width="' . self::n($anillo) . '"/>';
        $acum = 0.0;
        foreach ($items as $it) {
            $val = (int)$it['total'];
            if ($val <= 0) continue;
            $frac = $val / $total;
            $dash = $frac * $circ;
            $gap = $circ - $dash;
            $offset = $circ * (0.25 - $acum); // inicia arriba (-90deg)
            $color = isset($colores[$it['estado']]) ? $colores[$it['estado']] : '#CBD2D9';
            $out[] = '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . self::n($radioMedio) . '" fill="none" stroke="' . $color . '" stroke-width="' . self::n($anillo) . '" stroke-dasharray="' . self::n($dash) . ' ' . self::n($gap) . '" stroke-dashoffset="' . self::n($offset) . '"/>';
            $acum += $frac;
        }
        // Centro
        $out[] = '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ($inner - 2) . '" fill="#FFFFFF"/>';
        $out[] = '<text x="' . $cx . '" y="' . ($cy - 2) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="28" font-weight="700" fill="#1B2430">' . $total . '</text>';
        $out[] = '<text x="' . $cx . '" y="' . ($cy + 18) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="10" font-weight="700" letter-spacing="1" fill="#7B8794">EVALUACIONES</text>';
        $out[] = '</svg>';
        return implode('', $out);
    }

    /** Placeholder cuando no hay datos. */
    public static function vacio($ancho = 760, $alto = 260, $mensaje = 'Sin datos disponibles.')
    {
        $out = [];
        $out[] = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . (int)$ancho . ' ' . (int)$alto . '" class="chart-svg" role="img" aria-label="Sin datos">';
        $out[] = '<rect x="0" y="0" width="' . (int)$ancho . '" height="' . (int)$alto . '" fill="#FCFDFD"/>';
        $out[] = '<rect x="1" y="1" width="' . ((int)$ancho - 2) . '" height="' . ((int)$alto - 2) . '" rx="10" fill="none" stroke="#E4E7EB" stroke-dasharray="6 5"/>';
        $out[] = '<text x="' . self::n($ancho / 2) . '" y="' . self::n($alto / 2 + 4) . '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="13" fill="#7B8794">' . e($mensaje) . '</text>';
        $out[] = '</svg>';
        return implode('', $out);
    }
}
