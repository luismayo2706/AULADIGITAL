<?php
/**
 * Layout del panel docente (apertura).
 * Variables: $titulo, $paginaAdmin, $breadcrumbs (array de ['etiqueta'=>..., 'url'=>...|null])
 */
$titulo = isset($titulo) ? $titulo : 'Panel docente · AULA DIGITAL UNOi';
$paginaAdmin = isset($paginaAdmin) ? $paginaAdmin : 'inicio';
$breadcrumbs = isset($breadcrumbs) ? $breadcrumbs : [];
$u = Auth::usuario();
$ini = $u ? iniciales($u) : 'AD';
$nombreAdmin = $u ? nombre_completo($u) : 'Administradora';
$flashAdmin = flash_get();
$nav = [
    ['id' => 'inicio',   'url' => 'admin/index.php',   'icono' => 'panel',    'texto' => 'Inicio'],
    ['id' => 'alumnos',  'url' => 'admin/alumnos.php', 'icono' => 'usuarios', 'texto' => 'Alumnos'],
    ['id' => 'materias', 'url' => 'admin/materias.php','icono' => 'libro',    'texto' => 'Materias y metas'],
    ['id' => 'reportes', 'url' => 'admin/reportes.php','icono' => 'documento','texto' => 'Reportes'],
];
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#063D22">
  <title><?= e($titulo) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/img/favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
  <script>(function(){try{var t=localStorage.getItem('aula-tema');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches){document.documentElement.setAttribute('data-theme','dark');}}catch(e){}})();</script>
  <link rel="manifest" href="<?= e(asset('manifest.webmanifest')) ?>">
  <link rel="apple-touch-icon" href="<?= e(asset('assets/img/apple-touch-icon.png')) ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="AULA DIGITAL UNOi">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="app-base" content="<?= e(rtrim(config('base_url'), '/')) ?>/">
</head>
<body class="tema-admin">
  <?php include RAIZ . '/app/Views/iconos.php'; ?>
  <a class="salto" href="#contenido">Saltar al contenido principal</a>
  <div class="admin-shell">
    <aside class="sidebar" id="sidebar" aria-label="Navegación del panel">
      <div class="sidebar__marca">
        <a class="sidebar__brand" href="<?= e(url('admin/index.php')) ?>">
          <img src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="Emblema COBACH Guerrero · Plantel 16 Acapulco" width="46" height="46">
          <span class="sidebar__brand-texto">
            <strong>AULA DIGITAL UNOi</strong>
            <span>Panel docente</span>
          </span>
        </a>
      </div>
      <div class="sidebar__seccion">Navegación</div>
      <nav class="sidebar__nav" aria-label="Secciones">
        <?php foreach ($nav as $item): $activa = $paginaAdmin === $item['id']; ?>
          <a class="sidebar__link<?= $activa ? ' esta-activo' : '' ?>" href="<?= e(url($item['url'])) ?>"<?= $activa ? ' aria-current="page"' : '' ?>>
            <?= icono($item['icono']) ?>
            <span><?= e($item['texto']) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar__pie">
        <div class="sidebar__usuario">
          <span class="sidebar__avatar" aria-hidden="true"><?= e($ini) ?></span>
          <span class="sidebar__usuario-txt">
            <strong><?= e($nombreAdmin) ?></strong>
            <span>Cuenta docente</span>
          </span>
        </div>
        <form method="post" action="<?= e(url('logout.php')) ?>">
          <?= csrf_field() ?>
          <button class="sidebar__salir" type="submit"><?= icono('salir') ?> <span>Cerrar sesión</span></button>
        </form>
      </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>

    <div class="admin-main">
      <header class="topbar">
        <div class="topbar__izq">
          <button class="btn-icono topbar__menu" type="button" id="btn-sidebar" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false"><?= icono('menu') ?></button>
          <div class="topbar__titulos">
            <div class="breadcrumbs" aria-label="Ruta de navegación">
              <a href="<?= e(url('admin/index.php')) ?>">Panel</a>
              <?php foreach ($breadcrumbs as $bc): ?>
                <span class="breadcrumbs__sep" aria-hidden="true">/</span>
                <?php if (!empty($bc['url'])): ?><a href="<?= e(url($bc['url'])) ?>"><?= e($bc['etiqueta']) ?></a><?php else: ?><span aria-current="page"><?= e($bc['etiqueta']) ?></span><?php endif; ?>
              <?php endforeach; ?>
            </div>
            <h1 class="topbar__titulo"><?= e(isset($encabezado) ? $encabezado : 'Panel docente') ?></h1>
          </div>
        </div>
        <div class="topbar__der">
          <button class="btn-icono tema-btn" type="button" data-tema-btn aria-label="Cambiar a modo oscuro" title="Cambiar modo claro/oscuro">
            <span class="tema-btn__claro"><?= icono('luna') ?></span>
            <span class="tema-btn__oscuro"><?= icono('sol') ?></span>
          </button>
          <span class="topbar__fecha"><?= icono('calendario') ?> <span><?= e(fecha_larga_es()) ?></span></span>
          <a class="topbar__perfil" href="<?= e(url('admin/index.php')) ?>" title="Cuenta docente">
            <span class="topbar__avatar"><?= e($ini) ?></span>
          </a>
        </div>
      </header>

      <main class="admin-contenido" id="contenido">
        <?php if ($flashAdmin && !empty($flashAdmin['mensaje'])): ?>
          <div class="alerta alerta--<?= e($flashAdmin['tipo'] === 'ok' ? 'ok' : ($flashAdmin['tipo'] === 'error' ? 'error' : 'info')) ?>" role="status" data-autocerrar>
            <?= icono($flashAdmin['tipo'] === 'ok' ? 'check' : ($flashAdmin['tipo'] === 'error' ? 'alerta' : 'info')) ?>
            <div><?= e($flashAdmin['mensaje']) ?></div>
          </div>
        <?php endif; ?>
