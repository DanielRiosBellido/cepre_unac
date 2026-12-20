<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sin Matrícula Activa | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-estudiante bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="card border-0 shadow-sm mx-auto text-center p-4" style="max-width: 480px;">
        <div class="card-body">
            <i class="bi bi-exclamation-circle-fill text-warning display-4 mb-3"></i>
            <h4 class="fw-bold mb-2">Sin matrícula en el ciclo activo</h4>
            <p class="text-muted small mb-4">
                Hola <strong><?= esc(session()->get('nombre_completo')) ?></strong>, tu cuenta aún no registra una matrícula asignada a un aula en el ciclo académico vigente.
                Por favor, comunícate con Secretaría Académica de CEPRE-UNAC.
            </p>
            <a href="<?= base_url('logout') ?>" class="btn btn-outline-danger btn-sm fw-semibold">
                <i class="bi bi-box-arrow-right me-1"></i>Cerrar Sesión
            </a>
        </div>
    </div>
</div>
</body>
</html>
