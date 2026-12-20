<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablecer Contraseña | CEPRE-UNAC</title>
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
        <div class="col-sm-9 col-md-6 col-lg-4">
            <div class="card auth-card border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="auth-logo mb-3"><i class="bi bi-key-fill"></i></span>
                        <h1 class="h4 fw-bold mb-1">Nueva contraseña</h1>
                        <?php if (!empty($token_valido) && !empty($codigo_usuario)): ?>
                            <p class="text-muted small mb-0">Cuenta <span class="fw-semibold tnum"><?= esc($codigo_usuario) ?></span></p>
                        <?php else: ?>
                            <p class="text-muted small mb-0">Recuperación de cuenta CEPRE-UNAC</p>
                        <?php endif; ?>
                    </div>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($token_valido)): ?>
                        <form action="<?= base_url('restablecer-password/' . esc($token, 'url')) ?>" method="post">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="nueva_password" class="form-label small fw-semibold">Nueva contraseña</label>
                                <input type="password" class="form-control" id="nueva_password" name="nueva_password"
                                       minlength="8" maxlength="128" autocomplete="new-password" required autofocus>
                                <div class="form-text small">Mínimo 8 caracteres.</div>
                            </div>
                            <div class="mb-4">
                                <label for="confirmar_password" class="form-label small fw-semibold">Confirmar contraseña</label>
                                <input type="password" class="form-control" id="confirmar_password" name="confirmar_password"
                                       minlength="8" maxlength="128" autocomplete="new-password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Restablecer contraseña</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-warning py-3 small mb-4">
                            <i class="bi bi-clock-history me-1"></i>
                            Este enlace de recuperación no es válido, ya fue utilizado o ha expirado.
                        </div>
                        <a href="<?= base_url('olvide-password') ?>" class="btn btn-primary w-100">Solicitar un nuevo enlace</a>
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
