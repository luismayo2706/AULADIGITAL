<?php
/**
 * Configuración general de AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco.
 * Las credenciales de MySQL viven en config/database.local.php.
 */
return [
    'app_nombre'      => 'AULA DIGITAL UNOi',
    'app_descripcion' => 'Plataforma educativa · COBACH Guerrero · Plantel 16 Acapulco',
    'institucion'     => 'Colegio de Bachilleres del Estado de Guerrero',
    'institucion_siglas' => 'COBACH',
    'plantel'         => 'Plantel 16 Acapulco',
    'plantel_numero'  => '16',
    'profesora'       => 'Profra. Ma. Ada Galeana Bautista',
    'profesora_admin' => 'ada.galeana',
    'ciclo_escolar'   => '2026-2027',
    'timezone'        => 'America/Mexico_City',
    'session_name'    => 'COBACHADASESID',
    // Se autodetecta en bootstrap.php según la carpeta donde esté instalada.
    'base_url'        => '',
    'version'         => '20261231a',
    'debug'           => false,
    'demo_visible'    => true,
];
