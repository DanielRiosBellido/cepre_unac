<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Carné Institucional | Estudiante CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <?= view('partials/carnet_cr80_styles') ?>
</head>
<body class="portal-estudiante bg-light">

<div class="no-print">
    <?= view('estudiante/partials/navbar', ['activo' => 'carnet']) ?>
</div>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-credit-card-2-front-fill text-primary me-2"></i>Mi Carné Institucional (CR80)</h4>
            <small class="text-muted">Formato vertical estándar 54 × 85.6 mm (anverso y reverso listos para impresión)</small>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= base_url('estudiante/perfil') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-person-vcard me-1"></i>Mi Perfil
            </a>
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnImprimirCarnetEst" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF
            </button>
        </div>
    </div>

    <!-- Avisos visuales discretos -->
    <div class="d-flex flex-column gap-2 mb-4 no-print">
        <?php if (empty($carnet['foto_url'])): ?>
            <div class="alert alert-warning py-2 small mb-0">
                <i class="bi bi-camera me-1"></i>
                <strong>Falta tu foto carné 3:4:</strong> súbela desde <a href="<?= base_url('estudiante/perfil') ?>" class="alert-link">Mi Perfil</a> antes de imprimir tu carné.
            </div>
        <?php endif; ?>
        <?php if (strcasecmp((string) ($carnet['modalidad'] ?? ''), 'Virtual') === 0): ?>
            <div class="alert alert-info py-2 small mb-0">
                <i class="bi bi-laptop me-1"></i>
                <strong>Modalidad Virtual:</strong> tu carné tiene carácter referencial de identificación académica (no requiere control presencial diario).
            </div>
        <?php endif; ?>
        <?php if (empty($carnet['tiene_matricula']) || empty($carnet['ciclo_activo'])): ?>
            <div class="alert alert-secondary py-2 small mb-0">
                <i class="bi bi-info-circle me-1"></i>
                <strong>Ciclo finalizado o sin matrícula activa:</strong> este carné corresponde a tu último registro y no es válido para ingreso presencial actual.
            </div>
        <?php endif; ?>
    </div>

    <div class="carnet-stage">
        <?= view('partials/carnet_cr80', ['carnet' => $carnet, 'mostrar_corte' => false]) ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
