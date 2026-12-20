<?php
/**
 * Partial reutilizable: Grilla de Horario Semanal Convencional (Lunes - Sábado, módulos de 90 min + Recreo)
 * - Escritorio (>= 768px): grilla semanal de 6 columnas (Lunes - Sábado) intacta.
 * - Móvil (< 768px): agenda por día con selector compacto Lun|Mar|Mié|Jue|Vie|Sáb
 *   (inicia en el día actual en hora de Lima, o Lunes si es domingo), sin truncar curso ni salón.
 * - Cabecera con botón compacto "Imprimir / PDF" (window.print() en orientación landscape).
 *
 * Variables esperadas:
 *  - $horarios: array de filas con dia_semana, hora_inicio, hora_fin, curso_nombre (o curso), color_hex
 *               (en modo docente también: modalidad, grupo_nombre, aula_nombre, codigo_fisico)
 *  - $modo: 'docente' | 'estudiante' | 'admin'
 */
$modo     = $modo ?? 'estudiante';
$diasCols = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$diasCortos = [
    'Lunes'     => 'Lun',
    'Martes'    => 'Mar',
    'Miércoles' => 'Mié',
    'Jueves'    => 'Jue',
    'Viernes'   => 'Vie',
    'Sábado'    => 'Sáb',
];

$GLOBALS['_horario_semanal_seq'] = ($GLOBALS['_horario_semanal_seq'] ?? 0) + 1;
$horarioUid = 'horarioSemanal_' . $GLOBALS['_horario_semanal_seq'];

// Día actual en hora America/Lima (Domingo => Lunes)
$numDiaLima = (int) (new \DateTimeImmutable('now', new \DateTimeZone('America/Lima')))->format('N');
$diaDefecto = ($numDiaLima >= 1 && $numDiaLima <= 6) ? $diasCols[$numDiaLima - 1] : 'Lunes';

$nombresCortos = [
    'Aptitud Lógico Matemática'                     => 'Raz. Matemático',
    'Aptitud para la Comunicación Verbal y Escrita' => 'Com. Verbal y Escrita',
    'Aptitud para la Comunicación de Valores'       => 'Com. de Valores',
    'Lenguaje / Comunicación'                       => 'Lenguaje y Com.',
];

$franjas    = [];
$clasesDia  = array_fill_keys($diasCols, []);

foreach ($horarios as $h) {
    $inicio = substr((string) $h['hora_inicio'], 0, 5);
    $fin    = substr((string) $h['hora_fin'], 0, 5);
    $key    = $inicio . ' - ' . $fin;
    $dia    = $h['dia_semana'] ?? 'Lunes';
    $franjas[$key][$dia][] = $h;
    if (isset($clasesDia[$dia])) {
        $clasesDia[$dia][] = $h;
    }
}
ksort($franjas);

foreach ($clasesDia as &$listaDia) {
    usort($listaDia, static fn(array $a, array $b): int => strcmp((string) $a['hora_inicio'], (string) $b['hora_inicio']));
}
unset($listaDia);
?>

<?php if (empty($franjas)): ?>
    <div class="alert alert-light border text-muted small mb-0">
        Aún no hay bloques horarios registrados para mostrar.
    </div>
<?php else: ?>
    <div id="<?= esc($horarioUid, 'attr') ?>" class="schedule-root">
        <!-- Cabecera compacta con botón Imprimir / PDF -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 schedule-toolbar d-print-none">
            <span class="small text-muted fw-medium">
                <span class="d-none d-md-inline"><i class="bi bi-grid-3x3-gap me-1"></i>Lunes a Sábado · Vista semanal</span>
                <span class="d-md-none"><i class="bi bi-calendar-day me-1"></i>Agenda por día</span>
            </span>
            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold schedule-print-btn" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Imprimir / PDF
            </button>
        </div>

        <!-- VISTA ESCRITORIO (>= 768px) Y MODO IMPRESIÓN: Grilla de 6 columnas intacta -->
        <div class="d-none d-md-block schedule-desktop-wrap">
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle text-center mb-0" style="table-layout: fixed; width: 100%; min-width: 720px;">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 80px; font-size: 0.78rem;">Hora</th>
                            <?php foreach ($diasCols as $d): ?>
                                <th style="font-size: 0.82rem;"><?= $d ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                            $recreoManana = false;
                            $recreoTarde  = false;
                        ?>
                        <?php foreach ($franjas as $horaLabel => $porDia): ?>
                            <?php if (!$recreoManana && $horaLabel >= '11:30' && $horaLabel < '15:00'): $recreoManana = true; ?>
                                <tr class="table-warning">
                                    <td class="fw-bold px-1" style="font-size: 0.70rem; line-height: 1.15;">11:00<br>11:30</td>
                                    <td colspan="6" class="fw-bold small text-uppercase">RECREO / DESCANSO (30 min)</td>
                                </tr>
                            <?php endif; ?>
                            <?php if (!$recreoTarde && $horaLabel >= '18:30'): $recreoTarde = true; ?>
                                <tr class="table-warning">
                                    <td class="fw-bold px-1" style="font-size: 0.70rem; line-height: 1.15;">18:00<br>18:30</td>
                                    <td colspan="6" class="fw-bold small text-uppercase">RECREO / DESCANSO (30 min)</td>
                                </tr>
                            <?php endif; ?>
                            <?php [$horaIni, $horaFin] = explode(' - ', $horaLabel); ?>
                            <tr>
                                <td class="fw-semibold bg-light px-1 tnum" style="font-size: 0.72rem; line-height: 1.2;">
                                    <div><?= esc($horaIni) ?></div>
                                    <div class="text-muted"><?= esc($horaFin) ?></div>
                                </td>
                                <?php foreach ($diasCols as $d): ?>
                                    <td class="p-1 align-top">
                                        <?php if (!empty($porDia[$d])): ?>
                                            <div class="d-flex flex-column gap-1">
                                                <?php foreach ($porDia[$d] as $item): ?>
                                                    <?php
                                                        $tituloCurso = $item['curso_nombre'] ?? $item['curso'] ?? 'Curso';
                                                        $nombreCorto = $nombresCortos[$tituloCurso] ?? $tituloCurso;
                                                        $color       = $item['color_hex'] ?? '#0d6efd';
                                                        $tieneBorrar = ($modo === 'admin' && !empty($item['id_horario']));
                                                    ?>
                                                    <?php if ($modo === 'docente'):
                                                        $esVirtual = (($item['modalidad'] ?? 'Presencial') === 'Virtual');
                                                        $grupoTxt  = !empty($item['grupo_nombre']) ? $item['grupo_nombre'] : 'Grupo';
                                                        $salonTxt  = formatear_salon($item['aula_nombre'] ?? '', $item['codigo_fisico'] ?? null, $esVirtual);
                                                    ?>
                                                        <div class="px-2 py-1 position-relative text-start overflow-hidden <?= $esVirtual ? 'schedule-block-doc-virtual' : 'schedule-block-doc-presencial' ?>">
                                                            <div class="d-flex align-items-center justify-content-between gap-1">
                                                                <div class="fw-bold text-truncate min-w-0" style="font-size: 0.76rem;" title="<?= esc($tituloCurso) ?>">
                                                                    <?= esc($nombreCorto) ?>
                                                                </div>
                                                                <?php if ($esVirtual): ?>
                                                                    <span class="schedule-pill-virtual flex-shrink-0" title="Clase Virtual">
                                                                        <i class="bi bi-camera-video-fill"></i>Virtual
                                                                    </span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <div class="schedule-meta text-truncate" style="font-size: 0.69rem;" title="<?= esc($grupoTxt . ' · ' . $salonTxt) ?>">
                                                                <i class="bi <?= $esVirtual ? 'bi-people-fill' : 'bi-door-open' ?> me-1"></i><?= esc($grupoTxt) ?> · <?= esc($salonTxt) ?>
                                                            </div>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="px-2 py-1 rounded text-white position-relative text-start overflow-hidden" style="background-color: <?= esc($color) ?>;">
                                                            <div class="fw-bold text-truncate <?= $tieneBorrar ? 'pe-3' : '' ?>" style="font-size: 0.78rem;" title="<?= esc($tituloCurso) ?>">
                                                                <?= esc($nombreCorto) ?>
                                                            </div>
                                                            <?php if ($modo === 'estudiante'): ?>
                                                                <?php
                                                                    $docenteTxt = !empty($item['docente_nombre']) ? $item['docente_nombre'] : 'Por asignar';
                                                                ?>
                                                                <div class="opacity-90 text-truncate" style="font-size: 0.70rem;" title="<?= esc($docenteTxt) ?>">
                                                                    <i class="bi bi-person me-1"></i><?= esc($docenteTxt) ?>
                                                                </div>
                                                            <?php elseif ($modo === 'admin'): ?>
                                                                <?php
                                                                    $docAdmin = !empty($item['doc_apellidos'])
                                                                        ? trim($item['doc_apellidos'] . (!empty($item['doc_nombres']) ? ', ' . $item['doc_nombres'] : ''))
                                                                        : 'Sin docente';
                                                                ?>
                                                                <div class="opacity-90 text-truncate" style="font-size: 0.70rem;" title="<?= esc($docAdmin) ?>">
                                                                    <i class="bi bi-person me-1"></i><?= esc($docAdmin) ?>
                                                                </div>
                                                                <?php if ($tieneBorrar): ?>
                                                                    <a href="<?= base_url('admin/aulas/eliminar-horario/' . (int) $item['id_horario']) ?>"
                                                                       class="text-white text-decoration-none opacity-75 position-absolute top-0 end-0 px-1 lh-1 fw-bold d-print-none"
                                                                       style="font-size: 0.9rem;"
                                                                       title="Eliminar bloque"
                                                                       onclick="return confirm('¿Eliminar bloque horario?')">×</a>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- VISTA MÓVIL (< 768px): Agenda diaria sin truncar curso ni salón -->
        <div class="d-md-none schedule-mobile-wrap d-print-none">
            <div class="schedule-day-selector mb-3" role="tablist" aria-label="Selector de día">
                <?php foreach ($diasCols as $d):
                    $esActivo  = ($d === $diaDefecto);
                    $tieneClas = !empty($clasesDia[$d]);
                ?>
                    <button type="button"
                            class="schedule-day-btn js-schedule-day-btn <?= $esActivo ? 'is-active' : '' ?>"
                            role="tab"
                            aria-selected="<?= $esActivo ? 'true' : 'false' ?>"
                            data-day="<?= esc($d, 'attr') ?>">
                        <span><?= esc($diasCortos[$d]) ?></span>
                        <span class="schedule-day-dot <?= $tieneClas ? ($modo === 'docente' ? 'is-docente' : 'is-default') : 'is-empty' ?>" aria-hidden="true"></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($diasCols as $d):
                $esActivo = ($d === $diaDefecto);
                $itemsDia = $clasesDia[$d];
            ?>
                <div class="schedule-day-panel js-schedule-day-panel <?= $esActivo ? '' : 'd-none' ?>" data-day="<?= esc($d, 'attr') ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-dark"><?= esc($d) ?></span>
                        <span class="badge bg-light text-muted border tnum"><?= count($itemsDia) ?> clase(s)</span>
                    </div>

                    <?php if (empty($itemsDia)): ?>
                        <div class="alert alert-light border text-muted small mb-0">
                            No hay clases programadas para <?= esc($d) ?>.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php
                                $recreoMananaMov = false;
                                $recreoTardeMov  = false;
                                $huboAntes11     = false;
                                $huboAntes18     = false;
                            ?>
                            <?php foreach ($itemsDia as $item):
                                $hIni        = substr((string) $item['hora_inicio'], 0, 5);
                                $hFin        = substr((string) $item['hora_fin'], 0, 5);
                                $tituloCurso = $item['curso_nombre'] ?? $item['curso'] ?? 'Curso';
                                $color       = $item['color_hex'] ?? '#0d6efd';
                                $tieneBorrar = ($modo === 'admin' && !empty($item['id_horario']));

                                if ($huboAntes11 && !$recreoMananaMov && $hIni >= '11:30' && $hIni < '15:00') {
                                    $recreoMananaMov = true;
                                    echo '<div class="schedule-recreo-divider tnum"><i class="bi bi-cup-hot me-1"></i>11:00 - 11:30 · Recreo / Descanso (30 min)</div>';
                                }
                                if ($huboAntes18 && !$recreoTardeMov && $hIni >= '18:30') {
                                    $recreoTardeMov = true;
                                    echo '<div class="schedule-recreo-divider tnum"><i class="bi bi-cup-hot me-1"></i>18:00 - 18:30 · Recreo / Descanso (30 min)</div>';
                                }
                                if ($hIni < '11:00') { $huboAntes11 = true; }
                                if ($hIni >= '15:00' && $hIni < '18:00') { $huboAntes18 = true; }
                            ?>
                                <?php if ($modo === 'docente'):
                                    $esVirtual = (($item['modalidad'] ?? 'Presencial') === 'Virtual');
                                    $grupoTxt  = !empty($item['grupo_nombre']) ? $item['grupo_nombre'] : 'Grupo';
                                    $salonTxt  = formatear_salon($item['aula_nombre'] ?? '', $item['codigo_fisico'] ?? null, $esVirtual);
                                ?>
                                    <div class="schedule-agenda-card <?= $esVirtual ? 'is-doc-virtual' : 'is-doc-presencial' ?>">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span class="fw-bold small tnum text-dark">
                                                <i class="bi bi-clock me-1 text-muted"></i><?= esc($hIni) ?> - <?= esc($hFin) ?>
                                            </span>
                                            <?php if ($esVirtual): ?>
                                                <span class="badge badge-modalidad-virtual px-2 py-1 flex-shrink-0">
                                                    <i class="bi bi-camera-video-fill me-1"></i>Virtual
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-modalidad-presencial px-2 py-1 flex-shrink-0">
                                                    <i class="bi bi-building-fill me-1"></i>Presencial
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="fw-bold text-dark mb-1" style="font-size: 0.98rem; line-height: 1.3;">
                                            <?= esc($tituloCurso) ?>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-2 small text-muted">
                                            <span class="fw-semibold text-dark">
                                                <i class="bi bi-people-fill me-1 text-success"></i><?= esc($grupoTxt) ?>
                                            </span>
                                            <span>·</span>
                                            <span>
                                                <i class="bi <?= $esVirtual ? 'bi-laptop' : 'bi-door-open-fill' ?> me-1"></i><?= esc($salonTxt) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="schedule-agenda-card" style="border-left: 4px solid <?= esc($color) ?>;">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span class="fw-bold small tnum text-dark">
                                                <i class="bi bi-clock me-1 text-muted"></i><?= esc($hIni) ?> - <?= esc($hFin) ?>
                                            </span>
                                            <?php if ($tieneBorrar): ?>
                                                <a href="<?= base_url('admin/aulas/eliminar-horario/' . (int) $item['id_horario']) ?>"
                                                   class="btn btn-outline-danger btn-sm py-0 px-2"
                                                   onclick="return confirm('¿Eliminar bloque horario?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <div class="fw-bold text-dark mb-1" style="font-size: 0.96rem; line-height: 1.3;">
                                            <?= esc($tituloCurso) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <?php if ($modo === 'estudiante'): ?>
                                                <i class="bi bi-person me-1"></i><?= esc(!empty($item['docente_nombre']) ? $item['docente_nombre'] : 'Docente por asignar') ?>
                                            <?php elseif ($modo === 'admin'):
                                                $docAdmin = !empty($item['doc_apellidos'])
                                                    ? trim($item['doc_apellidos'] . (!empty($item['doc_nombres']) ? ', ' . $item['doc_nombres'] : ''))
                                                    : 'Sin docente';
                                            ?>
                                                <i class="bi bi-person me-1"></i><?= esc($docAdmin) ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    (function() {
        const root = document.getElementById(<?= json_encode($horarioUid) ?>);
        if (!root) return;
        root.addEventListener('click', function(e) {
            const btn = e.target.closest('.js-schedule-day-btn');
            if (!btn || !root.contains(btn)) return;
            const targetDay = btn.getAttribute('data-day');
            root.querySelectorAll('.js-schedule-day-btn').forEach(b => {
                const active = (b === btn);
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            root.querySelectorAll('.js-schedule-day-panel').forEach(p => {
                p.classList.toggle('d-none', p.getAttribute('data-day') !== targetDay);
            });
        });
    })();
    </script>
<?php endif; ?>
