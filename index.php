<?php
/**
 * Portal público · AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco
 */
require __DIR__ . '/app/bootstrap.php';

$periodo = periodo_actual();
$kpis = kpis_generales($periodo);
$materias = resumen_materias($periodo);
$hayDatos = $periodo !== null;

$titulo = 'AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco';
$descripcion = 'Plataforma educativa de la Profra. Ma. Ada Galeana Bautista para el seguimiento de metas, avances y alcances del alumnado del COBACH Guerrero, Plantel 16 Acapulco.';
$paginaActiva = 'inicio';
require RAIZ . '/app/Views/sitio_header.php';

$avanceHero = $hayDatos ? round($kpis['avance'], 1) : 0.0;
$iconosMateria = ['libro', 'meta', 'grafica'];
$maxAvance = 100.0;
?>

<section class="hero" id="inicio">
  <div class="hero__fondo" aria-hidden="true"></div>
  <div class="contenedor hero__grid">
    <div class="hero__contenido">
      <span class="eyebrow"><?= icono('cap') ?> COBACH Guerrero · Plantel 16 Acapulco · Ciclo <?= e(config('ciclo_escolar')) ?></span>
      <h1 class="hero__titulo">Tu esfuerzo diario, <span class="resalta">medido y reconocido</span> en cada meta.</h1>
      <p class="hero__texto">AULA DIGITAL UNOi es el espacio digital de acompañamiento académico de la <strong>Profra. Ma. Ada Galeana Bautista</strong>: consulta tus materias, revisa el avance de tus metas y sigue tu alcance a lo largo del ciclo escolar.</p>
      <div class="hero__cta">
        <a class="btn btn--primario btn--lg" href="<?= e(url('registro.php')) ?>">
          <?= icono('usuario') ?> Crear mi cuenta de alumno
        </a>
        <a class="btn btn--contorno btn--lg" href="<?= e(url('login.php')) ?>">
          <?= icono('credencial') ?> Consultar mi avance
        </a>
      </div>
      <div class="hero__notas">
        <span class="nota"><?= icono('check') ?> Usuario asignado automáticamente</span>
        <span class="nota"><?= icono('check') ?> Seguimiento por materias y metas</span>
        <span class="nota"><?= icono('check') ?> Acceso seguro con contraseña propia</span>
      </div>
    </div>

    <div class="vista-envoltura" aria-label="Vista previa del panel de avance">
      <div class="vista">
        <div class="vista__cab">
          <span class="vista__etiqueta"><?= icono('panel') ?> Panel de avance</span>
          <span class="vista__chip"><?= $hayDatos ? e(periodo_etiqueta($periodo)) : 'Sin registros' ?></span>
        </div>
        <div class="vista__cuerpo">
          <div class="anillo" role="img" aria-label="Avance general <?= e(pct($avanceHero)) ?>">
            <svg viewBox="0 0 160 160" aria-hidden="true" focusable="false">
              <defs>
                <linearGradient id="anilloGrad" x1="0" y1="0" x2="1" y2="1">
                  <stop offset="0" stop-color="#2FA565"/>
                  <stop offset="1" stop-color="#0A5F35"/>
                </linearGradient>
              </defs>
              <circle cx="80" cy="80" r="62" fill="none" stroke="#E4E7EB" stroke-width="13"/>
              <circle cx="80" cy="80" r="62" fill="none" stroke="url(#anilloGrad)" stroke-width="13" stroke-linecap="round" pathLength="100" stroke-dasharray="<?= e(number_format($avanceHero, 1, '.', '')) ?> 100"/>
            </svg>
            <div class="anillo__centro">
              <span class="anillo__val"><?= e(pct($avanceHero)) ?></span>
              <span class="anillo__lab">Avance general</span>
            </div>
          </div>
          <div class="vista__barras">
            <?php foreach ($materias as $i => $m): ?>
              <div class="mini-materia">
                <div class="mini-materia__fila">
                  <span><?= e($m['nombre']) ?></span>
                  <strong><?= e(pct($m['avance'])) ?></strong>
                </div>
                <div class="barra<?= $i % 2 === 1 ? ' barra--suave' : '' ?>" role="presentation"><span style="width: <?= e(number_format(max(0, min(100, $m['avance'])), 1, '.', '')) ?>%"></span></div>
              </div>
            <?php endforeach; ?>
            <?php if (!$materias): ?>
              <p class="ayuda">Aún no hay materias activas registradas.</p>
            <?php endif; ?>
          </div>
        </div>
        <div class="vista__pie">
          <span><?= icono('meta') ?> <?= count($materias) ?> materias · seguimiento por metas</span>
          <span><?= icono('calendario') ?> Corte mensual</span>
        </div>
      </div>
      <div class="vista-flotante" aria-hidden="true">
        <span class="vista-flotante__ico"><?= icono('documento') ?></span>
        <span>
          <strong>Reportes en PDF y Excel</strong>
          <span>Avances, alcances y metas</span>
        </span>
      </div>
    </div>
  </div>
</section>

<section class="franja" aria-label="Características de la plataforma">
  <div class="contenedor franja__grid">
    <div class="franja__item">
      <span class="franja__ico"><?= icono('libro') ?></span>
      <div><strong><?= count($materias) ?> materias activas</strong><span>Acompañamiento durante el semestre</span></div>
    </div>
    <div class="franja__item">
      <span class="franja__ico"><?= icono('meta') ?></span>
      <div><strong><?= (int)$kpis['metas'] ?> metas de aprendizaje</strong><span>Organizadas por materia y periodo</span></div>
    </div>
    <div class="franja__item">
      <span class="franja__ico"><?= icono('grafica') ?></span>
      <div><strong>Avance y alcance</strong><span>Indicadores claros de tu progreso</span></div>
    </div>
    <div class="franja__item">
      <span class="franja__ico"><?= icono('documento') ?></span>
      <div><strong>Reportes PDF y Excel</strong><span>Listos para revisar e imprimir</span></div>
    </div>
  </div>
</section>

<section class="seccion seccion--blanca" id="materias">
  <div class="contenedor">
    <div class="seccion__cab">
      <span class="eyebrow"><?= icono('libro') ?> Materias</span>
      <h2 class="seccion__titulo">Tres materias, un mismo rumbo</h2>
      <p class="seccion__texto">Cada materia se organiza en metas de aprendizaje que se evalúan de forma periódica para conocer tu avance y el alcance que vas logrando.</p>
    </div>
    <div class="grid-materias">
      <?php foreach ($materias as $i => $m): ?>
        <article class="materia-card">
          <div class="materia-card__top">
            <span class="materia-card__num"><?= e(sprintf('%02d', $i + 1)) ?> · <?= e($m['clave']) ?></span>
            <span class="materia-card__ico"><?= icono($iconosMateria[$i % count($iconosMateria)]) ?></span>
          </div>
          <h3><?= e($m['nombre']) ?></h3>
          <span class="materia-card__meta"><?= icono('cap') ?> Semestre: <?= e($m['semestre'] !== null && $m['semestre'] !== '' ? $m['semestre'] : 'Por definir') ?></span>
          <p><?= e($m['descripcion'] !== null && $m['descripcion'] !== '' ? $m['descripcion'] : 'Contenidos y temario por definir.') ?></p>
          <div class="materia-card__pie">
            <span><?= icono('meta') ?> <?= (int)$m['metas'] ?> metas</span>
            <span><?= icono('usuarios') ?> <?= (int)$m['alumnos'] ?> alumnos</span>
          </div>
        </article>
      <?php endforeach; ?>
      <?php if (!$materias): ?>
        <div class="vacio">
          <span class="vacio__icono"><?= icono('libro') ?></span>
          <h3>Materias por publicar</h3>
          <p>La profesora aún no ha registrado las materias activas de este ciclo escolar.</p>
        </div>
      <?php endif; ?>
    </div>
    <p class="nota-pie"><?= icono('info') ?> <span>Los nombres oficiales, temarios y contenidos de las tres materias se están integrando en la plataforma y se publicarán en cuanto la profesora los proporcione.</span></p>
  </div>
</section>

<section class="seccion seccion--suave" id="profesora">
  <div class="contenedor">
    <div class="prof">
      <div class="prof__tarjeta">
        <div class="prof__monograma" aria-hidden="true">AG</div>
        <h3>Profra. Ma. Ada Galeana Bautista</h3>
        <p class="prof__rol">Docente titular · COBACH Guerrero · Plantel 16 Acapulco</p>
        <div class="prof__linea" aria-hidden="true"></div>
        <p>Acompaña a sus estudiantes en la construcción de su proyecto académico, dando seguimiento puntual a sus metas y compartiendo reportes claros de avances y alcances.</p>
      </div>
      <div>
        <span class="eyebrow"><?= icono('corazon') ?> Acompañamiento docente</span>
        <h2 class="seccion__titulo">Una guía cercana para cada estudiante</h2>
        <p class="seccion__texto">El aula digital no sustituye el trabajo en clase: lo ordena y lo hace visible, para que cada alumna y alumno sepa en qué punto está y hacia dónde seguir avanzando.</p>
        <div class="prof__lista">
          <div class="prof__item">
            <span class="prof__item-ico"><?= icono('meta') ?></span>
            <div>
              <h4>Seguimiento por metas</h4>
              <p>Cada materia se desglosa en metas concretas con su propio avance y estado.</p>
            </div>
          </div>
          <div class="prof__item">
            <span class="prof__item-ico"><?= icono('tendencia') ?></span>
            <div>
              <h4>Avance y alcance a la vista</h4>
              <p>Indicadores periódicos que muestran el progreso del grupo y de cada estudiante.</p>
            </div>
          </div>
          <div class="prof__item">
            <span class="prof__item-ico"><?= icono('documento') ?></span>
            <div>
              <h4>Reportes para compartir</h4>
              <p>La profesora puede generar reportes en PDF y Excel de avances, alcances y metas.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="seccion seccion--blanca" id="como-funciona">
  <div class="contenedor">
    <div class="seccion__cab seccion__cab--centro">
      <span class="eyebrow"><?= icono('lista') ?> Cómo funciona</span>
      <h2 class="seccion__titulo">Empieza en tres pasos sencillos</h2>
      <p class="seccion__texto">Tu cuenta de alumno se crea una sola vez. Después, solo necesitas tu usuario y contraseña para consultar tu avance cuando quieras.</p>
    </div>
    <div class="pasos">
      <article class="paso">
        <div class="paso__num">1</div>
        <h3>Regístrate con tus datos</h3>
        <p>Captura tu nombre, apellidos, número de control y CURP. El sistema te asignará tu usuario automáticamente y tú elegirás tu contraseña.</p>
      </article>
      <article class="paso">
        <div class="paso__num">2</div>
        <h3>Inicia sesión</h3>
        <p>Entra con tu usuario y contraseña. Si eres la profesora, accede con tu cuenta docente para abrir el panel de administración.</p>
      </article>
      <article class="paso">
        <div class="paso__num">3</div>
        <h3>Consulta tu avance</h3>
        <p>Revisa tus materias, el porcentaje de avance de cada meta, tu alcance por periodo y tu evolución a lo largo del ciclo escolar.</p>
      </article>
    </div>
    <div class="docente-aviso">
      <div class="docente-aviso__texto">
        <?= icono('escudo') ?>
        <div>
          <strong>¿Eres la profesora del grupo?</strong>
          <span>Accede al panel docente para dar seguimiento al grupo, administrar materias y metas, y exportar reportes.</span>
        </div>
      </div>
      <a class="btn btn--contorno" href="<?= e(url('login.php')) ?>"><?= icono('candado') ?> Acceso docente</a>
    </div>
  </div>
</section>

<section class="seccion seccion--blanca" id="app">
  <div class="contenedor">
    <div class="seccion__cab seccion__cab--centro">
      <span class="eyebrow"><?= icono('descargar') ?> App para celular y tableta</span>
      <h2 class="seccion__titulo">Llévala contigo en cualquier dispositivo</h2>
      <p class="seccion__texto">AULA DIGITAL UNOi es totalmente responsiva y se puede instalar como app en Android, iPhone, tablet o computadora.</p>
    </div>
    <div class="pasos">
      <article class="paso">
        <div class="paso__num">1</div>
        <h3>Abre la plataforma</h3>
        <p>Entra desde Chrome, Edge, Safari o el navegador de tu celular o tableta.</p>
      </article>
      <article class="paso">
        <div class="paso__num">2</div>
        <h3>Instala la app</h3>
        <p>En Android: menú ⋮ → <strong>Instalar app</strong>. En iPhone/iPad: <strong>Compartir</strong> → <strong>Agregar a inicio</strong>.</p>
      </article>
      <article class="paso">
        <div class="paso__num">3</div>
        <h3>Úsala cuando quieras</h3>
        <p>La app se abrirá en pantalla completa, adaptada a tu dispositivo, con acceso rápido a tu cuenta.</p>
      </article>
    </div>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:24px">
      <button class="btn btn--primario btn--lg" type="button" data-instalar-app><?= icono('descargar') ?> Instalar app (web/PWA)</button>
      <a class="btn btn--contorno btn--lg" href="<?= e(url('descargas/AULA-DIGITAL-UNOi.apk')) ?>"><?= icono('descargar') ?> Descargar Android (APK)</a>
      <a class="btn btn--contorno btn--lg" href="https://github.com/luismayo2706/AULADIGITAL/archive/refs/heads/master.zip"><?= icono('documento') ?> Paquete web (ZIP)</a>
    </div>
    <p class="ayuda" style="text-align:center;margin-top:14px">Android: descarga el APK e instálalo (permite “orígenes desconocidos”). iPhone/iPad: usa <strong>Agregar a inicio</strong> desde Safari.</p>
  </div>
</section>

<section class="seccion--cta">
  <div class="contenedor">
    <div class="cta">
      <div class="cta__texto">
        <span class="eyebrow eyebrow--claro"><?= icono('chispa') ?> Ciclo escolar <?= e(config('ciclo_escolar')) ?></span>
        <h2>Tu siguiente meta empieza con un primer paso.</h2>
        <p>Crea tu cuenta de alumno y empieza a seguir tu avance académico desde el primer día.</p>
      </div>
      <div class="cta__acciones">
        <a class="btn btn--blanco" href="<?= e(url('registro.php')) ?>"><?= icono('usuario') ?> Crear mi cuenta</a>
        <a class="btn btn--cristal" href="<?= e(url('login.php')) ?>">Ya tengo cuenta <?= icono('flecha') ?></a>
      </div>
    </div>
  </div>
</section>

<?php require RAIZ . '/app/Views/sitio_footer.php'; ?>
