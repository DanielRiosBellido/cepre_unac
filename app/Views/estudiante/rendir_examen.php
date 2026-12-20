<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($examen['titulo']) ?> | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-estudiante bg-light">

<nav class="navbar navbar-light navbar-glass">
    <div class="container">
        <span class="navbar-brand fw-bold">
            <i class="bi bi-pencil-square me-2"></i><?= esc($examen['curso_nombre']) ?> — <?= esc($examen['titulo']) ?>
        </span>
        <span class="badge bg-warning text-dark fs-6" id="temporizador">
            <i class="bi bi-clock me-1"></i><?= (int) $examen['duracion_minutos'] ?>:00
        </span>
    </div>
</nav>

<div class="container py-4" style="max-width: 820px;">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold mb-1"><?= esc($examen['titulo']) ?></h5>
                <small class="text-muted">
                    Semana <?= (int) $examen['numero_semana'] ?> ·
                    Correcta: +<?= number_format((float) $examen['puntos_por_pregunta'], 2) ?> pts ·
                    Incorrecta: -<?= number_format((float) $examen['puntos_en_contra'], 2) ?> pts
                </small>
                <?php if (!empty($examen['descripcion'])): ?>
                    <p class="small text-secondary mb-0 mt-1"><?= esc($examen['descripcion']) ?></p>
                <?php endif; ?>
            </div>
            <a href="<?= base_url('estudiante/dashboard') ?>" class="btn btn-outline-secondary btn-sm">Salir</a>
        </div>
    </div>

    <?php if (empty($preguntas)): ?>
        <div class="alert alert-info">Esta evaluación aún no tiene preguntas registradas.</div>
    <?php else: ?>
        <form action="<?= base_url('estudiante/examen/enviar') ?>" method="post" id="formExamen">
            <?= csrf_field() ?>
            <input type="hidden" name="id_examen" value="<?= (int) $examen['id_examen'] ?>">

            <?php foreach ($preguntas as $idx => $preg): ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="fw-bold mb-2">
                            <span class="badge bg-primary me-2">Pregunta <?= $idx + 1 ?></span>
                        </div>
                        <p class="mb-3"><?= nl2br(esc($preg['enunciado'])) ?></p>

                        <?php if (!empty($preg['imagen_ruta'])): ?>
                            <div class="mb-3">
                                <img src="<?= base_url($preg['imagen_ruta']) ?>" alt="Imagen pregunta" class="img-fluid rounded border" style="max-height: 240px;">
                            </div>
                        <?php endif; ?>

                        <div class="list-group">
                            <?php foreach ($preg['alternativas'] as $alt): ?>
                                <label class="list-group-item list-group-item-action d-flex align-items-start gap-2">
                                    <input class="form-check-input mt-1" type="radio"
                                           name="respuestas[<?= (int) $preg['id_pregunta'] ?>]"
                                           value="<?= (int) $alt['id_alternativa'] ?>">
                                    <span><strong><?= esc($alt['letra']) ?>)</strong> <?= esc($alt['texto']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="text-end mt-4">
                <button type="submit" class="btn btn-success fw-semibold px-4"
                        onclick="return confirm('¿Seguro que deseas enviar tus respuestas?')">
                    <i class="bi bi-check2-circle me-1"></i>Finalizar y Enviar Examen
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
let segundos = <?= (int) $examen['duracion_minutos'] ?> * 60;
const timerEl = document.getElementById('temporizador');
const formEl  = document.getElementById('formExamen');
if (timerEl && formEl && segundos > 0) {
    const interval = setInterval(() => {
        segundos--;
        const min = String(Math.floor(segundos / 60)).padStart(2, '0');
        const seg = String(segundos % 60).padStart(2, '0');
        timerEl.innerHTML = `<i class="bi bi-clock me-1"></i>${min}:${seg}`;
        if (segundos <= 0) {
            clearInterval(interval);
            formEl.submit();
        }
    }, 1000);
}
</script>
</body>
</html>
