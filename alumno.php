<?php
/**
 * Portal del alumno · AULA DIGITAL UNOi
 */
require __DIR__ . '/app/bootstrap.php';
Auth::requerir_alumno();

$u = Auth::usuario();
$alumnoId = (int)$u['id'];
$periodo = periodo_actual();
$kpis = kpis_generales($periodo);

$detalle = alumno_detalle($alumnoId, $periodo);
if (!$detalle) {
    Auth::logout();
    flash_set('error', 'No se encontró tu cuenta de alumno. Inicia sesión nuevamente.');
    redirect('login.php');
}

$materias = alumno_materias($alumnoId, $periodo);
$misMetas = alumno_metas($alumnoId, $periodo);
$evolucion = alumno_evolucion($alumnoId);
$distribucion = ['alcanzado' => 0, 'en_proceso' => 0, 'no_iniciado' => 0, 'sin_registro' => 0];
foreach ($misMetas as $m) {
    $k = isset($distribucion[$m['estado']]) ? $m['estado'] : 'sin_registro';
    $distribucion[$k]++;
}
$totalMetas = count($misMetas);
$flash = flash_get();
$nombre = nombre_completo($detalle);
$ini = iniciales($detalle);

$avance = (float)$detalle['avance'];
$alcance = (float)$detalle['alcance'];
$claseEstado = $detalle['estado_clase'];
$etiquetaEstado = $detalle['estado_etiqueta'];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0B6E3B">
  <title>Mi avance · AULA DIGITAL UNOi</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/img/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/sitio.css')) ?>">
  <script>(function(){try{var t=localStorage.getItem('aula-tema');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();</script>
  <link rel="manifest" href="<?= e(asset('manifest.webmanifest')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset('assets/img/apple-touch-icon.png')) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="AULA DIGITAL UNOi">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="app-base" content="<?= e(rtrim(config('base_url'), '/')) ?>/">
</head>
<body class="tema-portal">
  <?php include RAIZ . '/app/Views/iconos.php'; ?>
  <a class="salto" href="#contenido">Saltar al contenido principal</a>

  <header class="portal-top">
    <div class="contenedor portal-top__inner">
      <a class="marca" href="<?= e(url('alumno.php')) ?>" aria-label="AULA DIGITAL UNOi, mi portal">
        <img class="marca__logo marca__logo--institucional logo-claro" src="<?= e(asset('assets/img/logo-cobach-guerrero-web.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
        <img class="marca__logo marca__logo--institucional logo-oscuro" src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
        <span class="marca__texto">
          <span class="marca__sub">COBACH Guerrero · Plantel 16 Acapulco</span>
          <span class="marca__nombre">AULA DIGITAL UNOi</span>
        </span>
      </a>
      <div class="portal-top__der">
        <button class="btn-icono tema-btn" type="button" data-tema-btn aria-label="Cambiar a modo oscuro" title="Cambiar modo claro/oscuro">
          <span class="tema-btn__claro"><?= icono('luna') ?></span>
          <span class="tema-btn__oscuro"><?= icono('sol') ?></span>
        </button>
        <div class="usuario-chip" title="<?= e($nombre) ?>">
          <span class="usuario-chip__avatar" aria-hidden="true"><?= e($ini) ?></span>
          <span class="usuario-chip__txt">
            <strong><?= e($nombre) ?></strong>
            <span><?= e($detalle['matricula'] ?: $detalle['usuario']) ?></span>
          </span>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>" style="margin:0">
          <?= csrf_field() ?>
          <button class="btn btn--contorno btn--sm" type="submit"><?= icono('salir') ?> Salir</button>
        </form>
      </div>
    </div>
  </header>

  <main class="portal" id="contenido">
    <?php if ($flash && !empty($flash['mensaje'])): ?>
      <div class="alerta alerta--<?= e($flash['tipo'] === 'ok' ? 'ok' : 'info') ?>" role="status" data-autocerrar style="margin-bottom:18px">
        <?= icono($flash['tipo'] === 'ok' ? 'check' : 'info') ?>
        <div><?= e($flash['mensaje']) ?></div>
      </div>
    <?php endif; ?>

    <section class="portal-hero">
      <div class="portal-hero__texto">
        <span class="eyebrow eyebrow--claro"><?= icono('cap') ?> Mi portal de alumno</span>
        <h1>Hola, <?= e($detalle['nombres']) ?>.</h1>
        <p>Este es tu seguimiento académico en AULA DIGITAL UNOi. Aquí puedes consultar tu avance por materia y el estado de tus metas<?= $periodo ? ' al corte de <strong>' . e(periodo_etiqueta($periodo)) . '</strong>' : '' ?>.</p>
        <div class="portal-hero__datos">
          <span class="dato-chip"><?= icono('credencial') ?> <span>Matrícula: <strong><?= e($detalle['matricula'] ?: '—') ?></strong></span></span>
          <span class="dato-chip"><?= icono('usuarios') ?> <span>Grupo: <strong><?= e($detalle['grupos'] ?: 'Por asignar') ?></strong></span></span>
          <span class="dato-chip"><?= icono('usuario') ?> <span>Usuario: <strong class="mono"><?= e($detalle['usuario']) ?></strong></span></span>
          <span class="dato-chip"><?= icono('calendario') ?> <span>Ciclo: <strong><?= e(config('ciclo_escolar')) ?></strong></span></span>
        </div>
      </div>
      <div class="portal-hero__resumen">
        <strong><?= e(pct($avance)) ?></strong>
        <span>Avance general</span>
        <div style="margin-top:10px"><span class="pill pill--<?= e($claseEstado) ?>" style="background:rgba(255,255,255,.18);color:#fff;border:1px solid rgba(255,255,255,.25)"><?= e($etiquetaEstado) ?></span></div>
      </div>
    </section>

    <div class="portal-grid">
      <article class="tarjeta" style="padding:22px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px">
          <span style="font-size:12px;font-weight:700;color:var(--gris-500);text-transform:uppercase;letter-spacing:.08em">Avance general</span>
          <?= icono('tendencia', 'ico') ?>
        </div>
        <div style="font-size:32px;font-weight:700;color:var(--verde-800);letter-spacing:-.03em;line-height:1"><?= e(pct($avance)) ?></div>
        <p class="ayuda" style="margin-top:8px">Promedio de todas tus metas evaluadas<?= $periodo ? ' en ' . e(periodo_etiqueta($periodo)) : '' ?>.</p>
        <div class="barra barra--lg" style="margin-top:14px"><span style="width:<?= e(number_format(max(0,min(100,$avance)),1,'.','')) ?>%"></span></div>
      </article>
      <article class="tarjeta" style="padding:22px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px">
          <span style="font-size:12px;font-weight:700;color:var(--gris-500);text-transform:uppercase;letter-spacing:.08em">Alcance</span>
          <?= icono('meta', 'ico') ?>
        </div>
        <div style="font-size:32px;font-weight:700;color:var(--gris-900);letter-spacing:-.03em;line-height:1"><?= e(pct($alcance)) ?></div>
        <p class="ayuda" style="margin-top:8px">Metas alcanzadas respecto al total evaluado.</p>
        <div class="barra barra--lg barra--gris" style="margin-top:14px"><span style="width:<?= e(number_format(max(0,min(100,$alcance)),1,'.','')) ?>%"></span></div>
      </article>
      <article class="tarjeta" style="padding:22px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px">
          <span style="font-size:12px;font-weight:700;color:var(--gris-500);text-transform:uppercase;letter-spacing:.08em">Mis metas</span>
          <?= icono('libro', 'ico') ?>
        </div>
        <div style="font-size:32px;font-weight:700;color:var(--gris-900);letter-spacing:-.03em;line-height:1"><?= (int)$totalMetas ?></div>
        <p class="ayuda" style="margin-top:8px">
          <span style="color:var(--verde-700);font-weight:700"><?= (int)$distribucion['alcanzado'] ?></span> alcanzadas ·
          <span style="font-weight:700"><?= (int)$distribucion['en_proceso'] ?></span> en proceso ·
          <span style="font-weight:700"><?= (int)$distribucion['no_iniciado'] ?></span> no iniciadas
        </p>
        <div style="margin-top:14px;display:flex;gap:6px;height:10px;border-radius:999px;overflow:hidden;background:var(--gris-100)">
          <?php if ($totalMetas > 0): ?>
            <span style="width:<?= e(number_format(100*$distribucion['alcanzado']/$totalMetas,2,'.','')) ?>%;background:var(--verde-600)"></span>
            <span style="width:<?= e(number_format(100*$distribucion['en_proceso']/$totalMetas,2,'.','')) ?>%;background:var(--gris-400)"></span>
            <span style="width:<?= e(number_format(100*$distribucion['no_iniciado']/$totalMetas,2,'.','')) ?>%;background:var(--gris-300)"></span>
          <?php endif; ?>
        </div>
      </article>
    </div>

    <section style="margin-bottom:24px">
      <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin-bottom:14px;flex-wrap:wrap">
        <div>
          <span class="eyebrow"><?= icono('libro') ?> Mis materias</span>
          <h2 style="font-size:24px;margin-top:10px;letter-spacing:-.02em">Avance por materia</h2>
        </div>
      </div>
      <div class="portal-grid">
        <?php $iconos = ['libro','meta','grafica']; foreach ($materias as $i => $mat): $cm = clasificar_avance($mat['avance']); ?>
          <article class="portal-materia">
            <div class="portal-materia__top">
              <span class="portal-materia__ico"><?= icono($iconos[$i % 3]) ?></span>
              <div>
                <h3><?= e($mat['nombre']) ?></h3>
                <span><?= e($mat['clave']) ?> · <?= e($mat['grupo'] ?: 'Grupo por asignar') ?></span>
              </div>
            </div>
            <div class="portal-materia__dato">
              <strong><?= e(pct($mat['avance'])) ?></strong>
              <span>avance</span>
            </div>
            <div class="barra barra--lg"><span style="width:<?= e(number_format(max(0,min(100,$mat['avance'])),1,'.','')) ?>%"></span></div>
            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
              <span class="portal-materia__pie"><?= icono('meta') ?> Alcance: <?= e(pct($mat['alcance'])) ?></span>
              <span class="pill pill--<?= e($cm['clase']) ?>"><?= e($cm['etiqueta']) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
        <?php if (!$materias): ?>
          <div class="tarjeta vacio" style="grid-column:1/-1">
            <span class="vacio__icono"><?= icono('libro') ?></span>
            <h3>Aún no tienes materias asignadas</h3>
            <p>Cuando la profesora registre tus inscripciones, aparecerán aquí.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <div style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.9fr);gap:20px;margin-bottom:24px" class="portal-dos-col">
      <section class="tarjeta" style="padding:0;overflow:hidden">
        <div style="padding:20px 22px;border-bottom:1px solid var(--gris-200);display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div>
            <h2 style="font-size:18px;letter-spacing:-.01em">Mis metas de aprendizaje</h2>
            <p class="ayuda" style="margin-top:4px">Detalle de cada meta<?= $periodo ? ' en el corte de ' . e(periodo_etiqueta($periodo)) : '' ?>.</p>
          </div>
          <span class="pill pill--suave"><?= (int)$totalMetas ?> metas</span>
        </div>
        <div style="overflow:auto">
          <table class="tabla" style="min-width:680px">
            <thead>
              <tr>
                <th>Materia</th>
                <th>Meta</th>
                <th>Avance</th>
                <th>Estado</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($misMetas as $meta): ?>
                <?php
                  $pctMeta = $meta['porcentaje'] !== null ? (float)$meta['porcentaje'] : null;
                  $estadoMeta = $meta['estado'];
                  $claseMeta = $estadoMeta === 'alcanzado' ? 'avanzado' : ($estadoMeta === 'en_proceso' ? 'proceso' : ($estadoMeta === 'no_iniciado' ? 'apoyo' : 'suave'));
                  $etqMeta = $estadoMeta === 'sin_registro' ? 'Sin registro' : etiqueta_estado($estadoMeta);
                ?>
                <tr>
                  <td><span style="font-size:12px;font-weight:700;color:var(--gris-600)"><?= e($meta['materia_clave']) ?></span><div style="font-size:12px;color:var(--gris-500)"><?= e($meta['materia']) ?></div></td>
                  <td>
                    <div class="celda-meta__titulo"><?= e($meta['titulo']) ?></div>
                    <?php if (!empty($meta['descripcion'])): ?><span class="celda-meta__sub"><?= e($meta['descripcion']) ?></span><?php endif; ?>
                  </td>
                  <td>
                    <div class="celda-avance">
                      <div class="barra" aria-hidden="true"><span style="width:<?= e(number_format(max(0,min(100,(float)($pctMeta ?? 0))),1,'.','')) ?>%"></span></div>
                      <strong><?= $pctMeta !== null ? e(pct($pctMeta)) : '—' ?></strong>
                    </div>
                  </td>
                  <td><span class="pill pill--<?= e($claseMeta) ?>"><?= e($etqMeta) ?></span></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$misMetas): ?>
                <tr><td colspan="4"><div class="vacio" style="padding:28px"><p>No hay metas registradas para mostrar.</p></div></td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <div style="display:flex;flex-direction:column;gap:20px">
        <section class="tarjeta" style="padding:22px">
          <h2 style="font-size:18px;letter-spacing:-.01em;margin-bottom:4px">Mi evolución</h2>
          <p class="ayuda" style="margin-bottom:16px">Avance promedio por periodo.</p>
          <?php if ($evolucion): ?>
            <div style="display:flex;flex-direction:column;gap:12px">
              <?php foreach ($evolucion as $ev): ?>
                <div>
                  <div style="display:flex;justify-content:space-between;gap:10px;font-size:12.5px;margin-bottom:6px">
                    <span style="font-weight:700;color:var(--gris-700)"><?= e(periodo_etiqueta($ev['periodo'])) ?></span>
                    <span style="font-weight:700;color:var(--verde-800)"><?= e(pct($ev['avance'])) ?></span>
                  </div>
                  <div class="barra barra--lg"><span style="width:<?= e(number_format(max(0,min(100,$ev['avance'])),1,'.','')) ?>%"></span></div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="ayuda">Aún no hay registros de avance.</p>
          <?php endif; ?>
        </section>

        <section class="tarjeta" style="padding:22px">
          <h2 style="font-size:18px;letter-spacing:-.01em;margin-bottom:14px">Mis datos</h2>
          <div class="portal-perfil">
            <div class="portal-dato"><span>Nombre</span><strong><?= e($nombre) ?></strong></div>
            <div class="portal-dato"><span>Matrícula</span><strong class="mono"><?= e($detalle['matricula'] ?: '—') ?></strong></div>
            <div class="portal-dato"><span>CURP</span><strong class="mono" style="font-size:12px"><?= e($detalle['curp'] ?: '—') ?></strong></div>
            <div class="portal-dato"><span>Usuario</span><strong class="mono"><?= e($detalle['usuario']) ?></strong></div>
            <div class="portal-dato"><span>Grupo(s)</span><strong><?= e($detalle['grupos'] ?: 'Por asignar') ?></strong></div>
            <div class="portal-dato"><span>Ciclo escolar</span><strong><?= e(config('ciclo_escolar')) ?></strong></div>
          </div>
          <p class="ayuda" style="margin-top:14px">Si detectas un dato incorrecto, comunícalo a la profesora para su corrección.</p>
        </section>
      </div>
    </div>

    <footer style="padding:10px 0 8px;text-align:center;font-size:12px;color:var(--gris-500)">
      © <?= date('Y') ?> AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco · Profra. Ma. Ada Galeana Bautista
    </footer>
  </main>

  <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
