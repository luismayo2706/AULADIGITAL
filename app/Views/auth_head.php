<?php
/**
 * Cabecera compacta para páginas de acceso (login / registro).
 * Variables: $titulo, $descripcion, $volverTexto, $volverUrl
 */
$titulo = isset($titulo) ? $titulo : 'Acceso · AULA DIGITAL UNOi';
$descripcion = isset($descripcion) ? $descripcion : 'Acceso a la plataforma educativa AULA DIGITAL UNOi del COBACH Guerrero, Plantel 16 Acapulco.';
$volverTexto = isset($volverTexto) ? $volverTexto : 'Volver al inicio';
$volverUrl = isset($volverUrl) ? $volverUrl : url('');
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
<body class="tema-auth">
  <?php include RAIZ . '/app/Views/iconos.php'; ?>
  <a class="salto" href="#contenido">Saltar al contenido principal</a>
  <div class="auth">
    <header class="auth-top">
      <div class="contenedor auth-top__inner">
        <a class="marca" href="<?= e(url('')) ?>" aria-label="AULA DIGITAL UNOi, COBACH Guerrero · Plantel 16 Acapulco, ir al inicio">
          <img class="marca__logo marca__logo--institucional logo-claro" src="<?= e(asset('assets/img/logo-cobach-guerrero-web.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
          <img class="marca__logo marca__logo--institucional logo-oscuro" src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
          <span class="marca__texto">
            <span class="marca__sub">COBACH Guerrero · Plantel 16 Acapulco</span>
            <span class="marca__nombre">AULA DIGITAL UNOi</span>
          </span>
        </a>
        <div style="display:flex;align-items:center;gap:8px">
          <button class="btn-icono tema-btn" type="button" data-tema-btn aria-label="Cambiar a modo oscuro" title="Cambiar modo claro/oscuro">
            <span class="tema-btn__claro"><?= icono('luna') ?></span>
            <span class="tema-btn__oscuro"><?= icono('sol') ?></span>
          </button>
          <a class="btn btn--fantasma btn--sm" href="<?= e($volverUrl) ?>"><?= icono('flecha-izq') ?> <?= e($volverTexto) ?></a>
        </div>
      </div>
    </header>
    <main class="auth-main" id="contenido">
