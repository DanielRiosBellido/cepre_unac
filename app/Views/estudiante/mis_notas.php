<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Puntajes | Aula Virtual CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body class="portal-estudiante bg-light">

<?= view('estudiante/partials/navbar', ['activo' => 'notas']) ?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 text-balance"><i class="bi bi-bar-chart-line-fill text-primary me-2"></i>Historial de Puntajes y Evaluaciones</h4>
            <small class="text-muted">Seguimiento de ingreso directo (sumativos) y prácticas semanales por curso</small>
        </div>
        <a href="<?= base_url('estudiante/simulador') ?>" class="btn btn-apple-tinted btn-sm btn-mobile-touch w-100 w-sm-auto">
            <i class="bi bi-calculator me-1"></i>Usar mis notas en el Simulador <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?= view('estudiante/partials/ciclo_banner', [
        'matricula'    => $matricula ?? null,
        'matriculas'   => $matriculas ?? [],
        'solo_lectura' => !empty($solo_lectura),
    ]) ?>

    <!-- SECCIÓN SUPERIOR DESTACADA: MI PROGRESO DE INGRESO DIRECTO -->
    <?php if (!empty($progreso_sumativo)): ?>
        <?php
            $ps = $progreso_sumativo;
            $badgeIng = match ($ps['estado_ingreso']) {
                'INGRESÓ (1ra Opción)' => 'bg-success',
                'INGRESÓ (2da Opción)' => 'bg-info text-dark',
                default                => 'bg-secondary',
            };
        ?>
        <div class="card border-0 shadow-sm border-start border-4 border-primary mb-4">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="min-w-0">
                    <h5 class="fw-bold mb-0 text-balance">
                        <i class="bi bi-trophy-fill text-warning me-2"></i>Mi Progreso de Ingreso Directo (Exámenes Sumativos)
                    </h5>
                    <small class="text-muted"><?= esc($ps['ciclo_nombre']) ?> · Fórmula NF = 0.10(E1) + 0.20(E2) + 0.30(E3) + 0.40(E4)</small>
                </div>
                <span class="badge <?= $badgeIng ?> px-3 py-2 text-wrap text-start" style="font-size: 0.80rem;">
                    Proyección actual: <?= esc($ps['estado_ingreso']) ?>
                </span>
            </div>
            <div class="card-body">
                <!-- Resumen Nota Final y Posición Referencial -->
                <?php
                    $idBloqueMeta = (int) ($ps['id_bloque_meta'] ?? 1);
                    $nfPorBloque  = $ps['nf_por_bloque'] ?? [1 => $ps['nf'], 2 => $ps['nf'], 3 => $ps['nf']];
                    $etiquetasBlq = [1 => 'Bloque I', 2 => 'Bloque II', 3 => 'Bloque III'];
                ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <div class="p-3 rounded bg-primary-subtle border border-primary-subtle h-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                <small class="text-primary fw-bold text-uppercase" style="font-size: 0.72rem;">
                                    Nota Final Acumulada (<?= (int) $ps['peso_evaluado'] ?>%)
                                </small>
                                <span class="badge bg-primary"><?= esc($etiquetasBlq[$idBloqueMeta] ?? 'Bloque I') ?></span>
                            </div>
                            <div class="display-6 fw-bold text-primary mb-0 tnum"><?= number_format((float) $ps['nf'], 2) ?></div>
                            <small class="text-muted d-block">Puesto general en el ciclo: <strong>#<?= (int) $ps['puesto_general'] ?></strong> de <?= (int) $ps['total_ciclo'] ?></small>
                            <div class="d-flex flex-wrap gap-1 mt-2">
                                <?php foreach ([1, 2, 3] as $bId): ?>
                                    <span class="badge <?= $bId === $idBloqueMeta ? 'bg-primary' : 'bg-light text-muted border' ?> tnum" style="font-size: 0.69rem;">
                                        B<?= $bId ?>: <?= number_format((float) ($nfPorBloque[$bId] ?? 0), 2) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded bg-light border h-100">
                            <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.72rem;">1ra Opción de Carrera</small>
                            <div class="fw-bold text-dark"><?= esc($ps['carrera_1_nombre']) ?></div>
                            <?php if (!empty($ps['puesto_carrera_1'])): ?>
                                <div class="small text-success fw-semibold mt-1">
                                    Puesto #<?= (int) $ps['puesto_carrera_1'] ?> de <?= (int) $ps['total_postulantes_c1'] ?> postulantes
                                    (<?= (int) $ps['vacantes_c1'] ?> vacantes)
                                </div>
                            <?php else: ?>
                                <small class="text-muted">Sin carrera objetivo definida</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded bg-light border h-100">
                            <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.72rem;">2da Opción (Mismo Bloque)</small>
                            <?php if (!empty($ps['carrera_2_nombre'])): ?>
                                <div class="fw-bold text-dark"><?= esc($ps['carrera_2_nombre']) ?></div>
                                <div class="small text-primary fw-semibold mt-1">
                                    Puesto #<?= (int) ($ps['puesto_carrera_2'] ?? 0) ?> de <?= (int) ($ps['total_postulantes_c2'] ?? 0) ?>
                                    (<?= (int) ($ps['vacantes_c2'] ?? 30) ?> vacantes)
                                </div>
                            <?php else: ?>
                                <div class="text-muted small mt-1">Sin 2da opción registrada</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Tarjetas de los 4 Exámenes Oficiales -->
                <div class="row g-3">
                    <?php foreach ($ps['slots'] as $slot): ?>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <div class="card h-100 border <?= $slot['publicado'] ? 'border-primary-subtle' : 'border-dashed bg-light' ?>">
                                <div class="card-body p-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                        <span class="badge bg-dark">E<?= (int) $slot['numero'] ?> · <?= (int) $slot['peso'] ?>%</span>
                                        <span class="badge <?= $slot['entidad'] === 'ADMISION' ? 'bg-danger' : 'bg-info text-dark' ?>">
                                            <?= esc($slot['entidad']) ?>
                                        </span>
                                    </div>
                                    <div class="fw-bold small text-dark mb-1 text-balance"><?= esc($slot['nombre']) ?></div>

                                    <?php if (!$slot['publicado']): ?>
                                        <div class="text-muted small fst-italic mt-2">Pendiente de publicación</div>
                                    <?php elseif ($slot['puntaje'] === null): ?>
                                        <div class="text-muted small fst-italic mt-2">Sin registro de nota</div>
                                    <?php elseif ($slot['asistio'] === 0): ?>
                                        <div class="fs-4 fw-bold text-danger mb-0">0.00</div>
                                        <span class="badge bg-danger-subtle text-danger">Ausente</span>
                                    <?php else: ?>
                                        <div class="fs-4 fw-bold text-primary mb-1 tnum">
                                            <?= number_format((float) $slot['puntaje'], 2) ?>
                                            <small class="fs-6 fw-normal text-muted">pts</small>
                                        </div>

                                        <?php if (!empty($slot['bloques'])): ?>
                                            <div class="d-flex flex-column gap-1 my-2">
                                                <?php foreach ([1 => 'Bloque I', 2 => 'Bloque II', 3 => 'Bloque III'] as $bNum => $bLbl):
                                                    $esTuBloque = ($bNum === $idBloqueMeta);
                                                ?>
                                                    <div class="d-flex justify-content-between align-items-center px-2 py-1 rounded <?= $esTuBloque ? 'bg-primary-subtle border border-primary-subtle fw-semibold text-primary' : 'surface-2 text-muted' ?>" style="font-size: 0.73rem;">
                                                        <span>
                                                            <?= $bLbl ?><?php if ($esTuBloque): ?> <i class="bi bi-star-fill ms-1" title="Bloque de tu 1ra opción"></i><?php endif; ?>
                                                        </span>
                                                        <span class="tnum"><?= number_format((float) ($slot['bloques'][$bNum] ?? 0), 2) ?></span>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($slot['areas'])): ?>
                                            <div class="text-muted tnum" style="font-size: 0.71rem;">
                                                Mat: <?= number_format($slot['areas']['mat'], 1) ?> ·
                                                Cie: <?= number_format($slot['areas']['cie'], 1) ?> ·
                                                Let: <?= number_format($slot['areas']['let'], 1) ?> ·
                                                Apt: <?= number_format($slot['areas']['apt'], 1) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if (!empty($slot['fecha'])): ?>
                                        <div class="text-muted mt-2" style="font-size: 0.70rem;">
                                            <i class="bi bi-calendar3 me-1"></i><?= esc($slot['fecha']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- SECCIÓN INFERIOR: PRÁCTICAS POR CURSO -->
    <?php if (empty($resultados)): ?>
        <div class="card border-0 shadow-sm text-center py-4">
            <div class="card-body">
                <i class="bi bi-journal-check display-5 text-muted"></i>
                <h6 class="fw-bold mt-2">Aún no has rendido prácticas semanales por curso</h6>
                <p class="text-muted small mb-3">Ingresa a cualquiera de tus 14 cursos y resuelve las prácticas semanales para ver tus puntajes aquí.</p>
                <a href="<?= base_url('estudiante/dashboard') ?>" class="btn btn-primary btn-sm">Ir a mis Cursos</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-bold">Promedio de Puntaje en Prácticas por Curso</div>
            <div class="card-body">
                <canvas id="graficoNotas" style="max-height: 260px;"></canvas>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Detalle de Prácticas Rendidas (<?= count($resultados) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Curso</th>
                            <th>Semana</th>
                            <th>Evaluación</th>
                            <th class="text-center">Buenas / Malas / Blanco</th>
                            <th class="text-end">Puntaje Neto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($resultados as $res): ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime($res['fecha_intento'])) ?></td>
                                <td class="fw-semibold"><?= esc($res['curso_nombre']) ?></td>
                                <td><span class="badge bg-secondary">Sem <?= str_pad((string)$res['numero_semana'], 2, '0', STR_PAD_LEFT) ?></span></td>
                                <td><?= esc($res['examen_titulo']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success"><?= $res['total_correctas'] ?> B</span>
                                    <span class="badge bg-danger-subtle text-danger"><?= $res['total_incorrectas'] ?> M</span>
                                    <span class="badge bg-secondary-subtle text-secondary"><?= $res['total_blanco'] ?> Bl</span>
                                </td>
                                <td class="text-end fw-bold fs-6 text-primary">
                                    <?= number_format((float)$res['puntaje_obtenido'], 2) ?> pts
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <script>
        const ctx = document.getElementById('graficoNotas');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($promediosCurso, 'curso_nombre')) ?>,
                datasets: [{
                    label: 'Puntaje Promedio',
                    data: <?= json_encode(array_map('floatval', array_column($promediosCurso, 'promedio'))) ?>,
                    backgroundColor: '#0d6efd',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
        </script>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
