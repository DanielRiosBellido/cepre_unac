<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Aula Virtual | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-estudiante bg-light">

<!-- Navbar Principal -->
<?= view('estudiante/partials/navbar', ['activo' => 'inicio']) ?>

<div class="container py-4">
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?= view('estudiante/partials/ciclo_banner', [
        'matricula'    => $matricula,
        'matriculas'   => $matriculas ?? [],
        'solo_lectura' => !empty($solo_lectura),
    ]) ?>

    <!-- (a) Cabecera Compacta -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h5 class="fw-bold mb-0"><?= esc($matricula['aula_nombre']) ?></h5>
                    <span class="badge bg-warning text-dark fw-bold">
                        <i class="bi bi-calendar-check me-1"></i>Semana <?= (int) $semana_actual ?> de <?= (int) $duracion_semanas ?>
                    </span>
                    <?php if (!empty($matricula['grupo_nombre'])): ?>
                        <span class="badge bg-dark"><?= esc($matricula['grupo_nombre']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                    <span><i class="bi bi-geo-alt me-1"></i><?= esc($matricula['sede_nombre']) ?></span>
                    <span>·</span>
                    <span>Turno <?= esc($matricula['turno']) ?></span>
                    <span>·</span>
                    <span><?= esc($matricula['bloque_nombre']) ?></span>
                    <?php if (!empty($matricula['carrera_nombre'])): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            Meta: <?= esc($matricula['carrera_nombre']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto">
                <?php if (($matricula['modalidad'] ?? '') === 'Virtual' && !empty($matricula['url_meet'])): ?>
                    <a href="<?= esc($matricula['url_meet']) ?>" target="_blank" class="btn btn-info text-dark btn-sm fw-semibold btn-mobile-touch">
                        <i class="bi bi-camera-video-fill me-1"></i>Unirse a Meet
                    </a>
                <?php endif; ?>
                <a href="<?= base_url('estudiante/carnet') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                    <i class="bi bi-credit-card-2-front me-1"></i>Mi Carné
                </a>
                <a href="<?= base_url('estudiante/simulador') ?>" class="btn btn-apple-tinted btn-sm btn-mobile-touch">
                    <i class="bi bi-calculator me-1"></i>Simulador
                </a>
            </div>
        </div>
    </div>

    <!-- Accesos rápidos en 1 clic (Semana actual, Carné imprimible y Última nota / Simulador) -->
    <?php
        $primerCursoHoy = !empty($clases_hoy) ? $clases_hoy[0] : (!empty($cursos) ? $cursos[0] : null);
        $urlSemanaActual = $primerCursoHoy
            ? base_url('estudiante/curso/' . (int) $primerCursoHoy['id_asignacion']) . '#semana-' . (int) $semana_actual
            : base_url('estudiante/dashboard?tab=cursos');
        $lblSemanaActual = $primerCursoHoy
            ? ($primerCursoHoy['curso_nombre'] . ' · Sem. ' . (int) $semana_actual)
            : ('Ver cursos · Sem. ' . (int) $semana_actual);
    ?>
    <div class="row g-2 g-sm-3 mb-3" id="accesosRapidosEstudiante">
        <div class="col-12 col-md-4">
            <a href="<?= esc($urlSemanaActual) ?>" class="card border-0 shadow-sm text-decoration-none quick-tile h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="quick-tile-icon bg-primary-subtle text-primary"><i class="bi bi-journal-bookmark-fill"></i></span>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-dark text-truncate">Semana <?= (int) $semana_actual ?> ahora</div>
                            <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?= esc($lblSemanaActual) ?></div>
                        </div>
                    </div>
                    <i class="bi bi-chevron-right text-muted flex-shrink-0"></i>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a href="<?= base_url('estudiante/carnet') ?>" class="card border-0 shadow-sm text-decoration-none quick-tile h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="quick-tile-icon bg-success-subtle text-success"><i class="bi bi-credit-card-2-front-fill"></i></span>
                        <div class="min-w-0">
                            <div class="fw-semibold small text-dark text-truncate">Carné imprimible</div>
                            <div class="text-muted text-truncate tnum" style="font-size: 0.74rem;">CR80 · <?= esc(session()->get('codigo_usuario') ?: 'Digital') ?></div>
                        </div>
                    </div>
                    <i class="bi bi-chevron-right text-muted flex-shrink-0 d-none d-sm-inline"></i>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4">
            <a href="<?= !empty($ultima_nota) ? base_url('estudiante/mis-notas') : base_url('estudiante/simulador') ?>" class="card border-0 shadow-sm text-decoration-none quick-tile h-100">
                <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="quick-tile-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-award-fill"></i></span>
                        <div class="min-w-0">
                            <?php if (!empty($ultima_nota)): ?>
                                <div class="fw-semibold small text-dark text-truncate tnum">
                                    E<?= (int) $ultima_nota['numero'] ?>: <?= number_format((float) $ultima_nota['puntaje'], 2) ?> pts
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">Ver puntajes y simulador</div>
                            <?php else: ?>
                                <div class="fw-semibold small text-dark text-truncate">Notas y Simulador</div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">Proyecta tu ingreso UNAC</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <i class="bi bi-chevron-right text-muted flex-shrink-0 d-none d-sm-inline"></i>
                </div>
            </a>
        </div>
    </div>

    <!-- (b) Comunicados Globales Activos (compacto: muestra 1ro o más urgente + toggle) -->
    <?php if (!empty($comunicados)):
        $prioTipo = ['urgente' => 0, 'examen' => 1, 'informativo' => 2];
        $comOrdenados = $comunicados;
        usort($comOrdenados, static function ($a, $b) use ($prioTipo) {
            return ($prioTipo[$a['tipo'] ?? 'informativo'] ?? 2) <=> ($prioTipo[$b['tipo'] ?? 'informativo'] ?? 2);
        });
        $comPrincipal  = $comOrdenados[0];
        $comExtra      = array_slice($comOrdenados, 1);
        $cantExtra     = count($comExtra);
        $tipoPpal      = $comPrincipal['tipo'] ?? 'informativo';
        $clasePpal     = match ($tipoPpal) {
            'urgente' => 'comunicado-urgente',
            'examen'  => 'comunicado-examen',
            default   => '',
        };
        $iconoPpal = match ($tipoPpal) {
            'urgente' => 'bi-exclamation-triangle-fill text-danger',
            'examen'  => 'bi-journal-check text-warning',
            default   => 'bi-megaphone-fill text-primary',
        };
    ?>
        <div class="mb-3">
            <div class="comunicado-strip <?= $clasePpal ?> py-2 px-3 small d-flex flex-wrap flex-sm-nowrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-start gap-2 min-w-0 flex-grow-1">
                    <i class="bi <?= $iconoPpal ?> mt-1 flex-shrink-0"></i>
                    <div class="min-w-0">
                        <strong class="text-dark"><?= esc($comPrincipal['titulo']) ?>:</strong>
                        <span class="text-secondary-apple"><?= esc($comPrincipal['mensaje']) ?></span>
                    </div>
                </div>
                <?php if ($cantExtra > 0): ?>
                    <button type="button"
                            class="btn btn-light btn-sm comunicado-toggle-btn flex-shrink-0"
                            id="btnToggleComunicados"
                            data-bs-toggle="collapse"
                            data-bs-target="#comunicadosExtra"
                            aria-expanded="false"
                            aria-controls="comunicadosExtra"
                            data-label-ver="Ver <?= $cantExtra ?> más">
                        <span class="toggle-txt">Ver <?= $cantExtra ?> más</span>
                        <i class="bi bi-chevron-down ms-1"></i>
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($cantExtra > 0): ?>
                <div class="collapse mt-2" id="comunicadosExtra">
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($comExtra as $com):
                            $tipoC  = $com['tipo'] ?? 'informativo';
                            $claseC = match ($tipoC) {
                                'urgente' => 'comunicado-urgente',
                                'examen'  => 'comunicado-examen',
                                default   => '',
                            };
                            $iconoC = match ($tipoC) {
                                'urgente' => 'bi-exclamation-triangle-fill text-danger',
                                'examen'  => 'bi-journal-check text-warning',
                                default   => 'bi-megaphone-fill text-primary',
                            };
                        ?>
                            <div class="comunicado-strip <?= $claseC ?> py-2 px-3 small d-flex align-items-start gap-2">
                                <i class="bi <?= $iconoC ?> mt-1 flex-shrink-0"></i>
                                <div class="min-w-0">
                                    <strong class="text-dark"><?= esc($com['titulo']) ?>:</strong>
                                    <span class="text-secondary-apple"><?= esc($com['mensaje']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- (c) 3 Pestañas Bootstrap Principales -->
    <ul class="nav nav-tabs mb-4" id="tabsEstudiante" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="tab-hoy-btn" data-bs-toggle="tab" data-bs-target="#tab-hoy" type="button" role="tab">
                <i class="bi bi-sun-fill text-warning me-1"></i><span>Hoy<span class="d-none d-sm-inline"> (Semana <?= (int) $semana_actual ?>)</span></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-cursos-btn" data-bs-toggle="tab" data-bs-target="#tab-cursos" type="button" role="tab">
                <i class="bi bi-grid-fill text-primary me-1"></i><span><span class="d-none d-sm-inline">Mis </span>14 Cursos</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-horario-btn" data-bs-toggle="tab" data-bs-target="#tab-horario" type="button" role="tab">
                <i class="bi bi-calendar3 text-success me-1"></i><span>Horario<span class="d-none d-sm-inline"> Semanal</span></span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="tabsEstudianteContent">
        <!-- TAB 1: HOY (SEMANA X) -->
        <div class="tab-pane fade show active" id="tab-hoy" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span>
                                <i class="bi bi-clock-history text-primary me-2"></i>Clases de <?= esc($dia_hoy) ?>
                            </span>
                            <?php if ($es_domingo): ?>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                    Hoy es domingo · Próximo día: Lunes
                                </span>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border"><?= count($clases_hoy) ?> bloque(s) de 90 min</span>
                            <?php endif; ?>
                        </div>

                        <?php if (empty($clases_hoy)): ?>
                            <div class="card-body text-muted small">
                                No hay clases programadas en el horario para <?= esc($dia_hoy) ?>.
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($clases_hoy as $clase): ?>
                                    <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                                        <div class="d-flex align-items-center gap-3 min-w-0 flex-grow-1">
                                            <div class="text-center px-2 py-1 rounded bg-light border flex-shrink-0" style="min-width: 98px;">
                                                <div class="fw-bold small text-dark tnum">
                                                    <?= esc(substr($clase['hora_inicio'], 0, 5)) ?> - <?= esc(substr($clase['hora_fin'], 0, 5)) ?>
                                                </div>
                                                <small class="text-muted" style="font-size: 0.7rem;">90 min</small>
                                            </div>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-bold d-flex align-items-center gap-2 min-w-0">
                                                    <span class="rounded-circle d-inline-block flex-shrink-0" style="width:10px;height:10px;background-color:<?= esc($clase['color_hex'] ?? '#0d6efd') ?>;"></span>
                                                    <span class="text-break"><?= esc($clase['curso_nombre']) ?></span>
                                                </div>
                                                <div class="small text-muted text-truncate">
                                                    <i class="bi bi-person me-1"></i><?= $clase['docente_nombre'] ? esc($clase['docente_nombre']) : 'Docente por asignar' ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-2 w-100 w-sm-auto flex-shrink-0">
                                            <?php if (!empty($clase['id_contenido'])): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                    <i class="bi bi-file-earmark-check me-1"></i>Material Sem. <?= (int) $semana_actual ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary border">Sin material aún</span>
                                            <?php endif; ?>
                                            <a href="<?= base_url('estudiante/curso/' . $clase['id_asignacion']) ?>#semana-<?= (int) $semana_actual ?>"
                                               class="btn btn-primary btn-sm fw-semibold flex-shrink-0 btn-mobile-touch px-3">
                                                Ir <i class="bi bi-arrow-right-short"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tarjeta Lateral Compacta de Resumen Semanal -->
                <div class="col-lg-4">
                    <?php
                        $totalPublicadas = 0;
                        $totalVistas     = 0;
                        foreach ($cursos as $cItem) {
                            $totalPublicadas += (int) $cItem['total_semanas'];
                            $totalVistas     += (int) $cItem['semanas_vistas'];
                        }
                    ?>
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white fw-bold">
                            <i class="bi bi-bar-chart-line text-success me-2"></i>Resumen Semanal
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">Avance del ciclo</span>
                                <span class="fw-bold">Semana <?= (int) $semana_actual ?> / <?= (int) $duracion_semanas ?></span>
                            </div>
                            <div class="progress mb-3" style="height: 8px;">
                                <?php $pctCiclo = min(100, round(($semana_actual / $duracion_semanas) * 100)); ?>
                                <div class="progress-bar bg-success" style="width: <?= $pctCiclo ?>%;"></div>
                            </div>

                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">Clases programadas hoy</span>
                                <span class="fw-bold"><?= count($clases_hoy) ?></span>
                            </div>
                            <div class="d-flex justify-content-between small mb-3">
                                <span class="text-muted">Materiales revisados</span>
                                <span class="fw-bold"><?= $totalVistas ?> / <?= $totalPublicadas ?></span>
                            </div>

                            <div class="d-grid gap-2">
                                <a href="<?= base_url('estudiante/mis-notas') ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-award me-1"></i>Ver Mis Puntajes
                                </a>
                                <a href="<?= base_url('estudiante/repositorio') ?>" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-archive me-1"></i>Exámenes Pasados UNAC
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: MIS 14 CURSOS (4 Bloques Compactos por Área Curricular) -->
        <div class="tab-pane fade" id="tab-cursos" role="tabpanel">
            <div class="row g-3">
                <?php foreach ($cursos_por_area as $area): ?>
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                                <span><?= esc($area['area_nombre']) ?></span>
                                <span class="badge bg-light text-dark border"><?= count($area['cursos']) ?> cursos</span>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($area['cursos'] as $curso):
                                    $total  = (int) $curso['total_semanas'];
                                    $vistas = (int) $curso['semanas_vistas'];
                                ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-center gap-2 py-2 px-3">
                                        <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                            <span class="rounded d-inline-flex align-items-center justify-content-center text-white flex-shrink-0"
                                                  style="width: 34px; height: 34px; background-color: <?= esc($curso['color_hex']) ?>;">
                                                <i class="bi <?= esc($curso['icono_css']) ?>"></i>
                                            </span>
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-semibold small lh-sm line-clamp-2" title="<?= esc($curso['curso_nombre']) ?>"><?= esc($curso['curso_nombre']) ?></div>
                                                <div class="text-muted text-truncate mt-1" style="font-size: 0.74rem;">
                                                    <?= $curso['docente_nombre'] ? esc($curso['docente_nombre']) : 'Docente por asignar' ?>
                                                    · Rev: <?= $vistas ?>/<?= $total ?>
                                                </div>
                                            </div>
                                        </div>
                                        <a href="<?= base_url('estudiante/curso/' . $curso['id_asignacion']) ?>#semana-<?= (int) $semana_actual ?>"
                                           class="btn btn-outline-primary btn-sm flex-shrink-0 px-2 px-sm-3 btn-mobile-touch">
                                            Sem. <?= (int) $semana_actual ?>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- TAB 3: HORARIO SEMANAL -->
        <div class="tab-pane fade" id="tab-horario" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-calendar3 me-2 text-primary"></i>Mi Horario Semanal (Módulos de 90 min + Recreo)</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Lunes a Sábado</span>
                </div>
                <div class="card-body">
                    <?= view('partials/horario_semanal', ['horarios' => $horarios, 'modo' => 'estudiante']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    const extra = document.getElementById('comunicadosExtra');
    const btn   = document.getElementById('btnToggleComunicados');
    if (extra && btn) {
        const txt  = btn.querySelector('.toggle-txt');
        const icon = btn.querySelector('i');
        extra.addEventListener('shown.bs.collapse', function() {
            if (txt) txt.textContent = 'Ocultar';
            if (icon) icon.className = 'bi bi-chevron-up ms-1';
        });
        extra.addEventListener('hidden.bs.collapse', function() {
            if (txt) txt.textContent = btn.dataset.labelVer || 'Ver más';
            if (icon) icon.className = 'bi bi-chevron-down ms-1';
        });
    }

    // Activar pestaña por query ?tab=hoy|cursos|horario y sincronizar bottom nav
    function activarTabEst(tabKey) {
        const mapa = { hoy: 'tab-hoy-btn', cursos: 'tab-cursos-btn', horario: 'tab-horario-btn' };
        const btnId = mapa[tabKey];
        if (!btnId) return;
        const tabBtn = document.getElementById(btnId);
        if (tabBtn && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        }
    }

    const params = new URLSearchParams(window.location.search);
    const tabParam = params.get('tab');
    if (tabParam && ['hoy', 'cursos', 'horario'].includes(tabParam)) {
        activarTabEst(tabParam);
    }

    document.querySelectorAll('.mobile-bottom-nav [data-est-tab]').forEach(link => {
        link.addEventListener('click', function(e) {
            const key = this.dataset.estTab;
            if (key && document.getElementById('tab-' + key + '-btn')) {
                e.preventDefault();
                activarTabEst(key);
                document.querySelectorAll('.mobile-bottom-nav .mobile-bottom-item').forEach(i => i.classList.remove('is-active'));
                this.classList.add('is-active');
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    });
})();
</script>
</body>
</html>
