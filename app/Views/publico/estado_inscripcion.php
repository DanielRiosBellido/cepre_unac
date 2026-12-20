<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estado de Inscripción | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-auth d-flex flex-column min-vh-100">

<nav class="navbar navbar-light navbar-glass">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('login') ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            CEPRE-UNAC
            <span class="portal-tag">Admisión</span>
        </a>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="<?= base_url('inscripcion') ?>" class="btn btn-sm btn-outline-primary fw-semibold">Inscribirse</a>
            <a href="<?= base_url('login') ?>" class="btn btn-sm btn-primary fw-semibold">Ingresar</a>
        </div>
    </div>
</nav>

<div class="container py-4 py-md-5 my-auto">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-11 col-md-9 col-lg-7">
            <div class="card auth-card border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="auth-logo mb-3"><i class="bi bi-clipboard2-check-fill"></i></span>
                        <h1 class="h4 fw-bold mb-1">Consultar estado y reportar pago</h1>
                        <p class="text-muted small mb-0">Verifica tu inscripción, imprime tu constancia o sube tu comprobante de pago</p>
                    </div>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('mensaje')): ?>
                        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('mensaje')) ?></div>
                    <?php endif; ?>

                    <form action="<?= base_url('inscripcion/estado') ?>" method="post" class="row g-2 mb-4">
                        <?= csrf_field() ?>
                        <div class="col-12 col-sm-5">
                            <label for="codigo_seguimiento" class="form-label small fw-semibold">Código de seguimiento *</label>
                            <input type="text" class="form-control tnum text-uppercase" id="codigo_seguimiento" name="codigo_seguimiento"
                                   maxlength="24" placeholder="Ej. PRE-26-00001"
                                   value="<?= esc($codigo_consultado ?? old('codigo_seguimiento') ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-sm-4">
                            <label for="dni" class="form-label small fw-semibold">N° Documento (DNI/CE/Pas.) *</label>
                            <input type="text" class="form-control tnum text-uppercase" id="dni" name="dni"
                                   maxlength="15" placeholder="Documento"
                                   value="<?= esc($dni_consultado ?? old('dni') ?? '') ?>" required>
                        </div>
                        <div class="col-12 col-sm-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100 fw-semibold btn-mobile-touch">
                                <i class="bi bi-search me-1"></i>Consultar
                            </button>
                        </div>
                    </form>

                    <?php if (!empty($consultado)): ?>
                        <?php if (empty($resultado)): ?>
                            <div class="alert alert-warning py-2 small mb-0">
                                <i class="bi bi-info-circle me-1"></i>
                                No encontramos una solicitud que coincida con ese código de seguimiento y número de documento.
                            </div>
                        <?php else:
                            $estado = (string) $resultado['estado'];
                            $badgeCls = match ($estado) {
                                'aprobada'  => 'bg-success',
                                'por_pagar' => 'bg-warning text-dark',
                                'observada' => 'bg-warning text-dark',
                                'rechazada' => 'bg-danger',
                                default     => 'bg-primary',
                            };
                            $estadoLabel = match ($estado) {
                                'aprobada'  => 'Aprobada',
                                'por_pagar' => 'Por pagar',
                                'observada' => 'Observada',
                                'rechazada' => 'Rechazada',
                                default     => 'Pendiente de revisión',
                            };
                        ?>
                            <div class="p-3 p-md-4 rounded border surface-2 mb-3" id="resultadoEstadoPre">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                                    <span class="fw-bold text-primary tnum"><?= esc($resultado['codigo_seguimiento']) ?></span>
                                    <span class="badge <?= $badgeCls ?>" id="badgeEstadoActual"><?= esc($estadoLabel) ?></span>
                                </div>
                                <div class="small d-flex justify-content-between gap-2 mb-1">
                                    <span class="text-muted">Ciclo</span>
                                    <span class="fw-semibold text-end"><?= esc($resultado['ciclo_nombre']) ?></span>
                                </div>
                                <div class="small d-flex justify-content-between gap-2 mb-3">
                                    <span class="text-muted">Fecha de registro</span>
                                    <span class="fw-semibold tnum"><?= date('d/m/Y H:i', strtotime((string) $resultado['creado_en'])) ?></span>
                                </div>

                                <?php if (!empty($resultado['observacion_admin'])): ?>
                                    <div class="alert alert-warning py-2 small mb-3">
                                        <div class="fw-semibold mb-1">Observación de Administración:</div>
                                        <div><?= nl2br(esc($resultado['observacion_admin'])) ?></div>
                                    </div>
                                <?php endif; ?>

                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= base_url('inscripcion/constancia/' . rawurlencode((string) $resultado['codigo_seguimiento'])) ?>"
                                       class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch" id="btnAbrirConstanciaEstado">
                                        <i class="bi bi-printer me-1"></i>Ver / Imprimir constancia
                                    </a>
                                </div>
                            </div>

                            <!-- TABLA DE CUOTAS Y REPORTE DE COMPROBANTE -->
                            <?php if (!empty($cuotas)): ?>
                                <div class="card border shadow-none mb-3">
                                    <div class="card-header bg-white py-2 fw-bold small">
                                        <i class="bi bi-cash-coin text-primary me-1"></i>Cronograma de Cuotas
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-0 small">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th>Cuota</th>
                                                    <th>Vencimiento</th>
                                                    <th class="text-end">Monto</th>
                                                    <th>Operación</th>
                                                    <th class="text-center">Estado</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($cuotas as $c):
                                                    $estC = (string) $c['estado'];
                                                    $cBadge = match ($estC) {
                                                        'pagado'      => 'bg-success',
                                                        'en_revision' => 'bg-primary',
                                                        'observado'   => 'bg-warning text-dark',
                                                        'rechazado'   => 'bg-danger',
                                                        default       => 'bg-secondary',
                                                    };
                                                    $cLabel = match ($estC) {
                                                        'pagado'      => 'Pagado',
                                                        'en_revision' => 'En revisión',
                                                        'observado'   => 'Observado',
                                                        'rechazado'   => 'Rechazado',
                                                        default       => 'Por pagar',
                                                    };
                                                ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?= esc($c['concepto']) ?></td>
                                                        <td class="tnum text-muted">
                                                            <?= !empty($c['fecha_vencimiento']) ? date('d/m/Y', strtotime((string) $c['fecha_vencimiento'])) : 'Según cronograma' ?>
                                                        </td>
                                                        <td class="text-end tnum fw-bold">S/ <?= number_format((float) $c['monto'], 2) ?></td>
                                                        <td class="tnum text-muted"><?= esc($c['numero_operacion'] ?: '—') ?></td>
                                                        <td class="text-center"><span class="badge <?= $cBadge ?>"><?= esc($cLabel) ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <?php
                                // Determinar qué cuota puede reportar comprobante ahora
                                $cuotaReportable = null;
                                foreach ($cuotas as $c) {
                                    $nC   = (int) $c['numero_cuota'];
                                    $estC = (string) $c['estado'];
                                    if ($nC === 1 && in_array($estC, ['por_pagar', 'observado', 'rechazado'], true) && in_array($estado, ['por_pagar', 'observada'], true)) {
                                        $cuotaReportable = $c;
                                        break;
                                    }
                                    if ($nC === 2 && $estado === 'aprobada' && in_array($estC, ['por_pagar', 'observado', 'rechazado'], true)) {
                                        $cuotaReportable = $c;
                                        break;
                                    }
                                }
                                ?>

                                <?php if ($cuotaReportable !== null): ?>
                                    <div class="p-3 p-md-4 rounded border bg-white" id="bloqueReportarPago">
                                        <h2 class="h6 fw-bold mb-1">
                                            <i class="bi bi-upload text-primary me-1"></i>
                                            Reportar comprobante — <?= esc($cuotaReportable['concepto']) ?>
                                            <span class="text-primary tnum">(S/ <?= number_format((float) $cuotaReportable['monto'], 2) ?>)</span>
                                        </h2>
                                        <p class="text-muted small mb-3">
                                            Realiza el pago en Scotiabank o canal institucional indicando tu número de documento como código y sube aquí tu comprobante.
                                        </p>

                                        <form action="<?= base_url('inscripcion/reportar-pago') ?>" method="post" enctype="multipart/form-data" class="row g-3">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="codigo_seguimiento" value="<?= esc($resultado['codigo_seguimiento']) ?>">
                                            <input type="hidden" name="numero_cuota" value="<?= (int) $cuotaReportable['numero_cuota'] ?>">

                                            <div class="col-12 col-sm-6">
                                                <label for="repOperacion" class="form-label small fw-semibold">N° de operación *</label>
                                                <input type="text" name="numero_operacion" id="repOperacion" class="form-control tnum text-uppercase"
                                                       maxlength="60" placeholder="Ej. OP-00458912" required>
                                                <div class="form-text small">4–60 caracteres alfanuméricos (se normaliza sin espacios ni guiones).</div>
                                            </div>
                                            <div class="col-12 col-sm-6">
                                                <label for="repFechaPago" class="form-label small fw-semibold">Fecha de pago *</label>
                                                <input type="date" name="fecha_pago" id="repFechaPago" class="form-control tnum"
                                                       max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                                            </div>
                                            <div class="col-12">
                                                <label for="repVoucher" class="form-label small fw-semibold">Comprobante (JPG, PNG, WEBP o PDF · máx. 5 MB) *</label>
                                                <input type="file" name="voucher" id="repVoucher" class="form-control"
                                                       accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf" required>
                                            </div>
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-primary fw-semibold w-100 btn-mobile-touch" id="btnEnviarReportePago">
                                                    <i class="bi bi-send-check me-1"></i>Enviar comprobante para revisión
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="text-center mt-4 small">
                        <a href="<?= base_url('login') ?>" class="text-decoration-none">
                            <i class="bi bi-arrow-left me-1"></i>Volver al inicio de sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
