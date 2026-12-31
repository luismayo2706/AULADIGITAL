<?php
/**
 * Autenticación y control de roles (administradora / alumno).
 */
final class Auth
{
    /** Usuario autenticado en sesión o null. */
    public static function usuario()
    {
        return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
    }

    /** ¿Hay sesión iniciada? */
    public static function check()
    {
        return self::usuario() !== null;
    }

    /** ¿La sesión es de administradora? */
    public static function es_admin()
    {
        $u = self::usuario();
        return $u !== null && ($u['rol'] ?? '') === 'admin';
    }

    /** ¿La sesión es de alumno? */
    public static function es_alumno()
    {
        $u = self::usuario();
        return $u !== null && ($u['rol'] ?? '') === 'alumno';
    }

    /** Inicia sesión a partir de una fila de la tabla usuarios. */
    public static function login(array $fila)
    {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id'               => (int)$fila['id'],
            'rol'              => $fila['rol'],
            'usuario'          => $fila['usuario'],
            'nombres'          => $fila['nombres'],
            'apellido_paterno' => $fila['apellido_paterno'],
            'apellido_materno' => $fila['apellido_materno'],
            'matricula'        => $fila['matricula'],
            'curp'             => $fila['curp'],
        ];
        unset($_SESSION['_intentos_login'], $_SESSION['_bloqueo_login']);
        $stmt = db()->prepare('UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?');
        $stmt->execute([(int)$fila['id']]);
    }

    /** Cierra la sesión por completo. */
    public static function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], !empty($p['secure']), true);
        }
        session_destroy();
    }

    /** Exige sesión de administradora. */
    public static function requerir_admin()
    {
        $u = self::usuario();
        if ($u === null) {
            flash_set('error', 'Inicia sesión para acceder al panel docente.');
            redirect('login.php');
        }
        if ($u['rol'] !== 'admin') {
            flash_set('error', 'Esta sección es exclusiva de la cuenta docente.');
            redirect('alumno.php');
        }
    }

    /** Exige sesión de alumno. */
    public static function requerir_alumno()
    {
        $u = self::usuario();
        if ($u === null) {
            flash_set('error', 'Inicia sesión para consultar tu avance.');
            redirect('login.php');
        }
        if ($u['rol'] !== 'alumno') {
            redirect('admin/index.php');
        }
    }

    /** Redirige al panel que corresponde al rol autenticado. */
    public static function redirigir_por_rol()
    {
        if (self::es_admin()) {
            redirect('admin/index.php');
        }
        if (self::es_alumno()) {
            redirect('alumno.php');
        }
        redirect('login.php');
    }
}
