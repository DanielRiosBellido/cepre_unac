<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Constancia de Inscripción <?= esc($pre['codigo_seguimiento']) ?> | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .constancia-hoja {
            max-width: 820px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 20px;
            border: 1px solid rgba(15, 23, 42, 0.10);
            box-shadow: 0 2px 16px rgba(15, 23, 42, 0.06);
        }
        .constancia-foto {
            width: 96px;
            aspect-ratio: 3 / 4;
            border-radius: 12px;
            border: 1px solid rgba(15, 23, 42, 0.15);
            overflow: hidden;
            background: #F5F5F7;
            flex-shrink: 0;
        }
        .constancia-foto img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        @media print {
            body {
                background: #FFFFFF !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .constancia-hoja {
                max-width: 100% !important;
                border: 0 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                padding: 0 !important;
            }
            .card, .alert {
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="portal-auth bg-light py-4">

<?php
$estadoPre = (string) ($pre['estado'] ?? 'por_pagar');
$cuota1Pagada = false;
foreach ($cuotas as $cTmp) {
    if ((int) $cTmp['numero_cuota'] === 1 && (string) $cTmp['estado'] === 'pagado') {
        $cuota1Pagada = true;
    }
}
$nombreCompleto = trim(
    (!empty($pre['apellido_paterno']) || !empty($pre['apellido_materno']))
        ? trim((string) $pre['apellido_paterno'] . ' ' . (string) $pre['apellido_materno']) . ', ' . (string) $pre['nombres']
        : (string) $pre['apellidos'] . ', ' . (string) $pre['nombres']
);
$horarioMostrar = (string) ($pre['oferta_horario'] ?: (($pre['turno'] === 'Tarde') ? '15:00 a 20:00' : '08:00 a 14:20'));
?>

<div class="container">
    <!-- Barra de acciones (oculta al imprimir) -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print mx-auto" style="max-width: 820px;">
        <a href="<?= base_url('inscripcion/estado') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
            <i class="bi bi-arrow-left me-1"></i>Volver a Consultar estado
        </a>
        <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnImprimirConstancia" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF
        </button>
    </div>

    <div class="constancia-hoja p-4 p-md-5">
        <!-- Cabecera institucional -->
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-3 border-bottom">
            <div class="min-w-0">
                <div class="small text-uppercase fw-bold text-muted" style="letter-spacing: 0.06em;">Universidad Nacional del Callao</div>
                <h1 class="h4 fw-bold mb-1">Centro Preuniversitario — CEPRE-UNAC</h1>
                <div class="small text-muted">Constancia de Registro de Inscripción</div>
            </div>
            <div class="text-sm-end">
                <div class="small text-muted">Código de seguimiento</div>
                <div class="fs-5 fw-bold text-primary tnum"><?= esc($pre['codigo_seguimiento']) ?></div>
                <div class="small text-muted tnum">Emitida: <?= date('d/m/Y H:i', strtotime((string) $pre['creado_en'])) ?></div>
            </div>
        </div>

        <!-- Aviso obligatorio mientras cuota 1 no esté validada/pagada -->
        <?php if (!$cuota1Pagada): ?>
            <div class="alert alert-warning py-2 px-3 small mb-4" id="avisoPagoConstancia">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Importante:</strong> Realice el pago de la primera cuota para confirmar su inscripción y obtener su código de estudiante.
            </div>
        <?php else: ?>
            <div class="alert alert-success py-2 px-3 small mb-4">
                <i class="bi bi-check-circle-fill me-1"></i>
                <strong>Inscripción confirmada:</strong> La primera cuota fue validada por Administración.
            </div>
        <?php endif; ?>

        <!-- Datos del postulante + foto carné -->
        <div class="d-flex flex-wrap flex-sm-nowrap gap-3 align-items-start mb-4">
            <?php if (!empty($pre['foto_ruta'])): ?>
                <div class="constancia-foto">
                    <img src="<?= base_url('inscripcion/constancia-foto/' . rawurlencode((string) $pre['codigo_seguimiento'])) ?>" alt="Foto del postulante">
                </div>
            <?php endif; ?>
            <div class="flex-grow-1 min-w-0 small">
                <h2 class="h6 fw-bold text-uppercase text-muted mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">1. Datos del Postulante</h2>
                <div class="row g-2">
                    <div class="col-12"><span class="text-muted">Apellidos y Nombres:</span> <strong class="ms-1"><?= esc($nombreCompleto) ?></strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted">Documento:</span> <strong class="tnum ms-1"><?= esc(($pre['tipo_documento'] ?: 'DNI') . ' ' . $pre['dni']) ?></strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted">Sexo:</span> <strong class="ms-1"><?= $pre['sexo'] === 'M' ? 'Masculino' : ($pre['sexo'] === 'F' ? 'Femenino' : '—') ?></strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted">Nacimiento:</span> <strong class="tnum ms-1"><?= !empty($pre['fecha_nacimiento']) ? date('d/m/Y', strtotime((string) $pre['fecha_nacimiento'])) : '—' ?></strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted">Nacionalidad:</span> <strong class="ms-1"><?= esc($pre['nacionalidad'] ?: 'Peruana') ?></strong></div>
                    <div class="col-12 col-md-8"><span class="text-muted">Correo:</span> <strong class="ms-1 text-break"><?= esc($pre['correo']) ?></strong></div>
                    <div class="col-6 col-md-4"><span class="text-muted">Teléfono:</span> <strong class="tnum ms-1"><?= esc($pre['telefono'] ?: '—') ?></strong></div>
                    <div class="col-12 col-md-8"><span class="text-muted">Dirección:</span> <strong class="ms-1"><?= esc($pre['direccion_actual'] ?: '—') ?></strong></div>
                    <div class="col-12">
                        <span class="text-muted">Colegio de procedencia:</span>
                        <strong class="ms-1">
                            <?= esc($pre['ie_procedencia'] ?: '—') ?>
                            <?= !empty($pre['ie_tipo']) ? '(' . esc($pre['ie_tipo']) . ')' : '' ?>
                            <?= !empty($pre['anio_egreso']) ? ' · Egreso ' . (int) $pre['anio_egreso'] : '' ?>
                        </strong>
                    </div>
                    <?php if (!empty($pre['tiene_discapacidad'])): ?>
                        <div class="col-12">
                            <span class="text-muted">Discapacidad declarada:</span>
                            <strong class="ms-1">
                                <?= esc($pre['tipo_discapacidad'] ?: 'Sí') ?>
                                <?= !empty($pre['numero_conadis']) ? ' · CONADIS ' . esc($pre['numero_conadis']) : '' ?>
                            </strong>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($pre['apoderado_apellidos']) || !empty($pre['apoderado_dni'])): ?>
                        <div class="col-12">
                            <span class="text-muted">Apoderado:</span>
                            <strong class="ms-1">
                                <?= esc(trim((string) $pre['apoderado_apellidos'] . ' ' . (string) $pre['apoderado_nombres'])) ?>
                                <?= !empty($pre['apoderado_dni']) ? ' (Doc. ' . esc($pre['apoderado_dni']) . ')' : '' ?>
                                <?= !empty($pre['apoderado_telefono']) ? ' · Tel. ' . esc($pre['apoderado_telefono']) : '' ?>
                            </strong>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Oferta académica -->
        <div class="p-3 rounded border mb-4 small" style="background: #FAFAFC;">
            <h2 class="h6 fw-bold text-uppercase text-muted mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">2. Detalle de Oferta Académica</h2>
            <div class="row g-2">
                <div class="col-6 col-md-4"><span class="text-muted d-block">Ciclo</span><strong><?= esc($pre['ciclo_nombre']) ?></strong></div>
                <div class="col-6 col-md-4"><span class="text-muted d-block">Grupo</span><strong><?= esc($pre['grupo_nombre'] ?: 'Asignado') ?></strong></div>
                <div class="col-12 col-md-4"><span class="text-muted d-block">Sede</span><strong><?= esc($pre['sede_nombre']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Modalidad</span><strong><?= esc($pre['modalidad']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Turno</span><strong><?= esc($pre['turno']) ?></strong></div>
                <div class="col-4"><span class="text-muted d-block">Horario</span><strong class="tnum"><?= esc($horarioMostrar) ?></strong></div>
                <div class="col-12 col-md-6 pt-1 border-top"><span class="text-muted d-block">Carrera 1ra opción</span><strong><?= esc($pre['carrera_1_nombre']) ?></strong></div>
                <div class="col-12 col-md-6 pt-1 border-top"><span class="text-muted d-block">Carrera 2da opción</span><strong><?= esc($pre['carrera_2_nombre'] ?: 'Sin segunda opción') ?></strong></div>
            </div>
        </div>

        <!-- Tabla de cuotas -->
        <div class="mb-4">
            <h2 class="h6 fw-bold text-uppercase text-muted mb-2" style="font-size: 0.75rem; letter-spacing: 0.05em;">3. Cronograma de Cuotas y Estado</h2>
            <div class="table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Concepto</th>
                            <th>Vencimiento</th>
                            <th class="text-end">Monto (S/)</th>
                            <th>N° Operación</th>
                            <th class="text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $totalCuotas = 0.0; ?>
                        <?php foreach ($cuotas as $c):
                            $totalCuotas += (float) $c['monto'];
                            $estC = (string) $c['estado'];
                            $cLabel = match ($estC) {
                                'pagado'      => 'Pagado',
                                'en_revision' => 'En revisión',
                                'observado'   => 'Observado',
                                'rechazado'   => 'Rechazado',
                                default       => 'Por pagar',
                            };
                            $cBadge = match ($estC) {
                                'pagado'      => 'bg-success',
                                'en_revision' => 'bg-primary',
                                'observado'   => 'bg-warning text-dark',
                                'rechazado'   => 'bg-danger',
                                default       => 'bg-secondary',
                            };
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($c['concepto']) ?></td>
                                <td class="tnum"><?= !empty($c['fecha_vencimiento']) ? date('d/m/Y', strtotime((string) $c['fecha_vencimiento'])) : 'Según cronograma' ?></td>
                                <td class="text-end tnum fw-bold">S/ <?= number_format((float) $c['monto'], 2) ?></td>
                                <td class="tnum"><?= esc($c['numero_operacion'] ?: '—') ?></td>
                                <td class="text-center"><span class="badge <?= $cBadge ?>"><?= esc($cLabel) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">Total referencial</td>
                            <td class="text-end tnum">S/ <?= number_format($totalCuotas, 2) ?></td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Instrucciones referenciales de pago -->
        <div class="p-3 rounded border small" style="background: #F5F5F7;">
            <h2 class="h6 fw-bold mb-2"><i class="bi bi-bank me-1 text-primary"></i>Instrucciones Referenciales de Pago</h2>
            <ol class="mb-0 ps-3">
                <li class="mb-1">Realiza el pago en <strong>Scotiabank</strong> (ventanilla, agente o banca por internet) o por el <strong>canal institucional CEPRE-UNAC</strong> indicando tu número de documento (<strong class="tnum"><?= esc($pre['dni']) ?></strong>) como código de postulante.</li>
                <li class="mb-1">Conserva tu comprobante con el número de operación visible y legible.</li>
                <li>Ingresa a <strong>Consultar estado</strong> en la plataforma con tu código <strong class="tnum"><?= esc($pre['codigo_seguimiento']) ?></strong> y tu número de documento para subir tu comprobante y dar seguimiento a la validación administrativa.</li>
            </ol>
        </div>
    </div>
</div>
</body>
</html>
