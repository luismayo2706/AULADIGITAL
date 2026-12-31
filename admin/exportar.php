<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$reporte = isset($_GET['reporte']) ? (string)$_GET['reporte'] : 'general';
$formato = isset($_GET['formato']) ? strtolower((string)$_GET['formato']) : 'pdf';
if (!in_array($formato, ['pdf', 'xlsx'], true)) $formato = 'pdf';

$periodo = isset($_GET['periodo']) && $_GET['periodo'] !== '' ? (string)$_GET['periodo'] : periodo_actual();
$periodoEtiqueta = $periodo ? periodo_etiqueta($periodo) : 'Sin periodo';

function nombre_archivo($base, $ext)
{
    $base = normalizar_ascii($base);
    $base = str_replace(' ', '_', $base);
    $base = preg_replace('/[^a-z0-9_\-]/', '', $base);
    if ($base === '') $base = 'reporte';
    return $base . '_' . date('Ymd_His') . '.' . $ext;
}

function filtros_alumnos_desde_get()
{
    return [
        'q' => trim((string)($_GET['q'] ?? '')),
        'materia' => (string)($_GET['materia'] ?? ''),
        'grupo' => trim((string)($_GET['grupo'] ?? '')),
        'estado' => (string)($_GET['estado'] ?? ''),
    ];
}

if ($formato === 'xlsx') {
    require_once RAIZ . '/app/ReporteXlsx.php';
    $xlsx = new ReporteXlsx();

    if ($reporte === 'alumnos') {
        $filtros = filtros_alumnos_desde_get();
        $orden = (string)($_GET['orden'] ?? 'avance_desc');
        $alumnos = ordenar_alumnos(listar_alumnos($filtros, $periodo), $orden);
        $rows = [];
        foreach ($alumnos as $a) {
            $rows[] = [
                $a['apellido_paterno'],
                $a['apellido_materno'],
                $a['nombres'],
                $a['matricula'],
                $a['curp'],
                $a['usuario'],
                $a['grupos'],
                round((float)$a['avance'], 1),
                round((float)$a['alcance'], 1),
                $a['estado_etiqueta'],
                $a['es_demo'] ? 'SI' : 'NO',
                fecha_hora($a['ultimo_acceso']),
            ];
        }
        $xlsx->agregarHoja('Alumnos', ['Apellido paterno', 'Apellido materno', 'Nombre(s)', 'Matrícula', 'CURP', 'Usuario', 'Grupo(s)', 'Avance %', 'Alcance %', 'Estado', 'Demo', 'Último acceso'], $rows, [18, 18, 22, 14, 24, 20, 12, 10, 10, 14, 8, 18]);
        $xlsx->descargar(nombre_archivo('alumnos_aula_galeana', 'xlsx'));
    }

    if ($reporte === 'metas') {
        $metas = metas_resumen($periodo);
        $rows = [];
        foreach ($metas as $m) {
            $rows[] = [$m['materia_clave'], $m['materia'], $m['titulo'], $m['descripcion'], (int)$m['evaluados'], round((float)$m['avance'], 1), round((float)$m['alcance'], 1), (int)$m['alcanzados']];
        }
        $xlsx->agregarHoja('Metas', ['Clave', 'Materia', 'Meta', 'Descripción', 'Evaluados', 'Avance %', 'Alcance %', 'Alcanzados'], $rows, [10, 24, 34, 34, 10, 10, 10, 12]);
        $xlsx->descargar(nombre_archivo('metas_aula_galeana', 'xlsx'));
    }

    if ($reporte === 'materia') {
        $id = (int)($_GET['id'] ?? 0);
        $materia = $id > 0 ? materia_obtener($id) : null;
        if (!$materia) { flash_set('error', 'Selecciona una materia válida.'); redirect('admin/reportes.php'); }
        $metas = metas_resumen($periodo, $id);
        $evol = materia_evolucion($id);
        $alumnos = ordenar_alumnos(listar_alumnos(['materia' => $id], $periodo), 'avance_desc');
        $rowsM = [];
        foreach ($metas as $m) {
            $rowsM[] = [$m['titulo'], $m['descripcion'], (int)$m['evaluados'], round((float)$m['avance'], 1), round((float)$m['alcance'], 1), (int)$m['alcanzados']];
        }
        $xlsx->agregarHoja('Metas', ['Meta', 'Descripción', 'Evaluados', 'Avance %', 'Alcance %', 'Alcanzados'], $rowsM, [38, 40, 10, 10, 10, 12]);
        $rowsA = [];
        foreach ($alumnos as $a) {
            $rowsA[] = [$a['nombre_lista'], $a['matricula'], $a['grupos'], round((float)$a['avance'], 1), round((float)$a['alcance'], 1), $a['estado_etiqueta']];
        }
        $xlsx->agregarHoja('Alumnos', ['Alumno', 'Matrícula', 'Grupo', 'Avance %', 'Alcance %', 'Estado'], $rowsA, [34, 14, 10, 10, 10, 16]);
        $rowsE = [];
        foreach ($evol as $e) { $rowsE[] = [periodo_etiqueta($e['periodo']), round((float)$e['avance'], 1), round((float)$e['alcance'], 1)]; }
        $xlsx->agregarHoja('Evolucion', ['Periodo', 'Avance %', 'Alcance %'], $rowsE, [22, 12, 12]);
        $xlsx->descargar(nombre_archivo('materia_' . $materia['clave'], 'xlsx'));
    }

    if ($reporte === 'alumno') {
        $id = (int)($_GET['id'] ?? 0);
        $al = $id > 0 ? alumno_detalle($id, $periodo) : null;
        if (!$al) { flash_set('error', 'Alumno no encontrado.'); redirect('admin/alumnos.php'); }
        $metas = alumno_metas($id, $periodo);
        $rows = [];
        foreach ($metas as $m) {
            $rows[] = [$m['materia_clave'], $m['materia'], $m['titulo'], $m['porcentaje'] !== null ? round((float)$m['porcentaje'], 1) : '', $m['estado'] === 'sin_registro' ? 'SIN REGISTRO' : etiqueta_estado($m['estado']), $m['periodo'] ? periodo_etiqueta($m['periodo']) : ''];
        }
        $xlsx->agregarHoja('Metas alumno', ['Clave', 'Materia', 'Meta', 'Avance %', 'Estado', 'Periodo'], $rows, [10, 24, 36, 10, 16, 18]);
        $evol = alumno_evolucion($id);
        $rowsE = [];
        foreach ($evol as $e) { $rowsE[] = [periodo_etiqueta($e['periodo']), round((float)$e['avance'], 1), round((float)$e['alcance'], 1)]; }
        $xlsx->agregarHoja('Evolucion', ['Periodo', 'Avance %', 'Alcance %'], $rowsE, [22, 12, 12]);
        $xlsx->descargar(nombre_archivo('alumno_' . $al['matricula'], 'xlsx'));
    }

    // General (default)
    $kpis = kpis_generales($periodo);
    $materias = resumen_materias($periodo);
    $alumnos = ordenar_alumnos(listar_alumnos([], $periodo), 'avance_desc');
    $metas = metas_resumen($periodo);
    $evol = evolucion_periodos();
    $rowsK = [
        ['Alumnos registrados', (int)$kpis['alumnos']],
        ['Avance general (%)', round((float)$kpis['avance'], 1)],
        ['Alcance (%)', round((float)$kpis['alcance'], 1)],
        ['Materias activas', (int)$kpis['materias']],
        ['Metas activas', (int)$kpis['metas']],
        ['Evaluaciones del periodo', (int)$kpis['evaluadas']],
        ['Periodo', $periodoEtiqueta],
    ];
    $xlsx->agregarHoja('Resumen', ['Indicador', 'Valor'], $rowsK, [34, 20]);
    $rowsM = [];
    foreach ($materias as $m) { $rowsM[] = [$m['clave'], $m['nombre'], $m['semestre'], (int)$m['alumnos'], round((float)$m['avance'], 1), round((float)$m['alcance'], 1)]; }
    $xlsx->agregarHoja('Materias', ['Clave', 'Materia', 'Semestre', 'Alumnos', 'Avance %', 'Alcance %'], $rowsM, [10, 28, 18, 10, 10, 10]);
    $rowsA = [];
    foreach ($alumnos as $a) { $rowsA[] = [$a['nombre_lista'], $a['matricula'], $a['usuario'], $a['grupos'], round((float)$a['avance'], 1), round((float)$a['alcance'], 1), $a['estado_etiqueta']]; }
    $xlsx->agregarHoja('Alumnos', ['Alumno', 'Matrícula', 'Usuario', 'Grupo', 'Avance %', 'Alcance %', 'Estado'], $rowsA, [34, 14, 20, 10, 10, 10, 16]);
    $rowsMt = [];
    foreach ($metas as $m) { $rowsMt[] = [$m['materia_clave'], $m['materia'], $m['titulo'], (int)$m['evaluados'], round((float)$m['avance'], 1), round((float)$m['alcance'], 1)]; }
    $xlsx->agregarHoja('Metas', ['Clave', 'Materia', 'Meta', 'Evaluados', 'Avance %', 'Alcance %'], $rowsMt, [10, 24, 38, 10, 10, 10]);
    $rowsE = [];
    foreach ($evol as $e) { $rowsE[] = [periodo_etiqueta($e['periodo']), round((float)$e['avance'], 1), round((float)$e['alcance'], 1)]; }
    $xlsx->agregarHoja('Evolucion', ['Periodo', 'Avance %', 'Alcance %'], $rowsE, [22, 12, 12]);
    $xlsx->descargar(nombre_archivo('reporte_general_aula_galeana', 'xlsx'));
}

// ===================== PDF =====================
require_once RAIZ . '/app/ReportePdf.php';

function pdf_nuevo($titulo, $subtitulo, $periodoEtiqueta)
{
    $pdf = new ReportePdf();
    $pdf->tituloReporte = $titulo;
    $pdf->subtituloReporte = $subtitulo;
    $pdf->periodoEtiqueta = $periodoEtiqueta;
    $pdf->configurarFuente();
    $pdf->AddPage();
    $pdf->SetFont('Arial', '', 9);
    return $pdf;
}

if ($reporte === 'alumnos') {
    $filtros = filtros_alumnos_desde_get();
    $orden = (string)($_GET['orden'] ?? 'avance_desc');
    $alumnos = ordenar_alumnos(listar_alumnos($filtros, $periodo), $orden);
    $pdf = pdf_nuevo('Reporte de alumnos', 'Listado de alumnos con avance, alcance y estado de seguimiento.', $periodoEtiqueta);
    $total = count($alumnos);
    $av = 0; $al = 0; foreach ($alumnos as $a) { $av += (float)$a['avance']; $al += (float)$a['alcance']; }
    $pdf->kpis([
        ['label' => 'Alumnos', 'valor' => (string)$total, 'nota' => 'En este reporte'],
        ['label' => 'Avance promedio', 'valor' => pct($total ? $av/$total : 0), 'nota' => 'Promedio del listado'],
        ['label' => 'Alcance promedio', 'valor' => pct($total ? $al/$total : 0), 'nota' => 'Metas alcanzadas'],
        ['label' => 'Periodo', 'valor' => $periodo ? periodo_corto($periodo) : 'N/A', 'nota' => $periodoEtiqueta],
    ]);
    $pdf->seccion('Listado de alumnos', 'Detalle individual por alumno.');
    $rows = [];
    foreach ($alumnos as $a) {
        $rows[] = [$a['nombre_lista'], $a['matricula'] ?: '-', $a['grupos'], pct($a['avance']), pct($a['alcance']), $a['estado_etiqueta']];
    }
    $pdf->tabla(['Alumno', 'Matrícula', 'Grupo', 'Avance', 'Alcance', 'Estado'], $rows, [62, 24, 18, 20, 20, 42], ['L','L','C','R','R','L']);
    $pdf->Output('I', nombre_archivo('alumnos_aula_galeana', 'pdf'));
    exit;
}

if ($reporte === 'metas') {
    $metas = metas_resumen($periodo);
    $materias = resumen_materias($periodo);
    $pdf = pdf_nuevo('Reporte de metas y alcances', 'Detalle de metas de aprendizaje por materia.', $periodoEtiqueta);
    $pdf->kpis([
        ['label' => 'Materias', 'valor' => (string)count($materias), 'nota' => 'Materias activas'],
        ['label' => 'Metas', 'valor' => (string)count($metas), 'nota' => 'Metas activas'],
        ['label' => 'Avance promedio', 'valor' => pct($metas ? array_sum(array_column($metas,'avance'))/count($metas) : 0), 'nota' => 'Promedio de metas'],
        ['label' => 'Periodo', 'valor' => $periodo ? periodo_corto($periodo) : 'N/A', 'nota' => $periodoEtiqueta],
    ]);
    $pdf->seccion('Metas por materia', 'Avance y alcance de cada meta de aprendizaje.');
    $rows = [];
    foreach ($metas as $m) {
        $rows[] = [$m['materia'], $m['titulo'], (string)$m['evaluados'], pct($m['avance']), pct($m['alcance'])];
    }
    $pdf->tabla(['Materia', 'Meta', 'Eval.', 'Avance', 'Alcance'], $rows, [44, 78, 14, 25, 25], ['L','L','C','R','R']);
    $pdf->Output('I', nombre_archivo('metas_aula_galeana', 'pdf'));
    exit;
}

if ($reporte === 'materia') {
    $id = (int)($_GET['id'] ?? 0);
    $materia = $id > 0 ? materia_obtener($id) : null;
    if (!$materia) { flash_set('error', 'Selecciona una materia válida.'); redirect('admin/reportes.php'); }
    $metas = metas_resumen($periodo, $id);
    $alumnos = ordenar_alumnos(listar_alumnos(['materia' => $id], $periodo), 'avance_desc');
    $evol = materia_evolucion($id);
    $resumen = null; foreach (resumen_materias($periodo) as $r) { if ((int)$r['id'] === $id) { $resumen = $r; break; } }
    $pdf = pdf_nuevo('Reporte por materia', $materia['nombre'] . ' (' . $materia['clave'] . ')', $periodoEtiqueta);
    $pdf->kpis([
        ['label' => 'Alumnos', 'valor' => (string)($resumen ? $resumen['alumnos'] : count($alumnos)), 'nota' => 'Inscritos'],
        ['label' => 'Avance', 'valor' => pct($resumen ? $resumen['avance'] : 0), 'nota' => 'Promedio de la materia'],
        ['label' => 'Alcance', 'valor' => pct($resumen ? $resumen['alcance'] : 0), 'nota' => 'Metas alcanzadas'],
        ['label' => 'Metas', 'valor' => (string)count($metas), 'nota' => 'Metas activas'],
    ]);
    $pdf->seccion('Evolución de la materia', 'Avance y alcance por periodo.');
    $pdf->graficaLineas($evol, 15, $pdf->GetY(), 186, 52);
    $pdf->SetY($pdf->GetY() + 56);
    $pdf->seccion('Metas de aprendizaje', 'Detalle de metas evaluadas en el periodo.');
    $rows = [];
    foreach ($metas as $m) { $rows[] = [$m['titulo'], (string)$m['evaluados'], pct($m['avance']), pct($m['alcance'])]; }
    $pdf->tabla(['Meta', 'Evaluados', 'Avance', 'Alcance'], $rows, [106, 20, 30, 30], ['L','C','R','R']);
    $pdf->seccion('Alumnos de la materia', 'Avance individual en esta materia.');
    $rowsA = [];
    foreach ($alumnos as $a) { $rowsA[] = [$a['nombre_lista'], $a['matricula'] ?: '-', pct($a['avance']), pct($a['alcance']), $a['estado_etiqueta']]; }
    $pdf->tabla(['Alumno', 'Matrícula', 'Avance', 'Alcance', 'Estado'], $rowsA, [72, 28, 24, 24, 38], ['L','L','R','R','L']);
    $pdf->Output('I', nombre_archivo('materia_' . $materia['clave'], 'pdf'));
    exit;
}

if ($reporte === 'alumno') {
    $id = (int)($_GET['id'] ?? 0);
    $alumno = $id > 0 ? alumno_detalle($id, $periodo) : null;
    if (!$alumno) { flash_set('error', 'Alumno no encontrado.'); redirect('admin/alumnos.php'); }
    $materias = alumno_materias($id, $periodo);
    $metas = alumno_metas($id, $periodo);
    $evol = alumno_evolucion($id);
    $pdf = pdf_nuevo('Ficha de seguimiento del alumno', nombre_completo($alumno), $periodoEtiqueta);
    $pdf->kpis([
        ['label' => 'Avance general', 'valor' => pct($alumno['avance']), 'nota' => $alumno['estado_etiqueta']],
        ['label' => 'Alcance', 'valor' => pct($alumno['alcance']), 'nota' => 'Metas alcanzadas'],
        ['label' => 'Evaluaciones', 'valor' => (string)$alumno['evaluadas'], 'nota' => 'En el periodo'],
        ['label' => 'Grupo', 'valor' => $alumno['grupos'] ?: '-', 'nota' => $alumno['matricula'] ?: 'Sin matrícula'],
    ]);
    $pdf->seccion('Datos del alumno');
    $pdf->tabla(['Campo', 'Valor', 'Campo', 'Valor'], [
        ['Nombre completo', nombre_completo($alumno), 'Matrícula', $alumno['matricula'] ?: '-'],
        ['CURP', $alumno['curp'] ?: '-', 'Usuario', $alumno['usuario']],
        ['Grupo(s)', $alumno['grupos'] ?: 'Por asignar', 'Último acceso', fecha_hora($alumno['ultimo_acceso'])],
    ], [34, 59, 34, 59], ['L','L','L','L']);
    $pdf->seccion('Evolución del alumno', 'Avance y alcance por periodo.');
    $pdf->graficaLineas($evol, 15, $pdf->GetY(), 186, 50);
    $pdf->SetY($pdf->GetY() + 54);
    $pdf->seccion('Avance por materia');
    $rowsM = [];
    foreach ($materias as $m) { $rowsM[] = [$m['nombre'], $m['grupo'] ?: '-', pct($m['avance']), pct($m['alcance'])]; }
    $pdf->tabla(['Materia', 'Grupo', 'Avance', 'Alcance'], $rowsM, [86, 30, 35, 35], ['L','C','R','R']);
    $pdf->seccion('Detalle de metas');
    $rowsMt = [];
    foreach ($metas as $m) {
        $estado = $m['estado'] === 'sin_registro' ? 'Sin registro' : etiqueta_estado($m['estado']);
        $rowsMt[] = [$m['materia_clave'] . ' - ' . $m['materia'], $m['titulo'], $m['porcentaje'] !== null ? pct($m['porcentaje']) : '-', $estado];
    }
    $pdf->tabla(['Materia', 'Meta', 'Avance', 'Estado'], $rowsMt, [56, 70, 20, 40], ['L','L','R','L']);
    $pdf->Output('I', nombre_archivo('alumno_' . ($alumno['matricula'] ?: $alumno['usuario']), 'pdf'));
    exit;
}

// General
$kpis = kpis_generales($periodo);
$materias = resumen_materias($periodo);
$alumnos = ordenar_alumnos(listar_alumnos([], $periodo), 'avance_desc');
$metas = metas_resumen($periodo);
$evol = evolucion_periodos();
$dist = distribucion_estados($periodo);

$pdf = pdf_nuevo('Reporte general de seguimiento', 'Avances, alcances y metas del grupo.', $periodoEtiqueta);
$pdf->kpis([
    ['label' => 'Alumnos', 'valor' => (string)$kpis['alumnos'], 'nota' => 'Registrados activos'],
    ['label' => 'Avance general', 'valor' => pct($kpis['avance']), 'nota' => $kpis['delta_avance'] !== null ? (($kpis['delta_avance'] >= 0 ? '+' : '') . number_format($kpis['delta_avance'],1) . ' pts vs anterior') : 'Corte actual'],
    ['label' => 'Alcance', 'valor' => pct($kpis['alcance']), 'nota' => 'Metas alcanzadas'],
    ['label' => 'Materias / metas', 'valor' => $kpis['materias'] . ' / ' . $kpis['metas'], 'nota' => $kpis['evaluadas'] . ' evaluaciones'],
]);

$pdf->seccion('Evolución del grupo', 'Avance promedio y alcance por periodo de corte.');
$pdf->graficaLineas($evol, 15, $pdf->GetY(), 118, 52);
$pdf->graficaDona($dist['items'], 137, $pdf->GetY() - 0, 64, 52);
$pdf->SetY($pdf->GetY() + 56);

$pdf->seccion('Avance y alcance por materia', 'Comparativo por materia en el periodo actual.');
$pdf->graficaBarras($materias, 15, $pdf->GetY(), 186, 54);
$pdf->SetY($pdf->GetY() + 58);

$pdf->seccion('Resumen por materia');
$rowsM = [];
foreach ($materias as $m) { $rowsM[] = [$m['nombre'], (string)$m['alumnos'], pct($m['avance']), pct($m['alcance'])]; }
$pdf->tabla(['Materia', 'Alumnos', 'Avance', 'Alcance'], $rowsM, [96, 20, 35, 35], ['L','C','R','R']);

$pdf->seccion('Resumen de metas de aprendizaje');
$rowsMt = [];
foreach ($metas as $m) { $rowsMt[] = [$m['materia'], $m['titulo'], (string)$m['evaluados'], pct($m['avance']), pct($m['alcance'])]; }
$pdf->tabla(['Materia', 'Meta', 'Eval.', 'Avance', 'Alcance'], $rowsMt, [44, 78, 14, 25, 25], ['L','L','C','R','R']);

$pdf->seccion('Alumnos (seguimiento individual)', 'Listado ordenado por avance.');
$rowsA = [];
foreach ($alumnos as $a) { $rowsA[] = [$a['nombre_lista'], $a['matricula'] ?: '-', $a['grupos'], pct($a['avance']), pct($a['alcance']), $a['estado_etiqueta']]; }
$pdf->tabla(['Alumno', 'Matrícula', 'Grupo', 'Avance', 'Alcance', 'Estado'], $rowsA, [62, 24, 18, 20, 20, 42], ['L','L','C','R','R','L']);

$pdf->Output('I', nombre_archivo('reporte_general_aula_galeana', 'pdf'));
exit;
