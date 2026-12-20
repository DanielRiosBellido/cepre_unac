<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($titulo_pagina ?? 'Carnés Institucionales') ?> | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <?= view('partials/carnet_cr80_styles') ?>
</head>
<body class="portal-admin bg-light">

<div class="no-print">
    <?= view('admin/partials/navbar', ['activo' => 'estudiantes']) ?>
</div>

<?php
$esLote          = (bool) ($modo_lote ?? false);
$sinFotoConteo   = 0;
$virtualesConteo = 0;
foreach ($carnets as $ct) {
    if (empty($ct['foto_url'])) {
        $sinFotoConteo++;
    }
    if (strcasecmp((string) ($ct['modalidad'] ?? ''), 'Virtual') === 0) {
        $virtualesConteo++;
    }
}
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title">
                <i class="bi bi-credit-card-2-front-fill text-primary me-2"></i><?= esc($titulo_pagina ?? 'Carné Institucional CR80') ?>
            </h4>
            <small class="text-muted">
                <?= $esLote
                    ? 'Cuadrícula A4 con líneas punteadas de corte (54 × 85.6 mm por cara) · ' . count($carnets) . ' carné(s)'
                    : 'Formato CR80 vertical exacto 54 × 85.6 mm (anverso y reverso)' ?>
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= esc($url_volver ?? base_url('admin/estudiantes/importar')) ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-arrow-left me-1"></i>Volver
            </a>
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnImprimirCarnetsAdmin" onclick="window.print()" <?= empty($carnets) ? 'disabled' : '' ?>>
                <i class="bi bi-printer me-1"></i>Imprimir / Guardar PDF
            </button>
        </div>
    </div>

    <!-- Avisos discretos en pantalla -->
    <div class="d-flex flex-column gap-2 mb-4 no-print">
        <?php if (empty($carnets)): ?>
            <div class="alert alert-warning py-2 small mb-0">
                No se encontraron estudiantes para los filtros activos.
            </div>
        <?php else: ?>
            <?php if ($sinFotoConteo > 0): ?>
                <div class="alert alert-warning py-2 small mb-0">
                    <i class="bi bi-camera me-1"></i>
                    <?= $esLote
                        ? "<strong>{$sinFotoConteo} estudiante(s)</strong> del lote aún no tienen foto carné 3:4 registrada."
                        : '<strong>Sin foto registrada:</strong> este estudiante aún no cuenta con foto carné 3:4.' ?>
                </div>
            <?php endif; ?>
            <?php if ($virtualesConteo > 0): ?>
                <div class="alert alert-info py-2 small mb-0">
                    <i class="bi bi-laptop me-1"></i>
                    <?= $esLote
                        ? "<strong>{$virtualesConteo} estudiante(s)</strong> pertenecen a modalidad Virtual."
                        : '<strong>Modalidad Virtual:</strong> carné referencial de identificación académica.' ?>
                </div>
            <?php endif; ?>
            <?php if (!$esLote && (empty($carnets[0]['tiene_matricula']) || empty($carnets[0]['ciclo_activo']))): ?>
                <div class="alert alert-secondary py-2 small mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    <strong>Ciclo finalizado o sin matrícula activa:</strong> corresponde al último registro histórico del estudiante.
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($carnets)): ?>
        <div class="<?= $esLote ? 'carnets-lote-grid' : 'carnet-stage' ?>" id="contenedorCarnetsCR80">
            <?php foreach ($carnets as $carnet): ?>
                <?= view('partials/carnet_cr80', ['carnet' => $carnet, 'mostrar_corte' => $esLote]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
