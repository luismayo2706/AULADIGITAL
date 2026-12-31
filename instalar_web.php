<?php
/**
 * Instalador web (usar solo una vez en hosting). BÓRRALO después de instalar.
 */
ini_set('display_errors', '1');
error_reporting(E_ALL);
header('Content-Type: text/html; charset=UTF-8');

$raiz = __DIR__;
$configPath = $raiz . '/config/database.local.php';
$mensaje = '';
$error = '';
$ok = false;

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim((string)($_POST['host'] ?? '127.0.0.1'));
    $port = trim((string)($_POST['port'] ?? '3306'));
    $db   = trim((string)($_POST['database'] ?? ''));
    $user = trim((string)($_POST['username'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $conDemo = isset($_POST['demo']) && $_POST['demo'] === '1';

    if ($db === '' || $user === '' || $host === '') {
        $error = 'Completa host, base de datos y usuario.';
    } else {
        $config = "<?php\nreturn [\n    'host' => " . var_export($host,true) . ",\n    'port' => " . var_export($port,true) . ",\n    'database' => " . var_export($db,true) . ",\n    'username' => " . var_export($user,true) . ",\n    'password' => " . var_export($pass,true) . ",\n    'charset' => 'utf8mb4',\n];\n";
        if (@file_put_contents($configPath, $config) === false) {
            $error = 'No se pudo escribir config/database.local.php. Revisa permisos.';
        } else {
            // Ejecutar seed
            $cmd = PHP_BINARY . ' ' . escapeshellarg($raiz . '/database/seed.php');
            // En hosting a veces PHP_BINARY no está disponible; hacemos include directo.
            try {
                $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/instalar_web.php';
                if (!defined('RAIZ')) define('RAIZ', $raiz);
                // Cargar seed como CLI simulado
                $prev = defined('PHP_SAPI') ? PHP_SAPI : '';
                // no podemos redefinir SAPI; ejecutamos el SQL directamente
                require $raiz . '/app/bootstrap.php';
                $pdo = db();
                $sql = file_get_contents($raiz . '/database/schema.mysql.sql');
                $lineas = preg_split('/\r\n|\r|\n/', $sql);
                $sentencia = '';
                foreach ($lineas as $linea) {
                    $limpia = trim($linea);
                    if ($limpia === '' || strpos($limpia, '--') === 0) continue;
                    $sentencia .= $linea . "\n";
                    if (substr($limpia, -1) === ';') {
                        $pdo->exec($sentencia);
                        $sentencia = '';
                    }
                }
                // admin
                $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
                $stmt->execute(['ada.galeana']);
                if (!$stmt->fetchColumn()) {
                    $hash = password_hash('gaba1963', PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO usuarios (rol, usuario, password_hash, nombres, apellido_paterno, apellido_materno, activo, es_demo, creado_en) VALUES ('admin','ada.galeana',?,'MA. ADA','GALEANA','BAUTISTA',1,0,NOW())");
                    $stmt->execute([$hash]);
                }
                // materias/metas
                $materias = $pdo->query('SELECT * FROM materias ORDER BY orden ASC, id ASC')->fetchAll();
                if (!$materias) {
                    $stmt = $pdo->prepare('INSERT INTO materias (clave, nombre, semestre, descripcion, orden, activa) VALUES (?, ?, ?, ?, ?, 1)');
                    $base = [
                        ['MAT-1', 'Materia 1', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
                        ['MAT-2', 'Materia 2', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
                        ['MAT-3', 'Materia 3', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
                    ];
                    foreach ($base as $i => $m) { $stmt->execute([$m[0],$m[1],$m[2],$m[3],$i+1]); }
                    $materias = $pdo->query('SELECT * FROM materias ORDER BY orden ASC, id ASC')->fetchAll();
                }
                $stmtMeta = $pdo->prepare('INSERT INTO metas (materia_id, titulo, descripcion, orden, activa) VALUES (?, ?, ?, ?, 1)');
                foreach ($materias as $m) {
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM metas WHERE materia_id = ?');
                    $stmt->execute([(int)$m['id']]);
                    if ((int)$stmt->fetchColumn() === 0) {
                        for ($k=1;$k<=4;$k++) $stmtMeta->execute([(int)$m['id'], 'Meta '.$k.' · Por definir', 'Descripción de la meta por completar.', $k]);
                    }
                }
                $pdo->exec("INSERT INTO configuracion (clave, valor) VALUES ('ciclo_escolar','2026-2027') ON DUPLICATE KEY UPDATE valor=VALUES(valor)");

                if ($conDemo) {
                    $hayDemo = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol='alumno' AND es_demo=1")->fetchColumn();
                    if ($hayDemo === 0) {
                        // Ejecuta el seed CLI en proceso separado si es posible, si no, indica al usuario.
                        $mensaje .= ' Base instalada. Para cargar datos demo ejecuta database/seed.php desde consola o repite con la opción demo en un entorno con PHP CLI.';
                    }
                }

                $ok = true;
                $mensaje = 'Instalación completada. Base de datos y cuenta docente creadas.';
            } catch (Throwable $e) {
                $error = 'Error durante la instalación: ' . h($e->getMessage());
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalar AULA DIGITAL UNOi</title>
<style>
body{font-family:Arial,sans-serif;background:#F3F6F4;color:#1B2430;margin:0;padding:24px}
.card{max-width:720px;margin:0 auto;background:#fff;border:1px solid #E4E7EB;border-radius:18px;padding:28px;box-shadow:0 20px 50px -30px rgba(8,61,34,.25)}
h1{color:#0B6E3B;margin:0 0 8px;font-size:28px} p{line-height:1.6}
label{display:block;font-weight:700;margin:12px 0 6px;font-size:13px}
input{width:100%;padding:12px 14px;border:1px solid #CBD2D9;border-radius:10px;font-size:14px;box-sizing:border-box}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
button{margin-top:18px;background:#0B6E3B;color:#fff;border:0;padding:14px 20px;border-radius:12px;font-weight:700;font-size:15px;cursor:pointer;width:100%}
.alert{padding:12px 14px;border-radius:10px;margin:14px 0}.ok{background:#ECFDF3;border:1px solid #ABEFC6;color:#085D3A}.err{background:#FEF3F2;border:1px solid #FECDCA;color:#912018}
.warn{background:#FFFAEB;border:1px solid #FEDF89;color:#93370D}
@media(max-width:640px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="card">
  <h1>AULA DIGITAL UNOi</h1>
  <p>Instalador web para hosting (InfinityFree). <strong>Borra este archivo</strong> (<code>instalar_web.php</code>) cuando termine.</p>
  <?php if ($ok): ?><div class="alert ok"><?= $mensaje ?><br><br><strong>URL:</strong> abre la carpeta principal de tu sitio.<br><strong>Docente:</strong> ada.galeana / gaba1963 (cámbiala).<br><br><strong>Ahora borra <code>instalar_web.php</code> del servidor.</strong></div><?php endif; ?>
  <?php if ($error): ?><div class="alert err"><?= $error ?></div><?php endif; ?>
  <div class="alert warn">Usa los datos de MySQL que te da InfinityFree (el host NO es localhost; suele ser <code>sqlXXX.infinityfree.com</code>).</div>
  <form method="post">
    <div class="grid">
      <div><label>Host MySQL</label><input name="host" value="<?= h($_POST['host'] ?? 'sqlXXX.infinityfree.com') ?>" required></div>
      <div><label>Puerto</label><input name="port" value="<?= h($_POST['port'] ?? '3306') ?>"></div>
      <div><label>Nombre de base de datos</label><input name="database" value="<?= h($_POST['database'] ?? '') ?>" required></div>
      <div><label>Usuario MySQL</label><input name="username" value="<?= h($_POST['username'] ?? '') ?>" required></div>
    </div>
    <label>Contraseña MySQL</label>
    <input name="password" type="password" value="">
    <label style="display:flex;gap:8px;align-items:center;font-weight:400;margin-top:14px"><input type="checkbox" name="demo" value="1" style="width:auto"> Cargar datos demo (opcional; si no carga aquí, ejecuta seed por CLI)</label>
    <button type="submit">Instalar AULA DIGITAL UNOi</button>
  </form>
</div>
</body>
</html>
