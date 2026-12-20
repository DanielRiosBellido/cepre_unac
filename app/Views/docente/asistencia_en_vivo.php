<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencia en Vivo | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-docente bg-light">
<?= view('docente/partials/navbar', ['activo' => 'cursos']) ?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <a href="<?= base_url('docente/curso/' . $asignacion['id_asignacion']) ?>" class="text-decoration-none small fw-semibold text-success">
                <i class="bi bi-arrow-left me-1"></i>Volver al Curso
            </a>
            <h4 class="fw-bold mb-0 mt-1"><?= esc($asignacion['curso']) ?> — <?= esc($asignacion['aula_nombre']) ?></h4>
            <small class="text-muted">Fecha: <?= esc($fecha_hoy) ?> | Turno <?= esc($asignacion['turno']) ?></small>
        </div>
        <button class="btn btn-outline-primary btn-sm fw-semibold" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise me-1"></i>Actualizar Lista
        </button>
    </div>

    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?php
        $total     = count($estudiantes);
        $presentes = count(array_filter($estudiantes, fn($e) => !empty($e['id_asistencia'])));
    ?>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
            <span>Lista de Asistencia en Tiempo Real</span>
            <span class="badge bg-success fs-6"><?= $presentes ?> / <?= $total ?> Presentes</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Código</th>
                        <th>Estudiante</th>
                        <th>Estado</th>
                        <th>Hora / Método</th>
                        <th class="text-end">Asistencia Manual</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($estudiantes as $est): ?>
                        <tr>
                            <td class="small tnum fw-semibold"><?= esc($est['codigo_usuario'] ?? '—') ?></td>
                            <td class="fw-semibold"><?= esc($est['apellidos'] . ', ' . $est['nombres']) ?></td>
                            <td>
                                <?= !empty($est['id_asistencia'])
                                    ? '<span class="badge bg-success">Presente</span>'
                                    : '<span class="badge bg-secondary">Pendiente</span>' ?>
                            </td>
                            <td class="small text-muted">
                                <?= !empty($est['hora_registro']) ? esc(substr($est['hora_registro'], 0, 5)) . ' (' . esc($est['metodo']) . ')' : '—' ?>
                            </td>
                            <td class="text-end">
                                <form action="<?= base_url('docente/asistencia/marcar-manual') ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_asignacion" value="<?= $asignacion['id_asignacion'] ?>">
                                    <input type="hidden" name="id_estudiante" value="<?= $est['id_usuario'] ?>">
                                    <button type="submit" class="btn btn-sm <?= !empty($est['id_asistencia']) ? 'btn-outline-danger' : 'btn-outline-success' ?> py-0">
                                        <?= !empty($est['id_asistencia']) ? 'Quitar' : 'Marcar' ?>
                                    </button>
                                </form>
                            </td>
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
