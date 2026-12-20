<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aula Virtual CEPRE-UNAC | Acceso</title>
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
                        <span class="auth-logo mb-3"><i class="bi bi-mortarboard-fill"></i></span>
                        <h1 class="h4 fw-bold mb-1">CEPRE-UNAC</h1>
                        <p class="text-muted small mb-0">Aula Virtual Preuniversitaria</p>
                    </div>

                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('mensaje')): ?>
                        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('mensaje')) ?></div>
                    <?php endif; ?>

                    <form action="<?= base_url('auth/autenticar') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="codigo_usuario" class="form-label small fw-semibold">Código de usuario</label>
                            <input type="text" class="form-control tnum text-uppercase" id="codigo_usuario" name="codigo_usuario"
                                   maxlength="24" placeholder="Ej. 26210001" autocomplete="username"
                                   value="<?= esc(old('codigo_usuario') ?? '') ?>" required autofocus>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label small fw-semibold mb-0">Contraseña</label>
                                <a href="<?= base_url('olvide-password') ?>" class="small text-decoration-none">¿Olvidaste tu contraseña?</a>
                            </div>
                            <input type="password" class="form-control" id="password" name="password"
                                   autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mt-2">Ingresar al Aula</button>
                    </form>

                    <div class="border-top mt-4 pt-3 text-center small">
                        <div class="text-muted mb-1">¿Nuevo postulante?</div>
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-2">
                            <a href="<?= base_url('inscripcion') ?>" class="fw-semibold text-decoration-none">Preinscríbete aquí</a>
                            <span class="text-muted">·</span>
                            <a href="<?= base_url('inscripcion/estado') ?>" class="text-muted text-decoration-none">Consultar estado</a>
                        </div>
                    </div>
                </div>
            </div>
            <p class="text-center text-muted small mt-4 mb-0">Universidad Nacional del Callao · Centro Preuniversitario</p>
        </div>
    </div>
</div>
</body>
</html>
