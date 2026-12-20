<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ciclos Académicos y Grupos | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'ciclos']) ?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Académico</li>
            <li class="breadcrumb-item active" aria-current="page">Ciclos y Grupos</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-calendar2-week-fill text-primary me-2"></i>Ciclos Académicos y Grupos</h4>
            <small class="text-muted">Crea periodos Regular, Repaso o Intensivo y controla el avance semanal por grupo</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnAbrirNuevoCiclo"
                    data-bs-toggle="modal" data-bs-target="#modalCiclo">
                <i class="bi bi-calendar2-plus me-1"></i>Nuevo Ciclo
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch"
                    data-bs-toggle="modal" data-bs-target="#modalNuevoGrupo">
                <i class="bi bi-layers-fill me-1"></i>Nuevo Grupo
            </button>
            <a href="<?= base_url('admin/oferta') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-sliders me-1"></i>Sedes y Oferta
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- Tabla de Ciclos -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 fw-bold">
            <i class="bi bi-list-check text-primary me-2"></i>Ciclos Registrados (<?= count($ciclos) ?>)
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Ciclo</th>
                        <th>Tipo</th>
                        <th>Duración</th>
                        <th>Ingreso Directo</th>
                        <th>Fechas</th>
                        <th class="text-center">Secciones / Alumnos</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ciclos as $c): ?>
                        <tr>
                            <td class="fw-bold"><?= esc($c['nombre']) ?></td>
                            <td>
                                <?php if ($c['tipo'] === 'Regular'): ?>
                                    <span class="badge bg-primary">Regular</span>
                                <?php elseif ($c['tipo'] === 'Reforzamiento'): ?>
                                    <span class="badge bg-warning text-dark">Repaso / Reforzamiento</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark"><?= esc($c['tipo']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="tnum"><?= (int) $c['duracion_semanas'] ?> sem.</td>
                            <td>
                                <?= (int) $c['ingreso_directo'] === 1
                                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Sí</span>'
                                    : '<span class="badge bg-secondary-subtle text-secondary border">No</span>' ?>
                            </td>
                            <td class="text-muted tnum text-nowrap"><?= esc($c['fecha_inicio']) ?> → <?= esc($c['fecha_fin']) ?></td>
                            <td class="text-center text-nowrap tnum">
                                <span class="badge bg-light text-dark border"><?= (int) $c['total_aulas'] ?> secc.</span>
                                <span class="badge bg-light text-dark border"><?= (int) $c['total_alumnos'] ?> alum.</span>
                            </td>
                            <td class="text-center">
                                <?= (int) $c['activo'] === 1
                                    ? '<span class="badge bg-success">Activo</span>'
                                    : '<span class="badge bg-secondary">Inactivo</span>' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button"
                                        class="btn btn-outline-primary btn-sm js-editar-ciclo"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalCiclo"
                                        data-id="<?= (int) $c['id_ciclo'] ?>"
                                        data-nombre="<?= esc($c['nombre'], 'attr') ?>"
                                        data-tipo="<?= esc($c['tipo'], 'attr') ?>"
                                        data-semanas="<?= (int) $c['duracion_semanas'] ?>"
                                        data-inicio="<?= esc($c['fecha_inicio'], 'attr') ?>"
                                        data-fin="<?= esc($c['fecha_fin'], 'attr') ?>"
                                        data-ingreso="<?= (int) $c['ingreso_directo'] ?>"
                                        data-activo="<?= (int) $c['activo'] ?>"
                                        title="Editar ciclo">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="<?= base_url('admin/ciclos/estado/' . $c['id_ciclo']) ?>" class="btn btn-outline-secondary btn-sm">
                                    <?= (int) $c['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabla de Grupos por Ciclo y Semana Actual -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-layers-fill text-success me-2"></i>Grupos por Ciclo y Semana Actual (<?= count($grupos ?? []) ?>)</span>
            <span class="small text-muted fw-normal">Define la semana vigente desbloqueada automáticamente para Estudiantes y Docentes</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Ciclo</th>
                        <th>Grupo</th>
                        <th>Fecha Inicio</th>
                        <th class="text-center">Secciones</th>
                        <th class="text-center">Matrícula y Ventana Pública</th>
                        <th class="text-end" style="width: 260px;">Semana Actual</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($grupos)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">No hay grupos registrados todavía.</td>
                        </tr>
                    <?php else: ?>
                        <?php
                        $hoyLima = date('Y-m-d');
                        foreach ($grupos as $g):
                            $matAbierta = ((int) ($g['matricula_abierta'] ?? 1) === 1);
                            $maxSem     = max(1, (int) $g['duracion_semanas']);
                            $fIniMat    = $g['fecha_inicio_matricula'] ?? null;
                            $fFinMat    = $g['fecha_fin_matricula'] ?? null;
                            $enVentana  = $matAbierta
                                && ($fIniMat === null || $fIniMat <= $hoyLima)
                                && ($fFinMat === null || $fFinMat >= $hoyLima);
                            if ($fIniMat && $fFinMat) {
                                $textoVentana = date('d/m/Y', strtotime($fIniMat)) . ' – ' . date('d/m/Y', strtotime($fFinMat));
                            } elseif ($fIniMat) {
                                $textoVentana = 'Desde ' . date('d/m/Y', strtotime($fIniMat));
                            } elseif ($fFinMat) {
                                $textoVentana = 'Hasta ' . date('d/m/Y', strtotime($fFinMat));
                            } else {
                                $textoVentana = 'Sin rango de fechas';
                            }
                        ?>
                            <tr>
                                <td class="fw-semibold">
                                    <?= esc($g['ciclo_nombre']) ?>
                                    <?php if ((int) $g['ciclo_activo'] !== 1): ?>
                                        <span class="badge bg-secondary ms-1">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-dark"><?= esc($g['nombre']) ?></span></td>
                                <td class="text-muted tnum"><?= esc($g['fecha_inicio']) ?></td>
                                <td class="text-center tnum">
                                    <span class="badge bg-light text-dark border"><?= (int) $g['total_aulas'] ?> secc.</span>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-1">
                                        <form action="<?= base_url('admin/ciclos/grupo/matricula/' . $g['id_grupo']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit"
                                                    class="btn btn-sm fw-semibold <?= $matAbierta ? 'btn-outline-success' : 'btn-outline-secondary' ?>"
                                                    title="<?= $matAbierta ? 'Clic para cerrar matrícula en este grupo' : 'Clic para reabrir matrícula en este grupo' ?>">
                                                <i class="bi <?= $matAbierta ? 'bi-unlock-fill' : 'bi-lock-fill' ?> me-1"></i><?= $matAbierta ? 'Abierta' : 'Cerrada' ?>
                                            </button>
                                        </form>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary js-ventana-grupo"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalVentanaGrupo"
                                                data-id="<?= (int) $g['id_grupo'] ?>"
                                                data-nombre="<?= esc($g['ciclo_nombre'] . ' · ' . $g['nombre'], 'attr') ?>"
                                                data-ini="<?= esc($fIniMat ?? '', 'attr') ?>"
                                                data-fin="<?= esc($fFinMat ?? '', 'attr') ?>"
                                                title="Configurar fechas de matrícula pública">
                                            <i class="bi bi-calendar-range"></i>
                                        </button>
                                    </div>
                                    <div class="text-muted tnum mt-1" style="font-size: 0.72rem;">
                                        <?= esc($textoVentana) ?>
                                        <?php if ($matAbierta && !$enVentana): ?>
                                            <span class="badge bg-warning text-dark ms-1">Fuera de fecha</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <form action="<?= base_url('admin/ciclos/grupo/semana/' . $g['id_grupo']) ?>" method="post" class="d-inline-flex align-items-center justify-content-end gap-2">
                                        <?= csrf_field() ?>
                                        <div class="input-group input-group-sm" style="width: 145px;">
                                            <span class="input-group-text">Sem.</span>
                                            <input type="number" name="semana_actual" class="form-control text-center fw-bold tnum"
                                                   min="1" max="<?= $maxSem ?>"
                                                   value="<?= min($maxSem, max(1, (int) $g['semana_actual'])) ?>" required>
                                            <span class="input-group-text text-muted tnum">/<?= $maxSem ?></span>
                                        </div>
                                        <button type="submit" class="btn btn-outline-primary btn-sm fw-semibold text-nowrap">
                                            <i class="bi bi-check2 me-1"></i>Guardar
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL 1: CREAR / EDITAR CICLO -->
<div class="modal fade" id="modalCiclo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/ciclos/guardar') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id_ciclo" id="cicloIdInput" value="<?= (int) ($ciclo_editar['id_ciclo'] ?? 0) ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalCicloTitulo">
                    <i class="bi bi-calendar2-plus text-primary me-2"></i><?= $ciclo_editar ? 'Editar Ciclo Académico' : 'Registrar Nuevo Ciclo' ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nombre del Ciclo *</label>
                        <input type="text" name="nombre" id="cicloNombreInput" class="form-control form-control-sm"
                               placeholder="Ej. Ciclo Regular 2027-I"
                               value="<?= esc($ciclo_editar['nombre'] ?? old('nombre')) ?>" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Tipo *</label>
                        <?php $tipoSel = $ciclo_editar['tipo'] ?? 'Regular'; ?>
                        <select name="tipo" id="cicloTipoInput" class="form-select form-select-sm" required>
                            <option value="Regular" <?= $tipoSel === 'Regular' ? 'selected' : '' ?>>Regular (16 sem.)</option>
                            <option value="Reforzamiento" <?= $tipoSel === 'Reforzamiento' ? 'selected' : '' ?>>Repaso / Reforzamiento</option>
                            <option value="Intensivo" <?= $tipoSel === 'Intensivo' ? 'selected' : '' ?>>Intensivo</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Semanas *</label>
                        <input type="number" name="duracion_semanas" id="cicloSemanasInput" class="form-control form-control-sm tnum"
                               min="1" max="24" value="<?= esc($ciclo_editar['duracion_semanas'] ?? 16) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fecha Inicio *</label>
                        <input type="date" name="fecha_inicio" id="cicloInicioInput" class="form-control form-control-sm"
                               value="<?= esc($ciclo_editar['fecha_inicio'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fecha Fin *</label>
                        <input type="date" name="fecha_fin" id="cicloFinInput" class="form-control form-control-sm"
                               value="<?= esc($ciclo_editar['fecha_fin'] ?? date('Y-m-d', strtotime('+16 weeks'))) ?>" required>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-4 pt-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="ingreso_directo" value="1" id="chkIngreso"
                                   <?= (!isset($ciclo_editar) || (int) $ciclo_editar['ingreso_directo'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="chkIngreso">Otorga Ingreso Directo UNAC</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="activo" value="1" id="chkActivo"
                                   <?= (!isset($ciclo_editar) || (int) $ciclo_editar['activo'] === 1) ? 'checked' : '' ?>>
                            <label class="form-check-label small fw-semibold" for="chkActivo">Ciclo Activo</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-save me-1"></i>Guardar Ciclo
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: NUEVO GRUPO -->
<div class="modal fade" id="modalNuevoGrupo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/ciclos/grupo/guardar') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-layers-fill text-success me-2"></i>Nuevo Grupo de Ciclo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Ciclo Académico *</label>
                        <select name="id_ciclo" class="form-select form-select-sm" required>
                            <?php foreach ($ciclos as $c): ?>
                                <option value="<?= $c['id_ciclo'] ?>"><?= esc($c['nombre']) ?> (<?= (int) $c['duracion_semanas'] ?> sem.)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Nombre del Grupo *</label>
                        <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Ej. Grupo I, Grupo II" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Fecha de Inicio *</label>
                        <input type="date" name="fecha_inicio" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Semana Inicial *</label>
                        <input type="number" name="semana_actual" class="form-control form-control-sm tnum" min="1" max="24" value="1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Inicio matrícula pública <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="date" name="fecha_inicio_matricula" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fin matrícula pública <span class="text-muted fw-normal">(opcional)</span></label>
                        <input type="date" name="fecha_fin_matricula" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">Crear Grupo</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: VENTANA DE MATRÍCULA PÚBLICA POR GRUPO -->
<div class="modal fade" id="modalVentanaGrupo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formVentanaGrupo" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-calendar-range text-primary me-2"></i>Ventana de Matrícula Pública</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="small text-muted mb-3">
                    Grupo: <strong class="text-dark" id="ventanaGrupoNombre"></strong>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="ventanaIniInput" class="form-label small fw-semibold">Desde (opcional)</label>
                        <input type="date" name="fecha_inicio_matricula" id="ventanaIniInput" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6">
                        <label for="ventanaFinInput" class="form-label small fw-semibold">Hasta (opcional)</label>
                        <input type="date" name="fecha_fin_matricula" id="ventanaFinInput" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="form-text small mt-2">
                    Si dejas ambas fechas vacías, regirá únicamente el interruptor <strong>Abierta / Cerrada</strong> del grupo.
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="document.getElementById('ventanaIniInput').value=''; document.getElementById('ventanaFinInput').value='';">
                    Limpiar fechas
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Guardar ventana</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function recalcularFechaFinCiclo() {
    const inpIni = document.getElementById('cicloInicioInput');
    const inpSem = document.getElementById('cicloSemanasInput');
    const inpFin = document.getElementById('cicloFinInput');
    if (!inpIni || !inpSem || !inpFin || !inpIni.value) return;

    const partes = inpIni.value.split('-').map(Number);
    const semanas = parseInt(inpSem.value, 10);
    if (partes.length !== 3 || isNaN(semanas) || semanas < 1) return;

    const fechaUtc = new Date(Date.UTC(partes[0], partes[1] - 1, partes[2]));
    fechaUtc.setUTCDate(fechaUtc.getUTCDate() + (semanas * 7));
    const y = fechaUtc.getUTCFullYear();
    const m = String(fechaUtc.getUTCMonth() + 1).padStart(2, '0');
    const d = String(fechaUtc.getUTCDate()).padStart(2, '0');
    inpFin.value = `${y}-${m}-${d}`;
}

document.getElementById('cicloTipoInput')?.addEventListener('change', function() {
    const inpSem = document.getElementById('cicloSemanasInput');
    const chkIng = document.getElementById('chkIngreso');
    const presets = {
        'Regular':       { semanas: 16, ingreso: true },
        'Reforzamiento': { semanas: 8,  ingreso: false },
        'Intensivo':     { semanas: 4,  ingreso: false },
    };
    const cfg = presets[this.value];
    if (cfg) {
        if (inpSem) inpSem.value = String(cfg.semanas);
        if (chkIng) chkIng.checked = cfg.ingreso;
    }
    recalcularFechaFinCiclo();
});

document.getElementById('cicloSemanasInput')?.addEventListener('input', recalcularFechaFinCiclo);
document.getElementById('cicloSemanasInput')?.addEventListener('change', recalcularFechaFinCiclo);
document.getElementById('cicloInicioInput')?.addEventListener('change', recalcularFechaFinCiclo);

document.getElementById('btnAbrirNuevoCiclo')?.addEventListener('click', function() {
    document.getElementById('modalCicloTitulo').innerHTML = '<i class="bi bi-calendar2-plus text-primary me-2"></i>Registrar Nuevo Ciclo';
    document.getElementById('cicloIdInput').value = '0';
    document.getElementById('cicloNombreInput').value = '';
    document.getElementById('cicloTipoInput').value = 'Regular';
    document.getElementById('cicloSemanasInput').value = '16';
    document.getElementById('cicloInicioInput').value = '<?= date('Y-m-d') ?>';
    document.getElementById('chkIngreso').checked = true;
    document.getElementById('chkActivo').checked = true;
    recalcularFechaFinCiclo();
});

document.querySelectorAll('.js-editar-ciclo').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('modalCicloTitulo').innerHTML = '<i class="bi bi-pencil-square text-primary me-2"></i>Editar Ciclo Académico';
        document.getElementById('cicloIdInput').value = this.dataset.id || '0';
        document.getElementById('cicloNombreInput').value = this.dataset.nombre || '';
        document.getElementById('cicloTipoInput').value = this.dataset.tipo || 'Regular';
        document.getElementById('cicloSemanasInput').value = this.dataset.semanas || '16';
        document.getElementById('cicloInicioInput').value = this.dataset.inicio || '';
        document.getElementById('cicloFinInput').value = this.dataset.fin || '';
        document.getElementById('chkIngreso').checked = (this.dataset.ingreso === '1');
        document.getElementById('chkActivo').checked = (this.dataset.activo === '1');
    });
});

document.querySelectorAll('.js-ventana-grupo').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id || '0';
        const form = document.getElementById('formVentanaGrupo');
        if (form) form.action = '<?= base_url('admin/ciclos/grupo/ventana') ?>/' + id;
        const lbl = document.getElementById('ventanaGrupoNombre');
        if (lbl) lbl.textContent = this.dataset.nombre || '';
        const ini = document.getElementById('ventanaIniInput');
        const fin = document.getElementById('ventanaFinInput');
        if (ini) ini.value = this.dataset.ini || '';
        if (fin) fin.value = this.dataset.fin || '';
    });
});

<?php if (!empty($ciclo_editar)): ?>
document.addEventListener('DOMContentLoaded', () => {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCiclo')).show();
});
<?php endif; ?>
</script>
</body>
</html>
