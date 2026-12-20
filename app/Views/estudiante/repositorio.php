<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exámenes Pasados UNAC | Aula Virtual CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-estudiante bg-light">

<?= view('estudiante/partials/navbar', ['activo' => 'repositorio']) ?>

<div class="container py-4">
    <div class="mb-4">
        <h4 class="fw-bold mb-0 text-balance"><i class="bi bi-archive-fill text-primary me-2"></i>Repositorio Histórico de Exámenes UNAC</h4>
        <small class="text-muted">Descarga prospectos, exámenes de admisión general y simulacros anteriores de CEPRE-UNAC</small>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>

    <!-- Filtros de Búsqueda -->
    <form method="get" action="<?= base_url('estudiante/repositorio') ?>" class="card card-body border-0 shadow-sm mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Filtrar por Bloque Académico</label>
                <select name="bloque" class="form-select form-select-sm">
                    <option value="0">Todos los Bloques</option>
                    <?php foreach ($bloques as $blq): ?>
                        <option value="<?= $blq['id_bloque'] ?>" <?= $bloque_actual == $blq['id_bloque'] ? 'selected' : '' ?>>
                            <?= esc($blq['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Filtrar por Año</label>
                <select name="anio" class="form-select form-select-sm">
                    <option value="0">Todos los Años</option>
                    <?php foreach ($anios as $a): ?>
                        <option value="<?= $a ?>" <?= $anio_actual == $a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold btn-mobile-touch">Filtrar</button>
                <a href="<?= base_url('estudiante/repositorio') ?>" class="btn btn-outline-secondary btn-sm btn-mobile-touch flex-shrink-0">Limpiar</a>
            </div>
        </div>
    </form>

    <!-- Listado de Exámenes -->
    <?php if (empty($examenes)): ?>
        <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
                <i class="bi bi-folder2-open display-4 text-muted"></i>
                <h5 class="fw-bold mt-3 text-balance">No hay exámenes publicados con ese filtro</h5>
                <p class="text-muted small">El administrador aún no ha subido exámenes pasados para esta categoría.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($examenes as $ex): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-primary"><?= esc($ex['anio']) ?></span>
                                    <?php if ((int)$ex['tiene_solucionario'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success">
                                            <i class="bi bi-check-circle-fill me-1"></i>Con Solucionario
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <h6 class="fw-bold mb-1 text-balance"><?= esc($ex['titulo']) ?></h6>
                                <small class="text-muted d-block mb-2">
                                    Proceso: <strong><?= esc($ex['proceso']) ?></strong>
                                </small>
                                <span class="badge bg-secondary-subtle text-secondary mb-3">
                                    <?= $ex['bloque_nombre'] ? esc($ex['bloque_nombre']) : 'Todos los Bloques' ?>
                                </span>
                            </div>
                            <a href="<?= base_url('estudiante/repositorio/descargar/' . $ex['id_repo']) ?>"
                               class="btn btn-outline-danger btn-sm w-100 fw-semibold btn-mobile-touch">
                                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Descargar PDF
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
