<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunicados Globales | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'comunicados']) ?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Académico</li>
            <li class="breadcrumb-item active" aria-current="page">Comunicados Globales</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-megaphone-fill text-warning me-2"></i>Comunicados Globales</h4>
            <small class="text-muted">Avisos mostrados en la cabecera del portal de Estudiantes</small>
        </div>
        <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalNuevoComunicado">
            <i class="bi bi-plus-lg me-1"></i>Nuevo Comunicado
        </button>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- Lista de Comunicados -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold">
            <i class="bi bi-card-list text-primary me-2"></i>Comunicados Registrados (<?= count($comunicados) ?>)
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>Tipo</th>
                        <th>Título y Mensaje</th>
                        <th>Publicado</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comunicados)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No hay comunicados registrados.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($comunicados as $com): ?>
                            <?php
                                $badgeTipo = match ($com['tipo'] ?? 'informativo') {
                                    'urgente' => 'bg-danger',
                                    'examen'  => 'bg-warning text-dark',
                                    default   => 'bg-info text-dark',
                                };
                            ?>
                            <tr>
                                <td><span class="badge <?= $badgeTipo ?> text-uppercase"><?= esc($com['tipo']) ?></span></td>
                                <td>
                                    <div class="fw-bold"><?= esc($com['titulo']) ?></div>
                                    <div class="text-muted"><?= esc($com['mensaje']) ?></div>
                                </td>
                                <td class="text-muted text-nowrap tnum">
                                    <?= !empty($com['creado_en']) ? esc(date('d/m/Y H:i', strtotime($com['creado_en']))) : '—' ?>
                                </td>
                                <td class="text-center">
                                    <?= (int) $com['activo'] === 1
                                        ? '<span class="badge bg-success">Activo</span>'
                                        : '<span class="badge bg-secondary">Inactivo</span>' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <form action="<?= base_url('admin/comunicados/estado/' . $com['id_comunicado']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $com['activo'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold">
                                            <?= (int) $com['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: PUBLICAR NUEVO COMUNICADO -->
<div class="modal fade" id="modalNuevoComunicado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/comunicados/crear') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-megaphone-fill text-primary me-2"></i>Publicar Nuevo Comunicado</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Título *</label>
                        <input type="text" name="titulo" class="form-control form-control-sm"
                               placeholder="Ej. Cronograma del 1er Examen Mensual"
                               value="<?= esc(old('titulo')) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tipo *</label>
                        <select name="tipo" class="form-select form-select-sm" required>
                            <option value="informativo" <?= old('tipo') === 'informativo' ? 'selected' : '' ?>>Informativo (Azul)</option>
                            <option value="examen" <?= old('tipo') === 'examen' ? 'selected' : '' ?>>Examen (Amarillo)</option>
                            <option value="urgente" <?= old('tipo') === 'urgente' ? 'selected' : '' ?>>Urgente (Rojo)</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Mensaje *</label>
                        <textarea name="mensaje" rows="3" class="form-control form-control-sm"
                                  placeholder="Escribe el aviso que verán los estudiantes..." required><?= esc(old('mensaje')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-send-fill me-1"></i>Publicar Comunicado
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
