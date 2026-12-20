<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Docente | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-docente bg-light">

<?= view('docente/partials/navbar', ['activo' => 'cursos']) ?>

<div class="container py-4">
    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- 3 Pestañas Limpias -->
    <ul class="nav nav-tabs mb-4" id="tabsDocente" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="tab-hoy-btn" data-bs-toggle="tab" data-bs-target="#tab-hoy" type="button" role="tab">
                <i class="bi bi-sun-fill text-warning me-1"></i><span>Hoy<span class="d-none d-sm-inline"> (<?= esc($dia_hoy) ?>)</span></span>
                <span class="badge bg-success ms-1"><?= count($clases_hoy) ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-cursos-btn" data-bs-toggle="tab" data-bs-target="#tab-cursos" type="button" role="tab">
                <i class="bi bi-collection-fill text-primary me-1"></i><span><span class="d-none d-sm-inline">Mis </span>Cursos</span>
                <span class="badge bg-secondary ms-1"><?= count($cursos) ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-horario-btn" data-bs-toggle="tab" data-bs-target="#tab-horario" type="button" role="tab">
                <i class="bi bi-calendar-week text-success me-1"></i><span>Horario<span class="d-none d-sm-inline"> Semanal</span></span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="tabsDocenteContent">
        <!-- TAB 1: HOY -->
        <div class="tab-pane fade show active" id="tab-hoy" role="tabpanel">
            <?php if (!empty($clase_prioritaria)):
                $cp         = $clase_prioritaria;
                $cpVirtual  = (($cp['modalidad'] ?? 'Presencial') === 'Virtual');
                $cpSalon    = formatear_salon($cp['aula_nombre'] ?? '', $cp['codigo_fisico'] ?? null, $cpVirtual);
                $cpEnCurso  = (($cp['estado_prioritario'] ?? '') === 'en_curso');
                $cpSem      = max(1, (int) ($cp['semana_actual'] ?? 1));
            ?>
                <!-- Tarjeta Prioritaria: Clase en curso / Próxima clase de hoy (hora America/Lima) -->
                <div class="card border-0 shadow-sm priority-class-card mb-4 <?= $cpEnCurso ? 'is-live' : '' ?>" id="tarjetaClasePrioritaria">
                    <div class="card-body p-3 p-sm-4">
                        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-3">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="badge <?= $cpEnCurso ? 'bg-success' : 'bg-primary' ?> px-2 py-1 fw-semibold">
                                        <i class="bi <?= $cpEnCurso ? 'bi-broadcast' : 'bi-clock-fill' ?> me-1"></i><?= esc($cp['etiqueta_estado'] ?? 'Próxima clase') ?>
                                    </span>
                                    <span class="badge bg-light text-dark border tnum">
                                        <i class="bi bi-clock me-1"></i><?= esc(substr((string) $cp['hora_inicio'], 0, 5)) ?> – <?= esc(substr((string) $cp['hora_fin'], 0, 5)) ?>
                                    </span>
                                    <span class="badge <?= $cpVirtual ? 'badge-modalidad-virtual' : 'badge-modalidad-presencial' ?>">
                                        <i class="bi <?= $cpVirtual ? 'bi-camera-video-fill' : 'bi-building-fill' ?> me-1"></i><?= esc($cp['modalidad'] ?? 'Presencial') ?>
                                    </span>
                                    <?php if (!empty($hora_lima)): ?>
                                        <small class="text-muted tnum ms-auto ms-sm-0">Lima <?= esc($hora_lima) ?></small>
                                    <?php endif; ?>
                                </div>
                                <h5 class="fw-bold mb-1 text-balance d-flex align-items-center gap-2">
                                    <span class="rounded-circle d-inline-block flex-shrink-0" style="width:11px;height:11px;background-color:<?= esc($cp['color_hex'] ?? '#248A3D') ?>;"></span>
                                    <span><?= esc($cp['curso_nombre']) ?></span>
                                </h5>
                                <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                                    <span class="fw-semibold text-dark"><i class="bi <?= $cpVirtual ? 'bi-laptop' : 'bi-door-open-fill' ?> me-1"></i><?= esc($cpSalon) ?></span>
                                    <span>·</span>
                                    <span><?= esc($cp['grupo_nombre'] ?? 'Grupo único') ?></span>
                                    <span>·</span>
                                    <span class="tnum">Semana <?= $cpSem ?></span>
                                    <?php if (!empty($cp['turno'])): ?>
                                        <span>·</span>
                                        <span>Turno <?= esc($cp['turno']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex flex-column flex-sm-row flex-lg-column flex-xl-row gap-2 flex-shrink-0">
                                <a href="<?= base_url('docente/curso/' . (int) $cp['id_asignacion'] . '/asistencias?asig=' . (int) $cp['id_asignacion']) ?>"
                                   id="btnTomarAsistenciaAhora"
                                   class="btn btn-success fw-semibold px-3 btn-mobile-touch d-inline-flex align-items-center justify-content-center gap-2">
                                    <i class="bi bi-qr-code-scan"></i><span>Tomar asistencia ahora</span>
                                </a>
                                <a href="<?= base_url('docente/curso/' . (int) $cp['id_asignacion']) ?>"
                                   class="btn btn-outline-primary fw-semibold px-3 btn-mobile-touch d-inline-flex align-items-center justify-content-center gap-2">
                                    <i class="bi bi-folder2-open"></i><span>Materiales Sem. <?= $cpSem ?></span>
                                </a>
                                <?php if ($cpVirtual && !empty($cp['url_meet'])): ?>
                                    <a href="<?= esc($cp['url_meet']) ?>" target="_blank" rel="noopener noreferrer"
                                       class="btn btn-outline-success fw-semibold px-3 btn-mobile-touch d-inline-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-camera-video-fill"></i><span>Meet</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 3 Mini KPIs Compactos -->
            <div class="row g-2 g-sm-3 mb-4">
                <div class="col-4">
                    <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                        <div class="card-body py-2 px-2 px-sm-3">
                            <small class="text-muted fw-bold text-uppercase d-block text-truncate" style="font-size: 0.68rem;">Clases hoy</small>
                            <h4 class="fw-bold mb-0 tnum"><?= count($clases_hoy) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                        <div class="card-body py-2 px-2 px-sm-3">
                            <small class="text-muted fw-bold text-uppercase d-block text-truncate" style="font-size: 0.68rem;">Cursos<span class="d-none d-sm-inline"> activos</span></small>
                            <h4 class="fw-bold mb-0 tnum"><?= count($cursos) ?></h4>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm border-start border-4 <?= $total_dudas_pendientes > 0 ? 'border-danger' : 'border-secondary' ?> h-100">
                        <div class="card-body py-2 px-2 px-sm-3">
                            <small class="text-muted fw-bold text-uppercase d-block text-truncate" style="font-size: 0.68rem;">Dudas pend.</small>
                            <h4 class="fw-bold mb-0 tnum <?= $total_dudas_pendientes > 0 ? 'text-danger' : '' ?>"><?= (int) $total_dudas_pendientes ?></h4>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lista cronológica de clases de hoy -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-clock-history text-success me-2"></i>Agenda de <?= esc($dia_hoy) ?></span>
                    <?php if ($es_domingo): ?>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                            Hoy es domingo · Vista previa del próximo día (Lunes)
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (empty($clases_hoy)): ?>
                    <div class="card-body text-muted small">
                        No tienes clases programadas para <?= esc($dia_hoy) ?>.
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($clases_hoy as $cl):
                            $esVirtual = (($cl['modalidad'] ?? 'Presencial') === 'Virtual');
                            $tieneMat  = !empty($cl['id_curso_semana']);
                            $esPub     = $tieneMat && ((int) ($cl['material_publicado'] ?? 0) === 1);
                            $salonHoy  = formatear_salon($cl['aula_nombre'] ?? '', $cl['codigo_fisico'] ?? null, $esVirtual);
                        ?>
                            <div class="list-group-item py-3 hoy-class-row">
                                <div class="hoy-title-area">
                                    <div class="fw-bold fs-6 d-flex align-items-center gap-2 min-w-0">
                                        <span class="rounded-circle d-inline-block flex-shrink-0" style="width:11px;height:11px;background-color:<?= esc($cl['color_hex'] ?? '#198754') ?>;"></span>
                                        <span class="text-break"><?= esc($cl['curso_nombre']) ?></span>
                                    </div>
                                </div>

                                <div class="hoy-time-area text-center px-2 py-1 rounded bg-light border flex-shrink-0">
                                    <div class="fw-bold small tnum text-nowrap">
                                        <?= esc(substr($cl['hora_inicio'], 0, 5)) ?> - <?= esc(substr($cl['hora_fin'], 0, 5)) ?>
                                    </div>
                                    <small class="text-muted text-nowrap" style="font-size: 0.7rem;">Turno <?= esc($cl['turno']) ?></small>
                                </div>

                                <div class="hoy-badges-area d-flex flex-wrap align-items-center gap-2">
                                    <?php if ($esVirtual): ?>
                                        <span class="badge badge-modalidad-virtual px-2 py-1 fw-semibold" style="font-size: 0.78rem;">
                                            <i class="bi bi-camera-video-fill me-1"></i>Virtual
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-modalidad-presencial px-2 py-1 fw-semibold" style="font-size: 0.78rem;">
                                            <i class="bi bi-building-fill me-1"></i>Presencial
                                        </span>
                                    <?php endif; ?>
                                    <span class="badge bg-dark px-2 py-1 fw-semibold" style="font-size: 0.78rem;">
                                        <i class="bi <?= $esVirtual ? 'bi-laptop' : 'bi-door-open-fill' ?> me-1"></i><?= esc($salonHoy) ?>
                                    </span>
                                    <span class="badge bg-warning text-dark px-2 py-1 fw-bold" style="font-size: 0.78rem;">
                                        <i class="bi bi-people-fill me-1"></i><?= esc($cl['grupo_nombre']) ?> · Sem. <?= (int) $cl['semana_actual'] ?>
                                    </span>
                                    <?php if ($esPub): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-check-circle-fill me-1"></i>Material Sem. <?= (int) $cl['semana_actual'] ?> publicado
                                        </span>
                                    <?php elseif ($tieneMat): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-file-earmark-text me-1"></i>Borrador Sem. <?= (int) $cl['semana_actual'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle px-2 py-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-exclamation-circle me-1"></i>Sin material Sem. <?= (int) $cl['semana_actual'] ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="hoy-actions-grid flex-shrink-0">
                                    <?php if ($esVirtual && !empty($cl['url_meet'])): ?>
                                        <a href="<?= esc($cl['url_meet']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm fw-semibold hoy-btn-meet">
                                            <i class="bi bi-camera-video-fill me-1"></i>Meet
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= base_url('docente/curso/' . $cl['id_asignacion'] . '/asistencias?asig=' . $cl['id_asignacion']) ?>"
                                       class="btn btn-success btn-sm fw-semibold">
                                        <i class="bi bi-qr-code-scan me-1"></i>Asistencia
                                    </a>
                                    <a href="<?= base_url('docente/curso/' . $cl['id_asignacion']) ?>"
                                       class="btn btn-outline-primary btn-sm fw-semibold">
                                        <i class="bi bi-folder2-open me-1"></i>Material Sem. <?= (int) $cl['semana_actual'] ?>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB 2: MIS CURSOS (Unificados por Ciclo + Curso + Modalidad, sin bloques académicos) -->
        <div class="tab-pane fade" id="tab-cursos" role="tabpanel">
            <?php
                $ciclosUnicos = [];
                foreach ($cursos as $c) {
                    $ciclosUnicos[$c['ciclo_nombre']] = $c['ciclo_nombre'];
                }
            ?>

            <?php if (empty($cursos)): ?>
                <div class="alert alert-warning">Aún no tienes cursos asignados en ciclos activos.</div>
            <?php else: ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-bold text-muted text-uppercase">Ciclo:</span>
                            <div class="d-flex flex-wrap gap-1" id="filtroCicloCursos">
                                <button type="button" class="btn btn-sm btn-outline-dark active" data-ciclo="todos">Todos</button>
                                <?php foreach ($ciclosUnicos as $cicloNombre): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-ciclo="<?= esc($cicloNombre, 'attr') ?>">
                                        <?= esc($cicloNombre) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-bold text-muted text-uppercase">Modalidad:</span>
                            <div class="d-flex flex-wrap gap-1" id="filtroModalidadCursos">
                                <button type="button" class="btn btn-sm btn-outline-dark active" data-modalidad="todas">Todas</button>
                                <button type="button" class="btn btn-sm btn-outline-success" data-modalidad="Presencial">Presencial</button>
                                <button type="button" class="btn btn-sm btn-outline-success" data-modalidad="Virtual">Virtual</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3" id="listaCursosMaestros">
                    <?php foreach ($cursos as $idxCurso => $cm):
                        $esVirtual      = ($cm['modalidad'] === 'Virtual');
                        $durSem         = (int) ($cm['duracion_semanas'] ?? 0);
                        $semanasPub     = (int) $cm['semanas_publicadas'];
                        $textoSemanas   = $durSem > 0
                            ? "{$semanasPub} / {$durSem} sem. publicadas"
                            : "{$semanasPub} sem. publicadas";
                        $textoBtnMat    = $durSem > 0
                            ? "Materiales ({$durSem} sem.)"
                            : 'Materiales';
                        $totalSecciones = count($cm['secciones']);
                        $colapsarMovil  = ($totalSecciones > 3);

                        // Agrupar secciones sutilmente por grupo preservando orden
                        $seccionesPorGrupo = [];
                        foreach ($cm['secciones'] as $sec) {
                            $gKey = $sec['grupo_nombre'];
                            if (!isset($seccionesPorGrupo[$gKey])) {
                                $seccionesPorGrupo[$gKey] = [
                                    'grupo_nombre'  => $gKey,
                                    'semana_actual' => (int) $sec['semana_actual'],
                                    'items'         => [],
                                ];
                            }
                            $seccionesPorGrupo[$gKey]['items'][] = $sec;
                        }
                    ?>
                        <div class="card border-0 shadow-sm tarjeta-curso-maestro"
                             data-ciclo="<?= esc($cm['ciclo_nombre'], 'attr') ?>"
                             data-modalidad="<?= esc($cm['modalidad'], 'attr') ?>">
                            <!-- Cabecera de tarjeta unificada: (id_ciclo, id_curso, modalidad) -->
                            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="rounded-circle d-inline-block flex-shrink-0" style="width:11px;height:11px;background-color:<?= esc($cm['color_hex']) ?>;"></span>
                                        <h5 class="fw-bold mb-0 text-balance"><?= esc($cm['curso_nombre']) ?></h5>
                                        <?php if ($esVirtual): ?>
                                            <span class="badge badge-modalidad-virtual px-2 py-1">
                                                <i class="bi bi-camera-video-fill me-1"></i>Virtual
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-modalidad-presencial px-2 py-1">
                                                <i class="bi bi-building-fill me-1"></i>Presencial
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                                        <span><i class="bi bi-calendar2-week me-1"></i><?= esc($cm['ciclo_nombre']) ?></span>
                                        <span>·</span>
                                        <span class="tnum"><?= esc($textoSemanas) ?></span>
                                        <span>·</span>
                                        <span class="tnum"><?= $totalSecciones ?> sección(es)</span>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto flex-shrink-0">
                                    <a href="<?= base_url('docente/curso/' . $cm['id_asignacion_principal']) ?>"
                                       class="btn btn-primary btn-sm fw-semibold btn-mobile-touch w-100 w-sm-auto">
                                        <i class="bi bi-journal-text me-1"></i><?= esc($textoBtnMat) ?>
                                    </a>
                                </div>
                            </div>

                            <div class="card-body py-3">
                                <!-- Accesos al Foro agrupados por Grupo en fila fluida -->
                                <div class="mb-3">
                                    <div class="section-eyebrow mb-2">
                                        <i class="bi bi-chat-dots me-1"></i>Foros por grupo
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <?php foreach ($cm['grupos'] as $grp): ?>
                                            <a href="<?= base_url('docente/curso/' . $grp['id_asignacion_foro'] . '/foro?grupo=' . $grp['id_grupo']) ?>"
                                               class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch foro-grupo-chip d-inline-flex align-items-center gap-1">
                                                <span>
                                                    <i class="bi bi-chat-left-text text-success me-1"></i>Foro · <?= esc($grp['grupo_nombre']) ?>
                                                </span>
                                                <span class="badge bg-light text-muted border tnum">Sem. <?= (int) $grp['semana_actual'] ?></span>
                                                <?php if ((int) $grp['dudas_pendientes'] > 0): ?>
                                                    <span class="badge bg-danger text-white rounded-pill tnum"><?= (int) $grp['dudas_pendientes'] ?></span>
                                                <?php endif; ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- Secciones asignadas (colapsables en móvil si > 3; siempre visibles y agrupadas en escritorio) -->
                                <div>
                                    <div class="section-eyebrow mb-2 <?= $colapsarMovil ? 'd-none d-md-block' : '' ?>">
                                        <i class="bi bi-door-open me-1"></i>Secciones asignadas
                                    </div>

                                    <?php if ($colapsarMovil): ?>
                                        <button type="button"
                                                class="btn btn-light border w-100 d-md-none d-flex justify-content-between align-items-center fw-semibold secciones-collapse-btn btn-mobile-touch"
                                                data-bs-toggle="collapse"
                                                data-bs-target="#seccionesCurso<?= $idxCurso ?>"
                                                aria-expanded="false"
                                                aria-controls="seccionesCurso<?= $idxCurso ?>">
                                            <span><i class="bi bi-door-open text-success me-2"></i>Ver <?= $totalSecciones ?> secciones asignadas</span>
                                            <i class="bi bi-chevron-down forum-chevron"></i>
                                        </button>
                                    <?php endif; ?>

                                    <div class="<?= $colapsarMovil ? 'collapse d-md-block mt-2 mt-md-0' : '' ?>"
                                         id="seccionesCurso<?= $idxCurso ?>">
                                        <div class="d-flex flex-column gap-3">
                                            <?php foreach ($seccionesPorGrupo as $grpSec): ?>
                                                <div class="secciones-grupo-block">
                                                    <?php if (count($seccionesPorGrupo) > 1): ?>
                                                        <div class="secciones-grupo-hdr d-flex align-items-center gap-2 mb-2 px-1">
                                                            <span><?= esc($grpSec['grupo_nombre']) ?></span>
                                                            <span class="badge bg-warning text-dark tnum" style="font-size: 0.68rem;">Sem. <?= (int) $grpSec['semana_actual'] ?></span>
                                                            <span class="text-muted fw-normal tnum" style="text-transform: none; letter-spacing: 0;">· <?= count($grpSec['items']) ?> sección(es)</span>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="d-flex flex-column gap-2">
                                                        <?php foreach ($grpSec['items'] as $sec):
                                                            $secVirtual = ($sec['modalidad'] === 'Virtual');
                                                            $salonSec   = formatear_salon($sec['aula_nombre'] ?? '', $sec['codigo_fisico'] ?? null, $secVirtual);
                                                        ?>
                                                            <div class="seccion-asignada-row d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2">
                                                                <div class="d-flex flex-wrap align-items-center gap-2 min-w-0 flex-grow-1 small">
                                                                    <?php if (count($seccionesPorGrupo) === 1): ?>
                                                                        <span class="badge bg-dark"><?= esc($sec['grupo_nombre']) ?></span>
                                                                    <?php endif; ?>
                                                                    <span class="fw-semibold text-dark">
                                                                        <i class="bi <?= $secVirtual ? 'bi-laptop' : 'bi-door-open' ?> text-muted me-1"></i><?= esc($salonSec) ?>
                                                                    </span>
                                                                    <span class="text-muted">· Turno <?= esc($sec['turno']) ?></span>
                                                                    <?php if (count($seccionesPorGrupo) === 1): ?>
                                                                        <span class="badge bg-warning text-dark tnum">Sem. <?= (int) $sec['semana_actual'] ?></span>
                                                                    <?php endif; ?>
                                                                </div>

                                                                <div class="seccion-actions-grid flex-shrink-0">
                                                                    <?php if ($secVirtual && !empty($sec['url_meet'])): ?>
                                                                        <a href="<?= esc($sec['url_meet']) ?>" target="_blank" rel="noopener noreferrer"
                                                                           class="btn btn-outline-success btn-sm fw-semibold seccion-btn-meet">
                                                                            <i class="bi bi-camera-video-fill me-1"></i>Meet
                                                                        </a>
                                                                    <?php endif; ?>
                                                                    <a href="<?= base_url('docente/curso/' . $sec['id_asignacion'] . '/asistencias?asig=' . $sec['id_asignacion']) ?>"
                                                                       class="btn btn-outline-success btn-sm fw-semibold">
                                                                        <i class="bi bi-qr-code-scan me-1"></i>Asistencias
                                                                    </a>
                                                                    <button type="button"
                                                                            class="btn btn-outline-secondary btn-sm fw-semibold js-open-examen"
                                                                            data-bs-toggle="modal"
                                                                            data-bs-target="#modalCrearExamenDocente"
                                                                            data-id-asignacion="<?= (int) $sec['id_asignacion'] ?>"
                                                                            data-semana="<?= (int) $sec['semana_actual'] ?>"
                                                                            data-label="<?= esc($cm['curso_nombre'] . ' · ' . $salonSec, 'attr') ?>">
                                                                        <i class="bi bi-pencil-square me-1"></i>Práctica
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="sinResultadosCursos" class="alert alert-light border text-muted small d-none mt-3">
                    No hay cursos asignados para el filtro seleccionado.
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: HORARIO SEMANAL -->
        <div class="tab-pane fade" id="tab-horario" role="tabpanel">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-calendar-week me-2 text-success"></i>Mi Horario Semanal (Módulos de 90 min + Recreo)</span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge badge-modalidad-presencial"><i class="bi bi-building-fill me-1"></i>Presencial</span>
                        <span class="badge badge-modalidad-virtual"><i class="bi bi-camera-video-fill me-1"></i>Virtual</span>
                    </div>
                </div>
                <div class="card-body">
                    <?= view('partials/horario_semanal', ['horarios' => $horarios, 'modo' => 'docente']) ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal compacto para registrar Práctica/Examen por sección -->
<div class="modal fade" id="modalCrearExamenDocente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('docente/examen/crear') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id_asignacion" id="exIdAsignacion" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="exModalTitulo">Nueva Práctica</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3" id="exSubtituloSeccion"></div>
                <div class="row g-3">
                    <div class="col-5">
                        <label class="form-label small">Semana *</label>
                        <select name="numero_semana" id="exNumeroSemana" class="form-select form-select-sm" required>
                            <?php for ($i = 1; $i <= 16; $i++): ?>
                                <option value="<?= $i ?>">Semana <?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small">Duración (min)</label>
                        <input type="number" name="duracion_minutos" class="form-control form-control-sm" value="30" min="5" max="240">
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Título de la evaluación *</label>
                        <input type="text" name="titulo" class="form-control form-control-sm" placeholder="Ej. Práctica Calificada Sem. 8" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small">Enlace externo (opcional — Forms / Quizizz)</label>
                        <input type="url" name="url_externa" class="form-control form-control-sm" placeholder="https://forms.gle/...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">Registrar Práctica</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    let cicloActivo     = 'todos';
    let modalidadActiva = 'todas';

    function aplicarFiltrosCursos() {
        let visibles = 0;
        document.querySelectorAll('.tarjeta-curso-maestro').forEach(card => {
            const okCiclo = (cicloActivo === 'todos' || card.dataset.ciclo === cicloActivo);
            const okMod   = (modalidadActiva === 'todas' || card.dataset.modalidad === modalidadActiva);
            const mostrar = okCiclo && okMod;
            card.classList.toggle('d-none', !mostrar);
            if (mostrar) visibles++;
        });
        const avisoVacio = document.getElementById('sinResultadosCursos');
        if (avisoVacio) {
            avisoVacio.classList.toggle('d-none', visibles > 0);
        }
    }

    document.querySelectorAll('#filtroCicloCursos button').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#filtroCicloCursos button').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            cicloActivo = this.dataset.ciclo;
            aplicarFiltrosCursos();
        });
    });

    document.querySelectorAll('#filtroModalidadCursos button').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#filtroModalidadCursos button').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            modalidadActiva = this.dataset.modalidad;
            aplicarFiltrosCursos();
        });
    });

    document.querySelectorAll('.js-open-examen').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('exIdAsignacion').value = this.dataset.idAsignacion || '';
            document.getElementById('exNumeroSemana').value = this.dataset.semana || '1';
            document.getElementById('exSubtituloSeccion').textContent = this.dataset.label || '';
        });
    });

    // Activar pestaña por query ?tab=hoy|cursos|horario y sincronizar bottom nav
    function activarTabDocente(tabKey) {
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
        activarTabDocente(tabParam);
    }

    document.querySelectorAll('.mobile-bottom-nav [data-doc-tab]').forEach(link => {
        link.addEventListener('click', function(e) {
            const key = this.dataset.docTab;
            if (key && document.getElementById('tab-' + key + '-btn')) {
                e.preventDefault();
                activarTabDocente(key);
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
