<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secciones, Horarios y Mapa de Aforo | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => ($tab_activa === 'mapa' ? 'mapa' : 'aulas')]) ?>

<?php
    $tieneDetalle = !empty($aula_actual);
    $aulasPorCiclo = [];
    foreach ($aulas as $au) {
        $aulasPorCiclo[$au['ciclo']][] = $au;
    }

    $ciclosFiltro = [];
    $gruposFiltro = [];
    $sedesFiltro  = [];
    foreach ($aulas as $au) {
        $ciclosFiltro[$au['ciclo']]        = $au['ciclo'];
        $gruposFiltro[$au['grupo_nombre']] = $au['grupo_nombre'];
        $sedesFiltro[$au['sede_nombre']]   = $au['sede_nombre'];
    }
?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Académico</li>
            <li class="breadcrumb-item active" aria-current="page">Secciones y Horarios</li>
        </ol>
    </nav>

    <!-- Cabecera limpia con acciones hacia modales -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-diagram-3-fill text-success me-2"></i>Secciones, Horarios y Aulas Físicas</h4>
            <small class="text-muted">Gestiona secciones abiertas, horarios semanales y ocupación por sede</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalAbrirSeccion">
                <i class="bi bi-plus-lg me-1"></i>Abrir Sección Manual
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalImportarHorariosCsv">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Horarios CSV
            </button>
            <a href="<?= base_url('admin/docentes') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-person-badge me-1"></i>Plana Docente
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2">
            <div><i class="bi bi-exclamation-octagon-fill me-1"></i><?= esc(session()->getFlashdata('error')) ?></div>
            <?php if (!empty($conflictos_reasignacion)): ?>
                <ul class="mb-0 mt-2 small tnum">
                    <?php foreach ($conflictos_reasignacion as $conf): ?>
                        <li><?= esc($conf['texto'] ?? '') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- 3 Pestañas principales (?tab=secciones|horarios|mapa) -->
    <ul class="nav nav-tabs mb-4" id="tabsAdminSecciones" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab_activa === 'secciones' ? 'active' : '' ?> fw-semibold"
               href="<?= base_url('admin/aulas?tab=secciones') ?>">
                <i class="bi bi-grid-1x2 me-1 text-primary d-none d-sm-inline"></i><span>Secciones</span>
                <span class="badge bg-secondary ms-1 tnum"><?= count($aulas) ?></span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab_activa === 'horarios' ? 'active' : '' ?> fw-semibold"
               href="<?= base_url('admin/aulas?tab=horarios' . ($id_aula_actual > 0 ? '&aula=' . $id_aula_actual : '')) ?>">
                <i class="bi bi-calendar-week me-1 text-success"></i><span>Horarios</span>
                <?php if ($tieneDetalle): ?>
                    <span class="badge bg-primary ms-1 d-none d-sm-inline"><?= esc(formatear_salon($aula_actual['nombre'] ?? '', $aula_actual['codigo_fisico'] ?? null, ($aula_actual['modalidad'] ?? '') === 'Virtual')) ?></span>
                <?php endif; ?>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab_activa === 'mapa' ? 'active' : '' ?> fw-semibold"
               href="<?= base_url('admin/aulas?tab=mapa') ?>">
                <i class="bi bi-building me-1 text-info"></i><span>Mapa<span class="d-none d-sm-inline"> / Aforo en vivo</span></span>
            </a>
        </li>
    </ul>

    <?php if ($tab_activa === 'secciones'): ?>
        <!-- ============================================================== -->
        <!-- TAB 1: SECCIONES (Por defecto)                                 -->
        <!-- ============================================================== -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold mb-1">Ciclo</label>
                        <select id="filtroSecCiclo" class="form-select form-select-sm">
                            <option value="">Todos los ciclos</option>
                            <?php foreach ($ciclosFiltro as $cf): ?>
                                <option value="<?= esc($cf, 'attr') ?>"><?= esc($cf) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Grupo</label>
                        <select id="filtroSecGrupo" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <?php foreach ($gruposFiltro as $gf): ?>
                                <option value="<?= esc($gf, 'attr') ?>"><?= esc($gf) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold mb-1">Sede</label>
                        <select id="filtroSecSede" class="form-select form-select-sm">
                            <option value="">Todas las sedes</option>
                            <?php foreach ($sedesFiltro as $sf): ?>
                                <option value="<?= esc($sf, 'attr') ?>"><?= esc($sf) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Modalidad</label>
                        <select id="filtroSecModalidad" class="form-select form-select-sm">
                            <option value="">Todas</option>
                            <option value="Presencial">Presencial</option>
                            <option value="Virtual">Virtual</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Turno</label>
                        <select id="filtroSecTurno" class="form-select form-select-sm">
                            <option value="">Todos</option>
                            <option value="Mañana">Mañana</option>
                            <option value="Tarde">Tarde</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>
                    <i class="bi bi-list-ul text-primary me-2"></i>Secciones Activas
                    <span class="badge bg-secondary ms-1 tnum" id="contadorSecciones"><?= count($aulas) ?></span>
                </span>
                <span class="small text-muted fw-normal">Ocupación en vivo y acciones rápidas</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" id="tablaSeccionesAdmin">
                    <thead class="table-dark">
                        <tr>
                            <th>Sección / Salón</th>
                            <th>Ciclo y Grupo</th>
                            <th>Sede</th>
                            <th>Modalidad / Turno</th>
                            <th style="min-width: 170px;">Ocupación</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($aulas)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No hay secciones activas registradas.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($aulas as $au):
                                $esVirtual  = (($au['modalidad'] ?? 'Presencial') === 'Virtual');
                                $salonLabel = formatear_salon($au['nombre'] ?? '', $au['codigo_fisico'] ?? null, $esVirtual);
                                $mat        = (int) $au['matriculados'];
                                $cap        = max(1, (int) $au['capacidad']);
                                $capFisica  = (int) ($au['capacidad_fisica'] ?? 0);
                                $pct        = min(100, round(($mat / $cap) * 100));
                                $barColor   = $pct >= 100 ? 'bg-danger' : ($pct >= 90 ? 'bg-warning' : 'bg-primary');
                                $sinDoc     = (int) ($au['cursos_sin_docente'] ?? 0);
                                $bloquesHor = (int) ($au['total_bloques_horario'] ?? 0);
                            ?>
                                <tr class="fila-seccion"
                                    data-ciclo="<?= esc($au['ciclo'], 'attr') ?>"
                                    data-grupo="<?= esc($au['grupo_nombre'], 'attr') ?>"
                                    data-sede="<?= esc($au['sede_nombre'], 'attr') ?>"
                                    data-modalidad="<?= esc($au['modalidad'], 'attr') ?>"
                                    data-turno="<?= esc($au['turno'], 'attr') ?>">
                                    <td>
                                        <div class="fw-bold text-dark">
                                            <i class="bi <?= $esVirtual ? 'bi-laptop text-success' : 'bi-door-open text-primary' ?> me-1"></i><?= esc($salonLabel) ?>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            <?php if ($sinDoc > 0): ?>
                                                <span class="badge bg-warning text-dark" style="font-size: 0.66rem;"><?= $sinDoc ?> sin doc.</span>
                                            <?php endif; ?>
                                            <?php if ($bloquesHor === 0): ?>
                                                <span class="badge bg-danger" style="font-size: 0.66rem;">Sin horario</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= esc($au['ciclo']) ?></div>
                                        <span class="badge bg-dark"><?= esc($au['grupo_nombre']) ?></span>
                                    </td>
                                    <td class="text-muted"><?= esc($au['sede_nombre']) ?></td>
                                    <td>
                                        <span class="badge <?= $esVirtual ? 'badge-modalidad-virtual' : 'badge-modalidad-presencial' ?>">
                                            <i class="bi <?= $esVirtual ? 'bi-camera-video-fill' : 'bi-building-fill' ?> me-1"></i><?= esc($au['modalidad']) ?>
                                        </span>
                                        <span class="badge bg-light text-dark border ms-1"><?= esc($au['turno']) ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-between align-items-center mb-1 tnum">
                                            <span class="fw-semibold">
                                                <?= $mat ?> / <?= $cap ?>
                                                <?php if (!$esVirtual && $capFisica > 0 && $cap < $capFisica): ?>
                                                    <small class="text-muted fw-normal ms-1">(de <?= $capFisica ?> máx.)</small>
                                                <?php endif; ?>
                                            </span>
                                            <span class="text-muted" style="font-size: 0.72rem;"><?= $pct ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar <?= $barColor ?>" style="width: <?= $pct ?>%;"></div>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $au['id_aula'] . '#horarioSeccion') ?>"
                                           class="btn btn-outline-primary btn-sm fw-semibold" title="Ver horario">
                                            <i class="bi bi-calendar-week me-1"></i>Horario
                                        </a>
                                        <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $au['id_aula'] . '#planaDocenteSeccion') ?>"
                                           class="btn btn-outline-success btn-sm fw-semibold" title="Asignar docentes">
                                            <i class="bi bi-person-badge me-1"></i>Docentes
                                        </a>
                                        <?php if (!$esVirtual): ?>
                                            <button type="button"
                                                    class="btn btn-outline-secondary btn-sm fw-semibold js-open-reasignar"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalReasignarSalon"
                                                    data-id-aula="<?= (int) $au['id_aula'] ?>"
                                                    data-id-ciclo="<?= (int) $au['id_ciclo'] ?>"
                                                    data-id-sede="<?= (int) $au['id_sede'] ?>"
                                                    data-nombre="<?= esc($salonLabel, 'attr') ?>"
                                                    data-ciclo="<?= esc($au['ciclo'], 'attr') ?>"
                                                    data-turno="<?= esc($au['turno'], 'attr') ?>"
                                                    data-id-fisica="<?= (int) ($au['id_aula_fisica'] ?? 0) ?>"
                                                    data-capacidad="<?= (int) $au['capacidad'] ?>"
                                                    title="Reasignar salón físico">
                                                <i class="bi bi-arrow-left-right"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab_activa === 'horarios'): ?>
        <!-- ============================================================== -->
        <!-- TAB 2: HORARIOS Y PLANA DOCENTE DE SECCIÓN                     -->
        <!-- ============================================================== -->
        <form method="get" action="<?= base_url('admin/aulas') ?>" class="card card-body shadow-sm border-0 mb-4">
            <input type="hidden" name="tab" value="horarios">
            <div class="row align-items-end g-2">
                <div class="col-md-10">
                    <label class="form-label small fw-bold text-uppercase text-muted">Sección Seleccionada</label>
                    <select name="aula" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">-- Elegir Sección --</option>
                        <?php foreach ($aulasPorCiclo as $nombreCiclo => $listaCiclo): ?>
                            <optgroup label="<?= esc($nombreCiclo) ?>">
                                <?php foreach ($listaCiclo as $aula):
                                    $esV = (($aula['modalidad'] ?? '') === 'Virtual');
                                    $sl  = formatear_salon($aula['nombre'] ?? '', $aula['codigo_fisico'] ?? null, $esV);
                                ?>
                                    <option value="<?= $aula['id_aula'] ?>" <?= $id_aula_actual == $aula['id_aula'] ? 'selected' : '' ?>>
                                        <?= esc($sl) ?> · <?= esc($aula['grupo_nombre']) ?> (<?= esc($aula['modalidad']) ?> | <?= esc($aula['turno']) ?> | <?= (int) $aula['matriculados'] ?>/<?= (int) $aula['capacidad'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-semibold btn-mobile-touch">Cargar</button>
                </div>
            </div>
        </form>

        <?php if (!$tieneDetalle): ?>
            <div class="alert alert-light border text-muted small">
                Selecciona una sección arriba o entra desde la pestaña <strong>Secciones</strong> para ver su horario semanal, asignar docentes a sus 14 cursos o imprimir su QR.
            </div>
        <?php else:
            $esVirtAct    = (($aula_actual['modalidad'] ?? 'Presencial') === 'Virtual');
            $salonAct     = formatear_salon($aula_actual['nombre'] ?? '', $aula_actual['codigo_fisico'] ?? null, $esVirtAct);
            $capFisicaAct = (!$esVirtAct && !empty($aula_actual['capacidad_fisica'])) ? (int) $aula_actual['capacidad_fisica'] : 150;
        ?>
            <!-- Datos de la Sección -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>
                        <i class="bi bi-pencil-square me-2 text-primary"></i><?= esc($salonAct) ?>
                        <span class="badge bg-dark ms-1"><?= esc($aula_actual['grupo_nombre']) ?></span>
                        <span class="badge <?= $esVirtAct ? 'badge-modalidad-virtual' : 'badge-modalidad-presencial' ?> ms-1"><?= esc($aula_actual['modalidad']) ?></span>
                    </span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="badge bg-light text-dark border text-wrap text-start mw-100"><?= esc($aula_actual['ciclo']) ?> · <?= esc($aula_actual['sede_nombre']) ?> · <?= esc($aula_actual['turno']) ?></span>
                        <?php if (!$esVirtAct): ?>
                            <button type="button"
                                    class="btn btn-outline-secondary btn-sm fw-semibold js-open-reasignar"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalReasignarSalon"
                                    data-id-aula="<?= (int) $aula_actual['id_aula'] ?>"
                                    data-id-ciclo="<?= (int) $aula_actual['id_ciclo'] ?>"
                                    data-id-sede="<?= (int) $aula_actual['id_sede'] ?>"
                                    data-nombre="<?= esc($salonAct, 'attr') ?>"
                                    data-ciclo="<?= esc($aula_actual['ciclo'], 'attr') ?>"
                                    data-turno="<?= esc($aula_actual['turno'], 'attr') ?>"
                                    data-id-fisica="<?= (int) ($aula_actual['id_aula_fisica'] ?? 0) ?>"
                                    data-capacidad="<?= (int) $aula_actual['capacidad'] ?>">
                                <i class="bi bi-arrow-left-right me-1"></i>Reasignar Salón
                            </button>
                        <?php endif; ?>
                        <a href="<?= base_url('admin/aulas/qr-imprimible/' . $aula_actual['id_aula']) ?>" target="_blank" class="btn btn-outline-dark btn-sm fw-semibold">
                            <i class="bi bi-qr-code me-1"></i>Imprimir QR
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form action="<?= base_url('admin/aulas/actualizar/' . $aula_actual['id_aula']) ?>" method="post" class="row g-2 align-items-end">
                        <?= csrf_field() ?>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Nombre de Sección</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" value="<?= esc($aula_actual['nombre']) ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">
                                Aforo <?= !$esVirtAct && !empty($aula_actual['capacidad_fisica']) ? '(máx. ' . $capFisicaAct . ')' : '' ?>
                            </label>
                            <input type="number" name="capacidad" class="form-control form-control-sm tnum"
                                   min="10" max="<?= $capFisicaAct ?>"
                                   value="<?= (int) $aula_actual['capacidad'] ?>" required>
                        </div>
                        <?php if ($esVirtAct): ?>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold">Enlace Meet</label>
                                <input type="url" name="url_meet" class="form-control form-control-sm" value="<?= esc($aula_actual['url_meet'] ?? '') ?>" placeholder="https://meet.google.com/...">
                            </div>
                        <?php endif; ?>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-3 btn-mobile-touch">
                                <i class="bi bi-save me-1"></i>Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Horario Semanal (reutiliza partials/horario_semanal.php en modo admin) -->
            <div class="card shadow-sm border-0 mb-4" id="horarioSeccion">
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <div><i class="bi bi-calendar-week text-success me-2"></i>Horario Semanal (Módulos de 90 min + Recreo)</div>
                        <small class="text-muted fw-normal">Autogenerar arma un borrador rápido evitando cruces entre docentes ya asignados (aún no contempla disponibilidad horaria individual).</small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mw-100">
                        <button type="button"
                                class="btn btn-outline-warning btn-sm fw-semibold btn-mobile-touch js-open-reasignar-docente"
                                data-bs-toggle="modal"
                                data-bs-target="#modalReasignarDocente"
                                data-ciclo="<?= (int) $aula_actual['id_ciclo'] ?>"
                                data-aula="<?= (int) $aula_actual['id_aula'] ?>">
                            <i class="bi bi-arrow-left-right me-1"></i>Reasignar / Suplencia
                        </button>
                        <a href="<?= base_url('admin/aulas/autogenerar-horario/' . $id_aula_actual) ?>"
                           class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch"
                           title="Arma un borrador rápido de 90 min evitando cruces entre docentes ya asignados; no contempla aún disponibilidad horaria individual."
                           onclick="return confirm('¿Generar un borrador rápido de bloques de 90 minutos evitando cruces entre docentes ya asignados?')">
                            <i class="bi bi-magic me-1"></i>Autogenerar Horario (90 min)
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <form action="<?= base_url('admin/aulas/guardar-horario') ?>" method="post" class="row g-2 align-items-end mb-4">
                        <?= csrf_field() ?>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Curso *</label>
                            <select name="id_asignacion" class="form-select form-select-sm" required>
                                <?php foreach ($asignaciones as $asig): ?>
                                    <option value="<?= $asig['id_asignacion'] ?>"><?= esc($asig['curso']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Día *</label>
                            <select name="dia_semana" class="form-select form-select-sm" required>
                                <option value="Lunes">Lunes</option>
                                <option value="Martes">Martes</option>
                                <option value="Miércoles">Miércoles</option>
                                <option value="Jueves">Jueves</option>
                                <option value="Viernes">Viernes</option>
                                <option value="Sábado">Sábado</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Inicio *</label>
                            <input type="time" name="hora_inicio" class="form-control form-control-sm" value="08:00" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Fin *</label>
                            <input type="time" name="hora_fin" class="form-control form-control-sm" value="09:30" required>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-primary btn-sm w-100 btn-mobile-touch" title="Agregar bloque">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </form>

                    <?= view('partials/horario_semanal', ['horarios' => $horarios, 'modo' => 'admin']) ?>
                </div>
            </div>

            <!-- Plana Docente de los 14 Cursos (apilada en móvil < 768px) -->
            <form action="<?= base_url('admin/aulas/asignar-docente') ?>" method="post" class="card shadow-sm border-0" id="planaDocenteSeccion">
                <?= csrf_field() ?>
                <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-person-badge text-primary me-2"></i>Plana Docente de los 14 Cursos Oficiales</span>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold">
                        <i class="bi bi-save me-1"></i>Guardar Plana Docente
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small plana-docente-table">
                        <thead class="table-dark">
                            <tr>
                                <th>Área Curricular</th>
                                <th>Curso Oficial</th>
                                <th>Docente Asignado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($asignaciones as $asig):
                                $docOp   = (string) ($asig['doc_estado_operativo'] ?? 'activo');
                                $docInac = !empty($asig['id_docente']) && ($docOp !== 'activo' || (int) ($asig['doc_estado'] ?? 1) === 0);
                            ?>
                                <tr>
                                    <td class="plana-col-area"><span class="badge bg-secondary"><?= esc($asig['area']) ?></span></td>
                                    <td class="plana-col-curso fw-semibold">
                                        <?= esc($asig['curso']) ?>
                                        <?php if ($docInac): ?>
                                            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.68rem;">
                                                <?= $docOp === 'licencia' ? 'Docente en licencia' : 'Docente inactivo' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="plana-col-docente">
                                        <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
                                            <select name="docentes[<?= $asig['id_asignacion'] ?>]" class="form-select form-select-sm">
                                                <option value="">-- Sin asignar --</option>
                                                <?php if ($docInac): ?>
                                                    <option value="<?= (int) $asig['id_docente'] ?>" selected>
                                                        <?= esc($asig['doc_nombre']) ?> [<?= $docOp === 'licencia' ? 'En licencia' : 'Inactivo' ?>]
                                                    </option>
                                                <?php endif; ?>
                                                <?php foreach ($docentes as $doc): ?>
                                                    <option value="<?= $doc['id_usuario'] ?>" <?= $asig['id_docente'] == $doc['id_usuario'] ? 'selected' : '' ?>>
                                                        <?= esc($doc['apellidos'] . ', ' . $doc['nombres']) ?> (<?= esc($doc['codigo_usuario'] ?: $doc['dni']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <?php if (!empty($asig['id_docente'])): ?>
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-warning fw-semibold flex-shrink-0 js-open-reasignar-docente"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#modalReasignarDocente"
                                                        data-ciclo="<?= (int) $aula_actual['id_ciclo'] ?>"
                                                        data-aula="<?= (int) $aula_actual['id_aula'] ?>"
                                                        data-curso="<?= (int) $asig['id_curso'] ?>"
                                                        data-origen="<?= (int) $asig['id_docente'] ?>"
                                                        title="Suplencia o reasignación para este curso">
                                                    <i class="bi bi-arrow-left-right"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white text-end py-3">
                    <button type="submit" class="btn btn-success btn-sm fw-semibold btn-mobile-touch">
                        <i class="bi bi-save me-1"></i>Guardar Plana Docente
                    </button>
                </div>
            </form>

            <?php if (!empty($historial_reasignaciones)): ?>
                <div class="card shadow-sm border-0 mt-4">
                    <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="bi bi-clock-history text-primary me-2"></i>Historial reciente de suplencias / reasignaciones</span>
                        <a href="<?= base_url('admin/docentes#historialReasignacionesCard') ?>" class="small fw-semibold text-decoration-none">Ver historial completo →</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-dark">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Tipo</th>
                                    <th>Saliente → Reemplazo</th>
                                    <th>Curso</th>
                                    <th class="text-center">Bloques</th>
                                    <th>Motivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historial_reasignaciones as $hr): ?>
                                    <tr>
                                        <td class="text-nowrap tnum"><?= esc(date('d/m/Y H:i', strtotime((string) $hr['creado_en']))) ?></td>
                                        <td>
                                            <span class="badge <?= ($hr['tipo'] ?? '') === 'suplencia' ? 'bg-warning text-dark' : 'bg-primary' ?>">
                                                <?= ($hr['tipo'] ?? '') === 'suplencia' ? 'Suplencia' : 'Reasignación' ?>
                                            </span>
                                        </td>
                                        <td><?= esc($hr['origen_nombre']) ?> → <strong class="text-success"><?= esc($hr['destino_nombre']) ?></strong></td>
                                        <td><?= esc($hr['curso_nombre'] ?: 'Todos') ?></td>
                                        <td class="text-center tnum"><?= (int) $hr['bloques_afectados'] ?></td>
                                        <td><?= esc($hr['motivo']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    <?php else: ?>
        <!-- ============================================================== -->
        <!-- TAB 3: MAPA / AFORO EN VIVO POR SEDE                           -->
        <!-- ============================================================== -->
        <form method="get" action="<?= base_url('admin/aulas') ?>" class="card card-body border-0 shadow-sm mb-3">
            <input type="hidden" name="tab" value="mapa">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Ciclo Académico</label>
                    <select name="mapa_ciclo" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" <?= $mapa_ciclo === 0 ? 'selected' : '' ?>>Todos los ciclos activos</option>
                        <?php foreach ($ciclos as $c): ?>
                            <option value="<?= $c['id_ciclo'] ?>" <?= $mapa_ciclo === (int) $c['id_ciclo'] ? 'selected' : '' ?>>
                                <?= esc($c['nombre']) ?> (<?= esc($c['tipo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Sede</label>
                    <select name="mapa_sede" class="form-select form-select-sm" onchange="this.form.submit()">
                        <?php foreach ($sedes as $sed): ?>
                            <option value="<?= $sed['id_sede'] ?>" <?= $mapa_sede === (int) $sed['id_sede'] ? 'selected' : '' ?>>
                                <?= esc($sed['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold mb-1">Turno</label>
                    <select name="mapa_turno" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="todos" <?= $mapa_turno === 'todos' ? 'selected' : '' ?>>Ambos (Mañana y Tarde)</option>
                        <option value="Mañana" <?= $mapa_turno === 'Mañana' ? 'selected' : '' ?>>Mañana (08:00 – 14:30)</option>
                        <option value="Tarde" <?= $mapa_turno === 'Tarde' ? 'selected' : '' ?>>Tarde (15:00 – 20:00)</option>
                    </select>
                </div>
            </div>
        </form>

        <!-- Leyenda y KPIs del Mapa -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 small">
            <div class="d-flex flex-wrap gap-2">
                <span class="badge bg-primary tnum">Ocupados: <?= (int) $resumen_mapa['cepre_ocupadas'] ?></span>
                <span class="badge bg-success tnum">Libres CEPRE/Comp.: <?= (int) $resumen_mapa['cepre_libres'] ?></span>
                <span class="badge bg-secondary tnum">CIUNAC / Admin.: <?= (int) $resumen_mapa['no_cepre'] ?></span>
            </div>
            <span class="text-muted">Haz clic en cualquier sección ocupada para abrir su horario y plana docente</span>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-building text-primary me-2"></i>Mapa de Aulas Físicas — <?= esc($mapa_sede_nombre) ?></span>
                <span class="badge bg-light text-dark border">M: Mañana · T: Tarde</span>
            </div>
            <div class="card-body">
                <?php if (empty($pisos)): ?>
                    <div class="text-center py-4 px-3">
                        <i class="bi bi-building-slash text-muted d-block mb-2" style="font-size: 2rem;"></i>
                        <div class="fw-semibold text-dark mb-1">Sin salones físicos registrados en <?= esc($mapa_sede_nombre) ?></div>
                        <div class="small text-muted">Esta sede aún no cuenta con aulas físicas configuradas en el sistema. Puedes consultar otra sede en el filtro superior o abrir secciones virtuales.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($pisos as $numPiso => $aulasPiso): ?>
                        <div class="mb-3">
                            <div class="section-eyebrow mb-2">Piso <?= (int) $numPiso ?></div>
                            <div class="row g-2">
                                <?php foreach ($aulasPiso as $af):
                                    $manana   = $af['ocupacion']['Mañana'] ?? null;
                                    $tarde    = $af['ocupacion']['Tarde'] ?? null;
                                    $dep      = $af['dependencia'] ?? 'CEPRE';
                                    $esNoCep  = in_array($dep, ['CIUNAC', 'ADMINISTRATIVO'], true);
                                    $depBadge = match ($dep) {
                                        'ADMINISTRATIVO' => 'bg-secondary',
                                        'CIUNAC'         => 'bg-danger',
                                        'COMPARTIDA'     => 'bg-info',
                                        default          => 'bg-success',
                                    };
                                ?>
                                    <div class="col-6 col-md-3 col-lg">
                                        <div class="border rounded p-2 h-100 small <?= $esNoCep ? 'surface-2' : 'bg-white' ?>">
                                            <div class="fw-bold text-center border-bottom pb-1 mb-2">
                                                <div class="tnum">Salón <?= esc($af['codigo']) ?></div>
                                                <span class="badge <?= $depBadge ?> mt-1" style="font-size: 0.64rem;"><?= esc($dep) ?></span>
                                            </div>
                                            <div class="d-flex flex-column gap-1">
                                                <?php if ($esNoCep): ?>
                                                    <span class="badge bg-light text-muted border text-center">No CEPRE</span>
                                                <?php else: ?>
                                                    <?php if ($mapa_turno === 'todos' || $mapa_turno === 'Mañana'): ?>
                                                        <?php if ($manana): ?>
                                                            <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $manana['id_aula']) ?>"
                                                               class="badge bg-primary text-decoration-none text-truncate tnum"
                                                               title="<?= esc($manana['ciclo_nombre'] . ' · ' . $manana['grupo_nombre'] . ' (' . $manana['matriculados'] . '/' . $manana['capacidad'] . ')') ?>">
                                                                M · <?= esc($manana['grupo_nombre']) ?> (<?= (int) $manana['matriculados'] ?>/<?= (int) $manana['capacidad'] ?>)
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted border text-center">M: Libre</span>
                                                        <?php endif; ?>
                                                    <?php endif; ?>

                                                    <?php if ($mapa_turno === 'todos' || $mapa_turno === 'Tarde'): ?>
                                                        <?php if ($tarde): ?>
                                                            <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $tarde['id_aula']) ?>"
                                                               class="badge bg-warning text-dark text-decoration-none text-truncate tnum"
                                                               title="<?= esc($tarde['ciclo_nombre'] . ' · ' . $tarde['grupo_nombre'] . ' (' . $tarde['matriculados'] . '/' . $tarde['capacidad'] . ')') ?>">
                                                                T · <?= esc($tarde['grupo_nombre']) ?> (<?= (int) $tarde['matriculados'] ?>/<?= (int) $tarde['capacidad'] ?>)
                                                            </a>
                                                        <?php else: ?>
                                                            <span class="badge bg-light text-muted border text-center">T: Libre</span>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ============================================================== -->
<!-- MODAL 1: ABRIR SECCIÓN MANUAL (salones filtrados dinámicamente)-->
<!-- ============================================================== -->
<div class="modal fade" id="modalAbrirSeccion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('admin/aulas/crear') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-square-fill text-primary me-2"></i>Abrir Nueva Sección (Genera 14 cursos)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($ciclos)): ?>
                    <div class="alert alert-warning mb-0 small">No existe ningún ciclo activo. Activa o crea uno en Ciclos y Grupos.</div>
                <?php else: ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ciclo Académico *</label>
                            <select name="id_ciclo" id="selectCicloCrear" class="form-select form-select-sm" required onchange="filtrarGruposPorCiclo(); actualizarSalonesCrear();">
                                <?php foreach ($ciclos as $ciclo): ?>
                                    <option value="<?= $ciclo['id_ciclo'] ?>"><?= esc($ciclo['nombre']) ?> (<?= esc($ciclo['tipo']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Grupo del Ciclo *</label>
                            <select name="id_grupo" id="selectGrupoCrear" class="form-select form-select-sm" required>
                                <?php foreach ($grupos as $grp): ?>
                                    <option value="<?= $grp['id_grupo'] ?>" data-ciclo="<?= $grp['id_ciclo'] ?>">
                                        <?= esc($grp['nombre']) ?> (Sem. <?= (int) $grp['semana_actual'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Sede *</label>
                            <select name="id_sede" id="selectSedeCrear" class="form-select form-select-sm" required onchange="actualizarSalonesCrear()">
                                <?php foreach ($sedes as $sed): ?>
                                    <option value="<?= $sed['id_sede'] ?>"><?= esc($sed['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Modalidad *</label>
                            <select name="modalidad" id="selectModalidad" class="form-select form-select-sm" required onchange="toggleModalidad()">
                                <option value="Presencial">Presencial</option>
                                <option value="Virtual">Virtual (Meet)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Turno *</label>
                            <select name="turno" id="selectTurnoCrear" class="form-select form-select-sm" required onchange="actualizarSalonesCrear()">
                                <option value="Mañana">Mañana (08:00 - 14:30)</option>
                                <option value="Tarde">Tarde (15:00 - 20:00)</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="grupoAulaFisica">
                            <label class="form-label small fw-semibold">Salón Físico (por sede y turno) *</label>
                            <select name="id_aula_fisica" id="selectAulaFisica" class="form-select form-select-sm" required onchange="sugerirNombreSalon()">
                                <option value="">-- Elegir salón físico --</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Nombre de Sección <span class="text-muted fw-normal">(opcional)</span></label>
                            <input type="text" name="nombre" id="inputNombreSeccionCrear" class="form-control form-control-sm" placeholder="Automático: Aula XXX / Sala Virtual">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Aforo *</label>
                            <input type="number" name="capacidad" id="inputCapacidadCrear" class="form-control form-control-sm tnum" min="10" max="150" value="50" required>
                            <small class="text-muted d-block mt-1 tnum" id="ayudaCapacidadCrear" style="font-size: 0.70rem;"></small>
                        </div>
                        <div class="col-12 d-none" id="grupoUrlMeet">
                            <label class="form-label small fw-semibold">Enlace Google Meet (Virtual)</label>
                            <input type="url" name="url_meet" class="form-control form-control-sm" placeholder="https://meet.google.com/xxx-xxxx-xxx">
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <?php if (!empty($ciclos)): ?>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                        <i class="bi bi-check-lg me-1"></i>Crear Sección y Habilitar 14 Cursos
                    </button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL 2: REASIGNAR SALÓN FÍSICO (POST + CSRF)                  -->
<!-- ============================================================== -->
<div class="modal fade" id="modalReasignarSalon" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="post" id="formReasignarSalon" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-left-right text-primary me-2"></i>Reasignar Salón Físico</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3" id="reasignarSubtitulo"></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nuevo Salón Físico disponible *</label>
                    <select name="id_aula_fisica" id="selectReasignarFisica" class="form-select form-select-sm" required>
                        <option value="">-- Elegir salón destino --</option>
                    </select>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="actualizar_nombre" value="1" id="chkActualizarNombreSalon" checked>
                    <label class="form-check-label small" for="chkActualizarNombreSalon">
                        Actualizar también el nombre de la sección a <code>Aula &lt;código&gt;</code>
                    </label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Guardar Reasignación</button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL 3: IMPORTAR HORARIOS CSV                                 -->
<!-- ============================================================== -->
<div class="modal fade" id="modalImportarHorariosCsv" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/aulas/procesar-csv-horarios') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Importar Horarios (.CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Formato: <code>ID_AULA;CURSO;DIA_SEMANA;HORA_INICIO;HORA_FIN</code>. Valida cruces de sección y docente en todos los ciclos activos.
                </p>
                <a href="<?= base_url('admin/aulas/descargar-plantilla-horarios') ?>" class="btn btn-outline-success btn-sm w-100 fw-semibold mb-3">
                    <i class="bi bi-download me-1"></i>Descargar Plantilla Horarios CSV
                </a>
                <label class="form-label small fw-semibold">Archivo CSV *</label>
                <input type="file" name="archivo_csv" class="form-control form-control-sm" accept=".csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-upload me-1"></i>Procesar CSV
                </button>
            </div>
        </form>
    </div>
</div>

<?= view('admin/partials/modal_reasignar_docente', [
    'ciclos_activos'   => $ciclos ?? [],
    'docentes_todos'   => $docentes_todos ?? [],
    'docentes_activos' => $docentes ?? [],
    'cursos_catalogo'  => $cursos_catalogo ?? [],
    'aulas_activas'    => $aulas ?? [],
    'redirect_to'      => $tieneDetalle ? ('admin/aulas?tab=horarios&aula=' . (int) $aula_actual['id_aula']) : 'admin/aulas?tab=horarios',
]) ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const AULAS_FISICAS_DATA = <?= json_encode(array_map(static function ($af) {
    return [
        'id'          => (int) $af['id_aula_fisica'],
        'id_sede'     => (int) $af['id_sede'],
        'piso'        => (int) $af['piso'],
        'codigo'      => (string) $af['codigo'],
        'capacidad'   => (int) ($af['capacidad_estandar'] ?? 50),
        'dependencia' => (string) ($af['dependencia'] ?? 'CEPRE'),
    ];
}, $aulas_fisicas), JSON_UNESCAPED_UNICODE) ?>;

const OCUPACIONES_FISICAS = <?= json_encode($ocupaciones_modal ?? [], JSON_UNESCAPED_UNICODE) ?>;

function poblarSelectSalones(selectEl, idSede, idCiclo, turno, excluirIdAula = 0, preselectId = 0, capMinRequerida = 0) {
    if (!selectEl) return;
    selectEl.innerHTML = '';

    const defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = '-- Elegir salón físico --';
    selectEl.appendChild(defOpt);

    const filtrados = AULAS_FISICAS_DATA.filter(af => af.id_sede === idSede);
    if (filtrados.length === 0) {
        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.disabled = true;
        emptyOpt.textContent = 'Sin salones físicos registrados en esta sede';
        selectEl.appendChild(emptyOpt);
        return;
    }

    const porPiso = {};
    filtrados.forEach(af => {
        if (!porPiso[af.piso]) porPiso[af.piso] = [];
        porPiso[af.piso].push(af);
    });

    Object.entries(porPiso).forEach(([piso, lista]) => {
        const og = document.createElement('optgroup');
        og.label = `Piso ${piso}`;
        lista.forEach(af => {
            const opt = document.createElement('option');
            opt.value = String(af.id);
            opt.dataset.codigo = af.codigo;
            opt.dataset.cap = String(af.capacidad);

            const key = `${idCiclo}|${turno}|${af.id}`;
            const occ = OCUPACIONES_FISICAS[key];
            const noDisp = (af.dependencia === 'CIUNAC' || af.dependencia === 'ADMINISTRATIVO');
            const ocupadoPorOtro = occ && (occ.id_aula !== excluirIdAula);
            const capInsuficiente = (capMinRequerida > 0 && af.capacidad < capMinRequerida);

            if (noDisp) {
                opt.disabled = true;
                opt.textContent = `Salón ${af.codigo} — No disponible (${af.dependencia})`;
            } else if (ocupadoPorOtro) {
                opt.disabled = true;
                opt.textContent = `Salón ${af.codigo} — Ocupado (${occ.grupo})`;
            } else if (capInsuficiente) {
                opt.disabled = true;
                opt.textContent = `Salón ${af.codigo} — Capacidad insuficiente (${af.capacidad} máx.)`;
            } else {
                const tagActual = (excluirIdAula > 0 && af.id === preselectId) ? ' · Actual' : '';
                opt.textContent = `Salón ${af.codigo} [${af.dependencia}] · Máx. ${af.capacidad}${tagActual}`;
            }

            if (af.id === preselectId && !opt.disabled) {
                opt.selected = true;
            }
            og.appendChild(opt);
        });
        selectEl.appendChild(og);
    });
}

function actualizarSalonesCrear() {
    const idCiclo = parseInt(document.getElementById('selectCicloCrear')?.value || '0', 10);
    const idSede  = parseInt(document.getElementById('selectSedeCrear')?.value || '0', 10);
    const turno   = document.getElementById('selectTurnoCrear')?.value || 'Mañana';
    const sel     = document.getElementById('selectAulaFisica');
    poblarSelectSalones(sel, idSede, idCiclo, turno, 0, 0, 0);
    sugerirNombreSalon();
}

function toggleModalidad() {
    const mod          = document.getElementById('selectModalidad')?.value;
    const grupoFisica  = document.getElementById('grupoAulaFisica');
    const selectFisica = document.getElementById('selectAulaFisica');
    const grupoMeet    = document.getElementById('grupoUrlMeet');
    const inpCap       = document.getElementById('inputCapacidadCrear');
    const ayudaCap     = document.getElementById('ayudaCapacidadCrear');
    const inpNom       = document.getElementById('inputNombreSeccionCrear');
    if (!mod || !grupoFisica || !selectFisica || !grupoMeet) return;

    if (mod === 'Virtual') {
        grupoFisica.classList.add('d-none');
        selectFisica.removeAttribute('required');
        selectFisica.value = '';
        grupoMeet.classList.remove('d-none');
        if (inpCap) {
            inpCap.max = '150';
            inpCap.value = '60';
        }
        if (ayudaCap) ayudaCap.textContent = 'Default virtual: 60';
        if (inpNom && /^Aula\s+\d+$/i.test(inpNom.value.trim())) inpNom.value = '';
    } else {
        grupoFisica.classList.remove('d-none');
        selectFisica.setAttribute('required', 'required');
        grupoMeet.classList.add('d-none');
        actualizarSalonesCrear();
    }
}

function sugerirNombreSalon() {
    const sel      = document.getElementById('selectAulaFisica');
    const nom      = document.getElementById('inputNombreSeccionCrear');
    const cap      = document.getElementById('inputCapacidadCrear');
    const ayudaCap = document.getElementById('ayudaCapacidadCrear');
    const opt      = sel?.selectedOptions[0];

    if (!opt || !opt.dataset.codigo) {
        if (cap) cap.max = '150';
        if (ayudaCap) ayudaCap.textContent = '';
        return;
    }

    if (nom) nom.value = 'Aula ' + opt.dataset.codigo;
    if (cap && opt.dataset.cap) {
        cap.max = opt.dataset.cap;
        cap.value = opt.dataset.cap;
    }
    if (ayudaCap && opt.dataset.cap) {
        ayudaCap.textContent = `Máx. físico: ${opt.dataset.cap}`;
    }
}

function filtrarGruposPorCiclo() {
    const cicloSel = document.getElementById('selectCicloCrear');
    const grupoSel = document.getElementById('selectGrupoCrear');
    if (!cicloSel || !grupoSel) return;

    const idCiclo = cicloSel.value;
    let firstVisible = null;
    Array.from(grupoSel.options).forEach(opt => {
        const match = opt.dataset.ciclo === idCiclo;
        opt.hidden   = !match;
        opt.disabled = !match;
        if (match && !firstVisible) firstVisible = opt;
    });
    grupoSel.value = firstVisible ? firstVisible.value : '';
}

function aplicarFiltrosSecciones() {
    const fCiclo = document.getElementById('filtroSecCiclo')?.value || '';
    const fGrupo = document.getElementById('filtroSecGrupo')?.value || '';
    const fSede  = document.getElementById('filtroSecSede')?.value || '';
    const fMod   = document.getElementById('filtroSecModalidad')?.value || '';
    const fTurno = document.getElementById('filtroSecTurno')?.value || '';

    let visibles = 0;
    document.querySelectorAll('#tablaSeccionesAdmin tbody tr.fila-seccion').forEach(tr => {
        const ok = (!fCiclo || tr.dataset.ciclo === fCiclo)
                && (!fGrupo || tr.dataset.grupo === fGrupo)
                && (!fSede  || tr.dataset.sede  === fSede)
                && (!fMod   || tr.dataset.modalidad === fMod)
                && (!fTurno || tr.dataset.turno === fTurno);
        tr.classList.toggle('d-none', !ok);
        if (ok) visibles++;
    });
    const cnt = document.getElementById('contadorSecciones');
    if (cnt) cnt.textContent = visibles;
}

document.querySelectorAll('#filtroSecCiclo, #filtroSecGrupo, #filtroSecSede, #filtroSecModalidad, #filtroSecTurno')
    .forEach(sel => sel.addEventListener('change', aplicarFiltrosSecciones));

document.querySelectorAll('.js-open-reasignar').forEach(btn => {
    btn.addEventListener('click', function() {
        const idAula    = parseInt(this.dataset.idAula || '0', 10);
        const idCiclo   = parseInt(this.dataset.idCiclo || '0', 10);
        const idSede    = parseInt(this.dataset.idSede || '1', 10);
        const turno     = this.dataset.turno || 'Mañana';
        const idFisica  = parseInt(this.dataset.idFisica || '0', 10);
        const capacidad = parseInt(this.dataset.capacidad || '0', 10);

        const form = document.getElementById('formReasignarSalon');
        const sub  = document.getElementById('reasignarSubtitulo');
        const sel  = document.getElementById('selectReasignarFisica');
        if (form) form.action = '<?= base_url('admin/aulas/reasignar-salon') ?>/' + idAula;
        if (sub) sub.textContent = `${this.dataset.nombre} · ${this.dataset.ciclo} · Turno ${turno} (Aforo actual: ${capacidad})`;
        poblarSelectSalones(sel, idSede, idCiclo, turno, idAula, idFisica, capacidad);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    filtrarGruposPorCiclo();
    toggleModalidad();
});
</script>
</body>
</html>
