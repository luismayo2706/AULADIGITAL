<?php
/**
 * Instalador de datos de AULA DIGITAL UNOi (solo línea de comandos).
 *
 * Uso:
 *   C:\AppServ\php7\php.exe database\seed.php
 *   C:\AppServ\php7\php.exe database\seed.php --sin-demo
 *
 * - Crea las tablas si no existen (database/schema.mysql.sql).
 * - Crea la cuenta docente: ada.galeana / gaba1963 (solo si no existe).
 * - Crea las 3 materias y sus metas iniciales (por definir).
 * - Carga 12 alumnos y avances de demostración para visualizar el panel.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos.');
}

require dirname(__DIR__) . '/app/bootstrap.php';

$sinDemo = in_array('--sin-demo', $argv, true);
$pdo = db();
$ahora = date('Y-m-d H:i:s');

echo "== AULA DIGITAL UNOi · Instalación de base de datos ==\n";

// 1. Esquema -----------------------------------------------------------------
$sql = file_get_contents(__DIR__ . '/schema.mysql.sql');
if ($sql === false) {
    fwrite(STDERR, "No se pudo leer schema.mysql.sql\n");
    exit(1);
}
$lineas = preg_split('/\r\n|\r|\n/', $sql);
$sentencia = '';
$ejecutadas = 0;
foreach ($lineas as $linea) {
    $limpia = trim($linea);
    if ($limpia === '' || strpos($limpia, '--') === 0) {
        continue;
    }
    $sentencia .= $linea . "\n";
    if (substr($limpia, -1) === ';') {
        try {
            $pdo->exec($sentencia);
            $ejecutadas++;
        } catch (PDOException $e) {
            fwrite(STDERR, "Error en sentencia SQL: " . $e->getMessage() . "\n");
            exit(1);
        }
        $sentencia = '';
    }
}
echo "Esquema aplicado ($ejecutadas sentencias).\n";

// 2. Cuenta docente ----------------------------------------------------------
$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? LIMIT 1');
$stmt->execute(['ada.galeana']);
$adminId = $stmt->fetchColumn();
if (!$adminId) {
    $hash = password_hash('gaba1963', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare(
        "INSERT INTO usuarios (rol, usuario, password_hash, nombres, apellido_paterno, apellido_materno, activo, es_demo, creado_en)
         VALUES ('admin', 'ada.galeana', ?, 'MA. ADA', 'GALEANA', 'BAUTISTA', 1, 0, ?)"
    );
    $stmt->execute([$hash, $ahora]);
    $adminId = (int)$pdo->lastInsertId();
    echo "Cuenta docente creada: ada.galeana\n";
} else {
    $adminId = (int)$adminId;
    echo "Cuenta docente existente: ada.galeana (sin cambios)\n";
}

// 3. Materias y metas iniciales ----------------------------------------------
$materias = $pdo->query('SELECT * FROM materias ORDER BY orden ASC, id ASC')->fetchAll();
if (!$materias) {
    $stmt = $pdo->prepare('INSERT INTO materias (clave, nombre, semestre, descripcion, orden, activa) VALUES (?, ?, ?, ?, ?, 1)');
    $base = [
        ['MAT-1', 'Materia 1', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
        ['MAT-2', 'Materia 2', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
        ['MAT-3', 'Materia 3', 'Por definir', 'Nombre oficial, temario y contenidos por completar por la profesora.'],
    ];
    foreach ($base as $i => $m) {
        $stmt->execute([$m[0], $m[1], $m[2], $m[3], $i + 1]);
    }
    $materias = $pdo->query('SELECT * FROM materias ORDER BY orden ASC, id ASC')->fetchAll();
    echo "3 materias iniciales creadas (nombres por definir).\n";
}

$stmtMeta = $pdo->prepare('INSERT INTO metas (materia_id, titulo, descripcion, orden, activa) VALUES (?, ?, ?, ?, 1)');
foreach ($materias as $m) {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM metas WHERE materia_id = ?');
    $stmt->execute([(int)$m['id']]);
    if ((int)$stmt->fetchColumn() === 0) {
        for ($k = 1; $k <= 4; $k++) {
            $stmtMeta->execute([(int)$m['id'], 'Meta ' . $k . ' · Por definir', 'Descripción de la meta por completar.', $k]);
        }
    }
}
$pdo->exec("INSERT INTO configuracion (clave, valor) VALUES ('ciclo_escolar', '2026-2027') ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
echo "Metas iniciales verificadas.\n";

// 4. Datos de demostración ---------------------------------------------------
$hayDemo = (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'alumno' AND es_demo = 1")->fetchColumn();
if ($sinDemo) {
    echo "Modo --sin-demo: no se cargan datos de demostración.\n";
} elseif ($hayDemo > 0) {
    echo "Datos de demostración existentes ($hayDemo alumnos); no se duplican.\n";
} else {
    $demo = [
        ['VALERIA', 'AGUILAR', 'MENDOZA', 'M', '2009-03-14', 0.88],
        ['DIEGO', 'BARRERA', 'SALGADO', 'H', '2008-11-02', 0.56],
        ['MARIANA', 'CASTILLO', 'REYES', 'M', '2009-07-21', 0.91],
        ['SEBASTIÁN', 'DOMÍNGUEZ', 'ORTIZ', 'H', '2009-01-09', 0.73],
        ['CAMILA', 'ESTRADA', 'VARGAS', 'M', '2010-05-18', 0.82],
        ['MATEO', 'FLORES', 'RAMÍREZ', 'H', '2009-09-27', 0.64],
        ['XIMENA', 'GARCÍA', 'TORRES', 'M', '2008-12-05', 0.94],
        ['ALEXANDER', 'HERNÁNDEZ', 'CRUZ', 'H', '2009-04-30', 0.47],
        ['FERNANDA', 'JIMÉNEZ', 'RÍOS', 'M', '2009-08-12', 0.78],
        ['EMILIANO', 'LÓPEZ', 'GUERRERO', 'H', '2010-02-16', 0.58],
        ['ANDREA', 'MARTÍNEZ', 'SOLÍS', 'M', '2009-06-08', 0.85],
        ['LEONARDO', 'NÚÑEZ', 'PACHECO', 'H', '2008-10-19', 0.16],
    ];

    /** Letras internas (vocal/consonante) para CURP de demostración. */
    $letraInterna = function ($palabra, $tipo) {
        $p = strtoupper(normalizar_ascii($palabra));
        $p = str_replace([' ', '-'], '', $p);
        if ($tipo === 'vocal') {
            $resto = substr($p, 1);
            if (preg_match('/[AEIOU]/', $resto, $m)) {
                return $m[0];
            }
            return 'X';
        }
        if (preg_match('/[BCDFGHJKLMNPQRSTVWXYZ]/', substr($p, 1), $m)) {
            return $m[0];
        }
        return 'X';
    };
    $curpDemo = function ($nombres, $paterno, $materno, $fecha, $sexo, $indice) use ($letraInterna) {
        $n = strtoupper(normalizar_ascii($nombres));
        $p = strtoupper(normalizar_ascii($paterno));
        $m = strtoupper(normalizar_ascii($materno));
        $ts = strtotime($fecha);
        $letras = substr($p, 0, 1) . $letraInterna($p, 'vocal') . substr($m, 0, 1) . substr($n, 0, 1);
        $f = date('ymd', $ts);
        $cons = $letraInterna($p, 'cons') . $letraInterna($m, 'cons') . $letraInterna($n, 'cons');
        $homoclave = (string)(($indice + 3) % 10);
        $digito = (string)(($indice * 7 + 1) % 10);
        return $letras . $f . $sexo . 'GR' . $cons . $homoclave . $digito;
    };

    $periodos = [
        '2026-09' => '2026-09-30',
        '2026-10' => '2026-10-30',
        '2026-11' => '2026-11-30',
        '2026-12' => '2026-12-15',
    ];
    $factores = ['2026-09' => 0.50, '2026-10' => 0.72, '2026-11' => 0.90, '2026-12' => 1.00];

    $insAlumno = $pdo->prepare(
        "INSERT INTO usuarios (rol, usuario, password_hash, nombres, apellido_paterno, apellido_materno, matricula, curp, activo, es_demo, creado_en)
         VALUES ('alumno', ?, ?, ?, ?, ?, ?, ?, 1, 1, ?)"
    );
    $insInsc = $pdo->prepare('INSERT INTO inscripciones (alumno_id, materia_id, grupo, creado_en) VALUES (?, ?, ?, ?)');
    $insAvance = $pdo->prepare(
        'INSERT INTO avances (alumno_id, meta_id, periodo, fecha, porcentaje, estado, registrado_por, creado_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    $pdo->beginTransaction();
    try {
        $idsMaterias = array_map(function ($m) { return (int)$m['id']; }, $materias);
        $metasPorMateria = [];
        foreach ($idsMaterias as $mid) {
            $metasPorMateria[$mid] = array_map(function ($m) { return (int)$m['id']; }, metas_de_materia($mid, true));
        }
        $totalAvances = 0;
        foreach ($demo as $i => $d) {
            list($nombres, $paterno, $materno, $sexo, $fechaNac, $base) = $d;
            $num = $i + 1;
            $usuario = usuario_unico(usuario_base($nombres, $paterno));
            $matricula = sprintf('AC26-%04d', 100 + $num);
            $curp = $curpDemo($nombres, $paterno, $materno, $fechaNac, $sexo, $num);
            // Garantiza unicidad de CURP de demostración.
            $intento = 0;
            while (true) {
                $chk = $pdo->prepare('SELECT 1 FROM usuarios WHERE curp = ?');
                $chk->execute([$curp]);
                if (!$chk->fetchColumn()) {
                    break;
                }
                $intento++;
                $curp = substr($curp, 0, 16) . (string)($intento % 10) . substr($curp, 17, 1);
            }
            $creado = sprintf('2026-09-%02d 08:%02d:00', min(28, $num), $num * 4 % 60);
            $insAlumno->execute([$usuario, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), $nombres, $paterno, $materno, $matricula, $curp, $creado]);
            $alumnoId = (int)$pdo->lastInsertId();
            $grupo = $num <= 6 ? '601' : '602';
            foreach ($idsMaterias as $mid) {
                $insInsc->execute([$alumnoId, $mid, $grupo, $creado]);
                foreach ($metasPorMateria[$mid] as $metaId) {
                    $adj = ((crc32('adj-' . $alumnoId . '-' . $metaId) % 121) - 60) / 1000; // -0.060 .. +0.060
                    foreach ($periodos as $periodo => $fecha) {
                        $noise = ((crc32('noise-' . $alumnoId . '-' . $metaId . '-' . $periodo) % 500) / 100) - 2.5;
                        $p = ($base + $adj) * $factores[$periodo] * 100 + $noise;
                        $p = max(0, min(100, round($p, 1)));
                        if ($p >= 80) {
                            $estado = 'alcanzado';
                        } elseif ($p >= 20) {
                            $estado = 'en_proceso';
                        } else {
                            $estado = 'no_iniciado';
                        }
                        $insAvance->execute([$alumnoId, $metaId, $periodo, $fecha, $p, $estado, $adminId, $fecha . ' 18:00:00']);
                        $totalAvances++;
                    }
                }
            }
        }
        $pdo->commit();
        echo "Datos de demostración creados: 12 alumnos, " . $totalAvances . " registros de avance.\n";
    } catch (Exception $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'Error al crear datos de demostración: ' . $e->getMessage() . "\n");
        exit(1);
    }
}

// Resumen -------------------------------------------------------------------
echo "--- Resumen ---\n";
foreach (['usuarios', 'materias', 'metas', 'inscripciones', 'avances'] as $tabla) {
    echo str_pad($tabla, 14) . ': ' . (int)$pdo->query("SELECT COUNT(*) FROM `$tabla`")->fetchColumn() . "\n";
}
echo "Listo.\n";
