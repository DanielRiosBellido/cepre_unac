<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuadro de Mérito Oficial | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'merito']) ?>

<?php
    $esIndividual   = !empty($sumativo_actual);
    $idSumativoSel  = (int) ($id_sumativo_sel ?? 0);
    $sumativosCiclo = $sumativos_ciclo ?? [];
    $queryExport    = 'bloque=' . (int) $id_bloque_sel . '&carrera=' . (int) $id_carrera_sel
                    . ($esIndividual ? '&sumativo=' . $idSumativoSel : '') . '&export=csv';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('admin/sumativos') ?>">Exámenes Sumativos</a></li>
            <li class="breadcrumb-item active" aria-current="page">Cuadro de Mérito</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title">
                <i class="bi bi-trophy-fill text-warning me-2"></i>
                <?php if ($esIndividual): ?>
                    Resultados E<?= (int) $sumativo_actual['numero_examen'] ?> — <?= esc($ciclo['nombre']) ?>
                <?php else: ?>
                    Cuadro de Mérito Oficial — <?= esc($ciclo['nombre']) ?>
                <?php endif; ?>
            </h4>
            <small class="text-muted">
                <?php if ($esIndividual): ?>
                    <?= esc($sumativo_actual['nombre']) ?> (<?= number_format((float) $sumativo_actual['peso_porcentaje'], 0) ?>%) · Puntajes dinámicos en Bloque I, II y III por examen
                <?php else: ?>
                    Fórmula: NF = 0.10(E1) + 0.20(E2) + 0.30(E3) + 0.40(E4) · Adjudicación: 1ra Opción y sobrantes por 2da Opción del mismo bloque
                <?php endif; ?>
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('admin/sumativos') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-arrow-left me-1"></i>Exámenes Sumativos
            </a>
            <?php if (!$esIndividual): ?>
                <form action="<?= base_url('admin/sumativos/guardar-cortes/' . $ciclo['id_ciclo']) ?>" method="post" class="d-inline"
                      onsubmit="return confirm('¿Guardar los puntajes mínimos reales de los ingresantes en el histórico de cortes y actualizar carreras referenciales?')">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch">
                        <i class="bi bi-bookmark-check-fill me-1"></i>Guardar Cortes en Histórico
                    </button>
                </form>
            <?php endif; ?>
            <a href="<?= base_url('admin/sumativos/merito/' . $ciclo['id_ciclo'] . '?' . $queryExport) ?>"
               class="btn btn-success btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-file-earmark-excel me-1"></i>Exportar CSV<?= $esIndividual ? ' (E' . (int) $sumativo_actual['numero_examen'] . ')' : '' ?>
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- KPIs Resumen -->
    <?php if ($esIndividual): ?>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-primary">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Postulantes</small>
                        <h4 class="fw-bold mb-0 kpi-value"><?= (int) ($resumen['total'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-success">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Asistentes</small>
                        <h4 class="fw-bold text-success mb-0 kpi-value"><?= (int) ($resumen['asistentes'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-secondary">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Ausentes / Sin Nota</small>
                        <h4 class="fw-bold text-secondary mb-0 kpi-value"><?= (int) ($resumen['ausentes'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-info">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Promedio (Orden)</small>
                        <h4 class="fw-bold text-primary mb-0 kpi-value"><?= number_format((float) ($resumen['promedio'] ?? 0), 2) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-primary">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Postulantes Evaluados</small>
                        <h4 class="fw-bold mb-0 kpi-value"><?= (int) ($resumen['total'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-success">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Ingresó (1ra Opción)</small>
                        <h4 class="fw-bold text-success mb-0 kpi-value"><?= (int) ($resumen['opcion_1'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-info">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Ingresó (2da Opción)</small>
                        <h4 class="fw-bold text-info mb-0 kpi-value"><?= (int) ($resumen['opcion_2'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card border-0 shadow-sm border-start border-4 border-secondary">
                    <div class="card-body py-2 px-3">
                        <small class="text-muted fw-bold text-uppercase" style="font-size: 0.72rem;">Sin Vacante</small>
                        <h4 class="fw-bold text-secondary mb-0 kpi-value"><?= (int) ($resumen['sin_vacante'] ?? 0) ?></h4>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Selector de Vista (Acumulado vs Examen Individual) + Filtros Bloque/Carrera -->
    <form method="get" action="<?= base_url('admin/sumativos/merito/' . $ciclo['id_ciclo']) ?>" class="card card-body border-0 shadow-sm mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Vista / Examen</label>
                <select name="sumativo" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0" <?= !$esIndividual ? 'selected' : '' ?>>Acumulado del ciclo (E1–E4 + Vacantes)</option>
                    <?php foreach ($sumativosCiclo as $sc): ?>
                        <option value="<?= (int) $sc['id_sumativo'] ?>" <?= $idSumativoSel === (int) $sc['id_sumativo'] ? 'selected' : '' ?>>
                            E<?= (int) $sc['numero_examen'] ?> (<?= number_format((float) $sc['peso_porcentaje'], 0) ?>%) — <?= esc($sc['nombre']) ?><?= (int) $sc['publicado'] === 1 ? '' : ' [Borrador]' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Bloque Académico</label>
                <select name="bloque" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">-- Todos los Bloques --</option>
                    <?php foreach ($bloques as $blq): ?>
                        <option value="<?= $blq['id_bloque'] ?>" <?= $id_bloque_sel === (int) $blq['id_bloque'] ? 'selected' : '' ?>>
                            <?= esc($blq['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Escuela Profesional</label>
                <select name="carrera" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">-- Todas las Carreras --</option>
                    <?php foreach ($carreras_info as $idC => $car): ?>
                        <?php if ($id_bloque_sel === 0 || (int) $car['id_bloque'] === $id_bloque_sel): ?>
                            <option value="<?= $idC ?>" <?= $id_carrera_sel === $idC ? 'selected' : '' ?>>
                                <?= esc($car['nombre']) ?><?= !$esIndividual ? ' (Vac. ' . (int) ($vacantes_restante[$idC] ?? 0) . '/' . (int) ($vacantes_inicial[$idC] ?? 30) . ')' : '' ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-semibold">Filtrar</button>
                <a href="<?= base_url('admin/sumativos/merito/' . $ciclo['id_ciclo'] . ($esIndividual ? '?sumativo=' . $idSumativoSel : '')) ?>" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            </div>
        </div>
    </form>

    <?php if ($esIndividual): ?>
        <!-- TABLA MODO EXAMEN INDIVIDUAL -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>
                    <i class="bi bi-bar-chart-line text-primary me-2"></i>
                    Resultados E<?= (int) $sumativo_actual['numero_examen'] ?> (<?= count($filas_individual) ?> mostrados)
                </span>
                <span class="badge bg-light text-dark border">
                    <?= $id_bloque_sel > 0 ? 'Ordenado por Bloque ' . $id_bloque_sel : 'Ordenado por bloque de 1ra opción' ?>
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">#</th>
                            <th>DNI</th>
                            <th>Estudiante</th>
                            <th class="text-center">Asistencia</th>
                            <th>Mat / Cie / Let / Apt</th>
                            <th class="text-end <?= $id_bloque_sel === 1 ? 'text-primary' : '' ?>">Bloque I</th>
                            <th class="text-end <?= $id_bloque_sel === 2 ? 'text-primary' : '' ?>">Bloque II</th>
                            <th class="text-end <?= $id_bloque_sel === 3 ? 'text-primary' : '' ?>">Bloque III</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($filas_individual)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No hay postulantes que coincidan con el filtro seleccionado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($filas_individual as $fi):
                                $p = $fi['preguntas'];
                            ?>
                                <tr>
                                    <td class="text-center fw-bold tnum"><?= (int) $fi['puesto'] ?></td>
                                    <td class="fw-semibold text-nowrap tnum"><?= esc($fi['dni']) ?></td>
                                    <td>
                                        <div class="fw-bold"><?= esc($fi['nombre_completo']) ?></div>
                                        <small class="text-muted"><?= esc($fi['aula_nombre']) ?> · <?= esc($fi['grupo_nombre']) ?> · <?= esc($fi['carrera_1_nombre']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($fi['asistio'] === 1): ?>
                                            <span class="badge bg-success">Asistió</span>
                                        <?php elseif ($fi['asistio'] === 0): ?>
                                            <span class="badge bg-danger">Ausente</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Sin nota</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap tnum">
                                        <?php if ($fi['asistio'] === 1 && $p): ?>
                                            <span class="badge bg-light text-dark border" title="Matemática (30)">M: <?= $p['mat']['b'] ?>B/<?= $p['mat']['m'] ?>M</span>
                                            <span class="badge bg-light text-dark border" title="Ciencias (20)">C: <?= $p['cie']['b'] ?>B/<?= $p['cie']['m'] ?>M</span>
                                            <span class="badge bg-light text-dark border" title="Letras (20)">L: <?= $p['let']['b'] ?>B/<?= $p['let']['m'] ?>M</span>
                                            <span class="badge bg-light text-dark border" title="Aptitud (30)">A: <?= $p['apt']['b'] ?>B/<?= $p['apt']['m'] ?>M</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum <?= ($id_bloque_sel === 1 || ($id_bloque_sel === 0 && $fi['id_bloque'] === 1)) ? 'fw-bold text-primary' : '' ?>">
                                        <?= $fi['asistio'] === 1 ? number_format($fi['bloque_1'], 2) : '0.00' ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum <?= ($id_bloque_sel === 2 || ($id_bloque_sel === 0 && $fi['id_bloque'] === 2)) ? 'fw-bold text-primary' : '' ?>">
                                        <?= $fi['asistio'] === 1 ? number_format($fi['bloque_2'], 2) : '0.00' ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum <?= ($id_bloque_sel === 3 || ($id_bloque_sel === 0 && $fi['id_bloque'] === 3)) ? 'fw-bold text-primary' : '' ?>">
                                        <?= $fi['asistio'] === 1 ? number_format($fi['bloque_3'], 2) : '0.00' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php else: ?>
        <!-- TABLA OFICIAL DEL CUADRO DE MÉRITO ACUMULADO -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-list-ol text-primary me-2"></i>Resultados Ordenados por Nota Final (<?= count($filas) ?> mostrados)</span>
                <span class="badge bg-light text-dark border"><?= count($evaluaciones) ?> examen(es) publicados</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th class="text-center">#</th>
                            <th>Postulante</th>
                            <th>Bloque / Sección</th>
                            <th>Opciones de Carrera</th>
                            <th class="text-end">E1 (10%)</th>
                            <th class="text-end">E2 (20%)</th>
                            <th class="text-end">E3 (30%)</th>
                            <th class="text-end">E4 (40%)</th>
                            <th class="text-end">Nota Final</th>
                            <th>Resultado / Ingreso</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($filas)): ?>
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">No hay postulantes que coincidan con el filtro seleccionado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($filas as $f): ?>
                                <?php
                                    $badgeEstado = match ($f['estado_ingreso']) {
                                        'INGRESÓ (1ra Opción)' => 'bg-success',
                                        'INGRESÓ (2da Opción)' => 'bg-info text-dark',
                                        default                => 'bg-secondary',
                                    };
                                ?>
                                <tr>
                                    <td class="text-center fw-bold tnum"><?= (int) $f['puesto_general'] ?></td>
                                    <td>
                                        <div class="fw-bold"><?= esc($f['nombre_completo']) ?></div>
                                        <small class="text-muted tnum">DNI: <?= esc($f['dni']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($f['aula_nombre']) ?></div>
                                        <small class="text-muted"><?= esc($f['grupo_nombre']) ?> · <?= esc($f['bloque_nombre']) ?></small>
                                    </td>
                                    <td>
                                        <div><strong>1ra:</strong> <?= esc($f['carrera_1_nombre']) ?></div>
                                        <?php if (!empty($f['carrera_2_nombre'])): ?>
                                            <small class="text-muted"><strong>2da:</strong> <?= esc($f['carrera_2_nombre']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <?= $f['e1_asistio'] === 0 ? '<span class="badge bg-danger-subtle text-danger">Aus. 0.00</span>' : number_format($f['e1'], 2) ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <?= $f['e2_asistio'] === 0 ? '<span class="badge bg-danger-subtle text-danger">Aus. 0.00</span>' : number_format($f['e2'], 2) ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <?= $f['e3_asistio'] === 0 ? '<span class="badge bg-danger-subtle text-danger">Aus. 0.00</span>' : number_format($f['e3'], 2) ?>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <?= $f['e4_asistio'] === 0 ? '<span class="badge bg-danger-subtle text-danger">Aus. 0.00</span>' : number_format($f['e4'], 2) ?>
                                    </td>
                                    <td class="text-end fw-bold fs-6 text-primary text-nowrap tnum">
                                        <?= number_format($f['nf'], 2) ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $badgeEstado ?>"><?= esc($f['estado_ingreso']) ?></span>
                                        <?php if (!empty($f['carrera_ingreso_nombre'])): ?>
                                            <div class="small fw-semibold text-dark mt-1"><?= esc($f['carrera_ingreso_nombre']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
