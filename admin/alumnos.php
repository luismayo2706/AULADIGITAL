<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$periodo = periodo_actual();
$materias = materias_listar(true);
$grupos = grupos_disponibles();

$filtros = [
    'q'       => trim((string)($_GET['q'] ?? '')),
    'materia' => (string)($_GET['materia'] ?? ''),
    'grupo'   => trim((string)($_GET['grupo'] ?? '')),
    'estado'  => (string)($_GET['estado'] ?? ''),
];
$orden = (string)($_GET['orden'] ?? 'avance_desc');
$permitidosOrden = ['avance_desc', 'avance_asc', 'alcance_desc', 'nombre'];
if (!in_array($orden, $permitidosOrden, true)) {
    $orden = 'avance_desc';
}

$alumnos = ordenar_alumnos(listar_alumnos($filtros, $periodo), $orden);
$total = count($alumnos);
$conteo = ['avanzado' => 0, 'proceso' => 0, 'apoyo' => 0];
foreach ($alumnos as $a) { if (isset($conteo[$a['estado_clave']])) $conteo[$a['estado_clave']]++; }

$queryExport = http_build_query(array_filter([
    'reporte' => 'alumnos',
    'periodo' => $periodo,
    'q' => $filtros['q'],
    'materia' => $filtros['materia'],
    'grupo' => $filtros['grupo'],
    'estado' => $filtros['estado'],
    'orden' => $orden,
], function ($v) { return $v !== '' && $v !== null; }));

$titulo = 'Alumnos · Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = 'alumnos';
$encabezado = 'Alumnos';
$breadcrumbs = [['etiqueta' => 'Alumnos']];
require RAIZ . '/app/Views/admin_layout_top.php';
?>

        <div class="separador-seccion">
          <div>
            <h2>Seguimiento de alumnos</h2>
            <p>Consulta el avance individual, filtra por materia o grupo y exporta el listado<?= $periodo ? ' (corte ' . e(periodo_etiqueta($periodo)) . ')' : '' ?>.</p>
          </div>
          <div class="panel__acciones">
            <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/exportar.php?' . $queryExport . '&formato=xlsx')) ?>"><?= icono('descargar') ?> Excel</a>
            <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?' . $queryExport . '&formato=pdf')) ?>"><?= icono('documento') ?> PDF</a>
          </div>
        </div>

        <section class="kpi-grid" style="margin-bottom:20px">
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Resultados</div><span class="kpi__icono kpi__icono--verde"><?= icono('usuarios') ?></span></div><div class="kpi__valor"><?= $total ?></div><div class="kpi__meta">alumnos en la vista actual</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Avanzado</div><span class="kpi__icono kpi__icono--verde"><?= icono('medalla') ?></span></div><div class="kpi__valor kpi__valor--verde"><?= $conteo['avanzado'] ?></div><div class="kpi__meta">avance igual o mayor a 80%</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">En proceso</div><span class="kpi__icono kpi__icono--gris"><?= icono('tendencia') ?></span></div><div class="kpi__valor"><?= $conteo['proceso'] ?></div><div class="kpi__meta">avance entre 60% y 79%</div></article>
          <article class="kpi"><div class="kpi__top"><div class="kpi__label">Requiere apoyo</div><span class="kpi__icono kpi__icono--oscuro"><?= icono('alerta') ?></span></div><div class="kpi__valor"><?= $conteo['apoyo'] ?></div><div class="kpi__meta">avance menor a 60%</div></article>
        </section>

        <section class="panel" style="margin-bottom:20px">
          <div class="panel__cab">
            <div>
              <h2 class="panel__titulo">Filtros</h2>
              <p class="panel__sub">Busca por nombre, matrícula, CURP o usuario. Los filtros también aplican a la exportación.</p>
            </div>
          </div>
          <div class="panel__cuerpo">
            <form method="get" action="<?= e(url('admin/alumnos.php')) ?>" class="filtros">
              <div class="campo campo--buscar">
                <label for="q">Buscar alumno</label>
                <div class="campo-icono">
                  <?= icono('buscar') ?>
                  <input class="control" type="search" id="q" name="q" value="<?= e($filtros['q']) ?>" placeholder="Nombre, matrícula, CURP o usuario">
                </div>
              </div>
              <div class="campo">
                <label for="materia">Materia</label>
                <select class="control" id="materia" name="materia">
                  <option value="">Todas las materias</option>
                  <?php foreach ($materias as $m): ?>
                    <option value="<?= (int)$m['id'] ?>"<?= (string)$filtros['materia'] === (string)$m['id'] ? ' selected' : '' ?>><?= e($m['nombre']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="campo">
                <label for="grupo">Grupo</label>
                <select class="control" id="grupo" name="grupo">
                  <option value="">Todos los grupos</option>
                  <?php foreach ($grupos as $g): ?>
                    <option value="<?= e($g) ?>"<?= $filtros['grupo'] === (string)$g ? ' selected' : '' ?>><?= e($g) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="campo">
                <label for="estado">Estado</label>
                <select class="control" id="estado" name="estado">
                  <option value="">Todos</option>
                  <option value="avanzado"<?= $filtros['estado'] === 'avanzado' ? ' selected' : '' ?>>Avanzado</option>
                  <option value="proceso"<?= $filtros['estado'] === 'proceso' ? ' selected' : '' ?>>En proceso</option>
                  <option value="apoyo"<?= $filtros['estado'] === 'apoyo' ? ' selected' : '' ?>>Requiere apoyo</option>
                </select>
              </div>
              <div class="campo">
                <label for="orden">Orden</label>
                <select class="control" id="orden" name="orden">
                  <option value="avance_desc"<?= $orden === 'avance_desc' ? ' selected' : '' ?>>Mayor avance</option>
                  <option value="avance_asc"<?= $orden === 'avance_asc' ? ' selected' : '' ?>>Menor avance</option>
                  <option value="alcance_desc"<?= $orden === 'alcance_desc' ? ' selected' : '' ?>>Mayor alcance</option>
                  <option value="nombre"<?= $orden === 'nombre' ? ' selected' : '' ?>>Nombre (A-Z)</option>
                </select>
              </div>
              <div class="campo campo--accion">
                <label>&nbsp;</label>
                <button class="btn btn--primario" type="submit"><?= icono('filtro') ?> Aplicar</button>
              </div>
              <div class="campo campo--accion">
                <label>&nbsp;</label>
                <a class="btn btn--contorno" href="<?= e(url('admin/alumnos.php')) ?>">Limpiar</a>
              </div>
            </form>
          </div>
        </section>

        <section class="panel">
          <div class="panel__cab">
            <div>
              <h2 class="panel__titulo">Listado de alumnos</h2>
              <p class="panel__sub"><?= $total ?> alumno<?= $total === 1 ? '' : 's' ?> encontrado<?= $total === 1 ? '' : 's' ?>.</p>
            </div>
          </div>
          <div class="panel__cuerpo panel__cuerpo--sin-pad">
            <div class="tabla-wrap">
              <table class="tabla">
                <thead>
                  <tr>
                    <th>Alumno</th>
                    <th>Matrícula</th>
                    <th>CURP</th>
                    <th>Grupo</th>
                    <th>Avance</th>
                    <th class="num">Alcance</th>
                    <th>Estado</th>
                    <th class="col-compacta">Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($alumnos as $a): ?>
                    <tr>
                      <td>
                        <div style="font-weight:700;color:var(--gris-900)"><?= e($a['nombre_lista']) ?></div>
                        <div style="font-size:12px;color:var(--gris-500)"><span class="mono"><?= e($a['usuario']) ?></span><?= $a['es_demo'] ? ' · <span class="pill pill--demo">Demo</span>' : '' ?></div>
                      </td>
                      <td class="mono" style="font-size:12.5px"><?= e($a['matricula'] ?: '—') ?></td>
                      <td class="mono" style="font-size:11.5px;color:var(--gris-600)"><?= e($a['curp'] ?: '—') ?></td>
                      <td><?= e($a['grupos']) ?></td>
                      <td>
                        <div class="progreso-celda">
                          <div class="barra"><span style="width:<?= e(number_format(max(0,min(100,$a['avance'])),1,'.','')) ?>%"></span></div>
                          <strong><?= e(pct($a['avance'])) ?></strong>
                        </div>
                      </td>
                      <td class="num" style="font-weight:700;color:var(--gris-700)"><?= e(pct($a['alcance'])) ?></td>
                      <td><span class="pill pill--<?= e($a['estado_clase']) ?>"><?= e($a['estado_etiqueta']) ?></span></td>
                      <td><a class="btn btn--contorno btn--sm" href="<?= e(url('admin/alumno.php?id=' . (int)$a['id'])) ?>">Ver</a></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (!$alumnos): ?>
                    <tr><td colspan="8"><div class="vacio" style="padding:34px"><span class="vacio__icono"><?= icono('buscar') ?></span><h3>No se encontraron alumnos</h3><p>Prueba con otro filtro o limpia la búsqueda.</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>

<?php require RAIZ . '/app/Views/admin_layout_bottom.php'; ?>
