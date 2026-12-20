<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrador | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'dashboard']) ?>

<div class="container py-4">
    <!-- Cabecera compacta -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title">Centro Operativo CEPRE-UNAC</h4>
            <small class="text-muted">Indicadores en vivo, alertas del ciclo activo y avance de grupos</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('admin/estudiantes/importar') ?>" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-person-plus-fill me-1"></i>Matricular Estudiante
            </a>
            <a href="<?= base_url('admin/aulas?tab=secciones') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-diagram-3 me-1"></i>Secciones
            </a>
            <a href="<?= base_url('admin/aulas?tab=mapa') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-building me-1"></i>Mapa de Aforo
            </a>
            <a href="<?= base_url('admin/docentes') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-arrow-left-right me-1"></i>Contingencia Docente
            </a>
        </div>
    </div>

    <!-- Alerta rápida de contingencia docente (licencia/inactivo con bloques asignados) -->
    <?php if (!empty($alertas_contingencia_docente)): ?>
        <div class="alert alert-warning border-warning-subtle shadow-sm mb-4" id="alertaContingenciaDocente" role="alert">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-exclamation-triangle-fill text-warning fs-5 flex-shrink-0"></i>
                    <div class="small min-w-0">
                        <strong>Contingencia docente: <?= count($alertas_contingencia_docente) ?> docente(s) en licencia o inactivo(s) aún tienen bloques asignados.</strong>
                        <span class="text-muted">Reasigna sus horarios o registra una suplencia para evitar clases descubiertas.</span>
                    </div>
                </div>
                <a href="<?= base_url('admin/docentes') ?>" class="btn btn-warning btn-sm fw-semibold flex-shrink-0 btn-mobile-touch">
                    <i class="bi bi-person-badge me-1"></i>Ir a Plana Docente
                </a>
            </div>
            <div class="d-flex flex-column gap-2 mt-2">
                <?php foreach (array_slice($alertas_contingencia_docente, 0, 4) as $ad):
                    $opDoc  = $ad['estado_operativo'] ?? ((int) ($ad['estado'] ?? 1) === 0 ? 'inactivo' : 'licencia');
                    $opLbl  = $opDoc === 'licencia' ? 'En licencia' : 'Inactivo';
                    $opCls  = $opDoc === 'licencia' ? 'bg-warning text-dark' : 'bg-danger';
                ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-2 rounded bg-white border">
                        <div class="d-flex flex-wrap align-items-center gap-2 min-w-0 small">
                            <span class="badge <?= $opCls ?>"><?= $opLbl ?></span>
                            <strong class="text-dark"><?= esc($ad['apellidos'] . ', ' . $ad['nombres']) ?></strong>
                            <span class="text-muted tnum">(<?= esc($ad['codigo_usuario'] ?: 'Docente') ?>)</span>
                            <span class="text-muted tnum">· <?= (int) $ad['total_secciones'] ?> sección(es) · <?= (int) $ad['total_bloques'] ?> bloque(s)</span>
                        </div>
                        <a href="<?= base_url('admin/docentes?reasignar=' . (int) $ad['id_usuario'] . '&ciclo=' . (int) ($ad['id_ciclo_principal'] ?? 0)) ?>"
                           class="btn btn-sm btn-outline-primary fw-semibold flex-shrink-0">
                            <i class="bi bi-arrow-left-right me-1"></i>Reasignar ahora
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Alerta rápida de preinscripciones públicas pendientes -->
    <?php if (!empty($preinscripciones_pendientes)): ?>
        <div class="apple-callout mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2" id="alertaPreinscripcionesPendientes">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <i class="bi bi-inbox-fill text-primary fs-5 flex-shrink-0"></i>
                <div class="small min-w-0">
                    <strong>Tienes <?= (int) $preinscripciones_pendientes ?> preinscripción(es) pendiente(s) de revisión.</strong>
                    <span class="text-muted">Valida los comprobantes de pago para generar matrícula automática y credenciales.</span>
                </div>
            </div>
            <a href="<?= base_url('admin/preinscripciones?estado=pendiente') ?>" class="btn btn-primary btn-sm fw-semibold flex-shrink-0 btn-mobile-touch">
                <i class="bi bi-arrow-right-circle me-1"></i>Revisar bandeja
            </a>
        </div>
    <?php endif; ?>

    <!-- KPIs Sintéticos -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.70rem;">Matriculados Activos</small>
                    <h3 class="fw-bold mb-0 kpi-value"><?= (int) $total_estudiantes ?></h3>
                    <small class="text-muted" style="font-size: 0.74rem;">En ciclos vigentes</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.70rem;">Secciones Activas</small>
                    <h3 class="fw-bold mb-0 kpi-value"><?= (int) $total_secciones ?></h3>
                    <small class="text-muted tnum" style="font-size: 0.74rem;"><?= (int) $total_presenciales ?> Pres. · <?= (int) $total_virtuales ?> Virt.</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.70rem;">Plana Docente</small>
                    <h3 class="fw-bold mb-0 kpi-value"><?= (int) $total_docentes ?></h3>
                    <small class="text-muted tnum" style="font-size: 0.74rem;"><?= (int) $total_horarios ?> bloques de 90m</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm border-start border-4 <?= $dudas_pendientes > 0 ? 'border-danger' : 'border-secondary' ?> h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.70rem;">Dudas Pendientes</small>
                    <h3 class="fw-bold mb-0 kpi-value <?= $dudas_pendientes > 0 ? 'text-danger' : '' ?>"><?= (int) $dudas_pendientes ?></h3>
                    <small class="text-muted" style="font-size: 0.74rem;">Foros activos sin resolver</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Alertas Operativas del Ciclo Activo -->
    <div class="row g-3 mb-4">
        <!-- Alerta 1: Secciones con cursos sin docente -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center gap-2">
                    <span class="min-w-0 text-truncate"><i class="bi bi-person-exclamation text-warning me-2"></i>Cursos sin docente</span>
                    <span class="badge <?= count($alertas_sin_docente) > 0 ? 'bg-warning text-dark' : 'bg-success' ?> tnum flex-shrink-0">
                        <?= count($alertas_sin_docente) ?>
                    </span>
                </div>
                <div class="card-body py-3">
                    <?php if (empty($alertas_sin_docente)): ?>
                        <div class="small text-success fw-medium">
                            <i class="bi bi-check-circle-fill me-1"></i>Todas las secciones tienen docente en sus 14 cursos.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach (array_slice($alertas_sin_docente, 0, 5) as $al): ?>
                                <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $al['id_aula']) ?>"
                                   class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border text-decoration-none text-dark bg-light">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate"><?= esc($al['salon_label']) ?> · <?= esc($al['grupo_nombre']) ?></div>
                                        <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= esc($al['ciclo_nombre']) ?></div>
                                    </div>
                                    <span class="badge bg-warning text-dark flex-shrink-0 tnum"><?= (int) $al['cursos_sin_docente'] ?> falt.</span>
                                </a>
                            <?php endforeach; ?>
                            <?php if (count($alertas_sin_docente) > 5): ?>
                                <a href="<?= base_url('admin/aulas?tab=secciones') ?>" class="small fw-semibold text-decoration-none mt-1">
                                    Ver <?= count($alertas_sin_docente) - 5 ?> sección(es) más →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Alerta 2: Secciones sin horario cargado -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center gap-2">
                    <span class="min-w-0 text-truncate"><i class="bi bi-calendar-x text-danger me-2"></i>Secciones sin horario</span>
                    <span class="badge <?= count($alertas_sin_horario) > 0 ? 'bg-danger' : 'bg-success' ?> tnum flex-shrink-0">
                        <?= count($alertas_sin_horario) ?>
                    </span>
                </div>
                <div class="card-body py-3">
                    <?php if (empty($alertas_sin_horario)): ?>
                        <div class="small text-success fw-medium">
                            <i class="bi bi-check-circle-fill me-1"></i>Todas las secciones activas tienen horario registrado.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach (array_slice($alertas_sin_horario, 0, 5) as $al): ?>
                                <a href="<?= base_url('admin/aulas?tab=horarios&aula=' . $al['id_aula']) ?>"
                                   class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border text-decoration-none text-dark bg-light">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate"><?= esc($al['salon_label']) ?> · <?= esc($al['grupo_nombre']) ?></div>
                                        <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= esc($al['ciclo_nombre']) ?> · <?= esc($al['turno']) ?></div>
                                    </div>
                                    <span class="badge bg-danger flex-shrink-0">0 bloques</span>
                                </a>
                            <?php endforeach; ?>
                            <?php if (count($alertas_sin_horario) > 5): ?>
                                <a href="<?= base_url('admin/aulas?tab=secciones') ?>" class="small fw-semibold text-decoration-none mt-1">
                                    Ver <?= count($alertas_sin_horario) - 5 ?> sección(es) más →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Alerta 3: Secciones al >= 90% o 100% de aforo -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center gap-2">
                    <span class="min-w-0 text-truncate"><i class="bi bi-people-fill text-primary me-2"></i>Aforo alto (≥ 90%)</span>
                    <span class="badge <?= count($alertas_aforo_alto) > 0 ? 'bg-danger' : 'bg-success' ?> tnum flex-shrink-0">
                        <?= count($alertas_aforo_alto) ?>
                    </span>
                </div>
                <div class="card-body py-3">
                    <?php if (empty($alertas_aforo_alto)): ?>
                        <div class="small text-success fw-medium">
                            <i class="bi bi-check-circle-fill me-1"></i>Todas las secciones activas tienen holgura de aforo (&lt; 90%).
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach (array_slice($alertas_aforo_alto, 0, 5) as $al):
                                $esLlena = ($al['porcentaje_aforo'] >= 100);
                            ?>
                                <a href="<?= base_url('admin/aulas?tab=secciones') ?>"
                                   class="d-flex justify-content-between align-items-center gap-2 p-2 rounded border text-decoration-none text-dark bg-light">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-truncate"><?= esc($al['salon_label']) ?> · <?= esc($al['grupo_nombre']) ?></div>
                                        <div class="text-muted text-truncate" style="font-size: 0.72rem;"><?= esc($al['ciclo_nombre']) ?> · <?= esc($al['turno']) ?></div>
                                    </div>
                                    <span class="badge <?= $esLlena ? 'bg-danger' : 'bg-warning text-dark' ?> flex-shrink-0 tnum">
                                        <?= (int) $al['matriculados'] ?>/<?= (int) $al['capacidad'] ?> (<?= round($al['porcentaje_aforo']) ?>%)
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Resumen de Grupos Activos y Semana Actual -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-calendar2-week text-primary me-2"></i>Grupos Activos y Avance Semanal (<?= count($grupos_activos) ?>)</span>
            <a href="<?= base_url('admin/ciclos') ?>" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="bi bi-sliders me-1"></i>Gestionar Ciclos y Semanas
            </a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Ciclo</th>
                        <th>Grupo</th>
                        <th style="min-width: 170px;">Semana Actual</th>
                        <th class="text-center">Secciones</th>
                        <th class="text-center">Matriculados</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($grupos_activos)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No hay grupos activos registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($grupos_activos as $g):
                            $dur = max(1, (int) $g['duracion_semanas']);
                            $sem = max(1, (int) $g['semana_actual']);
                            $pct = min(100, round(($sem / $dur) * 100));
                        ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= esc($g['ciclo_nombre']) ?></div>
                                    <small class="text-muted"><?= esc($g['ciclo_tipo']) ?> · <?= $dur ?> sem.</small>
                                </td>
                                <td><span class="badge bg-dark"><?= esc($g['grupo_nombre']) ?></span></td>
                                <td>
                                    <div class="d-flex justify-content-between align-items-center mb-1 tnum">
                                        <span class="fw-bold">Semana <?= $sem ?></span>
                                        <span class="text-muted">de <?= $dur ?></span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-primary" style="width: <?= $pct ?>%;"></div>
                                    </div>
                                </td>
                                <td class="text-center tnum">
                                    <span class="badge bg-light text-dark border"><?= (int) $g['total_secciones'] ?></span>
                                </td>
                                <td class="text-center fw-semibold tnum">
                                    <?= (int) $g['total_matriculados'] ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
