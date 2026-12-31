<?php
/**
 * Registro de alumno · AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco
 */
require __DIR__ . '/app/bootstrap.php';

if (Auth::check()) {
    Auth::redirigir_por_rol();
}

$errores = [];
$valores = [
    'apellido_paterno' => '',
    'apellido_materno' => '',
    'nombres'          => '',
    'matricula'        => '',
    'curp'             => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    exigir_post_csrf();

    $valores['apellido_paterno'] = mayusculas($_POST['apellido_paterno'] ?? '');
    $valores['apellido_materno'] = mayusculas($_POST['apellido_materno'] ?? '');
    $valores['nombres']          = mayusculas($_POST['nombres'] ?? '');
    $valores['matricula']        = mayusculas($_POST['matricula'] ?? '');
    $valores['curp']             = mayusculas($_POST['curp'] ?? '');
    $password  = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password_confirmacion'] ?? '');

    if ($valores['apellido_paterno'] === '') {
        $errores[] = 'El apellido paterno es obligatorio.';
    } elseif (mb_strlen($valores['apellido_paterno'], 'UTF-8') < 2) {
        $errores[] = 'El apellido paterno debe tener al menos 2 caracteres.';
    }

    if ($valores['apellido_materno'] === '') {
        $errores[] = 'El apellido materno es obligatorio.';
    } elseif (mb_strlen($valores['apellido_materno'], 'UTF-8') < 2) {
        $errores[] = 'El apellido materno debe tener al menos 2 caracteres.';
    }

    if ($valores['nombres'] === '') {
        $errores[] = 'El nombre o nombres son obligatorios.';
    } elseif (mb_strlen($valores['nombres'], 'UTF-8') < 2) {
        $errores[] = 'El nombre debe tener al menos 2 caracteres.';
    }

    if ($valores['matricula'] === '') {
        $errores[] = 'El número de control o matrícula es obligatorio.';
    } elseif (!matricula_valida($valores['matricula'])) {
        $errores[] = 'La matrícula debe tener entre 5 y 20 caracteres y usar solo letras, números o guion.';
    }

    if ($valores['curp'] === '') {
        $errores[] = 'La CURP es obligatoria.';
    } elseif (!curp_valida($valores['curp'])) {
        $errores[] = 'La CURP no es válida. Verifica que tenga 18 caracteres y que la fecha y los datos sean correctos.';
    }

    if (!password_valida($password)) {
        $errores[] = 'La contraseña debe tener al menos 8 caracteres e incluir al menos una letra y un número.';
    }
    if ($password !== $password2) {
        $errores[] = 'La confirmación de contraseña no coincide.';
    }

    $usuarioGenerado = '';
    if (!$errores) {
        $base = usuario_base($valores['nombres'], $valores['apellido_paterno']);
        if ($base === '') {
            $errores[] = 'No fue posible generar un usuario con el nombre y apellido proporcionados. Revisa que estén escritos correctamente.';
        } else {
            // Verificar duplicados antes de insertar.
            $stmt = db()->prepare('SELECT id FROM usuarios WHERE curp = ? LIMIT 1');
            $stmt->execute([$valores['curp']]);
            if ($stmt->fetch()) {
                $errores[] = 'Ya existe una cuenta registrada con esta CURP. Si ya te registraste, inicia sesión con tu usuario y contraseña.';
            }

            $stmt = db()->prepare('SELECT id FROM usuarios WHERE matricula = ? LIMIT 1');
            $stmt->execute([$valores['matricula']]);
            if ($stmt->fetch()) {
                $errores[] = 'Ya existe una cuenta registrada con este número de control o matrícula.';
            }

            if (!$errores) {
                $usuarioGenerado = usuario_unico($base);
                try {
                    $pdo = db();
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare(
                        "INSERT INTO usuarios (rol, usuario, password_hash, nombres, apellido_paterno, apellido_materno, matricula, curp, activo, es_demo, creado_en)
                         VALUES ('alumno', ?, ?, ?, ?, ?, ?, ?, 1, 0, NOW())"
                    );
                    $stmt->execute([
                        $usuarioGenerado,
                        password_hash($password, PASSWORD_DEFAULT),
                        $valores['nombres'],
                        $valores['apellido_paterno'],
                        $valores['apellido_materno'],
                        $valores['matricula'],
                        $valores['curp'],
                    ]);
                    $alumnoId = (int)$pdo->lastInsertId();
                    $stmt = $pdo->prepare('INSERT IGNORE INTO inscripciones (alumno_id, materia_id, grupo) SELECT ?, id, NULL FROM materias WHERE activa = 1');
                    $stmt->execute([$alumnoId]);
                    $pdo->commit();

                    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
                    $stmt->execute([$alumnoId]);
                    $nuevo = $stmt->fetch();
                    if ($nuevo) {
                        Auth::login($nuevo);
                        flash_set('ok', 'Tu cuenta fue creada correctamente. Tu usuario asignado es: ' . $usuarioGenerado . '.');
                        redirect('alumno.php');
                    }
                    flash_set('ok', 'Tu cuenta fue creada. Tu usuario asignado es: ' . $usuarioGenerado . '. Inicia sesión para continuar.');
                    redirect('login.php');
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('[AulaGaleana] Error al registrar alumno: ' . $e->getMessage());
                    // Duplicado por carrera (race condition) o índice único.
                    $msg = $e->getMessage();
                    if (stripos($msg, 'uq_usuarios_usuario') !== false) {
                        $errores[] = 'El usuario generado ya existe. Intenta registrar de nuevo; el sistema asignará uno disponible.';
                    } elseif (stripos($msg, 'uq_usuarios_curp') !== false) {
                        $errores[] = 'Ya existe una cuenta registrada con esta CURP.';
                    } elseif (stripos($msg, 'uq_usuarios_matricula') !== false) {
                        $errores[] = 'Ya existe una cuenta registrada con este número de control o matrícula.';
                    } else {
                        $errores[] = 'No fue posible completar el registro en este momento. Inténtalo nuevamente.';
                    }
                }
            }
        }
    }
}

$titulo = 'Crear cuenta de alumno · AULA DIGITAL UNOi';
$descripcion = 'Regístrate como alumno en AULA DIGITAL UNOi del COBACH Guerrero, Plantel 16 Acapulco para consultar tus avances y alcances.';
$volverTexto = 'Volver al inicio';
$volverUrl = url('');
require RAIZ . '/app/Views/auth_head.php';

$usuarioPrevio = '';
if ($valores['nombres'] !== '' && $valores['apellido_paterno'] !== '') {
    $usuarioPrevio = usuario_base($valores['nombres'], $valores['apellido_paterno']);
}
?>
      <div class="auth-card auth-card--registro">
        <div class="auth-form">
          <div class="auth-pasos" aria-label="Pasos de registro">
            <span>1. Datos personales</span>
            <i aria-hidden="true"></i>
            <span>2. Tu cuenta</span>
          </div>
          <div class="auth-form__cab">
            <span class="eyebrow"><?= icono('usuario') ?> Registro de alumno</span>
            <h1>Crea tu cuenta</h1>
            <p>Captura tus datos tal como aparecen en tus documentos. El sistema generará tu usuario automáticamente y tú elegirás tu contraseña.</p>
          </div>

          <?php if ($errores): ?>
            <div class="alerta alerta--error" role="alert" style="margin-top:18px">
              <?= icono('alerta') ?>
              <div>
                <strong>Revisa la información capturada:</strong>
                <ul>
                  <?php foreach ($errores as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
              </div>
            </div>
          <?php endif; ?>

          <form method="post" action="<?= e(url('registro.php')) ?>" novalidate data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="usuario_generado" id="usuario_generado" value="<?= e($usuarioPrevio) ?>">

            <div class="auth-seccion"><span class="auth-seccion__num">1</span> Datos personales</div>

            <div class="form-grid">
              <div class="campo">
                <label for="apellido_paterno">Apellido paterno <span class="req">*</span></label>
                <input class="control control--mayus" type="text" id="apellido_paterno" name="apellido_paterno" value="<?= e($valores['apellido_paterno']) ?>" placeholder="EJ. GARCÍA" autocomplete="family-name" maxlength="80" required data-mayus>
              </div>
              <div class="campo">
                <label for="apellido_materno">Apellido materno <span class="req">*</span></label>
                <input class="control control--mayus" type="text" id="apellido_materno" name="apellido_materno" value="<?= e($valores['apellido_materno']) ?>" placeholder="EJ. LÓPEZ" autocomplete="additional-name" maxlength="80" required data-mayus>
              </div>
              <div class="campo campo--ancho">
                <label for="nombres">Nombre(s) <span class="req">*</span></label>
                <input class="control control--mayus" type="text" id="nombres" name="nombres" value="<?= e($valores['nombres']) ?>" placeholder="EJ. MARÍA FERNANDA" autocomplete="given-name" maxlength="120" required data-mayus>
              </div>
              <div class="campo">
                <label for="matricula">Número de control / matrícula <span class="req">*</span></label>
                <input class="control control--mayus" type="text" id="matricula" name="matricula" value="<?= e($valores['matricula']) ?>" placeholder="EJ. AC26-0123" autocomplete="off" maxlength="20" required data-mayus>
                <span class="ayuda">El número que te asignó el plantel.</span>
              </div>
              <div class="campo">
                <label for="curp">CURP <span class="req">*</span></label>
                <input class="control control--mayus mono" type="text" id="curp" name="curp" value="<?= e($valores['curp']) ?>" placeholder="AAAA000000HGRRRRA0" autocomplete="off" maxlength="18" minlength="18" pattern="[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]" required data-mayus>
                <span class="ayuda" id="curp-ayuda">18 caracteres, tal como aparece en tu documento.</span>
              </div>
            </div>

            <div class="auth-seccion"><span class="auth-seccion__num">2</span> Tu cuenta de acceso</div>

            <div class="alerta alerta--info" style="margin-bottom:16px">
              <?= icono('info') ?>
              <div><strong>Tu usuario se asigna automáticamente.</strong> Se forma con tu primer nombre y tu apellido paterno (ejemplo: <span class="mono">maria.garcia</span>). No necesitas inventarlo.</div>
            </div>

            <div class="form-grid">
              <div class="campo">
                <label for="password">Contraseña <span class="req">*</span></label>
                <div class="campo-icono">
                  <?= icono('candado') ?>
                  <input class="control" type="password" id="password" name="password" placeholder="Crea una contraseña segura" autocomplete="new-password" minlength="8" maxlength="72" required>
                  <button class="btn-ojo" type="button" data-ver="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= icono('ojo') ?></button>
                </div>
                <span class="ayuda">Mínimo 8 caracteres, con al menos una letra y un número.</span>
              </div>
              <div class="campo">
                <label for="password_confirmacion">Confirmar contraseña <span class="req">*</span></label>
                <div class="campo-icono">
                  <?= icono('candado') ?>
                  <input class="control" type="password" id="password_confirmacion" name="password_confirmacion" placeholder="Repite tu contraseña" autocomplete="new-password" minlength="8" maxlength="72" required>
                  <button class="btn-ojo" type="button" data-ver="password_confirmacion" aria-label="Mostrar confirmación de contraseña" aria-pressed="false"><?= icono('ojo') ?></button>
                </div>
              </div>
            </div>

            <button class="btn btn--primario btn--lg btn--bloque" type="submit" style="margin-top:8px">
              <?= icono('check') ?> Crear mi cuenta
            </button>
          </form>

          <p class="auth-form__pie">¿Ya tienes cuenta? <a class="enlace" href="<?= e(url('login.php')) ?>">Inicia sesión</a></p>
        </div>

        <aside class="registro-lado" aria-label="Información de tu cuenta">
          <span class="eyebrow"><?= icono('chispa') ?> Tu usuario asignado</span>
          <h2>Así quedará tu acceso</h2>
          <p>Al escribir tu nombre y apellido paterno verás aquí el usuario que el sistema te asignará.</p>

          <div class="preview-usuario">
            <div class="preview-usuario__etiqueta"><?= icono('usuario') ?> Usuario de acceso</div>
            <div class="preview-usuario__valor<?= $usuarioPrevio === '' ? ' preview-usuario__valor--vacio' : '' ?>" id="usuario-preview" aria-live="polite"><?= e($usuarioPrevio !== '' ? $usuarioPrevio : 'Se generará con tu nombre y apellido paterno') ?></div>
            <p class="preview-usuario__nota">Si ese usuario ya existe, el sistema agregará un número al final para que sea único.</p>
          </div>

          <div class="reglas" aria-label="Requisitos de contraseña">
            <p style="font-size:11px;font-weight:700;letter-spacing:0.1em;text-transform:uppercase;color:var(--gris-500);margin:8px 0 2px">Tu contraseña debe tener:</p>
            <div class="regla" data-regla="len"><?= icono('info') ?> <span>Al menos 8 caracteres</span></div>
            <div class="regla" data-regla="letra"><?= icono('info') ?> <span>Al menos una letra</span></div>
            <div class="regla" data-regla="numero"><?= icono('info') ?> <span>Al menos un número</span></div>
            <div class="regla" data-regla="coincide"><?= icono('info') ?> <span>La confirmación debe coincidir</span></div>
          </div>

          <div class="registro-lado__pie">
            <p><?= icono('escudo') ?> Tus datos se usan únicamente para identificar tu cuenta y dar seguimiento a tu avance académico dentro de la plataforma.</p>
          </div>
        </aside>
      </div>
<?php require RAIZ . '/app/Views/auth_foot.php'; ?>
