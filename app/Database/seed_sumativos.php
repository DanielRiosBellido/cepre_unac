<?php
/**
 * Script idempotente de datos de prueba realistas para los 3 primeros
 * Exámenes Sumativos del Ciclo Regular activo (E1 10%, E2 20%, E3 30%).
 */

$db = new mysqli('localhost', 'root', '', 'cepre_unac_virtual');
if ($db->connect_error) {
    die('Error de conexión: ' . $db->connect_error . PHP_EOL);
}
$db->set_charset('utf8mb4');

$ciclo = $db->query("
    SELECT id_ciclo, nombre
    FROM ciclos
    WHERE tipo = 'Regular' AND activo = 1 AND ingreso_directo = 1
    ORDER BY id_ciclo ASC
    LIMIT 1
")->fetch_assoc();

if (!$ciclo) {
    die("No hay ciclo Regular activo con ingreso_directo = 1.\n");
}

$idCiclo = (int) $ciclo['id_ciclo'];

$sumativos = [
    [1, '1er Examen Sumativo Mensual (Sem. 4)',  10.00, '2026-09-27', 'CEPRE', 1],
    [2, '2do Examen Sumativo Mensual (Sem. 8)',  20.00, '2026-10-25', 'CEPRE', 1],
    [3, '3er Examen Sumativo Mensual (Sem. 12)', 30.00, '2026-11-22', 'CEPRE', 1],
];

$idsSum = [];
foreach ($sumativos as $s) {
    $q = $db->prepare('SELECT id_sumativo FROM evaluaciones_sumativas WHERE id_ciclo = ? AND numero_examen = ? AND id_grupo IS NULL LIMIT 1');
    $q->bind_param('ii', $idCiclo, $s[0]);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();
    $q->close();

    if ($row) {
        $idsSum[$s[0]] = (int) $row['id_sumativo'];
    } else {
        $ins = $db->prepare('INSERT INTO evaluaciones_sumativas (id_ciclo, id_grupo, numero_examen, nombre, peso_porcentaje, fecha_examen, entidad_responsable, publicado) VALUES (?, NULL, ?, ?, ?, ?, ?, ?)');
        $ins->bind_param('iisdssi', $idCiclo, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5]);
        $ins->execute();
        $idsSum[$s[0]] = (int) $db->insert_id;
        $ins->close();
    }
}

$carrerasPorBloque = [];
$qc = $db->query('SELECT id_carrera, id_bloque FROM carreras_referenciales ORDER BY id_carrera ASC');
while ($rc = $qc->fetch_assoc()) {
    $carrerasPorBloque[(int) $rc['id_bloque']][] = (int) $rc['id_carrera'];
}

$qEst = $db->query("
    SELECT DISTINCT u.id_usuario, u.dni, a.id_bloque, m.id_matricula, m.id_carrera_objetivo, m.id_carrera_segunda_opcion
    FROM matriculas m
    JOIN usuarios u ON u.id_usuario = m.id_estudiante
    JOIN aulas a ON a.id_aula = m.id_aula
    WHERE a.id_ciclo = {$idCiclo} AND u.estado = 1
    ORDER BY u.id_usuario ASC
");

$idx = 0;
while ($est = $qEst->fetch_assoc()) {
    $idEst = (int) $est['id_usuario'];
    $blq   = (int) $est['id_bloque'];

    if (empty($est['id_carrera_segunda_opcion']) && !empty($carrerasPorBloque[$blq])) {
        $pool = array_values(array_filter($carrerasPorBloque[$blq], static fn($c) => $c !== (int) $est['id_carrera_objetivo']));
        if (!empty($pool)) {
            $seg = $pool[$idx % count($pool)];
            $db->query("UPDATE matriculas SET id_carrera_segunda_opcion = {$seg} WHERE id_matricula = " . (int) $est['id_matricula']);
        }
    }

    $base = 54 + (($idx * 7) % 30);
    if ($est['dni'] === '33333333') {
        $base = 78;
    } elseif ($est['dni'] === '30000001') {
        $base = 71;
    }

    foreach ([1, 2, 3] as $numEx) {
        $idSum = $idsSum[$numEx];
        if ($numEx === 2 && $idx === 5) {
            $asistio = 0;
            $mat = $cie = $let = $apt = $tot = 0.00;
        } else {
            $asistio = 1;
            $tot = min(96.50, round($base + ($numEx * 2.1) + (($idx % 3) * 1.4), 2));
            $mat = round($tot * 0.30, 2);
            $cie = round($tot * 0.25, 2);
            $let = round($tot * 0.15, 2);
            $apt = round($tot - ($mat + $cie + $let), 2);
        }

        $insN = $db->prepare('
            INSERT INTO notas_sumativas
                (id_sumativo, id_estudiante, puntaje_matematica, puntaje_ciencias, puntaje_letras, puntaje_aptitud, puntaje_total, asistio)
            VALUES (?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE
                puntaje_matematica = VALUES(puntaje_matematica),
                puntaje_ciencias = VALUES(puntaje_ciencias),
                puntaje_letras = VALUES(puntaje_letras),
                puntaje_aptitud = VALUES(puntaje_aptitud),
                puntaje_total = VALUES(puntaje_total),
                asistio = VALUES(asistio)
        ');
        $insN->bind_param('iidddddi', $idSum, $idEst, $mat, $cie, $let, $apt, $tot, $asistio);
        $insN->execute();
        $insN->close();
    }
    $idx++;
}

echo "Seed sumativos completado: {$idx} estudiantes, 3 exámenes en {$ciclo['nombre']} (id_ciclo={$idCiclo}).\n";
