<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Imprimible — <?= esc($aula['nombre']) ?></title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3 no-print">
        <a href="<?= base_url('admin/aulas?aula=' . $aula['id_aula']) ?>" class="btn btn-outline-secondary btn-sm">Volver a Aulas</a>
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-semibold">Imprimir Hoja QR del Aula</button>
    </div>

    <div class="card border-2 border-dark mx-auto text-center p-4 bg-white" style="max-width: 520px;">
        <h5 class="fw-bold text-uppercase mb-1">CEPRE - UNAC</h5>
        <p class="small text-muted mb-3">Control Automático de Asistencia por Aula y Horario</p>

        <h3 class="fw-bold text-primary mb-1"><?= esc($aula['nombre']) ?></h3>
        <p class="mb-3">
            <span class="badge bg-dark"><?= esc($aula['ciclo']) ?></span>
            <span class="badge bg-secondary"><?= esc($aula['grupo'] ?? 'Grupo I') ?></span>
            <span class="badge bg-info text-dark">Turno <?= esc($aula['turno']) ?></span>
        </p>

        <?php $urlQr = base_url('estudiante/asistencia/qr/' . $aula['token_qr']); ?>
        <div id="qrBox" class="d-flex justify-content-center my-3"></div>

        <p class="small text-muted mb-1">Escanea este código al ingresar a tu clase.</p>
        <p class="small text-danger fw-semibold mb-0">
            Requiere ubicación GPS activa dentro del campus CEPRE-UNAC (Av. Juan Pablo II 310, Bellavista).
        </p>
        <hr>
        <code class="small text-muted"><?= esc($urlQr) ?></code>
    </div>
</div>

<script>
new QRCode(document.getElementById('qrBox'), {
    text: '<?= esc($urlQr, 'js') ?>',
    width: 240,
    height: 240
});
</script>
</body>
</html>
