<?php
/**
 * Inicio de sesión · alumnos y cuenta docente.
 */
require __DIR__ . '/app/bootstrap.php';

if (Auth::check()) {
    Auth::redirigir_por_rol();
}

$flash = flash_get();
$errores = [];
$usuario = '';
$bloqueadoHasta = isset($_SESSION['_bloqueo_login']) ? (int)$_SESSION['_bloqueo_login'] : 0;
$bloqueado = $bloqueadoHasta > time();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    exigir_post_csrf();
    $usuario = minusculas($_POST['usuario'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($bloqueado) {
        $restante = (int)ceil(($bloqueadoHasta - time()) / 60);
        $errores[] = 'Por seguridad, el acceso está bloqueado temporalmente. Inténtalo de nuevo en ' . max(1, $restante) . ' minuto(s).';
    } elseif ($usuario === '' || $password === '') {
        $errores[] = 'Escribe tu usuario y tu contraseña para continuar.';
    } else {
        $stmt = db()->prepare('SELECT * FROM usuarios WHERE usuario = ? AND activo = 1 LIMIT 1');
        $stmt->execute([$usuario]);
        $fila = $stmt->fetch();
        if ($fila && password_verify($password, $fila['password_hash'])) {
            if (password_needs_rehash($fila['password_hash'], PASSWORD_DEFAULT)) {
                $upd = db()->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
                $upd->execute([password_hash($password, PASSWORD_DEFAULT), (int)$fila['id']]);
            }
            Auth::login($fila);
            Auth::redirigir_por_rol();
        }
        $intentos = isset($_SESSION['_intentos_login']) ? (int)$_SESSION['_intentos_login'] : 0;
        $intentos++;
        $_SESSION['_intentos_login'] = $intentos;
        if ($intentos >= 5) {
            $_SESSION['_bloqueo_login'] = time() + 300;
            $_SESSION['_intentos_login'] = 0;
            $bloqueado = true;
            $errores[] = 'Demasiados intentos sin éxito. Por seguridad, el acceso queda bloqueado por 5 minutos.';
        } else {
            $errores[] = 'Usuario o contraseña incorrectos. Verifica tus datos e inténtalo de nuevo.';
        }
    }
}

$titulo = 'Iniciar sesión · AULA DIGITAL UNOi';
$descripcion = 'Inicia sesión en AULA DIGITAL UNOi con tu cuenta de alumno o docente del COBACH Guerrero, Plantel 16 Acapulco.';
$volverTexto = 'Volver al inicio';
$volverUrl = url('');
require RAIZ . '/app/Views/auth_head.php';
?>
      <div class="auth-card">
        <aside class="auth-lado">
          <div class="auth-lado__contenido">
            <div class="auth-lado__marca">
              <img class="auth-lado__logo" src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="Logotipo Colegio de Bachilleres del Estado de Guerrero">
              <div>
                <strong>AULA DIGITAL UNOi</strong>
                <span>COBACH Guerrero · Plantel 16 Acapulco</span>
              </div>
            </div>
            <h2>Tu avance académico, siempre a la vista.</h2>
            <p>Consulta tus materias, el avance de cada meta y tu evolución periodo a periodo desde un solo lugar.</p>
            <ul class="auth-lado__lista">
              <li><?= icono('check') ?> <span>Consulta el porcentaje de avance de cada una de tus metas.</span></li>
              <li><?= icono('check') ?> <span>Revisa tu alcance y tu evolución a lo largo del ciclo escolar.</span></li>
              <li><?= icono('check') ?> <span>Acceso personal con tu usuario asignado y tu contraseña.</span></li>
            </ul>
          </div>
          <p class="auth-lado__pie">Uso exclusivo para alumnado y personal docente del COBACH Guerrero, Plantel 16 Acapulco.</p>
        </aside>

        <div class="auth-form">
          <div class="auth-form__cab">
            <span class="eyebrow"><?= icono('credencial') ?> Acceso a la plataforma</span>
            <h1>Iniciar sesión</h1>
            <p>Escribe el usuario y la contraseña de tu cuenta. El sistema te llevará a tu panel según tu perfil.</p>
          </div>

          <?php if ($flash && !empty($flash['mensaje'])): ?>
            <div class="alerta alerta--<?= e($flash['tipo'] === 'ok' ? 'ok' : ($flash['tipo'] === 'error' ? 'error' : 'info')) ?>" role="status" style="margin-top:20px">
              <?= icono($flash['tipo'] === 'ok' ? 'check' : 'info') ?>
              <div><?= e($flash['mensaje']) ?></div>
            </div>
          <?php endif; ?>

          <?php if ($errores): ?>
            <div class="alerta alerta--error" role="alert" style="margin-top:20px">
              <?= icono('alerta') ?>
              <div>
                <?php foreach ($errores as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="campo">
              <label for="usuario">Usuario</label>
              <div class="campo-icono">
                <?= icono('usuario') ?>
                <input class="control" type="text" id="usuario" name="usuario" value="<?= e($usuario) ?>" placeholder="Ej. valeria.aguilar" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="60" required autofocus>
              </div>
              <span class="ayuda">Es el usuario que se te asignó al crear tu cuenta.</span>
            </div>
            <div class="campo">
              <label for="password">Contraseña</label>
              <div class="campo-icono">
                <?= icono('candado') ?>
                <input class="control" type="password" id="password" name="password" placeholder="Escribe tu contraseña" autocomplete="current-password" maxlength="72" required>
                <button class="btn-ojo" type="button" data-ver="password" aria-label="Mostrar contraseña" aria-pressed="false">
                  <?= icono('ojo') ?>
                </button>
              </div>
            </div>
            <button class="btn btn--primario btn--lg btn--bloque" type="submit"<?= $bloqueado ? ' disabled' : '' ?>>
              <?= icono('escudo') ?> Entrar a mi cuenta
            </button>
          </form>

          <p class="auth-form__pie">¿Aún no tienes cuenta? <a class="enlace" href="<?= e(url('registro.php')) ?>">Regístrate como alumno</a></p>
        </div>
      </div>
<?php require RAIZ . '/app/Views/auth_foot.php'; ?>
