<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repositorio de Exámenes | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">
<?= view('admin/partials/navbar', ['activo' => 'repositorio']) ?>
<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item active" aria-current="page">Repositorio</li>
        </ol>
    </nav>
    <div class="mb-4">
        <h4 class="fw-bold mb-0"><i class="bi bi-archive-fill text-danger me-2"></i>Gestión del Repositorio de Exámenes Pasados</h4>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="bi bi-cloud-upload-fill me-2"></i>Subir Nuevo Examen o Prospecto (PDF)
        </div>
        <div class="card-body">
            <form action="<?= base_url('admin/repositorio/subir') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Título del Documento *</label>
                        <input type="text" name="titulo" class="form-control form-control-sm" 
                               placeholder="Ej. Examen Admisión General UNAC 2026-I" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Año *</label>
                        <input type="number" name="anio" class="form-control form-control-sm" value="2026" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Proceso *</label>
                        <select name="proceso" class="form-select form-select-sm" required>
                            <option value="Admisión General">Admisión General</option>
                            <option value="CEPRE Primer Examen">CEPRE Primer Examen</option>
                            <option value="CEPRE Segundo Examen">CEPRE Segundo Examen</option>
                            <option value="CEPRE Examen Final">CEPRE Examen Final</option>
                            <option value="Prospecto / Temario">Prospecto / Temario</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Bloque Académico</label>
                        <select name="id_bloque" class="form-select form-select-sm">
                            <option value="">-- Todos los Bloques --</option>
                            <?php foreach ($bloques as $blq): ?>
                                <option value="<?= $blq['id_bloque'] ?>"><?= esc($blq['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Archivo PDF (Máx. 20MB) *</label>
                        <input type="file" name="archivo_pdf" class="form-control form-control-sm" accept=".pdf" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" name="tiene_solucionario" value="1" id="chkSol">
                            <label class="form-check-label small fw-semibold" for="chkSol">Incluye Solucionario</label>
                        </div>
                    </div>
                </div>
                <div class="mt-3 text-end">
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Publicar en Repositorio</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla de exámenes publicados -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold">Documentos Publicados (<?= count($examenes) ?>)</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Año</th>
                        <th>Título</th>
                        <th>Proceso</th>
                        <th>Bloque</th>
                        <th>Solucionario</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($examenes as $ex): ?>
                        <tr>
                            <td class="fw-bold"><?= $ex['anio'] ?></td>
                            <td><?= esc($ex['titulo']) ?></td>
                            <td><?= esc($ex['proceso']) ?></td>
                            <td><?= $ex['bloque_nombre'] ? esc($ex['bloque_nombre']) : 'Todos' ?></td>
                            <td><?= (int)$ex['tiene_solucionario'] === 1 ? '<span class="badge bg-success">Sí</span>' : '<span class="badge bg-secondary">No</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>