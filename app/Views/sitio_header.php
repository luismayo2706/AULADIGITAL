<?php
/**
 * Cabecera del portal público (landing institucional).
 * Variables: $titulo, $descripcion, $paginaActiva
 */
$titulo = isset($titulo) ? $titulo : 'AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco';
$descripcion = isset($descripcion) ? $descripcion : 'Plataforma educativa de acompañamiento académico de la Profra. Ma. Ada Galeana Bautista en el COBACH Guerrero, Plantel 16 Acapulco.';
$paginaActiva = isset($paginaActiva) ? $paginaActiva : 'inicio';
$usuarioSesion = Auth::usuario();
?><!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0B6E3B">
  <meta name="description" content="<?= e($descripcion) ?>">
  <title><?= e($titulo) ?></title>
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
<body class="tema-sitio">
  <?php include RAIZ . '/app/Views/iconos.php'; ?>
  <a class="salto" href="#contenido">Saltar al contenido principal</a>

  <header class="sitio-top">
    <div class="contenedor sitio-top__inner">
      <a class="marca" href="<?= e(url('')) ?>" aria-label="AULA DIGITAL UNOi, COBACH Guerrero Plantel 16 Acapulco, ir al inicio">
        <img class="marca__logo marca__logo--institucional logo-claro" src="<?= e(asset('assets/img/logo-cobach-guerrero-web.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
        <img class="marca__logo marca__logo--institucional logo-oscuro" src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
        <span class="marca__texto">
          <span class="marca__sub">COBACH Guerrero · Plantel 16 Acapulco</span>
          <span class="marca__nombre">AULA DIGITAL UNOi</span>
        </span>
      </a>

      <nav class="nav-principal" id="nav-principal" aria-label="Navegación principal">
        <a href="<?= e(url('')) ?>#inicio">Inicio</a>
        <a href="#materias">Materias</a>
        <a href="#profesora">Profesora</a>
        <a href="#como-funciona">Cómo funciona</a>
        <a href="#app">App</a>
        <a class="nav-principal__movil" href="<?= e(url('login.php')) ?>">Iniciar sesión</a>
        <a class="nav-principal__movil" href="<?= e(url('registro.php')) ?>">Crear cuenta</a>
      </nav>

      <div class="sitio-top__acciones">
        <button class="btn btn--contorno btn--sm" type="button" data-instalar-app style="display:none"><?= icono('descargar') ?> Instalar app</button>
        <button class="btn-icono tema-btn" type="button" data-tema-btn aria-label="Cambiar a modo oscuro" title="Cambiar modo claro/oscuro">
          <span class="tema-btn__claro"><?= icono('luna') ?></span>
          <span class="tema-btn__oscuro"><?= icono('sol') ?></span>
        </button>
        <?php if ($usuarioSesion): ?>
          <a class="btn btn--contorno btn--sm" href="<?= e(Auth::es_admin() ? url('admin/index.php') : url('alumno.php')) ?>">
            <?= icono('panel') ?> Ir a mi panel
          </a>
        <?php else: ?>
          <a class="btn btn--fantasma btn--sm" href="<?= e(url('login.php')) ?>">Iniciar sesión</a>
          <a class="btn btn--primario btn--sm" href="<?= e(url('registro.php')) ?>">Crear cuenta</a>
        <?php endif; ?>
        <button class="btn-icono menu-btn" type="button" id="menu-btn" aria-label="Abrir menú de navegación" aria-controls="nav-principal" aria-expanded="false">
          <?= icono('menu') ?>
        </button>
      </div>
    </div>
  </header>

  <main id="contenido">
