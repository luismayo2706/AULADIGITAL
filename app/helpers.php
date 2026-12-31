<?php
/**
 * Funciones auxiliares de AULA DIGITAL UNOi.
 * Compatible con PHP 7.3 (sin sintaxis de PHP 8).
 */

/** Devuelve un valor de configuración. */
function config($clave = null, $porDefecto = null)
{
    $config = isset($GLOBALS['config']) ? $GLOBALS['config'] : [];
    if ($clave === null) {
        return $config;
    }
    return array_key_exists($clave, $config) ? $config[$clave] : $porDefecto;
}

/** Conexión PDO única a MySQL. */
function db()
{
    return Database::pdo();
}

/** Renderiza una vista de app/Views con variables locales. */
function render($vista, array $datos = [])
{
    $archivo = RAIZ . '/app/Views/' . $vista . '.php';
    if (!is_file($archivo)) {
        throw new RuntimeException('Vista no encontrada: ' . $vista);
    }
    extract($datos, EXTR_SKIP);
    include $archivo;
}

/** JSON seguro para incrustar en atributos HTML o <script>. */
function json_attr($datos)
{
    return htmlspecialchars(json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
}

/** Texto seguro para Windows-1252 (PDF / Excel clásico): evita caracteres inválidos. */
function texto_pdf($texto)
{
    $texto = (string)$texto;
    if ($texto === '') {
        return '';
    }
    $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $texto);
    if ($conv === false) {
        $conv = preg_replace('/[^\x20-\x7E]/', '', $texto);
    }
    // Limpia caracteres de control no imprimibles.
    return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$conv);
}

/** Codifica datos para celdas de Excel (UTF-8 válido y sin caracteres de control). */
function texto_excel($texto)
{
    $texto = (string)$texto;
    $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $texto);
    return $texto;
}

/** Escapa texto para HTML (UTF-8). */
function e($valor)
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

/** URL absoluta interna a partir de la base de la app. */
function url($ruta = '')
{
    $base = rtrim((string)config('base_url'), '/');
    if ($ruta === '' || $ruta === null) {
        return $base . '/';
    }
    if (preg_match('#^(https?:)?//#i', $ruta) || strpos($ruta, 'mailto:') === 0) {
        return $ruta;
    }
    return $base . '/' . ltrim($ruta, '/');
}

/** URL de un recurso estático con control de caché por versión. */
function asset($ruta)
{
    return url($ruta) . '?v=' . rawurlencode((string)config('version'));
}

/** Redirige a una ruta interna y detiene la ejecución. */
function redirect($ruta)
{
    header('Location: ' . url($ruta));
    exit;
}

/** Guarda un mensaje flash en sesión. */
function flash_set($tipo, $mensaje)
{
    $_SESSION['_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/** Obtiene y consume el mensaje flash. */
function flash_get()
{
    if (empty($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}

/** Token CSRF de la sesión actual. */
function csrf_token()
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

/** Campo oculto con token CSRF. */
function csrf_field()
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Valida el token CSRF recibido por POST. */
function csrf_valido()
{
    $enviado = isset($_POST['_csrf']) ? (string)$_POST['_csrf'] : '';
    $sesion = isset($_SESSION['_csrf']) ? (string)$_SESSION['_csrf'] : '';
    return $enviado !== '' && $sesion !== '' && hash_equals($sesion, $enviado);
}

/** Exige POST + CSRF válidos; si no, responde con error claro. */
function exigir_post_csrf()
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Método no permitido.');
    }
    if (!csrf_valido()) {
        http_response_code(419);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>Sesión expirada</title></head><body style="font-family:Arial,sans-serif;padding:40px;text-align:center;background:#F3F6F4;color:#1B2430"><h1 style="color:#0B6E3B">Sesión expirada</h1><p>Recarga la página e inténtalo de nuevo.</p><p><a href="' . e(url('')) . '" style="color:#0B6E3B">Volver al inicio</a></p></body></html>';
        exit;
    }
}

/** Convierte a MAYÚSCULAS y normaliza espacios (UTF-8). */
function mayusculas($texto)
{
    $texto = preg_replace('/\s+/u', ' ', trim((string)$texto));
    return mb_strtoupper($texto, 'UTF-8');
}

/** Minúsculas UTF-8. */
function minusculas($texto)
{
    return mb_strtolower(trim((string)$texto), 'UTF-8');
}

/** Quita acentos y caracteres especiales; devuelve minúsculas ASCII [a-z0-9]. */
function normalizar_ascii($texto)
{
    $texto = mb_strtolower((string)$texto, 'UTF-8');
    $mapa = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ];
    $texto = strtr($texto, $mapa);
    $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);
    return trim($texto);
}

/**
 * Genera el usuario base a partir del primer nombre y el apellido paterno.
 * Ej.: "MARÍA JOSÉ" + "DE LA CRUZ" => "maria.delacruz".
 */
function usuario_base($nombres, $apellidoPaterno)
{
    $partesNombre = explode(' ', normalizar_ascii($nombres));
    $primerNombre = isset($partesNombre[0]) ? $partesNombre[0] : '';
    $partesApellido = explode(' ', normalizar_ascii($apellidoPaterno));
    $apellido = implode('', $partesApellido);
    if ($primerNombre === '' || $apellido === '') {
        return '';
    }
    return substr($primerNombre, 0, 24) . '.' . substr($apellido, 0, 30);
}

/** Devuelve un usuario único; agrega sufijo numérico si ya existe. */
function usuario_unico($base)
{
    $base = substr($base, 0, 56);
    $candidato = $base;
    $n = 2;
    while (true) {
        $stmt = db()->prepare('SELECT 1 FROM usuarios WHERE usuario = ? LIMIT 1');
        $stmt->execute([$candidato]);
        if (!$stmt->fetchColumn()) {
            return $candidato;
        }
        $candidato = $base . $n;
        $n++;
        if ($n > 9999) {
            return $base . '.' . bin2hex(random_bytes(3));
        }
    }
}

/** Valida la estructura completa de una CURP (18 caracteres, MAYÚSCULAS). */
function curp_valida($curp)
{
    if (!preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]$/', (string)$curp)) {
        return false;
    }
    $anio = (int)substr($curp, 4, 2);
    $mes  = (int)substr($curp, 6, 2);
    $dia  = (int)substr($curp, 8, 2);
    // Años válidos para estudiantes de bachillerato: 19xx / 20xx; checkdate valida día/mes.
    if ($anio < 0 || $anio > 99) {
        return false;
    }
    return checkdate($mes, $dia, 2000 + ($anio % 100)) || checkdate($mes, $dia, 1900 + $anio);
}

/** Matrícula válida: 6 a 20 caracteres alfanuméricos (guion permitido). */
function matricula_valida($matricula)
{
    return (bool)preg_match('/^[A-Z0-9][A-Z0-9\-]{4,19}$/', (string)$matricula);
}

/** Contraseña alumno: mínimo 8 caracteres, al menos una letra y un número. */
function password_valida($password)
{
    $len = strlen((string)$password);
    return $len >= 8 && $len <= 72 && preg_match('/[A-Za-z]/', $password) && preg_match('/[0-9]/', $password);
}

/** Nombre completo para mostrar: "NOMBRES APELLIDO_PATERNO APELLIDO_MATERNO". */
function nombre_completo($fila)
{
    return trim(($fila['nombres'] ?? '') . ' ' . ($fila['apellido_paterno'] ?? '') . ' ' . ($fila['apellido_materno'] ?? ''));
}

/** Nombre de lista institucional: "APELLIDO_PATERNO APELLIDO_MATERNO, NOMBRES". */
function nombre_lista($fila)
{
    $apellidos = trim(($fila['apellido_paterno'] ?? '') . ' ' . ($fila['apellido_materno'] ?? ''));
    return $apellidos . ', ' . ($fila['nombres'] ?? '');
}

/** Iniciales para avatares a partir de nombres y apellidos. */
function iniciales($fila)
{
    $n = trim((string)($fila['nombres'] ?? ''));
    $p = trim((string)($fila['apellido_paterno'] ?? ''));
    $ini = ($n !== '' ? mb_substr($n, 0, 1, 'UTF-8') : '') . ($p !== '' ? mb_substr($p, 0, 1, 'UTF-8') : '');
    return $ini !== '' ? mb_strtoupper($ini, 'UTF-8') : 'AL';
}

/** Formatea porcentaje con un decimal: 74.2% */
function pct($valor, $decimales = 1)
{
    return number_format((float)$valor, $decimales) . '%';
}

/** Formatea número con separador de miles. */
function num($valor, $decimales = 0)
{
    return number_format((float)$valor, $decimales);
}

/** Clasificación cualitativa del avance promedio de un alumno. */
function clasificar_avance($promedio)
{
    $promedio = (float)$promedio;
    if ($promedio >= 80) {
        return ['clave' => 'avanzado', 'etiqueta' => 'Avanzado', 'clase' => 'avanzado'];
    }
    if ($promedio >= 60) {
        return ['clave' => 'proceso', 'etiqueta' => 'En proceso', 'clase' => 'proceso'];
    }
    return ['clave' => 'apoyo', 'etiqueta' => 'Requiere apoyo', 'clase' => 'apoyo'];
}

/** Etiqueta legible de un estado de avance. */
function etiqueta_estado($estado)
{
    $mapa = [
        'alcanzado'   => 'Alcanzado',
        'en_proceso'  => 'En proceso',
        'no_iniciado' => 'No iniciado',
    ];
    return isset($mapa[$estado]) ? $mapa[$estado] : (string)$estado;
}

/** Etiqueta legible de un periodo YYYY-MM: "Diciembre 2026". */
function periodo_etiqueta($periodo)
{
    $meses = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    if (!preg_match('/^(\d{4})-(\d{2})$/', (string)$periodo, $m)) {
        return (string)$periodo;
    }
    $mes = (int)$m[2];
    return (isset($meses[$mes]) ? $meses[$mes] : $m[2]) . ' ' . $m[1];
}

/** Etiqueta corta de periodo: "DIC 26" */
function periodo_corto($periodo)
{
    $meses = [1 => 'ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];
    if (!preg_match('/^(\d{4})-(\d{2})$/', (string)$periodo, $m)) {
        return (string)$periodo;
    }
    $mes = (int)$m[2];
    return (isset($meses[$mes]) ? $meses[$mes] : $m[2]) . ' ' . substr($m[1], 2, 2);
}

/** Fecha larga en español: "Jueves, 31 de diciembre de 2026". */
function fecha_larga_es($timestamp = null)
{
    $ts = $timestamp === null ? time() : (int)$timestamp;
    $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $diaSemana = $dias[(int)date('w', $ts)];
    return ucfirst($diaSemana) . ', ' . (int)date('j', $ts) . ' de ' . $meses[(int)date('n', $ts)] . ' de ' . date('Y', $ts);
}

/** Fecha corta dd/mm/aaaa. */
function fecha_corta($fecha)
{
    if (empty($fecha)) {
        return '—';
    }
    $ts = is_numeric($fecha) ? (int)$fecha : strtotime((string)$fecha);
    return $ts ? date('d/m/Y', $ts) : (string)$fecha;
}

/** Fecha y hora corta dd/mm/aaaa hh:mm. */
function fecha_hora($fecha)
{
    if (empty($fecha)) {
        return '—';
    }
    $ts = is_numeric($fecha) ? (int)$fecha : strtotime((string)$fecha);
    return $ts ? date('d/m/Y H:i', $ts) : (string)$fecha;
}

/** Icono SVG del sprite (use href). */
function icono($nombre, $clase = '')
{
    $cl = 'ico' . ($clase !== '' ? ' ' . trim($clase) : '');
    return '<svg class="' . e($cl) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($nombre) . '"></use></svg>';
}

/** Aborta con una página de error sencilla y consistente. */
function abortar($codigo, $titulo, $mensaje)
{
    http_response_code($codigo);
    header('Content-Type: text/html; charset=UTF-8');
    $inicio = e(url(''));
    echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($titulo) . '</title><style>body{margin:0;font-family:Arial,Helvetica,sans-serif;background:#F3F6F4;color:#1B2430;display:grid;place-items:center;min-height:100vh;padding:24px}.caja{max-width:520px;background:#fff;border:1px solid #E4E7EB;border-radius:18px;padding:36px;text-align:center;box-shadow:0 20px 50px -30px rgba(8,61,34,.35)}h1{color:#0B6E3B;font-size:24px;margin:0 0 10px}p{color:#52606D;line-height:1.6;margin:0 0 22px}a{display:inline-block;background:#0B6E3B;color:#fff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:10px}</style></head><body><div class="caja"><h1>' . e($titulo) . '</h1><p>' . e($mensaje) . '</p><a href="' . $inicio . '">Volver al inicio</a></div></body></html>';
    exit;
}
