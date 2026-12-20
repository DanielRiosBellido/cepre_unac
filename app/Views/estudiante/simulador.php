<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulador de Ingreso 2.0 | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .progress-stage { position: relative; padding-top: 34px; padding-bottom: 34px; }
        .progress-track {
            position: relative;
            height: 16px;
            border-radius: 999px;
            box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.14);
            border: 1px solid rgba(0, 0, 0, 0.08);
            overflow: visible;
        }
        .progress-track .bar-fill {
            position: relative;
            height: 100%;
            border-radius: 999px;
            transition: width 0.2s ease, background 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.18);
            z-index: 1;
        }
        .progress-track .bar-dot {
            position: absolute;
            right: -6px;
            top: 50%;
            transform: translateY(-50%);
            width: 14px;
            height: 14px;
            border-radius: 50%;
            border: 2px solid #fff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
            background: inherit;
        }
        .marker-line {
            position: absolute;
            top: -5px;
            bottom: -5px;
            width: 3px;
            z-index: 3;
            border-radius: 3px;
            box-shadow: 0 0 0 2px #fff;
            transform: translateX(-50%);
        }
        .marker-pill {
            position: absolute;
            font-size: 0.69rem;
            font-weight: 700;
            line-height: 1.1;
            padding: 3px 7px;
            border-radius: 999px;
            white-space: nowrap;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.12);
            z-index: 4;
        }
        .marker-pill-min {
            bottom: calc(100% + 7px);
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }
        .marker-pill-min::after {
            content: '';
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 7px;
            background-color: #f59e0b;
        }
        .marker-pill-ref {
            top: calc(100% + 7px);
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #16a34a;
        }
        .marker-pill-ref::before {
            content: '';
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            width: 2px;
            height: 7px;
            background-color: #16a34a;
        }
        .zone-swatch {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 3px;
            vertical-align: middle;
            margin-right: 4px;
        }
        .inp-100-buenas,
        .inp-100-malas {
            -moz-appearance: textfield;
            appearance: textfield;
            text-align: center;
        }
        .inp-100-buenas::-webkit-outer-spin-button,
        .inp-100-buenas::-webkit-inner-spin-button,
        .inp-100-malas::-webkit-outer-spin-button,
        .inp-100-malas::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
    </style>
</head>
<body class="portal-estudiante bg-light">

<?= view('estudiante/partials/navbar', ['activo' => 'simulador']) ?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 text-balance"><i class="bi bi-calculator-fill text-primary me-2"></i>Simulador de Ingreso 2.0 (Cortes Reales UNAC)</h4>
            <small class="text-muted"><?= esc($matricula['ciclo_nombre']) ?> · <?= esc($matricula['bloque_nombre']) ?></small>
        </div>
        <a href="<?= base_url('estudiante/mis-notas') ?>" class="btn btn-apple-tinted btn-sm btn-mobile-touch">
            <i class="bi bi-trophy me-1"></i>Ver Mis Puntajes
        </a>
    </div>

    <?= view('estudiante/partials/ciclo_banner', [
        'matricula'    => $matricula ?? null,
        'matriculas'   => $matriculas ?? [],
        'solo_lectura' => !empty($solo_lectura),
    ]) ?>

    <!-- 2 Pestañas Principales -->
    <ul class="nav nav-tabs mb-4" id="tabsSimulador" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-semibold" id="tab-cepre-btn" data-bs-toggle="tab" data-bs-target="#tab-cepre" type="button" role="tab">
                <i class="bi bi-graph-up-arrow text-primary me-1"></i><span>Proyección CEPRE<span class="d-none d-sm-inline"> (4 Exámenes)</span></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-semibold" id="tab-100p-btn" data-bs-toggle="tab" data-bs-target="#tab-100p" type="button" role="tab">
                <i class="bi bi-ui-checks-grid text-success me-1"></i><span><span class="d-none d-sm-inline">Simulador </span>100 Preguntas<span class="d-none d-md-inline"> (Por Áreas y Cursos)</span></span>
            </button>
        </li>
    </ul>

    <div class="tab-content" id="tabsSimuladorContent">
        <!-- ============================================================== -->
        <!-- TAB 1: PROYECCIÓN CEPRE (4 EXÁMENES)                           -->
        <!-- ============================================================== -->
        <div class="tab-pane fade show active" id="tab-cepre" role="tabpanel">
            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span><i class="bi bi-sliders text-primary me-2"></i>Escenario de Notas (E1 + E2 + E3 + E4)</span>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnReiniciarCepre">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reiniciar
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="cepreSelectCarrera" class="form-label small fw-semibold">Carrera a Proyectar (Corte CEPRE 2026-I)</label>
                                <select id="cepreSelectCarrera" class="form-select form-select-sm"></select>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="small fw-semibold text-muted">Notas parciales (E1 – E3)</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-wrap text-start lh-sm mw-100" id="cepreBadgeBloqueActivo">
                                    <i class="bi bi-layers me-1"></i>Proyectando: <?= esc($matricula['bloque_nombre']) ?>
                                </span>
                            </div>

                            <div class="row g-3 mb-3">
                                <?php
                                    $examenesDef = [
                                        1 => ['label' => '1er Examen (10%)', 'peso' => 0.10],
                                        2 => ['label' => '2do Examen (20%)', 'peso' => 0.20],
                                        3 => ['label' => '3er Examen (30%)', 'peso' => 0.30],
                                    ];
                                    foreach ($examenesDef as $num => $exInfo):
                                        $valReal = $notas_reales[$num] ?? null;
                                ?>
                                    <div class="col-md-4">
                                        <div class="p-2 rounded border bg-light h-100">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <label for="inputE<?= $num ?>" class="form-label small fw-bold mb-0"><?= $exInfo['label'] ?></label>
                                                <span class="badge <?= $valReal !== null ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary' ?>"
                                                      id="badgeE<?= $num ?>" style="font-size: 0.66rem;">
                                                    <?= $valReal !== null ? 'Nota real' : 'Simulado' ?>
                                                </span>
                                            </div>
                                            <input type="number" id="inputE<?= $num ?>" class="form-control form-control-sm fw-bold text-primary input-cepre-nota"
                                                   min="0" max="100" step="0.01"
                                                   data-real="<?= $valReal !== null ? number_format($valReal, 2, '.', '') : '0.00' ?>"
                                                   data-tiene-real="<?= $valReal !== null ? '1' : '0' ?>"
                                                   value="<?= $valReal !== null ? number_format($valReal, 2, '.', '') : '0.00' ?>">
                                            <small class="text-muted d-block mt-1" id="aporteE<?= $num ?>" style="font-size: 0.72rem;">Aporte: 0.00 pts</small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Slider Interactivo del 4to Examen (40%) -->
                            <div class="p-3 rounded border border-primary-subtle bg-primary-subtle">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div>
                                        <label for="sliderE4" class="fw-bold text-primary mb-0">
                                            <i class="bi bi-magic me-1"></i>4to Examen Final — Admisión (40%)
                                        </label>
                                        <div class="small text-muted">Mueve el deslizador para simular tu puntaje en el examen final</div>
                                    </div>
                                    <div class="input-group input-group-sm" style="width: 135px;">
                                        <input type="number" id="inputE4" class="form-control fw-bold text-center text-primary"
                                               min="0" max="100" step="0.5"
                                               data-real="<?= $notas_reales[4] !== null ? number_format($notas_reales[4], 2, '.', '') : '50.00' ?>"
                                               value="<?= $notas_reales[4] !== null ? number_format($notas_reales[4], 2, '.', '') : '50.00' ?>">
                                        <span class="input-group-text">pts</span>
                                    </div>
                                </div>
                                <input type="range" class="form-range" id="sliderE4" min="0" max="100" step="0.5"
                                       value="<?= $notas_reales[4] !== null ? number_format($notas_reales[4], 2, '.', '') : '50.00' ?>">
                                <div class="d-flex justify-content-between small text-muted" style="font-size: 0.72rem;">
                                    <span>0 pts</span>
                                    <span>25 pts</span>
                                    <span>50 pts</span>
                                    <span>75 pts</span>
                                    <span>100 pts</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Resultado Tab 1 -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small fw-bold text-uppercase text-muted">Nota Final Proyectada</span>
                                    <span class="badge px-2 py-1" id="cepreBadgeEstado">EN ESPERA</span>
                                </div>
                                <div class="display-4 fw-bold text-primary mb-3" id="cepreNotaFinal">0.00</div>

                                <div class="row g-2 mb-4">
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-light border h-100">
                                            <small class="text-muted d-block" style="font-size: 0.72rem;">Acumulado Actual (60%)</small>
                                            <div class="fw-bold fs-5 text-dark" id="cepreAcumulado">0.00 <small class="fs-6 text-muted fw-normal">/ 60</small></div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-light border h-100">
                                            <small class="text-muted d-block" style="font-size: 0.72rem;">Necesario en E4 (40%)</small>
                                            <div class="small fw-semibold">Mín: <span class="text-warning-emphasis" id="cepreNecMin">0.00</span></div>
                                            <div class="small fw-semibold">Ref: <span class="text-success" id="cepreNecRef">0.00</span></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Barra con marcadores 0 -> Mínimo -> Referencial -->
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small fw-semibold mb-1">
                                        <span>Progreso (0 a 100 pts)</span>
                                        <span class="text-muted" id="cepreCortesTexto">Mín: 0.00 | Ref: 0.00</span>
                                    </div>
                                    <div class="progress-stage">
                                        <div class="progress-track" id="cepreTrack">
                                            <div id="cepreBarFill" class="bar-fill" style="width: 0%;">
                                                <span class="bar-dot d-none" id="cepreBarDot"></span>
                                            </div>
                                            <div id="cepreMarkerMin" class="marker-line" style="left: 30%; background-color: #f59e0b;">
                                                <span class="marker-pill marker-pill-min" id="cepreMarkerMinLbl" style="left: 50%; transform: translateX(-50%);">Mín</span>
                                            </div>
                                            <div id="cepreMarkerRef" class="marker-line" style="left: 35%; background-color: #16a34a;">
                                                <span class="marker-pill marker-pill-ref" id="cepreMarkerRefLbl" style="left: 50%; transform: translateX(-50%);">Ref</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap justify-content-between gap-2 text-muted" style="font-size: 0.71rem;">
                                        <span><span class="zone-swatch" style="background:#fee2e2;border:1px solid #fca5a5;"></span>&lt; Mínimo</span>
                                        <span><span class="zone-swatch" style="background:#fef3c7;border:1px solid #fcd34d;"></span>Competitivo (Mín–Ref)</span>
                                        <span><span class="zone-swatch" style="background:#dcfce7;border:1px solid #86efac;"></span>Zona Segura (&ge; Ref)</span>
                                    </div>
                                </div>

                                <div id="cepreDiagnostico" class="alert alert-secondary small mb-0"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================== -->
        <!-- TAB 2: SIMULADOR 100 PREGUNTAS (POR ÁREAS Y CURSOS)            -->
        <!-- ============================================================== -->
        <div class="tab-pane fade" id="tab-100p" role="tabpanel">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body py-3">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-4">
                            <label for="simBloque" class="form-label small fw-semibold">Bloque Académico</label>
                            <select id="simBloque" class="form-select form-select-sm">
                                <?php foreach ($bloques as $b): ?>
                                    <option value="<?= (int) $b['id_bloque'] ?>" <?= (int) $matricula['id_bloque'] === (int) $b['id_bloque'] ? 'selected' : '' ?>>
                                        <?= esc($b['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label for="simCarrera100" class="form-label small fw-semibold">Carrera Profesional</label>
                            <select id="simCarrera100" class="form-select form-select-sm"></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold d-block">Metas de Corte</label>
                            <div class="btn-group btn-group-sm w-100" id="switchModalidad100">
                                <button type="button" class="btn btn-outline-primary active fw-semibold" data-mod="CEPRE">CEPRE</button>
                                <button type="button" class="btn btn-outline-dark fw-semibold" data-mod="GENERAL">Examen General</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Tabla de 13 Cursos Oficiales -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-white py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="chkDescuentoMalas" checked>
                                <label class="form-check-label small fw-semibold" for="chkDescuentoMalas">
                                    Aplicar descuento por malas (-25%)
                                </label>
                            </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-outline-warning text-dark btn-sm fw-semibold btn-mobile-touch" id="btnSugerirMin">
                                        <i class="bi bi-lightbulb me-1"></i>Sugerir para Mínimo
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" id="btnSugerirRef">
                                        <i class="bi bi-stars me-1"></i>Sugerir para Referencial
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-mobile-touch" id="btnReiniciar100">
                                        Reiniciar
                                    </button>
                                </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 small" id="tabla100Preguntas">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Área / Curso</th>
                                        <th class="text-center">Preg.</th>
                                        <th class="text-center">Buenas (+)</th>
                                        <th class="text-center">Malas (-)</th>
                                        <th class="text-center">Blanco</th>
                                        <th class="text-end pe-3">Pts</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody100Preguntas"></tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Panel Resultado Tab 2 -->
                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm sticky-lg-top" style="top: 72px;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold text-uppercase text-muted">Puntaje Proyectado</span>
                                <span class="badge px-2 py-1" id="badgeEstado100">EN ESPERA</span>
                            </div>
                            <div class="display-5 fw-bold text-primary mb-1" id="total100">0.00</div>
                            <div class="small text-muted mb-3" id="resumen100">0 buenas · 0 malas · 100 en blanco</div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between small fw-semibold mb-1">
                                    <span>Meta (<span id="lblMod100">CEPRE</span>)</span>
                                    <span class="text-muted" id="cortesTexto100">Mín: 0.00 | Ref: 0.00</span>
                                </div>
                                <div class="progress-stage">
                                    <div class="progress-track" id="track100">
                                        <div id="barFill100" class="bar-fill" style="width: 0%;">
                                            <span class="bar-dot d-none" id="barDot100"></span>
                                        </div>
                                        <div id="markerMin100" class="marker-line" style="left: 30%; background-color: #f59e0b;">
                                            <span class="marker-pill marker-pill-min" id="markerMin100Lbl" style="left: 50%; transform: translateX(-50%);">Mín</span>
                                        </div>
                                        <div id="markerRef100" class="marker-line" style="left: 35%; background-color: #16a34a;">
                                            <span class="marker-pill marker-pill-ref" id="markerRef100Lbl" style="left: 50%; transform: translateX(-50%);">Ref</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between gap-2 text-muted" style="font-size: 0.71rem;">
                                    <span><span class="zone-swatch" style="background:#fee2e2;border:1px solid #fca5a5;"></span>&lt; Mínimo</span>
                                    <span><span class="zone-swatch" style="background:#fef3c7;border:1px solid #fcd34d;"></span>Competitivo (Mín–Ref)</span>
                                    <span><span class="zone-swatch" style="background:#dcfce7;border:1px solid #86efac;"></span>Zona Segura (&ge; Ref)</span>
                                </div>
                            </div>

                            <div class="border rounded p-2 bg-light mb-3 small" id="desgloseAreas100"></div>
                            <div class="alert alert-secondary small mb-0" id="diagnostico100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const CARRERAS_DATA = <?= json_encode(array_map(static function ($c) {
    return [
        'id_carrera'  => (int) $c['id_carrera'],
        'id_bloque'   => (int) $c['id_bloque'],
        'bloque'      => $c['bloque_nombre'],
        'nombre'      => $c['nombre'],
        'cepre_min'   => (float) $c['puntaje_minimo_historico'],
        'cepre_ref'   => (float) $c['puntaje_referencial'],
        'gen_min'     => (float) $c['puntaje_minimo_general'],
        'gen_ref'     => (float) $c['puntaje_referencial_general'],
    ];
}, $carreras), JSON_UNESCAPED_UNICODE) ?>;

const MATRICULA_CARRERA_1 = <?= (int) ($matricula['id_carrera_objetivo'] ?? 0) ?>;
const MATRICULA_CARRERA_2 = <?= (int) ($matricula['id_carrera_segunda_opcion'] ?? 0) ?>;
const MATRICULA_BLOQUE    = <?= (int) ($matricula['id_bloque'] ?? 1) ?>;
const NOTAS_REALES_POR_BLOQUE = <?= json_encode($notas_reales_por_bloque ?? [], JSON_UNESCAPED_UNICODE) ?>;

function actualizarBarraProgreso(cfg) {
    const score  = Math.max(0, Math.min(100, cfg.score));
    const minPct = Math.max(0, Math.min(98, cfg.min));
    const refPct = Math.max(minPct, Math.min(100, cfg.ref));

    cfg.track.style.background = `linear-gradient(to right, #fee2e2 0%, #fee2e2 ${minPct}%, #fef3c7 ${minPct}%, #fef3c7 ${refPct}%, #dcfce7 ${refPct}%, #dcfce7 100%)`;

    cfg.fill.style.width = `${score}%`;
    if (score > 0.5) {
        cfg.dot.classList.remove('d-none');
    } else {
        cfg.dot.classList.add('d-none');
    }

    if (cfg.score >= cfg.ref) {
        cfg.fill.style.background = 'linear-gradient(90deg, #22c55e, #16a34a)';
        cfg.dot.style.backgroundColor = '#16a34a';
    } else if (cfg.score >= cfg.min) {
        cfg.fill.style.background = 'linear-gradient(90deg, #fbbf24, #d97706)';
        cfg.dot.style.backgroundColor = '#d97706';
    } else {
        cfg.fill.style.background = 'linear-gradient(90deg, #94a3b8, #64748b)';
        cfg.dot.style.backgroundColor = '#64748b';
    }

    const clampLine = p => Math.max(1.5, Math.min(98.5, p));
    const alignPill = (lbl, pct) => {
        if (pct < 12) {
            lbl.style.left = '0';
            lbl.style.transform = 'translateX(-12%)';
        } else if (pct > 88) {
            lbl.style.left = '50%';
            lbl.style.transform = 'translateX(-85%)';
        } else {
            lbl.style.left = '50%';
            lbl.style.transform = 'translateX(-50%)';
        }
    };

    const mMin = clampLine(minPct);
    const mRef = clampLine(refPct);
    cfg.markerMin.style.left = `${mMin}%`;
    cfg.markerRef.style.left = `${mRef}%`;
    cfg.lblMin.textContent = `Mín ${cfg.min.toFixed(1)}`;
    cfg.lblRef.textContent = `Ref ${cfg.ref.toFixed(1)}`;
    alignPill(cfg.lblMin, mMin);
    alignPill(cfg.lblRef, mRef);
}

// ============================================================================
// TAB 1: PROYECCIÓN CEPRE (4 EXÁMENES)
// ============================================================================
(function initTabCepre() {
    const selCarrera = document.getElementById('cepreSelectCarrera');
    const porBloque  = {};
    CARRERAS_DATA.forEach(c => {
        if (!porBloque[c.bloque]) porBloque[c.bloque] = [];
        porBloque[c.bloque].push(c);
    });

    Object.entries(porBloque).forEach(([blq, lista]) => {
        const og = document.createElement('optgroup');
        og.label = blq;
        lista.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id_carrera;
            let tag = '';
            if (c.id_carrera === MATRICULA_CARRERA_1) tag = ' ★ 1ra Opción';
            else if (c.id_carrera === MATRICULA_CARRERA_2) tag = ' ☆ 2da Opción';
            opt.textContent = `${c.nombre}${tag} (Mín: ${c.cepre_min.toFixed(2)} | Ref: ${c.cepre_ref.toFixed(2)})`;
            if (c.id_carrera === MATRICULA_CARRERA_1) opt.selected = true;
            og.appendChild(opt);
        });
        selCarrera.appendChild(og);
    });

    const inputE1  = document.getElementById('inputE1');
    const inputE2  = document.getElementById('inputE2');
    const inputE3  = document.getElementById('inputE3');
    const inputE4  = document.getElementById('inputE4');
    const sliderE4 = document.getElementById('sliderE4');

    function clampNota(el) {
        let v = parseFloat(el.value);
        if (isNaN(v)) v = 0;
        v = Math.max(0, Math.min(100, v));
        return v;
    }

    function actualizarEtiquetaReal(num, el) {
        const badge = document.getElementById('badgeE' + num);
        if (!badge) return;
        const esReal = el.dataset.tieneReal === '1' && Math.abs(parseFloat(el.value) - parseFloat(el.dataset.real)) < 0.01;
        badge.className = esReal
            ? 'badge bg-success-subtle text-success border border-success-subtle'
            : 'badge bg-secondary-subtle text-secondary';
        badge.textContent = esReal ? 'Nota real' : 'Simulado';
    }

    function formatNecesaria(req) {
        if (req <= 0) return '0.00 (Ya superado)';
        if (req > 100) return `${req.toFixed(2)} (>100)`;
        return `${req.toFixed(2)} pts`;
    }

    function recalcularCepre() {
        const e1 = clampNota(inputE1);
        const e2 = clampNota(inputE2);
        const e3 = clampNota(inputE3);
        const e4 = clampNota(inputE4);

        actualizarEtiquetaReal(1, inputE1);
        actualizarEtiquetaReal(2, inputE2);
        actualizarEtiquetaReal(3, inputE3);

        document.getElementById('aporteE1').textContent = `Aporte: ${(e1 * 0.10).toFixed(2)} pts`;
        document.getElementById('aporteE2').textContent = `Aporte: ${(e2 * 0.20).toFixed(2)} pts`;
        document.getElementById('aporteE3').textContent = `Aporte: ${(e3 * 0.30).toFixed(2)} pts`;

        const acum = (e1 * 0.10) + (e2 * 0.20) + (e3 * 0.30);
        const nf   = acum + (e4 * 0.40);

        const car = CARRERAS_DATA.find(c => c.id_carrera === parseInt(selCarrera.value, 10)) || CARRERAS_DATA[0];
        const min = car.cepre_min;
        const ref = car.cepre_ref;

        const badgeBloque = document.getElementById('cepreBadgeBloqueActivo');
        if (badgeBloque && car) {
            const esBloquePropio = (car.id_bloque === MATRICULA_BLOQUE);
            badgeBloque.className = esBloquePropio
                ? 'badge bg-primary-subtle text-primary border border-primary-subtle text-wrap text-start lh-sm mw-100'
                : 'badge bg-info-subtle text-info-emphasis border border-info-subtle text-wrap text-start lh-sm mw-100';
            badgeBloque.innerHTML = `<i class="bi bi-layers me-1"></i>Proyectando: ${car.bloque}`;
        }

        const necMin = (min - acum) / 0.40;
        const necRef = (ref - acum) / 0.40;

        document.getElementById('cepreNotaFinal').textContent = nf.toFixed(2);
        document.getElementById('cepreAcumulado').innerHTML = `${acum.toFixed(2)} <small class="fs-6 text-muted fw-normal">/ 60</small>`;
        document.getElementById('cepreNecMin').textContent = formatNecesaria(necMin);
        document.getElementById('cepreNecRef').textContent = formatNecesaria(necRef);
        document.getElementById('cepreCortesTexto').textContent = `Mín: ${min.toFixed(2)} | Ref: ${ref.toFixed(2)}`;

        const badge = document.getElementById('cepreBadgeEstado');
        const diag  = document.getElementById('cepreDiagnostico');

        actualizarBarraProgreso({
            score: nf,
            min,
            ref,
            track: document.getElementById('cepreTrack'),
            fill: document.getElementById('cepreBarFill'),
            dot: document.getElementById('cepreBarDot'),
            markerMin: document.getElementById('cepreMarkerMin'),
            markerRef: document.getElementById('cepreMarkerRef'),
            lblMin: document.getElementById('cepreMarkerMinLbl'),
            lblRef: document.getElementById('cepreMarkerRefLbl'),
        });

        if (nf >= ref) {
            badge.className = 'badge bg-success px-2 py-1';
            badge.textContent = 'ZONA SEGURA';
            diag.className = 'alert alert-success small mb-0';
            diag.innerHTML = `<i class="bi bi-shield-check me-1"></i>Superas el puntaje referencial de <strong>${car.nombre}</strong> por <strong>+${(nf - ref).toFixed(2)} pts</strong>.`;
        } else if (nf >= min) {
            badge.className = 'badge bg-warning text-dark px-2 py-1';
            badge.textContent = 'SOBRE MÍNIMO';
            diag.className = 'alert alert-warning small mb-0';
            diag.innerHTML = `<i class="bi bi-check-circle me-1"></i>Superas el mínimo histórico (+${(nf - min).toFixed(2)} pts). Te faltan <strong>${(ref - nf).toFixed(2)} pts</strong> para zona segura.`;
        } else {
            badge.className = 'badge bg-secondary px-2 py-1';
            badge.textContent = 'EN ESPERA';
            diag.className = 'alert alert-secondary small mb-0';
            diag.innerHTML = `Te faltan <strong>${(min - nf).toFixed(2)} pts</strong> para alcanzar el mínimo de <strong>${car.nombre}</strong> (${min.toFixed(2)}).`;
        }
    }

    function aplicarNotasBloqueSiCorresponde(idBloque) {
        const mapa = NOTAS_REALES_POR_BLOQUE[idBloque] || NOTAS_REALES_POR_BLOQUE[String(idBloque)];
        if (!mapa) return;
        [
            [1, inputE1],
            [2, inputE2],
            [3, inputE3],
        ].forEach(([num, inp]) => {
            const val = mapa[num] ?? mapa[String(num)];
            if (val === null || val === undefined) return;
            const estabaEnReal = inp.dataset.tieneReal === '1' && Math.abs(parseFloat(inp.value) - parseFloat(inp.dataset.real)) < 0.02;
            const nuevoReal = Number(val).toFixed(2);
            inp.dataset.real = nuevoReal;
            inp.dataset.tieneReal = '1';
            if (estabaEnReal) {
                inp.value = nuevoReal;
            }
        });
    }

    [inputE1, inputE2, inputE3].forEach(inp => inp.addEventListener('input', recalcularCepre));
    selCarrera.addEventListener('change', () => {
        const car = CARRERAS_DATA.find(c => c.id_carrera === parseInt(selCarrera.value, 10)) || CARRERAS_DATA[0];
        if (car) aplicarNotasBloqueSiCorresponde(car.id_bloque);
        recalcularCepre();
    });

    sliderE4.addEventListener('input', () => {
        inputE4.value = parseFloat(sliderE4.value).toFixed(2);
        recalcularCepre();
    });
    inputE4.addEventListener('input', () => {
        sliderE4.value = clampNota(inputE4);
        recalcularCepre();
    });

    document.getElementById('btnReiniciarCepre').addEventListener('click', () => {
        [inputE1, inputE2, inputE3, inputE4].forEach(inp => {
            inp.value = inp.dataset.real;
        });
        sliderE4.value = clampNota(inputE4);
        recalcularCepre();
    });

    recalcularCepre();
})();

// ============================================================================
// TAB 2: SIMULADOR 100 PREGUNTAS (POR ÁREAS Y 13 CURSOS OFICIALES)
// ============================================================================
(function initTab100() {
    const AREAS_CURSOS = [
        {
            key: 'mat', nombre: 'Matemática', totalPreg: 30,
            cursos: [
                { id: 'arit', nombre: 'Aritmética', preg: 7 },
                { id: 'alg',  nombre: 'Álgebra', preg: 9 },
                { id: 'geo',  nombre: 'Geometría', preg: 9 },
                { id: 'trig', nombre: 'Trigonometría', preg: 5 },
            ],
        },
        {
            key: 'cien', nombre: 'Ciencias', totalPreg: 20,
            cursos: [
                { id: 'fis', nombre: 'Física', preg: 7 },
                { id: 'qui', nombre: 'Química', preg: 7 },
                { id: 'bio', nombre: 'Biología', preg: 6 },
            ],
        },
        {
            key: 'let', nombre: 'Letras', totalPreg: 20,
            cursos: [
                { id: 'leng', nombre: 'Lenguaje y Literatura', preg: 9 },
                { id: 'geoe', nombre: 'Geografía y Economía', preg: 6 },
                { id: 'hist', nombre: 'Historia', preg: 5 },
            ],
        },
        {
            key: 'apt', nombre: 'Aptitud Académica', totalPreg: 30,
            cursos: [
                { id: 'rm',  nombre: 'Raz. Matemático', preg: 10 },
                { id: 'cv',  nombre: 'Com. Verbal y Escrita', preg: 10 },
                { id: 'val', nombre: 'Valores', preg: 10 },
            ],
        },
    ];

    const PESOS_BLOQUE = {
        1: { mat: 40 / 30, cien: 20 / 20, let: 20 / 20, apt: 20 / 30 },
        2: { mat: 20 / 30, cien: 20 / 20, let: 40 / 20, apt: 20 / 30 },
        3: { mat: 20 / 30, cien: 30 / 20, let: 30 / 20, apt: 20 / 30 },
    };

    const MAX_BLOQUE = {
        1: { mat: 40, cien: 20, let: 20, apt: 20 },
        2: { mat: 20, cien: 20, let: 40, apt: 20 },
        3: { mat: 20, cien: 30, let: 30, apt: 20 },
    };

    let modalidad100 = 'CEPRE';
    const estadoCursos = {};
    AREAS_CURSOS.forEach(a => a.cursos.forEach(c => { estadoCursos[c.id] = { buenas: 0, malas: 0 }; }));

    const selBloque   = document.getElementById('simBloque');
    const selCarrera  = document.getElementById('simCarrera100');
    const tbody       = document.getElementById('tbody100Preguntas');
    const chkDescuento = document.getElementById('chkDescuentoMalas');

    function prioridadArea(bloqueId, areaKey) {
        const w = PESOS_BLOQUE[bloqueId][areaKey];
        if (w > 1.05) return { label: 'ALTA', cls: 'bg-danger', rank: 1 };
        if (w >= 0.95) return { label: 'MEDIA', cls: 'bg-warning text-dark', rank: 2 };
        return { label: 'APOYO', cls: 'bg-secondary', rank: 3 };
    }

    function poblarCarrerasBloque() {
        const idBloque = parseInt(selBloque.value, 10);
        const lista = CARRERAS_DATA.filter(c => c.id_bloque === idBloque);
        const prev = parseInt(selCarrera.value, 10);
        selCarrera.innerHTML = '';

        lista.forEach(c => {
            const opt = document.createElement('option');
            opt.value = c.id_carrera;
            const min = modalidad100 === 'GENERAL' ? c.gen_min : c.cepre_min;
            const ref = modalidad100 === 'GENERAL' ? c.gen_ref : c.cepre_ref;
            opt.textContent = `${c.nombre} (Mín: ${min.toFixed(2)} | Ref: ${ref.toFixed(2)})`;
            if (c.id_carrera === prev || (!prev && c.id_carrera === MATRICULA_CARRERA_1)) {
                opt.selected = true;
            }
            selCarrera.appendChild(opt);
        });
    }

    function renderTabla100() {
        const idBloque = parseInt(selBloque.value, 10);
        tbody.innerHTML = '';

        AREAS_CURSOS.forEach(area => {
            const pri = prioridadArea(idBloque, area.key);
            const w   = PESOS_BLOQUE[idBloque][area.key];
            const trHead = document.createElement('tr');
            trHead.className = 'table-light';
            trHead.innerHTML = `
                <td colspan="6" class="fw-bold py-2">
                    <span class="badge ${pri.cls} me-2">${pri.label}</span>
                    ${area.nombre}
                    <span class="text-muted fw-normal ms-1">(${area.totalPreg} preg. · ${w.toFixed(3)} pts/buena · máx ${MAX_BLOQUE[idBloque][area.key]} pts)</span>
                </td>
            `;
            tbody.appendChild(trHead);

            area.cursos.forEach(cur => {
                const tr = document.createElement('tr');
                tr.dataset.curso = cur.id;
                tr.dataset.area  = area.key;
                tr.dataset.preg  = cur.preg;
                tr.innerHTML = `
                    <td class="ps-3 fw-semibold">${cur.nombre}</td>
                    <td class="text-center"><span class="badge bg-dark">${cur.preg}</span></td>
                    <td class="text-center">
                        <div class="input-group input-group-sm justify-content-center" style="width: 96px; margin: 0 auto;">
                            <button type="button" class="btn btn-outline-secondary px-1 btn-delta" data-campo="buenas" data-delta="-1">-</button>
                            <input type="number" class="form-control text-center fw-bold text-success inp-100-buenas px-1" min="0" max="${cur.preg}" value="${estadoCursos[cur.id].buenas}">
                            <button type="button" class="btn btn-outline-success px-1 btn-delta" data-campo="buenas" data-delta="1">+</button>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="input-group input-group-sm justify-content-center" style="width: 96px; margin: 0 auto;">
                            <button type="button" class="btn btn-outline-secondary px-1 btn-delta" data-campo="malas" data-delta="-1">-</button>
                            <input type="number" class="form-control text-center fw-bold text-danger inp-100-malas px-1" min="0" max="${cur.preg}" value="${estadoCursos[cur.id].malas}">
                            <button type="button" class="btn btn-outline-danger px-1 btn-delta" data-campo="malas" data-delta="1">+</button>
                        </div>
                    </td>
                    <td class="text-center text-muted fw-semibold cell-blanco">${cur.preg}</td>
                    <td class="text-end fw-bold pe-3 cell-subtotal">0.00</td>
                `;
                tbody.appendChild(tr);
            });
        });

        tbody.querySelectorAll('.btn-delta').forEach(btn => {
            btn.addEventListener('click', function() {
                const tr = this.closest('tr');
                const id = tr.dataset.curso;
                const max = parseInt(tr.dataset.preg, 10);
                const campo = this.dataset.campo;
                const delta = parseInt(this.dataset.delta, 10);
                const st = estadoCursos[id];

                if (campo === 'buenas') {
                    st.buenas = Math.max(0, Math.min(max - st.malas, st.buenas + delta));
                } else {
                    st.malas = Math.max(0, Math.min(max - st.buenas, st.malas + delta));
                }
                tr.querySelector('.inp-100-buenas').value = st.buenas;
                tr.querySelector('.inp-100-malas').value  = st.malas;
                recalcular100();
            });
        });

        tbody.querySelectorAll('.inp-100-buenas, .inp-100-malas').forEach(inp => {
            inp.addEventListener('input', function() {
                const tr = this.closest('tr');
                const id = tr.dataset.curso;
                const max = parseInt(tr.dataset.preg, 10);
                const st = estadoCursos[id];

                let b = Math.max(0, Math.min(max, parseInt(tr.querySelector('.inp-100-buenas').value, 10) || 0));
                let m = Math.max(0, Math.min(max - b, parseInt(tr.querySelector('.inp-100-malas').value, 10) || 0));
                st.buenas = b;
                st.malas  = m;
                tr.querySelector('.inp-100-buenas').value = b;
                tr.querySelector('.inp-100-malas').value  = m;
                recalcular100();
            });
        });
    }

    function recalcular100() {
        const idBloque  = parseInt(selBloque.value, 10);
        const aplicarDesc = chkDescuento.checked;
        let totalPts    = 0;
        let totalBuenas = 0;
        let totalMalas  = 0;
        const ptsArea   = { mat: 0, cien: 0, let: 0, apt: 0 };

        tbody.querySelectorAll('tr[data-curso]').forEach(tr => {
            const id   = tr.dataset.curso;
            const area = tr.dataset.area;
            const max  = parseInt(tr.dataset.preg, 10);
            const st   = estadoCursos[id];
            const w    = PESOS_BLOQUE[idBloque][area];
            const blanco = max - st.buenas - st.malas;
            const pts    = (st.buenas * w) - (aplicarDesc ? st.malas * w * 0.25 : 0);

            tr.querySelector('.cell-blanco').textContent   = blanco;
            tr.querySelector('.cell-subtotal').textContent = pts.toFixed(2);

            ptsArea[area] += pts;
            totalPts      += pts;
            totalBuenas   += st.buenas;
            totalMalas    += st.malas;
        });

        const totalBlanco = 100 - totalBuenas - totalMalas;
        const car = CARRERAS_DATA.find(c => c.id_carrera === parseInt(selCarrera.value, 10)) || CARRERAS_DATA[0];
        const min = modalidad100 === 'GENERAL' ? car.gen_min : car.cepre_min;
        const ref = modalidad100 === 'GENERAL' ? car.gen_ref : car.cepre_ref;

        document.getElementById('total100').textContent   = totalPts.toFixed(2);
        document.getElementById('resumen100').textContent = `${totalBuenas} buenas · ${totalMalas} malas · ${totalBlanco} en blanco`;
        document.getElementById('lblMod100').textContent  = modalidad100 === 'GENERAL' ? 'General' : 'CEPRE';
        document.getElementById('cortesTexto100').textContent = `Mín: ${min.toFixed(2)} | Ref: ${ref.toFixed(2)}`;

        const desgloseHtml = AREAS_CURSOS.map(a =>
            `<div class="d-flex justify-content-between">
                <span>${a.nombre}</span>
                <strong>${ptsArea[a.key].toFixed(2)} / ${MAX_BLOQUE[idBloque][a.key]} pts</strong>
             </div>`
        ).join('');
        document.getElementById('desgloseAreas100').innerHTML = desgloseHtml;

        const badge = document.getElementById('badgeEstado100');
        const diag  = document.getElementById('diagnostico100');

        actualizarBarraProgreso({
            score: totalPts,
            min,
            ref,
            track: document.getElementById('track100'),
            fill: document.getElementById('barFill100'),
            dot: document.getElementById('barDot100'),
            markerMin: document.getElementById('markerMin100'),
            markerRef: document.getElementById('markerRef100'),
            lblMin: document.getElementById('markerMin100Lbl'),
            lblRef: document.getElementById('markerRef100Lbl'),
        });

        if (totalPts >= ref) {
            badge.className = 'badge bg-success px-2 py-1';
            badge.textContent = 'ZONA SEGURA';
            diag.className = 'alert alert-success small mb-0';
            diag.innerHTML = `<i class="bi bi-shield-check me-1"></i>Superas el puntaje referencial de <strong>${car.nombre}</strong> (+${(totalPts - ref).toFixed(2)} pts).`;
        } else if (totalPts >= min) {
            badge.className = 'badge bg-warning text-dark px-2 py-1';
            badge.textContent = 'SOBRE MÍNIMO';
            diag.className = 'alert alert-warning small mb-0';
            diag.innerHTML = `<i class="bi bi-check-circle me-1"></i>Sobre el mínimo (+${(totalPts - min).toFixed(2)} pts). Faltan <strong>${(ref - totalPts).toFixed(2)} pts</strong> para zona segura.`;
        } else {
            badge.className = 'badge bg-secondary px-2 py-1';
            badge.textContent = 'EN ESPERA';
            diag.className = 'alert alert-secondary small mb-0';
            diag.innerHTML = `Te faltan <strong>${(min - totalPts).toFixed(2)} pts</strong> para el mínimo (${min.toFixed(2)}) de <strong>${car.nombre}</strong>.`;
        }
    }

    function sugerirMeta(usarReferencial) {
        const idBloque = parseInt(selBloque.value, 10);
        const car = CARRERAS_DATA.find(c => c.id_carrera === parseInt(selCarrera.value, 10)) || CARRERAS_DATA[0];
        const meta = usarReferencial
            ? (modalidad100 === 'GENERAL' ? car.gen_ref : car.cepre_ref)
            : (modalidad100 === 'GENERAL' ? car.gen_min : car.cepre_min);

        AREAS_CURSOS.forEach(a => a.cursos.forEach(c => { estadoCursos[c.id] = { buenas: 0, malas: 0 }; }));

        // Ordenar áreas por prioridad ALTA -> MEDIA -> APOYO
        const areasOrdenadas = [...AREAS_CURSOS].sort((a, b) =>
            prioridadArea(idBloque, a.key).rank - prioridadArea(idBloque, b.key).rank
        );

        let acumulado = 0;
        // Distribución balanceada en rondas dentro de cada grupo de prioridad
        for (const area of areasOrdenadas) {
            const w = PESOS_BLOQUE[idBloque][area.key];
            let progreso = true;
            while (progreso && acumulado + 0.001 < meta) {
                progreso = false;
                for (const cur of area.cursos) {
                    if (acumulado + 0.001 >= meta) break;
                    if (estadoCursos[cur.id].buenas < cur.preg) {
                        estadoCursos[cur.id].buenas++;
                        acumulado += w;
                        progreso = true;
                    }
                }
            }
        }

        renderTabla100();
        recalcular100();
    }

    selBloque.addEventListener('change', () => {
        poblarCarrerasBloque();
        renderTabla100();
        recalcular100();
    });

    selCarrera.addEventListener('change', recalcular100);
    chkDescuento.addEventListener('change', recalcular100);

    document.querySelectorAll('#switchModalidad100 button').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#switchModalidad100 button').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            modalidad100 = this.dataset.mod;
            poblarCarrerasBloque();
            recalcular100();
        });
    });

    document.getElementById('btnSugerirMin').addEventListener('click', () => sugerirMeta(false));
    document.getElementById('btnSugerirRef').addEventListener('click', () => sugerirMeta(true));

    document.getElementById('btnReiniciar100').addEventListener('click', () => {
        AREAS_CURSOS.forEach(a => a.cursos.forEach(c => { estadoCursos[c.id] = { buenas: 0, malas: 0 }; }));
        renderTabla100();
        recalcular100();
    });

    poblarCarrerasBloque();
    renderTabla100();
    recalcular100();
})();
</script>
</body>
</html>
