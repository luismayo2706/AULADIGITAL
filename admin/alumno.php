<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$periodo = periodo_actual();
$alumno = $id > 0 ? alumno_detalle($id, $periodo) : null;
if (!$alumno) {
    flash_set('error', 'No se encontró el alumno solicitado.');
    redirect('admin/alumnos.php');
}

$materias = alumno_materias($id, $periodo);
$metas = alumno_metas($id, $periodo);
$evolucion = alumno_evolucion($id);
$dist = ['alcanzado' => 0, 'en_proceso' => 0, 'no_iniciado' => 0, 'sin_registro' => 0];
foreach ($metas as $m) { $k = isset($dist[$m['estado']]) ? $m['estado'] : 'sin_registro'; $dist[$k]++; }

$titulo = 'Ficha de alumno · Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = 'alumnos';
$encabezado = 'Ficha del alumno';
$breadcrumbs = [['etiqueta' => 'Alumnos', 'url' => 'admin/alumnos.php'], ['etiqueta' => nombre_completo($alumno)]];
require RAIZ . '/app/Views/admin_layout_top.php';

$nombre = nombre_completo($alumno);
?>

        <div class="separador-seccion">
          <div>
            <h2>Seguimiento individual</h2>
            <p>Detalle de avance y alcance<?= $periodo ? ' al corte de ' . e(periodo_etiqueta($periodo)) : '' ?>.</p>
          </div>
          <div class="panel__acciones">
            <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/alumnos.php')) ?>"><?= icono('flecha-izq') ?> Volver al listado</a>
            <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?reporte=alumno&id=' . (int)$alumno['id'] . '&formato=pdf')) ?>"><?= icono('descargar') ?> PDF del alumno</a>
          </div>
        </div>

        <section class="panel" style="margin-bottom:20px">
          <div class="panel__cuerpo">
            <div class="resumen-alumno">
              <div class="resumen-alumno__avatar" aria-hidden="true"><?= e(iniciales($alumno)) ?></div>
              <div>
                <h2 class="resumen-alumno__nombre"><?= e($nombre) ?></h2>
                <div class="resumen-alumno__meta">
                  <span><?= icono('credencial') ?> <span class="mono"><?= e($alumno['matricula'] ?: 'Sin matrícula') ?></span></span>
                  <span><?= icono('usuario') ?> <span class="mono"><?= e($alumno['usuario']) ?></span></span>
                  <span><?= icono('usuarios') ?> Grupo: <?= e($alumno['grupos'] ?: 'Por asignar') ?></span>
                  <span class="pill pill--<?= e($alumno['estado_clase']) ?>"><?= e($alumno['estado_etiqueta']) ?></span>
                  <?php if ($alumno['es_demo']): ?><span class="pill pill--demo">Demo</span><?php endif; ?>
                </div>
              </div>
              <div class="resumen-alumno__kpi">
                <strong><?= e(pct($alumno['avance'])) ?></strong>
                <span>Avance general</span>
              </div>
            </div>
          </div>
          <div class="perfil-grid" style="border-top:1px solid var(--gris-200)">
            <div class="perfil-dato"><span>Apellido paterno</span><strong><?= e($alumno['apellido_paterno']) ?></strong></div>
            <div class="perfil-dato"><span>Apellido materno</span><strong><?= e($alumno['apellido_materno']) ?></strong></div>
            <div class="perfil-dato"><span>Nombre(s)</span><strong><?= e($alumno['nombres']) ?></strong></div>
            <div class="perfil-dato"><span>CURP</span><strong class="mono" style="font-size:12.5px"><?= e($alumno['curp'] ?: '—') ?></strong></div>
            <div class="perfil-dato"><span>Alcance</span><strong><?= e(pct($alumno['alcance'])) ?></strong></div>
            <div class="perfil-dato"><span>Evaluaciones</span><strong><?= (int)$alumno['evaluadas'] ?></strong></div>
            <div class="perfil-dato"><span>Último acceso</span><strong><?= e(fecha_hora($alumno['ultimo_acceso'])) ?></strong></div>
            <div class="perfil-dato"><span>Registro</span><strong><?= e(fecha_corta($alumno['creado_en'])) ?></strong></div>
          </div>
        </section>

        <div class="kpi-grid" style="margin-bottom:20px">
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Avance</div><span class="kpi__icono kpi__icono--verde"><?= icono('tendencia') ?></span></div><div class="kpi__valor kpi__valor--verde"><?= e(pct($alumno['avance'])) ?></div><div class="kpi__meta">promedio del periodo</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Alcance</div><span class="kpi__icono kpi__icono--gris"><?= icono('meta') ?></span></div><div class="kpi__valor"><?= e(pct($alumno['alcance'])) ?></div><div class="kpi__meta">metas alcanzadas</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Metas alcanzadas</div><span class="kpi__icono kpi__icono--verde"><?= icono('check') ?></span></div><div class="kpi__valor"><?= (int)$dist['alcanzado'] ?></div><div class="kpi__meta">de <?= count($metas) ?> metas evaluadas</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">En proceso / no iniciadas</div><span class="kpi__icono kpi__icono--oscuro"><?= icono('reloj') ?></span></div><div class="kpi__valor" style="font-size:28px"><?= (int)$dist['en_proceso'] ?> <span style="color:var(--gris-400);font-size:20px">/</span> <?= (int)$dist['no_iniciado'] ?></div><div class="kpi__meta">metas por consolidar</div></article>
        </div>

        <div class="grid-2">
          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Avance por materia</h2>
                <p class="panel__sub">Desempeño del alumno en cada materia inscrita.</p>
              </div>
            </div>
            <div class="panel__cuerpo">
              <div class="chart-wrap"><?= Graficas::barras($materias, 760, 300, 'Avance por materia del alumno') ?></div>
            </div>
          </section>
          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Evolución del alumno</h2>
                <p class="panel__sub">Avance y alcance por periodo de corte.</p>
              </div>
            </div>
            <div class="panel__cuerpo">
              <div class="chart-wrap"><?= Graficas::lineas($evolucion, 760, 300, 'Evolución del alumno') ?></div>
            </div>
          </section>
        </div>

        <section class="panel">
          <div class="panel__cab">
            <div>
              <h2 class="panel__titulo">Detalle de metas</h2>
              <p class="panel__sub">Metas inscritas y su estado en el periodo actual.</p>
            </div>
          </div>
          <div class="panel__cuerpo panel__cuerpo--sin-pad">
            <div class="tabla-wrap">
              <table class="tabla">
                <thead><tr><th>Materia</th><th>Meta</th><th>Avance</th><th>Estado</th><th>Periodo</th></tr></thead>
                <tbody>
                  <?php foreach ($metas as $m): ?>
                    <?php
                      $pctMeta = $m['porcentaje'] !== null ? (float)$m['porcentaje'] : null;
                      $estadoMeta = $m['estado'];
                      $claseMeta = $estadoMeta === 'alcanzado' ? 'avanzado' : ($estadoMeta === 'en_proceso' ? 'proceso' : ($estadoMeta === 'no_iniciado' ? 'apoyo' : 'suave'));
                      $etqMeta = $estadoMeta === 'sin_registro' ? 'Sin registro' : etiqueta_estado($estadoMeta);
                    ?>
                    <tr>
                      <td><div style="font-weight:700;color:var(--gris-800)"><?= e($m['materia_clave']) ?></div><div style="font-size:12px;color:var(--gris-500)"><?= e($m['materia']) ?></div></td>
                      <td><div class="celda-meta__titulo"><?= e($m['titulo']) ?></div><?php if (!empty($m['descripcion'])): ?><span class="celda-meta__sub"><?= e($m['descripcion']) ?></span><?php endif; ?></td>
                      <td><div class="progreso-celda"><div class="barra"><span style="width:<?= e(number_format(max(0,min(100,(float)($pctMeta ?? 0))),1,'.','')) ?>%"></span></div><strong><?= $pctMeta !== null ? e(pct($pctMeta)) : '—' ?></strong></div></td>
                      <td><span class="pill pill--<?= e($claseMeta) ?>"><?= e($etqMeta) ?></span></td>
                      <td style="font-size:12px;color:var(--gris-500)"><?= e($m['periodo'] ? periodo_etiqueta($m['periodo']) : '—') ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (!$metas): ?>
                    <tr><td colspan="5"><div class="vacio" style="padding:28px"><p>No hay metas para mostrar.</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>

<?php require RAIZ . '/app/Views/admin_layout_bottom.php'; ?>
