<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$periodo = periodo_actual();
$kpis = kpis_generales($periodo);
$evolucion = evolucion_periodos();
$dist = distribucion_estados($periodo);
$materias = resumen_materias($periodo);
$metas = metas_resumen($periodo);
$alumnos = ordenar_alumnos(listar_alumnos([], $periodo), 'avance_desc');
$top = array_slice($alumnos, 0, 8);
$bajo = array_slice(ordenar_alumnos($alumnos, 'avance_asc'), 0, 5);

$titulo = 'Inicio · Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = 'inicio';
$encabezado = 'Panel de seguimiento';
$breadcrumbs = [['etiqueta' => 'Inicio']];
require RAIZ . '/app/Views/admin_layout_top.php';

$coloresEstado = [
    'alcanzado'   => '#0B6E3B',
    'en_proceso'  => '#8FA39A',
    'no_iniciado' => '#D5DCE2',
];
?>

        <div class="separador-seccion">
          <div>
            <h2>Resumen general</h2>
            <p>Seguimiento del grupo<?= $periodo ? ' al corte de <strong>' . e(periodo_etiqueta($periodo)) . '</strong>' : '' ?> · ciclo escolar <?= e(config('ciclo_escolar')) ?>.</p>
          </div>
          <div class="panel__acciones">
            <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/reportes.php')) ?>"><?= icono('documento') ?> Reportes</a>
            <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?reporte=general&formato=pdf')) ?>"><?= icono('descargar') ?> Exportar PDF</a>
          </div>
        </div>

        <section class="kpi-grid" aria-label="Indicadores principales">
          <article class="kpi">
            <div class="kpi__top">
              <div>
                <div class="kpi__label">Alumnos registrados</div>
              </div>
              <span class="kpi__icono kpi__icono--verde"><?= icono('usuarios') ?></span>
            </div>
            <div class="kpi__valor"><?= (int)$kpis['alumnos'] ?></div>
            <div class="kpi__meta"><?= (int)$kpis['alumnos_con_avance'] ?> con avance en el periodo actual<?= $kpis['demo'] > 0 ? ' · incluye datos de demostración' : '' ?></div>
          </article>
          <article class="kpi">
            <div class="kpi__top">
              <div class="kpi__label">Avance general</div>
              <span class="kpi__icono kpi__icono--verde"><?= icono('tendencia') ?></span>
            </div>
            <div class="kpi__valor kpi__valor--verde"><?= e(pct($kpis['avance'])) ?></div>
            <div class="kpi__meta">
              <?php if ($kpis['delta_avance'] !== null): $d = (float)$kpis['delta_avance']; ?>
                <span class="kpi__delta <?= $d >= 0 ? 'kpi__delta--sube' : 'kpi__delta--baja' ?>"><?= $d >= 0 ? '▲' : '▼' ?> <?= e(number_format(abs($d), 1)) ?> pts</span>
                <span>vs. <?= e(periodo_corto($kpis['periodo_anterior'])) ?></span>
              <?php else: ?>
                <span>Sin periodo anterior para comparar</span>
              <?php endif; ?>
            </div>
          </article>
          <article class="kpi">
            <div class="kpi__top">
              <div class="kpi__label">Alcance (metas logradas)</div>
              <span class="kpi__icono kpi__icono--gris"><?= icono('meta') ?></span>
            </div>
            <div class="kpi__valor"><?= e(pct($kpis['alcance'])) ?></div>
            <div class="kpi__meta">
              <?php if ($kpis['delta_alcance'] !== null): $d = (float)$kpis['delta_alcance']; ?>
                <span class="kpi__delta <?= $d >= 0 ? 'kpi__delta--sube' : 'kpi__delta--baja' ?>"><?= $d >= 0 ? '▲' : '▼' ?> <?= e(number_format(abs($d), 1)) ?> pts</span>
                <span>vs. <?= e(periodo_corto($kpis['periodo_anterior'])) ?></span>
              <?php else: ?>
                <span>Porcentaje de evaluaciones alcanzadas</span>
              <?php endif; ?>
            </div>
          </article>
          <article class="kpi">
            <div class="kpi__top">
              <div class="kpi__label">Materias / metas</div>
              <span class="kpi__icono kpi__icono--oscuro"><?= icono('libro') ?></span>
            </div>
            <div class="kpi__valor"><?= (int)$kpis['materias'] ?><span style="font-size:20px;color:var(--gris-400);font-weight:700"> / </span><?= (int)$kpis['metas'] ?></div>
            <div class="kpi__meta"><?= (int)$kpis['evaluadas'] ?> evaluaciones registradas en el periodo</div>
          </article>
        </section>

        <div class="grid-2">
          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Evolución del grupo</h2>
                <p class="panel__sub">Avance promedio y alcance por periodo de corte.</p>
              </div>
              <div class="leyenda">
                <span class="leyenda__item"><span class="leyenda__dot leyenda__dot--verde"></span>Avance</span>
                <span class="leyenda__item"><span class="leyenda__dot leyenda__dot--gris"></span>Alcance</span>
              </div>
            </div>
            <div class="panel__cuerpo">
              <div class="chart-wrap">
                <?= Graficas::lineas($evolucion, 760, 320, 'Evolución de avance y alcance del grupo') ?>
              </div>
            </div>
          </section>

          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Distribución de metas</h2>
                <p class="panel__sub">Estado de las evaluaciones<?= $periodo ? ' en ' . e(periodo_etiqueta($periodo)) : '' ?>.</p>
              </div>
            </div>
            <div class="panel__cuerpo">
              <div class="dona-layout">
                <div>
                  <?= Graficas::dona($dist['items'], 260, 260) ?>
                </div>
                <div class="dona-leyenda">
                  <?php foreach ($dist['items'] as $item): ?>
                    <div class="dona-leyenda__item">
                      <span class="dona-leyenda__dot" style="background:<?= e($coloresEstado[$item['estado']] ?? '#CBD2D9') ?>"></span>
                      <div class="dona-leyenda__texto">
                        <strong><?= e($item['etiqueta']) ?></strong>
                        <span><?= (int)$item['total'] ?> evaluaciones</span>
                      </div>
                      <span class="dona-leyenda__valor"><?= e(number_format((float)$item['porcentaje'], 1)) ?>%</span>
                    </div>
                  <?php endforeach; ?>
                  <div style="margin-top:8px;padding-top:14px;border-top:1px solid var(--gris-200);font-size:12px;color:var(--gris-500);line-height:1.6">
                    <strong style="color:var(--gris-800)"><?= (int)$dist['total'] ?></strong> evaluaciones totales en el periodo.
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>

        <div class="grid-2">
          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Avance por materia</h2>
                <p class="panel__sub">Comparativo de avance promedio y alcance por materia.</p>
              </div>
              <div class="leyenda">
                <span class="leyenda__item"><span class="leyenda__dot leyenda__dot--verde"></span>Avance</span>
                <span class="leyenda__item"><span class="leyenda__dot" style="background:#AAB5C0"></span>Alcance</span>
              </div>
            </div>
            <div class="panel__cuerpo">
              <div class="chart-wrap">
                <?= Graficas::barras($materias, 760, 320, 'Avance y alcance por materia') ?>
              </div>
            </div>
          </section>

          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Resumen por materia</h2>
                <p class="panel__sub">Detalle del corte actual.</p>
              </div>
              <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/materias.php')) ?>">Ver materias</a>
            </div>
            <div class="panel__cuerpo panel__cuerpo--sin-pad">
              <div class="tabla-wrap">
                <table class="tabla">
                  <thead>
                    <tr>
                      <th>Materia</th>
                      <th class="num">Alumnos</th>
                      <th>Avance</th>
                      <th class="num">Alcance</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($materias as $m): ?>
                      <tr>
                        <td>
                          <div style="font-weight:700;color:var(--gris-900)"><?= e($m['nombre']) ?></div>
                          <div style="font-size:12px;color:var(--gris-500)"><?= e($m['clave']) ?> · <?= e($m['semestre'] ?: 'Semestre por definir') ?></div>
                        </td>
                        <td class="num"><?= (int)$m['alumnos'] ?></td>
                        <td>
                          <div class="progreso-celda">
                            <div class="barra"><span style="width:<?= e(number_format(max(0,min(100,$m['avance'])),1,'.','')) ?>%"></span></div>
                            <strong><?= e(pct($m['avance'])) ?></strong>
                          </div>
                        </td>
                        <td class="num" style="font-weight:700;color:var(--gris-700)"><?= e(pct($m['alcance'])) ?></td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$materias): ?>
                      <tr><td colspan="4"><div class="vacio" style="padding:28px"><p>No hay materias activas.</p></div></td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </section>
        </div>

        <section class="panel" style="margin-bottom:22px">
          <div class="panel__cab">
            <div>
              <h2 class="panel__titulo">Alumnos con seguimiento</h2>
              <p class="panel__sub">Vista rápida del avance individual. Usa la sección Alumnos para filtrar y exportar.</p>
            </div>
            <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/alumnos.php')) ?>"><?= icono('usuarios') ?> Ver todos</a>
          </div>
          <div class="panel__cuerpo panel__cuerpo--sin-pad">
            <div class="tabla-wrap">
              <table class="tabla">
                <thead>
                  <tr>
                    <th class="col-compacta">#</th>
                    <th>Alumno</th>
                    <th>Matrícula</th>
                    <th>Grupo</th>
                    <th>Avance</th>
                    <th class="num">Alcance</th>
                    <th>Estado</th>
                    <th class="col-compacta"></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($top as $idx => $a): ?>
                    <tr>
                      <td><span class="rank <?= $idx === 0 ? 'rank--1' : '' ?>"><?= $idx + 1 ?></span></td>
                      <td>
                        <div style="font-weight:700;color:var(--gris-900)"><?= e($a['nombre_lista']) ?></div>
                        <div style="font-size:12px;color:var(--gris-500)"><span class="mono"><?= e($a['usuario']) ?></span><?= $a['es_demo'] ? ' · <span class="pill pill--demo">Demo</span>' : '' ?></div>
                      </td>
                      <td class="mono" style="font-size:12.5px"><?= e($a['matricula'] ?: '—') ?></td>
                      <td><?= e($a['grupos']) ?></td>
                      <td>
                        <div class="progreso-celda">
                          <div class="barra"><span style="width:<?= e(number_format(max(0,min(100,$a['avance'])),1,'.','')) ?>%"></span></div>
                          <strong><?= e(pct($a['avance'])) ?></strong>
                        </div>
                      </td>
                      <td class="num" style="font-weight:700;color:var(--gris-700)"><?= e(pct($a['alcance'])) ?></td>
                      <td><span class="pill pill--<?= e($a['estado_clase']) ?>"><?= e($a['estado_etiqueta']) ?></span></td>
                      <td><a class="btn btn--contorno btn--sm" href="<?= e(url('admin/alumno.php?id=' . $a['id'])) ?>">Ver</a></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php if (!$top): ?>
                    <tr><td colspan="8"><div class="vacio" style="padding:28px"><p>No hay alumnos registrados todavía.</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </section>

<?php require RAIZ . '/app/Views/admin_layout_bottom.php'; ?>
