<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$periodo = periodo_actual();
$materias = materias_listar(true);
$alumnos = ordenar_alumnos(listar_alumnos([], $periodo), 'nombre');

$titulo = 'Reportes · Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = 'reportes';
$encabezado = 'Reportes y exportaciones';
$breadcrumbs = [['etiqueta' => 'Reportes']];
require RAIZ . '/app/Views/admin_layout_top.php';
?>

        <div class="separador-seccion">
          <div>
            <h2>Centro de reportes</h2>
            <p>Genera reportes en PDF o Excel con el seguimiento de avances, alcances y metas<?= $periodo ? ' (corte ' . e(periodo_etiqueta($periodo)) . ')' : '' ?>.</p>
          </div>
        </div>

        <div class="grid-3">
          <article class="panel reporte-card">
            <div class="reporte-card__icono"><?= icono('grafica') ?></div>
            <div>
              <h3>Reporte general del grupo</h3>
              <p>Indicadores generales, evolución por periodo, distribución de metas, avance por materia y resumen ejecutivo. Ideal para presentar el seguimiento del grupo.</p>
            </div>
            <div class="reporte-card__acciones">
              <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?reporte=general&formato=pdf')) ?>"><?= icono('documento') ?> PDF</a>
              <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/exportar.php?reporte=general&formato=xlsx')) ?>"><?= icono('descargar') ?> Excel</a>
            </div>
          </article>

          <article class="panel reporte-card">
            <div class="reporte-card__icono"><?= icono('usuarios') ?></div>
            <div>
              <h3>Listado de alumnos</h3>
              <p>Listado completo con matrícula, CURP, grupo, avance, alcance y estado de seguimiento. El Excel incluye todas las columnas para trabajo administrativo.</p>
            </div>
            <div class="reporte-card__acciones">
              <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?reporte=alumnos&formato=pdf')) ?>"><?= icono('documento') ?> PDF</a>
              <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/exportar.php?reporte=alumnos&formato=xlsx')) ?>"><?= icono('descargar') ?> Excel</a>
            </div>
          </article>

          <article class="panel reporte-card">
            <div class="reporte-card__icono"><?= icono('meta') ?></div>
            <div>
              <h3>Metas y alcances</h3>
              <p>Detalle de metas por materia con porcentaje de avance, alumnos evaluados y metas alcanzadas. Útil para revisar el cumplimiento académico.</p>
            </div>
            <div class="reporte-card__acciones">
              <a class="btn btn--primario btn--sm" href="<?= e(url('admin/exportar.php?reporte=metas&formato=pdf')) ?>"><?= icono('documento') ?> PDF</a>
              <a class="btn btn--contorno btn--sm" href="<?= e(url('admin/exportar.php?reporte=metas&formato=xlsx')) ?>"><?= icono('descargar') ?> Excel</a>
            </div>
          </article>
        </div>

        <div class="grid-2 grid-2--eq">
          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Reporte por materia</h2>
                <p class="panel__sub">Genera el seguimiento de una materia específica.</p>
              </div>
            </div>
            <div class="panel__cuerpo">
              <form method="get" action="<?= e(url('admin/exportar.php')) ?>" class="filtros" style="align-items:flex-end">
                <input type="hidden" name="reporte" value="materia">
                <div class="campo" style="flex:1 1 260px">
                  <label for="materia_id">Materia</label>
                  <select class="control" id="materia_id" name="id" required>
                    <option value="">Selecciona una materia</option>
                    <?php foreach ($materias as $m): ?>
                      <option value="<?= (int)$m['id'] ?>"><?= e($m['nombre']) ?> (<?= e($m['clave']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="campo" style="flex:0 0 160px">
                  <label for="formato_materia">Formato</label>
                  <select class="control" id="formato_materia" name="formato">
                    <option value="pdf">PDF</option>
                    <option value="xlsx">Excel</option>
                  </select>
                </div>
                <div class="campo campo--accion">
                  <label>&nbsp;</label>
                  <button class="btn btn--primario" type="submit"><?= icono('descargar') ?> Generar</button>
                </div>
              </form>
            </div>
          </section>

          <section class="panel">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo">Reporte por alumno</h2>
                <p class="panel__sub">Ficha individual con avance, metas y evolución.</p>
              </div>
            </div>
            <div class="panel__cuerpo">
              <form method="get" action="<?= e(url('admin/exportar.php')) ?>" class="filtros" style="align-items:flex-end">
                <input type="hidden" name="reporte" value="alumno">
                <input type="hidden" name="formato" value="pdf">
                <div class="campo" style="flex:1 1 260px">
                  <label for="alumno_id">Alumno</label>
                  <select class="control" id="alumno_id" name="id" required>
                    <option value="">Selecciona un alumno</option>
                    <?php foreach ($alumnos as $a): ?>
                      <option value="<?= (int)$a['id'] ?>"><?= e($a['nombre_lista']) ?> · <?= e($a['matricula'] ?: $a['usuario']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="campo campo--accion">
                  <label>&nbsp;</label>
                  <button class="btn btn--primario" type="submit"><?= icono('documento') ?> Generar PDF</button>
                </div>
              </form>
            </div>
          </section>
        </div>

        <div class="alerta alerta--info" style="margin-top:22px">
          <?= icono('info') ?>
          <div><strong>Nota sobre los datos.</strong> Los reportes se generan con la información registrada en la base de datos al momento de la exportación. Los alumnos marcados como “Demo” son registros de ejemplo para visualizar el panel y pueden eliminarse cuando se capture información real.</div>
        </div>

<?php require RAIZ . '/app/Views/admin_layout_bottom.php'; ?>
