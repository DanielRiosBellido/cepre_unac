<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exámenes Sumativos | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'sumativos']) ?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Evaluaciones</li>
            <li class="breadcrumb-item active" aria-current="page">Exámenes Sumativos</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-award-fill text-warning me-2"></i>Exámenes Sumativos Mensuales</h4>
            <small class="text-muted">Ponderación oficial: E1 (10%) + E2 (20%) + E3 (30%) + E4 Final Admisión (40%) · Cálculo dinámico por bloque</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalNuevoSumativo">
                <i class="bi bi-plus-lg me-1"></i>Programar Examen
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalImportarNotasCsv">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Cargar Notas CSV (8 col.)
            </button>
            <?php foreach ($ciclos as $c): ?>
                <a href="<?= base_url('admin/sumativos/merito/' . $c['id_ciclo']) ?>" class="btn btn-dark btn-sm fw-semibold btn-mobile-touch">
                    <i class="bi bi-trophy-fill text-warning me-1"></i>Mérito · <?= esc($c['nombre']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- Aviso compacto de plantilla 8 columnas -->
    <div class="apple-callout mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
        <span>
            <i class="bi bi-calculator text-primary me-1"></i>
            Importación CSV oficial con <strong>8 columnas de buenas/malas</strong> (<code>Mat ≤ 30, Cie ≤ 20, Let ≤ 20, Apt ≤ 30</code>) para cálculo automático en Bloques I, II y III.
        </span>
        <a href="<?= base_url('admin/sumativos/plantilla-csv') ?>" class="btn btn-apple-tinted btn-sm fw-semibold flex-shrink-0">
            <i class="bi bi-download me-1"></i>Descargar Plantilla CSV
        </a>
    </div>

    <!-- Tabla de Evaluaciones Sumativas -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-list-check text-primary me-2"></i>Exámenes Sumativos Registrados (<?= count($sumativos) ?>)</span>
            <span class="small text-muted fw-normal">Solo los exámenes publicados se reflejan en el Cuadro de Mérito y en Mis Puntajes</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Ciclo / Alcance</th>
                        <th>Examen</th>
                        <th class="text-center">Peso</th>
                        <th>Entidad</th>
                        <th>Fecha</th>
                        <th class="text-center">Notas</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sumativos)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Aún no hay exámenes sumativos programados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($sumativos as $s): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= esc($s['ciclo_nombre']) ?></div>
                                    <span class="badge bg-light text-dark border"><?= esc($s['grupo_nombre']) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-dark me-1">E<?= (int) $s['numero_examen'] ?></span>
                                    <span class="fw-bold"><?= esc($s['nombre']) ?></span>
                                </td>
                                <td class="text-center fw-bold text-primary tnum"><?= number_format((float) $s['peso_porcentaje'], 0) ?>%</td>
                                <td>
                                    <span class="badge <?= $s['entidad_responsable'] === 'ADMISION' ? 'bg-danger' : 'bg-info text-dark' ?>">
                                        <?= esc($s['entidad_responsable']) ?>
                                    </span>
                                </td>
                                <td class="text-muted text-nowrap tnum"><?= esc($s['fecha_examen']) ?></td>
                                <td class="text-center tnum">
                                    <span class="badge bg-light text-dark border">
                                        <?= (int) $s['total_asistentes'] ?> / <?= (int) $s['total_notas'] ?> asist.
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?= (int) $s['publicado'] === 1
                                        ? '<span class="badge bg-success">Publicado</span>'
                                        : '<span class="badge bg-secondary">Borrador</span>' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <form action="<?= base_url('admin/sumativos/publicar/' . $s['id_sumativo']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $s['publicado'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold">
                                            <?= (int) $s['publicado'] === 1 ? 'Ocultar' : 'Publicar' ?>
                                        </button>
                                    </form>
                                    <a href="<?= base_url('admin/sumativos/merito/' . $s['id_ciclo'] . '?sumativo=' . $s['id_sumativo']) ?>" class="btn btn-outline-primary btn-sm fw-semibold" title="Ver resultados individuales de este examen">
                                        <i class="bi bi-bar-chart-line me-1"></i>Resultados
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL 1: PROGRAMAR EXAMEN SUMATIVO -->
<div class="modal fade" id="modalNuevoSumativo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/sumativos/crear') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Programar Examen Sumativo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($ciclos)): ?>
                    <div class="alert alert-warning small mb-0">No hay ciclos activos con ingreso directo habilitado.</div>
                <?php else: ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Ciclo (Ingreso Directo) *</label>
                            <select name="id_ciclo" id="selectCicloSum" class="form-select form-select-sm" required onchange="filtrarGruposSum()">
                                <?php foreach ($ciclos as $c): ?>
                                    <option value="<?= $c['id_ciclo'] ?>"><?= esc($c['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Grupo (opcional)</label>
                            <select name="id_grupo" id="selectGrupoSum" class="form-select form-select-sm">
                                <option value="">Común (Todos los grupos)</option>
                                <?php foreach ($grupos as $g): ?>
                                    <option value="<?= $g['id_grupo'] ?>" data-ciclo="<?= $g['id_ciclo'] ?>">
                                        <?= esc($g['nombre']) ?> (Sem. <?= (int) $g['semana_actual'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Examen Oficial *</label>
                            <select name="numero_examen" id="selectNumeroSum" class="form-select form-select-sm" required onchange="actualizarPesoEntidad()">
                                <option value="1">1er Examen (10%)</option>
                                <option value="2">2do Examen (20%)</option>
                                <option value="3">3er Examen (30%)</option>
                                <option value="4">4to Examen Final (40%)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Entidad Responsable *</label>
                            <select name="entidad_responsable" id="selectEntidadSum" class="form-select form-select-sm" required>
                                <option value="CEPRE">CEPRE-UNAC</option>
                                <option value="ADMISION">Comisión de Admisión</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Fecha Examen *</label>
                            <input type="date" name="fecha_examen" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold">Nombre del Examen *</label>
                            <input type="text" name="nombre" id="inputNombreSum" class="form-control form-control-sm"
                                   placeholder="Ej. 4to Examen Final (Admisión)" required>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <?php if (!empty($ciclos)): ?>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Crear Examen</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: CARGAR NOTAS CSV (8 COLUMNAS BUENAS/MALAS) -->
<div class="modal fade" id="modalImportarNotasCsv" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/sumativos/importar-csv') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-spreadsheet text-success me-2"></i>Cargar Resultados (.CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-2">
                    <strong>Formato oficial (10 col.):</strong><br>
                    <code>DNI;ASISTIO;MAT_BUENAS;MAT_MALAS;CIE_BUENAS;CIE_MALAS;LET_BUENAS;LET_MALAS;APT_BUENAS;APT_MALAS</code>
                </p>
                <p class="small text-muted mb-3">
                    Valida enteros ≥ 0 y topes (<code>Mat ≤ 30, Cie ≤ 20, Let ≤ 20, Apt ≤ 30</code>). Los ausentes (<code>ASISTIO=0</code>) reciben <code>0.00</code>. También acepta el formato legacy por puntajes.
                </p>
                <a href="<?= base_url('admin/sumativos/plantilla-csv') ?>" class="btn btn-outline-success btn-sm w-100 fw-semibold mb-3">
                    <i class="bi bi-download me-1"></i>Descargar Plantilla CSV (8 columnas)
                </a>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Examen Destino *</label>
                    <select name="id_sumativo" class="form-select form-select-sm" required>
                        <option value="">-- Seleccionar examen --</option>
                        <?php foreach ($sumativos as $s): ?>
                            <option value="<?= $s['id_sumativo'] ?>">
                                <?= esc($s['ciclo_nombre']) ?> · E<?= (int) $s['numero_examen'] ?> (<?= number_format((float) $s['peso_porcentaje'], 0) ?>%) — <?= esc($s['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <label class="form-label small fw-semibold">Archivo CSV *</label>
                <input type="file" name="archivo_csv" class="form-control form-control-sm" accept=".csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-upload me-1"></i>Importar Calificaciones
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filtrarGruposSum() {
    const ciclo = document.getElementById('selectCicloSum')?.value;
    const grupo = document.getElementById('selectGrupoSum');
    if (!ciclo || !grupo) return;
    Array.from(grupo.options).forEach(opt => {
        if (!opt.value) return;
        const ok = opt.dataset.ciclo === ciclo;
        opt.hidden   = !ok;
        opt.disabled = !ok;
    });
    grupo.value = '';
}

function actualizarPesoEntidad() {
    const num = document.getElementById('selectNumeroSum')?.value;
    const ent = document.getElementById('selectEntidadSum');
    const nom = document.getElementById('inputNombreSum');
    if (!num || !ent) return;
    ent.value = (num === '4') ? 'ADMISION' : 'CEPRE';
    if (nom && !nom.value.trim()) {
        const labels = {
            '1': '1er Examen Sumativo Mensual',
            '2': '2do Examen Sumativo Mensual',
            '3': '3er Examen Sumativo Mensual',
            '4': '4to Examen Final (Admisión UNAC)',
        };
        nom.placeholder = labels[num] || '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    filtrarGruposSum();
    actualizarPesoEntidad();
});
</script>
</body>
</html>
