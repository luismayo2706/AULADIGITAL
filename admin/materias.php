<?php
require dirname(__DIR__) . '/app/bootstrap.php';
Auth::requerir_admin();

$periodo = periodo_actual();
$materias = materias_listar(true);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    exigir_post_csrf();
    $accion = (string)($_POST['accion'] ?? '');
    $materiaId = (int)($_POST['materia_id'] ?? 0);
    $materia = $materiaId > 0 ? materia_obtener($materiaId) : null;

    if (!$materia) {
        flash_set('error', 'No se encontró la materia solicitada.');
        redirect('admin/materias.php');
    }

    if ($accion === 'guardar_materia') {
        $nombre = mayusculas($_POST['nombre'] ?? '');
        $semestre = trim((string)($_POST['semestre'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') < 3) {
            flash_set('error', 'El nombre de la materia es obligatorio.');
            redirect('admin/materias.php#materia-' . $materiaId);
        }
        $semestre = $semestre !== '' ? mayusculas($semestre) : '';
        $descripcion = $descripcion !== '' ? mb_substr($descripcion, 0, 400, 'UTF-8') : '';
        actualizar_materia($materiaId, $nombre, $semestre, $descripcion);

        // Actualizar metas existentes.
        $metasPost = isset($_POST['metas']) && is_array($_POST['metas']) ? $_POST['metas'] : [];
        $cambios = [];
        foreach ($metasPost as $metaId => $datos) {
            $tituloMeta = trim((string)($datos['titulo'] ?? ''));
            $descMeta = trim((string)($datos['descripcion'] ?? ''));
            $activa = isset($datos['activa']) && (string)$datos['activa'] === '1';
            if ($tituloMeta === '') {
                continue;
            }
            $cambios[] = [
                'id' => (int)$metaId,
                'titulo' => mb_substr($tituloMeta, 0, 160, 'UTF-8'),
                'descripcion' => $descMeta !== '' ? mb_substr($descMeta, 0, 255, 'UTF-8') : '',
                'activa' => $activa,
            ];
        }
        if ($cambios) {
            actualizar_metas($materiaId, $cambios);
        }

        // Agregar nueva meta opcional.
        $nuevaTitulo = trim((string)($_POST['nueva_meta_titulo'] ?? ''));
        $nuevaDesc = trim((string)($_POST['nueva_meta_descripcion'] ?? ''));
        if ($nuevaTitulo !== '') {
            $stmtMax = db()->prepare('SELECT COALESCE(MAX(orden), 0) FROM metas WHERE materia_id = ?');
            $stmtMax->execute([$materiaId]);
            $orden = ((int)$stmtMax->fetchColumn()) + 1;
            $stmtIns = db()->prepare('INSERT INTO metas (materia_id, titulo, descripcion, orden, activa) VALUES (?, ?, ?, ?, 1)');
            $stmtIns->execute([$materiaId, mb_substr($nuevaTitulo, 0, 160, 'UTF-8'), $nuevaDesc !== '' ? mb_substr($nuevaDesc, 0, 255, 'UTF-8') : null, $orden]);
        }

        flash_set('ok', 'La materia "' . $nombre . '" y sus metas se guardaron correctamente.');
        redirect('admin/materias.php#materia-' . $materiaId);
    }

    flash_set('error', 'Acción no válida.');
    redirect('admin/materias.php');
}

$materias = materias_listar(true);
$resumen = [];
foreach (resumen_materias($periodo) as $r) { $resumen[(int)$r['id']] = $r; }

$titulo = 'Materias y metas · Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = 'materias';
$encabezado = 'Materias y metas';
$breadcrumbs = [['etiqueta' => 'Materias y metas']];
require RAIZ . '/app/Views/admin_layout_top.php';
?>

        <div class="separador-seccion">
          <div>
            <h2>Gestión de materias y metas</h2>
            <p>Actualiza el nombre oficial, semestre y descripción de cada materia, así como las metas de aprendizaje que se evaluarán.</p>
          </div>
        </div>

        <div class="alerta alerta--info" style="margin-bottom:20px">
          <?= icono('info') ?>
          <div><strong>Nombres pendientes.</strong> Las materias se cargaron con nombres provisionales (“Materia 1, 2 y 3”). Puedes capturar aquí el nombre oficial, el semestre y las metas reales; los cambios se reflejan en el portal, el panel y los reportes.</div>
        </div>

        <?php foreach ($materias as $m): ?>
          <?php $metas = metas_de_materia($m['id'], false); $rm = isset($resumen[$m['id']]) ? $resumen[$m['id']] : null; ?>
          <section class="panel" style="margin-bottom:22px" id="materia-<?= (int)$m['id'] ?>">
            <div class="panel__cab">
              <div>
                <h2 class="panel__titulo"><?= e($m['nombre']) ?> <span style="color:var(--gris-400);font-weight:400">· <?= e($m['clave']) ?></span></h2>
                <p class="panel__sub">
                  <?= (int)$m['alumnos'] ?> alumnos inscritos · <?= count($metas) ?> metas configuradas
                  <?php if ($rm): ?> · Avance <?= e(pct($rm['avance'])) ?> · Alcance <?= e(pct($rm['alcance'])) ?><?php endif; ?>
                </p>
              </div>
              <span class="pill <?= $m['activa'] ? 'pill--avanzado' : 'pill--proceso' ?>"><?= $m['activa'] ? 'Activa' : 'Inactiva' ?></span>
            </div>
            <div class="panel__cuerpo">
              <form method="post" action="<?= e(url('admin/materias.php')) ?>#materia-<?= (int)$m['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="accion" value="guardar_materia">
                <input type="hidden" name="materia_id" value="<?= (int)$m['id'] ?>">

                <div class="form-grid" style="margin-bottom:8px">
                  <div class="campo">
                    <label for="nombre-<?= (int)$m['id'] ?>">Nombre oficial de la materia <span class="req">*</span></label>
                    <input class="control" type="text" id="nombre-<?= (int)$m['id'] ?>" name="nombre" value="<?= e($m['nombre']) ?>" maxlength="120" required>
                  </div>
                  <div class="campo">
                    <label for="semestre-<?= (int)$m['id'] ?>">Semestre / bloque</label>
                    <input class="control" type="text" id="semestre-<?= (int)$m['id'] ?>" name="semestre" value="<?= e($m['semestre']) ?>" maxlength="40" placeholder="Ej. SEXTO SEMESTRE">
                  </div>
                  <div class="campo campo--ancho">
                    <label for="desc-<?= (int)$m['id'] ?>">Descripción</label>
                    <textarea class="control" id="desc-<?= (int)$m['id'] ?>" name="descripcion" rows="2" maxlength="400" placeholder="Descripción breve de la materia"><?= e($m['descripcion']) ?></textarea>
                  </div>
                </div>

                <div style="margin:18px 0 10px;padding-top:18px;border-top:1px solid var(--gris-200)">
                  <h3 style="font-size:15px;margin-bottom:4px">Metas de aprendizaje</h3>
                  <p class="ayuda">Edita el título y descripción de cada meta. Desmarca “Activa” para ocultarla del seguimiento sin borrar su historial.</p>
                </div>

                <?php foreach ($metas as $idx => $meta): ?>
                  <div class="meta-item">
                    <div class="meta-num"><?= $idx + 1 ?></div>
                    <div class="campo">
                      <label for="meta-t-<?= (int)$meta['id'] ?>">Título de la meta</label>
                      <input class="control" type="text" id="meta-t-<?= (int)$meta['id'] ?>" name="metas[<?= (int)$meta['id'] ?>][titulo]" value="<?= e($meta['titulo']) ?>" maxlength="160">
                    </div>
                    <div class="campo">
                      <label for="meta-d-<?= (int)$meta['id'] ?>">Descripción breve</label>
                      <input class="control" type="text" id="meta-d-<?= (int)$meta['id'] ?>" name="metas[<?= (int)$meta['id'] ?>][descripcion]" value="<?= e($meta['descripcion']) ?>" maxlength="255" placeholder="Descripción de la meta">
                    </div>
                    <div class="meta-toggle">
                      <label class="check" style="font-size:12.5px;font-weight:700;color:var(--gris-700)">
                        <input type="checkbox" name="metas[<?= (int)$meta['id'] ?>][activa]" value="1"<?= $meta['activa'] ? ' checked' : '' ?>>
                        Activa
                      </label>
                    </div>
                  </div>
                <?php endforeach; ?>

                <div style="margin-top:18px;padding:16px 18px;background:var(--gris-50);border:1px dashed var(--gris-300);border-radius:14px">
                  <h4 style="font-size:13px;margin-bottom:10px;color:var(--gris-800)">Agregar una nueva meta (opcional)</h4>
                  <div class="form-grid">
                    <div class="campo" style="margin-bottom:0">
                      <label for="nueva-t-<?= (int)$m['id'] ?>">Título de la nueva meta</label>
                      <input class="control" type="text" id="nueva-t-<?= (int)$m['id'] ?>" name="nueva_meta_titulo" maxlength="160" placeholder="Escribe solo si deseas agregar otra meta">
                    </div>
                    <div class="campo" style="margin-bottom:0">
                      <label for="nueva-d-<?= (int)$m['id'] ?>">Descripción</label>
                      <input class="control" type="text" id="nueva-d-<?= (int)$m['id'] ?>" name="nueva_meta_descripcion" maxlength="255" placeholder="Descripción breve">
                    </div>
                  </div>
                </div>

                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:20px;flex-wrap:wrap">
                  <button class="btn btn--primario" type="submit"><?= icono('guardar') ?> Guardar cambios de la materia</button>
                </div>
              </form>
            </div>
          </section>
        <?php endforeach; ?>

        <?php if (!$materias): ?>
          <div class="panel"><div class="panel__cuerpo"><div class="vacio"><p>No hay materias registradas.</p></div></div></div>
        <?php endif; ?>

<?php require RAIZ . '/app/Views/admin_layout_bottom.php'; ?>
