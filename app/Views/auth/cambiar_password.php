<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Contraseña | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-auth d-flex align-items-center min-vh-100">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-sm-10 col-md-7 col-lg-5">
            <div class="card auth-card border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="auth-logo mb-3"><i class="bi bi-shield-lock-fill"></i></span>
                        <h1 class="h4 fw-bold mb-1">
                            <?= !empty($obligatorio) ? 'Crea tu contraseña personal' : 'Cambiar contraseña' ?>
                        </h1>
                        <p class="text-muted small mb-0">
                            Cuenta <span class="fw-semibold tnum"><?= esc($codigo_usuario) ?></span> · <?= esc($nombre_completo) ?>
                        </p>
                    </div>

                    <?php if (!empty($obligatorio)): ?>
                        <div class="alert alert-warning py-2 small">
                            <i class="bi bi-exclamation-circle me-1"></i>
                            <?= esc(session()->getFlashdata('aviso_cambio') ?: 'Por seguridad, debes cambiar tu clave temporal antes de acceder a la plataforma.') ?>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('mensaje')): ?>
                        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('mensaje')) ?></div>
                    <?php endif; ?>

                    <form action="<?= base_url('cambiar-password') ?>" method="post">
                        <?= csrf_field() ?>

                        <?php if (empty($obligatorio)): ?>
                            <div class="mb-3">
                                <label for="password_actual" class="form-label small fw-semibold">Contraseña actual</label>
                                <input type="password" class="form-control" id="password_actual" name="password_actual"
                                       autocomplete="current-password" required autofocus>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="nueva_password" class="form-label small fw-semibold">Nueva contraseña</label>
                            <input type="password" class="form-control" id="nueva_password" name="nueva_password"
                                   minlength="8" maxlength="128" autocomplete="new-password"
                                   <?= !empty($obligatorio) ? 'autofocus' : '' ?> required>
                            <div class="form-text small">Mínimo 8 caracteres. Debe ser distinta a tu contraseña actual.</div>
                        </div>

                        <div class="mb-4">
                            <label for="confirmar_password" class="form-label small fw-semibold">Confirmar nueva contraseña</label>
                            <input type="password" class="form-control" id="confirmar_password" name="confirmar_password"
                                   minlength="8" maxlength="128" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Guardar nueva contraseña</button>
                    </form>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-2 border-top small">
                        <?php if (empty($obligatorio)): ?>
                            <a href="<?= esc($url_volver) ?>" class="text-decoration-none">
                                <i class="bi bi-arrow-left me-1"></i>Volver a mi panel
                            </a>
                        <?php else: ?>
                            <span class="text-muted">Cambio obligatorio</span>
                        <?php endif; ?>
                        <a href="<?= base_url('logout') ?>" class="text-muted text-decoration-none">Cerrar sesión</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
