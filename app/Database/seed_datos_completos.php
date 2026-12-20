<?php
/**
 * Script de población de datos reales para CEPRE-UNAC:
 * - Ciclos: Regular (16 sem), Repaso/Reforzamiento (6 sem), Virtual (16 sem)
 * - 14+ Docentes y 30 Estudiantes de prueba
 * - Secciones Presenciales (mapa 5 pisos x 8 aulas) y Virtuales (Meet)
 * - Horarios de 90 minutos sin cruces de docente ni de aula (con Recreo 11:00-11:30 / 18:00-18:30)
 */

$mysqli = new mysqli('localhost', 'root', '', 'cepre_unac_virtual');
if ($mysqli->connect_error) {
    die('Error de conexión: ' . $mysqli->connect_error . PHP_EOL);
}
$mysqli->set_charset('utf8mb4');

// 1. Asegurar 3 ciclos activos: Regular, Repaso (Reforzamiento) y Virtual
$ciclosSeed = [
    ['Ciclo Regular 2026-II', 'Regular', 16, 1, '2026-09-01', '2026-12-20', 1],
    ['Ciclo Repaso 2026-II', 'Reforzamiento', 6, 0, '2026-11-02', '2026-12-14', 1],
    ['Ciclo Virtual 2026-II', 'Regular', 16, 1, '2026-09-01', '2026-12-20', 1],
];

$cicloIds = [];
foreach ($ciclosSeed as $c) {
    $stmt = $mysqli->prepare('SELECT id_ciclo FROM ciclos WHERE nombre = ? LIMIT 1');
    $stmt->bind_param('s', $c[0]);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        $id = (int) $res['id_ciclo'];
        $upd = $mysqli->prepare('UPDATE ciclos SET tipo=?, duracion_semanas=?, ingreso_directo=?, activo=? WHERE id_ciclo=?');
        $upd->bind_param('siiii', $c[1], $c[2], $c[3], $c[6], $id);
        $upd->execute();
        $upd->close();
        $cicloIds[$c[0]] = $id;
    } else {
        $ins = $mysqli->prepare('INSERT INTO ciclos (nombre, tipo, duracion_semanas, ingreso_directo, fecha_inicio, fecha_fin, activo) VALUES (?,?,?,?,?,?,?)');
        $ins->bind_param('ssiissi', $c[0], $c[1], $c[2], $c[3], $c[4], $c[5], $c[6]);
        $ins->execute();
        $cicloIds[$c[0]] = $mysqli->insert_id;
        $ins->close();
    }
}

// 2. Poblar 14 docentes (uno por curso + el docente existente id=2)
$docentesData = [
    ['20000001', 'RICARDO', 'MENDOZA VARGAS', 'rmendoza@cepre.unac.edu.pe'],
    ['20000002', 'PATRICIA', 'SALAZAR TORRES', 'psalazar@cepre.unac.edu.pe'],
    ['20000003', 'JORGE LUIS', 'CASTILLO RIOS', 'jcastillo@cepre.unac.edu.pe'],
    ['20000004', 'ELENA', 'PAREDES HUAMAN', 'eparedes@cepre.unac.edu.pe'],
    ['20000005', 'MARCO ANTONIO', 'FLORES QUISPE', 'mflores@cepre.unac.edu.pe'],
    ['20000006', 'CLAUDIA', 'RAMIREZ SOTO', 'cramirez@cepre.unac.edu.pe'],
    ['20000007', 'FERNANDO', 'GUTIERREZ DIAZ', 'fgutierrez@cepre.unac.edu.pe'],
    ['20000008', 'VERONICA', 'NAVARRO CRUZ', 'vnavarro@cepre.unac.edu.pe'],
    ['20000009', 'LUIS', 'DOCENTE FISICA', 'ldocente@cepre.unac.edu.pe'],
    ['20000010', 'SANDRA', 'MORALES VEGA', 'smorales@cepre.unac.edu.pe'],
    ['20000011', 'HECTOR', 'SILVA ROJAS', 'hsilva@cepre.unac.edu.pe'],
    ['20000012', 'GABRIELA', 'CAMPOS LEON', 'gcampos@cepre.unac.edu.pe'],
    ['20000013', 'OSCAR', 'DELGADO NUNEZ', 'odelgado@cepre.unac.edu.pe'],
    ['20000014', 'MONICA', 'REYES ALVAREZ', 'mreyes@cepre.unac.edu.pe'],
];

$docenteIds = [];
foreach ($docentesData as $idx => $d) {
    if ($d[0] === '20000009') {
        $docenteIds[$idx + 1] = 2; // Reutilizar docente existente para Física
        continue;
    }
    $stmt = $mysqli->prepare('SELECT id_usuario FROM usuarios WHERE dni = ? LIMIT 1');
    $stmt->bind_param('s', $d[0]);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        $docenteIds[$idx + 1] = (int) $res['id_usuario'];
    } else {
        $hash = password_hash($d[0], PASSWORD_DEFAULT);
        $ins = $mysqli->prepare('INSERT INTO usuarios (dni, password_hash, nombres, apellidos, email, id_rol, estado) VALUES (?,?,?,?,?,2,1)');
        $ins->bind_param('sssss', $d[0], $hash, $d[1], $d[2], $d[3]);
        $ins->execute();
        $docenteIds[$idx + 1] = $mysqli->insert_id;
        $ins->close();
    }
}

// 3. Mapear aulas físicas por código
$fisicas = [];
$qFis = $mysqli->query('SELECT id_aula_fisica, codigo FROM aulas_fisicas');
while ($row = $qFis->fetch_assoc()) {
    $fisicas[$row['codigo']] = (int) $row['id_aula_fisica'];
}

// 4. Crear secciones por Ciclo Regular, Repaso y Virtual
$seccionesSeed = [
    // Ciclo Regular (Presencial Mañana)
    [$cicloIds['Ciclo Regular 2026-II'], 1, $fisicas['101'], 'Aula 101 - Bloque I', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 2, $fisicas['102'], 'Aula 102', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 1, $fisicas['103'], 'Aula 103 - Bloque I (B)', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 3, $fisicas['104'], 'Aula 104 - Bloque III (Salud)', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 1, $fisicas['201'], 'Aula 201 - Bloque I (C)', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 2, $fisicas['202'], 'Aula 202 - Bloque II (B)', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 3, $fisicas['203'], 'Aula 203 - Bloque III (B)', 'Mañana', 'Presencial', 40, null],
    [$cicloIds['Ciclo Regular 2026-II'], 1, $fisicas['301'], 'Aula 301 - Bloque I (D)', 'Mañana', 'Presencial', 40, null],

    // Ciclo Repaso (Presencial Tarde)
    [$cicloIds['Ciclo Repaso 2026-II'], 1, $fisicas['101'], 'Repaso 101 - Bloque I', 'Tarde', 'Presencial', 40, null],
    [$cicloIds['Ciclo Repaso 2026-II'], 2, $fisicas['102'], 'Repaso 102 - Bloque II', 'Tarde', 'Presencial', 40, null],
    [$cicloIds['Ciclo Repaso 2026-II'], 3, $fisicas['104'], 'Repaso 104 - Bloque III', 'Tarde', 'Presencial', 40, null],

    // Ciclo Virtual (Meet Mañana y Tarde)
    [$cicloIds['Ciclo Virtual 2026-II'], 1, null, 'Virtual 01 - Bloque I', 'Mañana', 'Virtual', 80, 'https://meet.google.com/unac-blq1-man'],
    [$cicloIds['Ciclo Virtual 2026-II'], 2, null, 'Virtual 02 - Bloque II', 'Mañana', 'Virtual', 80, 'https://meet.google.com/unac-blq2-man'],
    [$cicloIds['Ciclo Virtual 2026-II'], 3, null, 'Virtual 03 - Bloque III', 'Tarde', 'Virtual', 80, 'https://meet.google.com/unac-blq3-tar'],
];

$aulaIds = [];
foreach ($seccionesSeed as $s) {
    $stmt = $mysqli->prepare('SELECT id_aula FROM aulas WHERE id_ciclo = ? AND nombre = ? AND turno = ? LIMIT 1');
    $stmt->bind_param('iss', $s[0], $s[3], $s[4]);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        $idAula = (int) $res['id_aula'];
        $upd = $mysqli->prepare('UPDATE aulas SET id_bloque=?, id_aula_fisica=?, modalidad=?, capacidad=?, url_meet=? WHERE id_aula=?');
        $upd->bind_param('iisisi', $s[1], $s[2], $s[5], $s[6], $s[7], $idAula);
        $upd->execute();
        $upd->close();
        $aulaIds[] = $idAula;
    } else {
        $ins = $mysqli->prepare('INSERT INTO aulas (id_ciclo, id_bloque, id_aula_fisica, nombre, turno, modalidad, capacidad, url_meet) VALUES (?,?,?,?,?,?,?,?)');
        $ins->bind_param('iiisssis', $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7]);
        $ins->execute();
        $aulaIds[] = $mysqli->insert_id;
        $ins->close();
    }
}

// 5. Asignar docentes a los 14 cursos de todas las aulas creadas (si aún no tienen)
foreach ($aulaIds as $idAula) {
    $qAsig = $mysqli->query("SELECT id_asignacion, id_curso, id_docente FROM asignaciones WHERE id_aula = {$idAula}");
    while ($asig = $qAsig->fetch_assoc()) {
        if (empty($asig['id_docente'])) {
            $idCurso = (int) $asig['id_curso'];
            $idDoc   = $docenteIds[$idCurso] ?? 2;
            $mysqli->query("UPDATE asignaciones SET id_docente = {$idDoc} WHERE id_asignacion = " . (int) $asig['id_asignacion']);
        }
    }
}

// 6. Generar horarios de 90 minutos (sin cruces de docente ni aula)
$bloquesManana = [
    ['08:00:00', '09:30:00'],
    ['09:30:00', '11:00:00'],
    // Recreo: 11:00 - 11:30
    ['11:30:00', '13:00:00'],
    ['13:00:00', '14:30:00'],
];
$bloquesTarde = [
    ['15:00:00', '16:30:00'],
    ['16:30:00', '18:00:00'],
    // Recreo: 18:00 - 18:30
    ['18:30:00', '20:00:00'],
];
$dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

foreach ($aulaIds as $idxAula => $idAula) {
    $cntH = (int) $mysqli->query("SELECT COUNT(*) c FROM horarios h JOIN asignaciones a ON a.id_asignacion=h.id_asignacion WHERE a.id_aula={$idAula}")->fetch_assoc()['c'];
    if ($cntH > 0) {
        continue;
    }

    $aulaRow = $mysqli->query("SELECT id_ciclo, turno FROM aulas WHERE id_aula={$idAula}")->fetch_assoc();
    $bloques = ($aulaRow['turno'] === 'Mañana') ? $bloquesManana : $bloquesTarde;

    $asigs = [];
    $qA = $mysqli->query("SELECT id_asignacion, id_curso, id_docente FROM asignaciones WHERE id_aula={$idAula} ORDER BY id_curso ASC");
    while ($r = $qA->fetch_assoc()) {
        $asigs[] = $r;
    }
    if (count($asigs) === 0) {
        continue;
    }

    // Desfase por aula para evitar que el mismo docente cruce a la misma hora en otra aula
    $offset = $idxAula * 3;
    $slotIdx = 0;
    foreach ($dias as $dia) {
        foreach ($bloques as $blq) {
            $pick = $asigs[($slotIdx + $offset) % count($asigs)];
            $idAsig = (int) $pick['id_asignacion'];
            $idDoc  = (int) $pick['id_docente'];

            // Verificar que el docente no tenga cruce en esa franja
            $cruce = (int) $mysqli->query("
                SELECT COUNT(*) c FROM horarios h
                JOIN asignaciones a ON a.id_asignacion = h.id_asignacion
                WHERE a.id_docente = {$idDoc}
                  AND h.dia_semana = '{$dia}'
                  AND h.hora_inicio < '{$blq[1]}'
                  AND h.hora_fin > '{$blq[0]}'
            ")->fetch_assoc()['c'];

            if ($cruce === 0) {
                $stmtH = $mysqli->prepare('INSERT INTO horarios (id_asignacion, dia_semana, hora_inicio, hora_fin) VALUES (?,?,?,?)');
                $stmtH->bind_param('isss', $idAsig, $dia, $blq[0], $blq[1]);
                $stmtH->execute();
                $stmtH->close();
            }
            $slotIdx++;
        }
    }
}

// 7. Poblar 30 estudiantes de ejemplo y matricularlos en Regular, Repaso y Virtual
$nombresPool = ['CARLOS', 'MARIA', 'JOSE', 'LUCIA', 'DIEGO', 'VALERIA', 'ANDRES', 'CAMILA', 'MATEO', 'SOFIA'];
$apellidosPool = ['QUISPE LOPEZ', 'TORRES MENDOZA', 'GOMEZ PEREZ', 'ROJAS CASTRO', 'VARGAS DIAZ', 'FLORES SILVA'];

for ($i = 1; $i <= 30; $i++) {
    $dni = '3000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
    $stmt = $mysqli->prepare('SELECT id_usuario FROM usuarios WHERE dni = ? LIMIT 1');
    $stmt->bind_param('s', $dni);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($res) {
        $idEst = (int) $res['id_usuario'];
    } else {
        $nom  = $nombresPool[$i % count($nombresPool)];
        $ape  = $apellidosPool[$i % count($apellidosPool)];
        $mail = "postulante{$i}@unac.edu.pe";
        $hash = password_hash($dni, PASSWORD_DEFAULT);
        $ins  = $mysqli->prepare('INSERT INTO usuarios (dni, password_hash, nombres, apellidos, email, id_rol, estado) VALUES (?,?,?,?,?,3,1)');
        $ins->bind_param('sssss', $dni, $hash, $nom, $ape, $mail);
        $ins->execute();
        $idEst = $mysqli->insert_id;
        $ins->close();
    }

    $idAulaTarget = $aulaIds[$i % count($aulaIds)];
    $ya = (int) $mysqli->query("SELECT COUNT(*) c FROM matriculas WHERE id_estudiante={$idEst} AND id_aula={$idAulaTarget}")->fetch_assoc()['c'];
    if ($ya === 0) {
        $idCarrera = ($i % 5) + 1;
        $mysqli->query("INSERT INTO matriculas (id_estudiante, id_aula, id_carrera_objetivo) VALUES ({$idEst}, {$idAulaTarget}, {$idCarrera})");
    }
}

// 8. Comunicados globales si está vacía
$cntCom = (int) $mysqli->query('SELECT COUNT(*) c FROM comunicados_globales')->fetch_assoc()['c'];
if ($cntCom === 0) {
    $mysqli->query("INSERT INTO comunicados_globales (titulo, mensaje, tipo, activo) VALUES
        ('Inicio Ciclo Regular 2026-II (16 semanas)', 'Las clases presenciales en los pisos 1 al 5 inician a las 08:00 a.m. Recreo de 11:00 a 11:30 a.m.', 'informativo', 1),
        ('Ciclo Repaso Tarde (6 semanas)', 'Horario de reforzamiento de 15:00 a 20:00 p.m. (módulos de 90 minutos) en aulas del Piso 1.', 'informativo', 1),
        ('Modalidad Virtual (Google Meet)', 'Los estudiantes del Ciclo Virtual deben ingresar mediante el enlace Meet publicado en su aula.', 'informativo', 1)");
}

echo "Seed completado: " . count($cicloIds) . " ciclos, " . count($aulaIds) . " secciones/aulas, horarios de 90 min y estudiantes.\n";
