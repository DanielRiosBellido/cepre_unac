<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marcar Asistencia QR | CEPRE-UNAC</title>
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
    <div class="card border-0 shadow-sm mx-auto" style="max-width: 440px;">
        <div class="card-header bg-primary text-white fw-bold text-center">
            <i class="bi bi-qr-code-scan me-2"></i>Registro Automático de Asistencia
        </div>
        <div class="card-body text-center">
            <h5 class="fw-bold mb-1"><?= esc($aula['nombre']) ?></h5>
            <p class="small text-muted mb-3">Turno <?= esc($aula['turno']) ?></p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
            <?php endif; ?>

            <div id="estadoGps" class="alert alert-info py-2 small">
                Obteniendo tu ubicación GPS para verificar presencia en CEPRE-UNAC...
            </div>

            <form action="<?= base_url('estudiante/asistencia/registrar-qr') ?>" method="post" id="formQr">
                <?= csrf_field() ?>
                <input type="hidden" name="token_qr" value="<?= esc($token) ?>">
                <input type="hidden" name="latitud" id="inputLat">
                <input type="hidden" name="longitud" id="inputLng">

                <button type="submit" id="btnConfirmar" class="btn btn-success w-100 fw-semibold">
                    <i class="bi bi-check-circle me-1"></i>Confirmar Mi Asistencia Ahora
                </button>
            </form>

            <a href="<?= base_url('estudiante/dashboard') ?>" class="btn btn-link btn-sm mt-2">Volver a Mi Aula</a>
        </div>
    </div>
</div>

<script>
if (navigator.geolocation) {
    navigator.geolocation.getCurrentPosition(
        function(pos) {
            document.getElementById('inputLat').value = pos.coords.latitude;
            document.getElementById('inputLng').value = pos.coords.longitude;
            const estado = document.getElementById('estadoGps');
            estado.className = 'alert alert-success py-2 small';
            estado.textContent = 'Ubicación detectada correctamente. Pulsa Confirmar Asistencia.';
        },
        function() {
            const estado = document.getElementById('estadoGps');
            estado.className = 'alert alert-warning py-2 small';
            estado.textContent = 'No se pudo obtener GPS (en entorno local puedes continuar para pruebas).';
        },
        { enableHighAccuracy: true, timeout: 8000 }
    );
}
</script>
</body>
</html>
