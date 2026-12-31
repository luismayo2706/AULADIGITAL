<?php
/**
 * Consultas y operaciones de datos de AULA DIGITAL UNOi.
 * Todas las consultas usan sentencias preparadas.
 */

/** Periodos (cortes) disponibles, orden ascendente. */
function periodos_disponibles()
{
    return db()->query('SELECT DISTINCT periodo FROM avances ORDER BY periodo ASC')->fetchAll(PDO::FETCH_COLUMN);
}

/** Periodo más reciente con registros de avance (o null). */
function periodo_actual()
{
    $periodos = periodos_disponibles();
    return $periodos ? end($periodos) : null;
}

/** Periodo inmediato anterior a uno dado. */
function periodo_anterior($periodo)
{
    if ($periodo === null || $periodo === '') {
        return null;
    }
    $stmt = db()->prepare('SELECT MAX(periodo) FROM avances WHERE periodo < ?');
    $stmt->execute([$periodo]);
    $prev = $stmt->fetchColumn();
    return $prev !== null && $prev !== false ? $prev : null;
}

/** Agregado de avance y alcance para un periodo. */
function agregado_periodo($periodo)
{
    $vacio = ['avance' => 0.0, 'alcance' => 0.0, 'evaluadas' => 0, 'alcanzadas' => 0, 'alumnos' => 0];
    if ($periodo === null || $periodo === '') {
        return $vacio;
    }
    $stmt = db()->prepare(
        "SELECT COALESCE(AVG(a.porcentaje), 0) AS avance,
                COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0), 0) AS alcance,
                COUNT(*) AS evaluadas,
                COALESCE(SUM(a.estado = 'alcanzado'), 0) AS alcanzadas,
                COUNT(DISTINCT a.alumno_id) AS alumnos
         FROM avances a
         JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
         JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
         WHERE a.periodo = ?"
    );
    $stmt->execute([$periodo]);
    $r = $stmt->fetch();
    return [
        'avance'     => (float)$r['avance'],
        'alcance'    => (float)$r['alcance'],
        'evaluadas'  => (int)$r['evaluadas'],
        'alcanzadas' => (int)$r['alcanzadas'],
        'alumnos'    => (int)$r['alumnos'],
    ];
}

/** Indicadores principales del panel docente. */
function kpis_generales($periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $pdo = db();
    $alumnos = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'alumno' AND activo = 1")->fetchColumn();
    $demo = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'alumno' AND activo = 1 AND es_demo = 1")->fetchColumn();
    $materias = (int)$pdo->query("SELECT COUNT(*) FROM materias WHERE activa = 1")->fetchColumn();
    $metas = (int)$pdo->query("SELECT COUNT(*) FROM metas mt JOIN materias m ON m.id = mt.materia_id AND m.activa = 1 WHERE mt.activa = 1")->fetchColumn();

    $actual = agregado_periodo($periodo);
    $anteriorPeriodo = periodo_anterior($periodo);
    $anterior = agregado_periodo($anteriorPeriodo);

    return [
        'periodo'          => $periodo,
        'periodo_anterior' => $anteriorPeriodo,
        'alumnos'          => $alumnos,
        'demo'             => $demo,
        'materias'         => $materias,
        'metas'            => $metas,
        'avance'           => $actual['avance'],
        'alcance'          => $actual['alcance'],
        'evaluadas'        => $actual['evaluadas'],
        'alcanzadas'       => $actual['alcanzadas'],
        'alumnos_con_avance' => $actual['alumnos'],
        'delta_avance'     => $anteriorPeriodo !== null ? $actual['avance'] - $anterior['avance'] : null,
        'delta_alcance'    => $anteriorPeriodo !== null ? $actual['alcance'] - $anterior['alcance'] : null,
        'avance_anterior'  => $anterior['avance'],
        'alcance_anterior' => $anterior['alcance'],
    ];
}

/** Serie de evolución por periodo (para la gráfica de líneas). */
function evolucion_periodos()
{
    $sql = "SELECT a.periodo,
                   AVG(a.porcentaje) AS avance,
                   COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0), 0) AS alcance,
                   COUNT(DISTINCT a.alumno_id) AS alumnos
            FROM avances a
            JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
            JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
            GROUP BY a.periodo
            ORDER BY a.periodo ASC";
    $filas = db()->query($sql)->fetchAll();
    $salida = [];
    foreach ($filas as $f) {
        $salida[] = [
            'periodo'  => $f['periodo'],
            'etiqueta' => periodo_etiqueta($f['periodo']),
            'corto'    => periodo_corto($f['periodo']),
            'avance'   => round((float)$f['avance'], 1),
            'alcance'  => round((float)$f['alcance'], 1),
            'alumnos'  => (int)$f['alumnos'],
        ];
    }
    return $salida;
}

/** Distribución de evaluaciones por estado en un periodo. */
function distribucion_estados($periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $conteo = ['alcanzado' => 0, 'en_proceso' => 0, 'no_iniciado' => 0];
    if ($periodo !== null && $periodo !== '') {
        $stmt = db()->prepare(
            "SELECT a.estado, COUNT(*) AS total
             FROM avances a
             JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
             JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
             WHERE a.periodo = ?
             GROUP BY a.estado"
        );
        $stmt->execute([$periodo]);
        foreach ($stmt->fetchAll() as $f) {
            if (isset($conteo[$f['estado']])) {
                $conteo[$f['estado']] = (int)$f['total'];
            }
        }
    }
    $total = array_sum($conteo);
    $items = [];
    foreach (['alcanzado', 'en_proceso', 'no_iniciado'] as $estado) {
        $items[] = [
            'estado'     => $estado,
            'etiqueta'   => etiqueta_estado($estado),
            'total'      => $conteo[$estado],
            'porcentaje' => $total > 0 ? round(100 * $conteo[$estado] / $total, 1) : 0.0,
        ];
    }
    return ['total' => $total, 'items' => $items];
}

/** Resumen por materia en un periodo. */
function resumen_materias($periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;
    $stmt = db()->prepare(
        "SELECT m.id, m.clave, m.nombre, m.semestre, m.descripcion,
                (SELECT COUNT(*) FROM inscripciones i WHERE i.materia_id = m.id) AS alumnos,
                COALESCE(x.avance, 0) AS avance,
                COALESCE(x.alcance, 0) AS alcance,
                COALESCE(x.evaluadas, 0) AS evaluadas,
                COALESCE(x.alumnos_alcanzaron, 0) AS alumnos_alcanzaron
         FROM materias m
         LEFT JOIN (
            SELECT mt.materia_id, AVG(a.porcentaje) AS avance,
                   100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0) AS alcance,
                   COUNT(*) AS evaluadas,
                   COUNT(DISTINCT CASE WHEN a.estado = 'alcanzado' THEN a.alumno_id END) AS alumnos_alcanzaron
            FROM avances a
            JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
            WHERE a.periodo = ?
            GROUP BY mt.materia_id
         ) x ON x.materia_id = m.id
         WHERE m.activa = 1
         ORDER BY m.orden ASC, m.id ASC"
    );
    $stmt->execute([$periodo]);
    $filas = $stmt->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['alumnos'] = (int)$f['alumnos'];
        $f['avance'] = round((float)$f['avance'], 1);
        $f['alcance'] = round((float)$f['alcance'], 1);
        $f['evaluadas'] = (int)$f['evaluadas'];
        $f['alumnos_alcanzaron'] = (int)$f['alumnos_alcanzaron'];
    }
    unset($f);
    return $filas;
}

/** Resumen de metas de aprendizaje (opcionalmente de una materia). */
function metas_resumen($periodo = null, $materiaId = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;
    $sql = "SELECT mt.id, mt.titulo, mt.descripcion, mt.orden, m.id AS materia_id, m.nombre AS materia, m.clave AS materia_clave, m.orden AS materia_orden,
                   COUNT(a.id) AS evaluados,
                   COALESCE(AVG(a.porcentaje), 0) AS avance,
                   COALESCE(SUM(a.estado = 'alcanzado'), 0) AS alcanzados,
                   COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(a.id), 0), 0) AS alcance
            FROM metas mt
            JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
            LEFT JOIN avances a ON a.meta_id = mt.id AND a.periodo = ?";
    $params = [$periodo];
    if ($materiaId !== null) {
        $sql .= " WHERE mt.activa = 1 AND m.id = ?";
        $params[] = (int)$materiaId;
    } else {
        $sql .= " WHERE mt.activa = 1";
    }
    $sql .= " GROUP BY mt.id, mt.titulo, mt.descripcion, mt.orden, m.id, m.nombre, m.clave, m.orden
              ORDER BY m.orden ASC, mt.orden ASC, mt.id ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['materia_id'] = (int)$f['materia_id'];
        $f['evaluados'] = (int)$f['evaluados'];
        $f['alcanzados'] = (int)$f['alcanzados'];
        $f['avance'] = round((float)$f['avance'], 1);
        $f['alcance'] = round((float)$f['alcance'], 1);
    }
    unset($f);
    return $filas;
}

/**
 * Listado de alumnos con su avance y alcance del periodo.
 * Filtros admitidos: q, materia, grupo, estado (avanzado|proceso|apoyo).
 */
function listar_alumnos($filtros = [], $periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;

    $params = [$periodo];
    $sub = "SELECT a.alumno_id, AVG(a.porcentaje) AS avance,
                   100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0) AS alcance,
                   COUNT(*) AS evaluadas
            FROM avances a
            JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
            JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
            WHERE a.periodo = ?";
    if (!empty($filtros['materia'])) {
        $sub .= " AND m.id = ?";
        $params[] = (int)$filtros['materia'];
    }
    $sub .= " GROUP BY a.alumno_id";

    $where = ["u.rol = 'alumno'", "u.activo = 1"];
    if (!empty($filtros['materia'])) {
        $where[] = "EXISTS (SELECT 1 FROM inscripciones im WHERE im.alumno_id = u.id AND im.materia_id = ?)";
        $params[] = (int)$filtros['materia'];
    }
    if (!empty($filtros['grupo'])) {
        $where[] = "EXISTS (SELECT 1 FROM inscripciones ig WHERE ig.alumno_id = u.id AND ig.grupo = ?)";
        $params[] = (string)$filtros['grupo'];
    }
    $q = isset($filtros['q']) ? trim((string)$filtros['q']) : '';
    if ($q !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $where[] = "(u.nombres LIKE ? OR u.apellido_paterno LIKE ? OR u.apellido_materno LIKE ? OR u.usuario LIKE ? OR u.matricula LIKE ? OR u.curp LIKE ?
                     OR CONCAT_WS(' ', u.nombres, u.apellido_paterno, u.apellido_materno) LIKE ?
                     OR CONCAT_WS(' ', u.apellido_paterno, u.apellido_materno, u.nombres) LIKE ?)";
        for ($i = 0; $i < 8; $i++) {
            $params[] = $like;
        }
    }

    $sql = "SELECT u.id, u.nombres, u.apellido_paterno, u.apellido_materno, u.usuario, u.matricula, u.curp,
                   u.es_demo, u.creado_en, u.ultimo_acceso,
                   COALESCE(x.avance, 0) AS avance, COALESCE(x.alcance, 0) AS alcance, COALESCE(x.evaluadas, 0) AS evaluadas,
                   (SELECT GROUP_CONCAT(DISTINCT i2.grupo ORDER BY i2.grupo SEPARATOR ', ')
                    FROM inscripciones i2 WHERE i2.alumno_id = u.id) AS grupos
            FROM usuarios u
            LEFT JOIN ($sub) x ON x.alumno_id = u.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY u.apellido_paterno ASC, u.apellido_materno ASC, u.nombres ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    $salida = [];
    foreach ($filas as $f) {
        $f['id'] = (int)$f['id'];
        $f['es_demo'] = (int)$f['es_demo'];
        $f['avance'] = round((float)$f['avance'], 1);
        $f['alcance'] = round((float)$f['alcance'], 1);
        $f['evaluadas'] = (int)$f['evaluadas'];
        $cl = clasificar_avance($f['avance']);
        $f['estado_clave'] = $cl['clave'];
        $f['estado_etiqueta'] = $cl['etiqueta'];
        $f['estado_clase'] = $cl['clase'];
        $f['nombre'] = nombre_completo($f);
        $f['nombre_lista'] = nombre_lista($f);
        $f['grupos'] = $f['grupos'] !== null && $f['grupos'] !== '' ? $f['grupos'] : '—';
        $salida[] = $f;
    }

    $estado = isset($filtros['estado']) ? (string)$filtros['estado'] : '';
    if ($estado !== '') {
        $salida = array_values(array_filter($salida, function ($f) use ($estado) {
            return $f['estado_clave'] === $estado;
        }));
    }
    return $salida;
}

/** Ordena una lista de alumnos por avance (desc por defecto) o por nombre. */
function ordenar_alumnos($filas, $orden = 'avance_desc')
{
    $ord = $orden;
    usort($filas, function ($a, $b) use ($ord) {
        if ($ord === 'avance_asc') {
            $cmp = $a['avance'] <=> $b['avance'];
            return $cmp !== 0 ? $cmp : strcmp($a['nombre_lista'], $b['nombre_lista']);
        }
        if ($ord === 'nombre') {
            return strcmp($a['nombre_lista'], $b['nombre_lista']);
        }
        if ($ord === 'alcance_desc') {
            $cmp = $b['alcance'] <=> $a['alcance'];
            return $cmp !== 0 ? $cmp : ($b['avance'] <=> $a['avance']);
        }
        $cmp = $b['avance'] <=> $a['avance'];
        return $cmp !== 0 ? $cmp : strcmp($a['nombre_lista'], $b['nombre_lista']);
    });
    return $filas;
}

/** Ficha resumida de un alumno. */
function alumno_detalle($id, $periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;
    $stmt = db()->prepare(
        "SELECT u.id, u.nombres, u.apellido_paterno, u.apellido_materno, u.usuario, u.matricula, u.curp,
                u.es_demo, u.activo, u.creado_en, u.ultimo_acceso,
                COALESCE(x.avance, 0) AS avance, COALESCE(x.alcance, 0) AS alcance, COALESCE(x.evaluadas, 0) AS evaluadas,
                (SELECT GROUP_CONCAT(DISTINCT i2.grupo ORDER BY i2.grupo SEPARATOR ', ')
                 FROM inscripciones i2 WHERE i2.alumno_id = u.id) AS grupos
         FROM usuarios u
         LEFT JOIN (
            SELECT a.alumno_id, AVG(a.porcentaje) AS avance,
                   100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0) AS alcance,
                   COUNT(*) AS evaluadas
            FROM avances a
            JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
            JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
            WHERE a.periodo = ?
            GROUP BY a.alumno_id
         ) x ON x.alumno_id = u.id
         WHERE u.id = ? AND u.rol = 'alumno'
         LIMIT 1"
    );
    $stmt->execute([$periodo, (int)$id]);
    $f = $stmt->fetch();
    if (!$f) {
        return null;
    }
    $f['id'] = (int)$f['id'];
    $f['es_demo'] = (int)$f['es_demo'];
    $f['avance'] = round((float)$f['avance'], 1);
    $f['alcance'] = round((float)$f['alcance'], 1);
    $f['evaluadas'] = (int)$f['evaluadas'];
    $cl = clasificar_avance($f['avance']);
    $f['estado_clave'] = $cl['clave'];
    $f['estado_etiqueta'] = $cl['etiqueta'];
    $f['estado_clase'] = $cl['clase'];
    $f['nombre'] = nombre_completo($f);
    $f['nombre_lista'] = nombre_lista($f);
    $f['grupos'] = $f['grupos'] !== null && $f['grupos'] !== '' ? $f['grupos'] : '—';
    return $f;
}

/** Materias en las que está inscrito un alumno, con su avance del periodo. */
function alumno_materias($alumnoId, $periodo = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;
    $stmt = db()->prepare(
        "SELECT m.id, m.clave, m.nombre, m.semestre, i.grupo,
                COALESCE(AVG(a.porcentaje), 0) AS avance,
                COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(a.id), 0), 0) AS alcance,
                COUNT(a.id) AS evaluadas
         FROM inscripciones i
         JOIN materias m ON m.id = i.materia_id AND m.activa = 1
         LEFT JOIN metas mt ON mt.materia_id = m.id AND mt.activa = 1
         LEFT JOIN avances a ON a.meta_id = mt.id AND a.alumno_id = i.alumno_id AND a.periodo = ?
         WHERE i.alumno_id = ?
         GROUP BY m.id, m.clave, m.nombre, m.semestre, i.grupo, m.orden
         ORDER BY m.orden ASC, m.id ASC"
    );
    $stmt->execute([$periodo, (int)$alumnoId]);
    $filas = $stmt->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['avance'] = round((float)$f['avance'], 1);
        $f['alcance'] = round((float)$f['alcance'], 1);
        $f['evaluadas'] = (int)$f['evaluadas'];
    }
    unset($f);
    return $filas;
}

/** Metas con el avance individual de un alumno en el periodo. */
function alumno_metas($alumnoId, $periodo = null, $materiaId = null)
{
    if ($periodo === null) {
        $periodo = periodo_actual();
    }
    $periodo = $periodo === null ? '' : $periodo;
    $sql = "SELECT mt.id, mt.titulo, mt.descripcion, mt.orden, m.id AS materia_id, m.nombre AS materia, m.clave AS materia_clave,
                   a.porcentaje, a.estado, a.observaciones, a.fecha, a.periodo
            FROM inscripciones i
            JOIN materias m ON m.id = i.materia_id AND m.activa = 1
            JOIN metas mt ON mt.materia_id = m.id AND mt.activa = 1
            LEFT JOIN avances a ON a.meta_id = mt.id AND a.alumno_id = i.alumno_id AND a.periodo = ?
            WHERE i.alumno_id = ?";
    $params = [$periodo, (int)$alumnoId];
    if ($materiaId !== null) {
        $sql .= " AND m.id = ?";
        $params[] = (int)$materiaId;
    }
    $sql .= " ORDER BY m.orden ASC, mt.orden ASC, mt.id ASC";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['materia_id'] = (int)$f['materia_id'];
        $f['porcentaje'] = $f['porcentaje'] !== null ? round((float)$f['porcentaje'], 1) : null;
        $f['estado'] = $f['estado'] !== null ? $f['estado'] : 'sin_registro';
    }
    unset($f);
    return $filas;
}

/** Evolución individual de un alumno por periodo. */
function alumno_evolucion($alumnoId)
{
    $stmt = db()->prepare(
        "SELECT a.periodo, AVG(a.porcentaje) AS avance,
                COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0), 0) AS alcance
         FROM avances a
         JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
         JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
         WHERE a.alumno_id = ?
         GROUP BY a.periodo ORDER BY a.periodo ASC"
    );
    $stmt->execute([(int)$alumnoId]);
    $salida = [];
    foreach ($stmt->fetchAll() as $f) {
        $salida[] = [
            'periodo'  => $f['periodo'],
            'etiqueta' => periodo_etiqueta($f['periodo']),
            'corto'    => periodo_corto($f['periodo']),
            'avance'   => round((float)$f['avance'], 1),
            'alcance'  => round((float)$f['alcance'], 1),
        ];
    }
    return $salida;
}

/** Evolución de una materia por periodo. */
function materia_evolucion($materiaId)
{
    $stmt = db()->prepare(
        "SELECT a.periodo, AVG(a.porcentaje) AS avance,
                COALESCE(100 * SUM(a.estado = 'alcanzado') / NULLIF(COUNT(*), 0), 0) AS alcance
         FROM avances a
         JOIN metas mt ON mt.id = a.meta_id AND mt.activa = 1
         JOIN materias m ON m.id = mt.materia_id AND m.activa = 1
         WHERE m.id = ?
         GROUP BY a.periodo ORDER BY a.periodo ASC"
    );
    $stmt->execute([(int)$materiaId]);
    $salida = [];
    foreach ($stmt->fetchAll() as $f) {
        $salida[] = [
            'periodo'  => $f['periodo'],
            'etiqueta' => periodo_etiqueta($f['periodo']),
            'corto'    => periodo_corto($f['periodo']),
            'avance'   => round((float)$f['avance'], 1),
            'alcance'  => round((float)$f['alcance'], 1),
        ];
    }
    return $salida;
}

/** Lista de materias (activas o todas) con conteos básicos. */
function materias_listar($soloActivas = true)
{
    $sql = "SELECT m.*,
                   (SELECT COUNT(*) FROM metas mt WHERE mt.materia_id = m.id AND mt.activa = 1) AS metas,
                   (SELECT COUNT(*) FROM inscripciones i WHERE i.materia_id = m.id) AS alumnos
            FROM materias m";
    if ($soloActivas) {
        $sql .= " WHERE m.activa = 1";
    }
    $sql .= " ORDER BY m.orden ASC, m.id ASC";
    $filas = db()->query($sql)->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['metas'] = (int)$f['metas'];
        $f['alumnos'] = (int)$f['alumnos'];
    }
    unset($f);
    return $filas;
}

/** Obtiene una materia por id. */
function materia_obtener($id)
{
    $stmt = db()->prepare('SELECT * FROM materias WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$id]);
    $f = $stmt->fetch();
    return $f ?: null;
}

/** Metas de una materia. */
function metas_de_materia($materiaId, $soloActivas = false)
{
    $sql = 'SELECT * FROM metas WHERE materia_id = ?' . ($soloActivas ? ' AND activa = 1' : '') . ' ORDER BY orden ASC, id ASC';
    $stmt = db()->prepare($sql);
    $stmt->execute([(int)$materiaId]);
    $filas = $stmt->fetchAll();
    foreach ($filas as &$f) {
        $f['id'] = (int)$f['id'];
        $f['materia_id'] = (int)$f['materia_id'];
        $f['orden'] = (int)$f['orden'];
    }
    unset($f);
    return $filas;
}

/** Actualiza los datos editables de una materia. */
function actualizar_materia($id, $nombre, $semestre, $descripcion)
{
    $stmt = db()->prepare('UPDATE materias SET nombre = ?, semestre = ?, descripcion = ? WHERE id = ?');
    return $stmt->execute([$nombre, $semestre !== '' ? $semestre : null, $descripcion !== '' ? $descripcion : null, (int)$id]);
}

/** Actualiza en bloque las metas de una materia. */
function actualizar_metas($materiaId, array $metas)
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE metas SET titulo = ?, descripcion = ?, activa = ? WHERE id = ? AND materia_id = ?');
        foreach ($metas as $m) {
            $stmt->execute([
                $m['titulo'],
                $m['descripcion'] !== '' ? $m['descripcion'] : null,
                !empty($m['activa']) ? 1 : 0,
                (int)$m['id'],
                (int)$materiaId,
            ]);
        }
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('[AulaGaleana] Error al actualizar metas: ' . $e->getMessage());
        return false;
    }
}

/** Inscribe a un alumno nuevo en todas las materias activas (sin grupo asignado). */
function inscribir_en_materias_activas($alumnoId)
{
    $stmt = db()->prepare('INSERT IGNORE INTO inscripciones (alumno_id, materia_id, grupo) SELECT ?, id, NULL FROM materias WHERE activa = 1');
    return $stmt->execute([(int)$alumnoId]);
}

/** Grupos distintos existentes en inscripciones. */
function grupos_disponibles()
{
    $filas = db()->query("SELECT DISTINCT grupo FROM inscripciones WHERE grupo IS NOT NULL AND grupo <> '' ORDER BY grupo ASC")->fetchAll(PDO::FETCH_COLUMN);
    return $filas;
}

/** Valor de configuración desde la tabla configuracion. */
function config_db($clave, $porDefecto = null)
{
    try {
        $stmt = db()->prepare('SELECT valor FROM configuracion WHERE clave = ? LIMIT 1');
        $stmt->execute([$clave]);
        $v = $stmt->fetchColumn();
        return $v !== false && $v !== null ? $v : $porDefecto;
    } catch (Exception $e) {
        return $porDefecto;
    }
}
