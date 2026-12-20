<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencias | Portal Docente CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body class="portal-docente bg-light">
<?= view('docente/partials/navbar', ['activo' => 'asistencias']) ?>
<div class="container py-4">
    <!-- Selector rápido superior: cambiar entre clases del día o de la semana sin volver al menú -->
    <?php if (!empty($todas_clases_semana) && count($todas_clases_semana) > 1): ?>
        <div class="card border-0 shadow-sm mb-3 quick-switcher-card" id="selectorRapidoClasesDocente">
            <div class="card-body py-2 px-3">
                <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">
                            <i class="bi bi-lightning-charge-fill me-1"></i>Cambio rápido
                        </span>
                        <label for="selectCambioRapidoClase" class="small text-muted mb-0 d-none d-lg-inline text-nowrap">
                            Cambiar de clase o sección sin volver al inicio:
                        </label>
                    </div>
                    <select id="selectCambioRapidoClase"
                            class="form-select form-select-sm flex-grow-1"
                            style="max-width: 460px;"
                            aria-label="Cambiar rápidamente entre tus clases del día o la semana"
                            onchange="if (this.value) window.location.href = this.value;">
                        <?php if (!empty($clases_hoy_docente)): ?>
                            <optgroup label="Clases de hoy (<?= esc($dia_hoy ?? 'Hoy') ?>)">
                                <?php foreach ($clases_hoy_docente as $ch):
                                    $chSalon = formatear_salon($ch['aula_nombre'] ?? '', $ch['codigo_fisico'] ?? null, ($ch['modalidad'] ?? '') === 'Virtual');
                                    $chUrl   = base_url('docente/curso/' . (int) $ch['id_asignacion'] . '/asistencias?asig=' . (int) $ch['id_asignacion']);
                                    $chSel   = ((int) $ch['id_asignacion'] === (int) $aula_sel['id_asignacion']);
                                ?>
                                    <option value="<?= esc($chUrl, 'attr') ?>" <?= $chSel ? 'selected' : '' ?>>
                                        <?= esc(substr((string) $ch['hora_inicio'], 0, 5)) ?> · <?= esc($ch['curso_nombre']) ?> — <?= esc($chSalon) ?> (<?= esc($ch['grupo_nombre']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                        <optgroup label="Todas mis secciones de la semana">
                            <?php foreach ($todas_clases_semana as $tc):
                                $tcSalon = formatear_salon($tc['aula_nombre'] ?? '', $tc['codigo_fisico'] ?? null, ($tc['modalidad'] ?? '') === 'Virtual');
                                $tcUrl   = base_url('docente/curso/' . (int) $tc['id_asignacion'] . '/asistencias?asig=' . (int) $tc['id_asignacion']);
                                $tcSel   = ((int) $tc['id_asignacion'] === (int) $aula_sel['id_asignacion']);
                                $tcHor   = !empty($tc['horario_resumen']) ? ' · ' . $tc['horario_resumen'] : '';
                            ?>
                                <option value="<?= esc($tcUrl, 'attr') ?>" <?= $tcSel ? 'selected' : '' ?>>
                                    <?= esc($tc['curso_nombre']) ?> — <?= esc($tcSalon) ?> (<?= esc($tc['grupo_nombre']) ?> · <?= esc($tc['turno']) ?>)<?= esc($tcHor) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <?php if (!empty($clases_hoy_docente) && count($clases_hoy_docente) > 1): ?>
                    <div class="d-flex flex-wrap gap-1 mt-2 pt-2 border-top">
                        <span class="small text-muted align-self-center me-1" style="font-size: 0.74rem;">Hoy:</span>
                        <?php foreach ($clases_hoy_docente as $ch):
                            $chSalon = formatear_salon($ch['aula_nombre'] ?? '', $ch['codigo_fisico'] ?? null, ($ch['modalidad'] ?? '') === 'Virtual');
                            $chUrl   = base_url('docente/curso/' . (int) $ch['id_asignacion'] . '/asistencias?asig=' . (int) $ch['id_asignacion']);
                            $chAct   = ((int) $ch['id_asignacion'] === (int) $aula_sel['id_asignacion']);
                        ?>
                            <a href="<?= esc($chUrl) ?>"
                               class="btn btn-sm py-1 px-2 tnum <?= $chAct ? 'btn-success' : 'btn-light border' ?>"
                               style="font-size: 0.75rem;">
                                <?= esc(substr((string) $ch['hora_inicio'], 0, 5)) ?> · <?= esc($chSalon) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <?= view('docente/partials/curso_tabs', [
        'asignacion'      => $asignacion,
        'aulas_grupo'     => $aulas_grupo,
        'pendientes_foro' => $pendientes_foro ?? 0,
        'tab_activa'      => 'asistencias',
    ]) ?>

    <?php
        $semanaActual = max(1, min(16, (int) ($semana_actual ?? $asignacion['semana_actual'] ?? 1)));
        $total        = count($estudiantes);
        $presentes    = count(array_filter($estudiantes, fn($e) => !empty($e['id_asistencia'])));
    ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm border-start border-4 border-success mb-3">
                <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center gap-2">
                    <span><i class="bi bi-building text-success me-2"></i>Seleccionar Sección</span>
                    <span class="badge <?= ($aula_sel['modalidad'] ?? '') === 'Virtual' ? 'badge-modalidad-virtual' : 'badge-modalidad-presencial' ?>">
                        <i class="bi <?= ($aula_sel['modalidad'] ?? '') === 'Virtual' ? 'bi-camera-video-fill' : 'bi-building-fill' ?> me-1"></i><?= esc($aula_sel['modalidad'] ?? 'Presencial') ?>
                    </span>
                </div>
                <div class="card-body">
                    <form method="get" action="<?= base_url('docente/curso/' . $asignacion['id_asignacion'] . '/asistencias') ?>">
                        <label class="form-label small fw-semibold">Sección asignada</label>
                        <select name="asig" class="form-select form-select-sm mb-2" onchange="this.form.submit()">
                            <?php foreach ($aulas_grupo as $ag):
                                $salonOpt = formatear_salon($ag['aula_nombre'] ?? '', $ag['codigo_fisico'] ?? null, ($ag['modalidad'] ?? '') === 'Virtual');
                            ?>
                                <option value="<?= $ag['id_asignacion'] ?>" <?= $ag['id_asignacion'] == $aula_sel['id_asignacion'] ? 'selected' : '' ?>>
                                    <?= esc($ag['grupo_nombre'] ?? '') ?> · <?= esc($salonOpt) ?> (<?= esc($ag['turno']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <small class="text-muted d-block">
                        <i class="bi bi-qr-code me-1"></i>Los alumnos marcan escaneando el <strong>QR Impreso del Aula</strong> + GPS.
                    </small>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-key-fill text-warning me-2"></i>PIN Rápido (Respaldo)</span>
                    <span class="badge bg-warning text-dark">Sem. <?= str_pad((string) $semanaActual, 2, '0', STR_PAD_LEFT) ?></span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="semanaAsistencia" class="form-label small fw-semibold">Semana</label>
                        <select id="semanaAsistencia" class="form-select form-select-sm">
                            <?php for ($i = 1; $i <= 16; $i++): ?>
                                <option value="<?= $i ?>" <?= $i === $semanaActual ? 'selected' : '' ?>>
                                    Semana <?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?><?= $i === $semanaActual ? ' (Actual)' : '' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <button type="button" id="btnGenerarPin" class="btn btn-success btn-sm w-100 fw-semibold btn-mobile-touch">
                        <i class="bi bi-shield-lock me-1"></i>Generar PIN de 6 Dígitos
                    </button>
                    <div id="cajaPinActivo" class="mt-3 p-3 bg-light rounded border text-center d-none">
                        <h2 class="fw-bold text-success mb-1" id="textoPin">------</h2>
                        <small class="text-danger d-block mb-2" id="textoExpira"></small>
                        <div id="contenedorQr" class="d-flex justify-content-center"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="min-w-0">
                        <i class="bi bi-people-fill text-success me-2"></i>Asistencia en Vivo — <?= esc(formatear_salon($aula_sel['aula_nombre'] ?? '', $aula_sel['codigo_fisico'] ?? null, ($aula_sel['modalidad'] ?? '') === 'Virtual')) ?>
                        <small class="text-muted fw-normal ms-1">(<?= esc($fecha_hoy) ?>)</small>
                    </span>
                    <span id="badgeConteoPresentes" class="badge bg-success px-2 py-1 flex-shrink-0" style="font-size: 0.85rem;">
                        <?= $presentes ?> / <?= $total ?> Presentes
                    </span>
                </div>
                <div id="alertaAsistenciaAjax" class="alert alert-danger py-2 px-3 m-3 mb-0 small d-none"></div>

                <!-- VISTA ESCRITORIO (>= 768px): Tabla intacta -->
                <div class="d-none d-md-block">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Código</th>
                                    <th>Estudiante</th>
                                    <th>Estado</th>
                                    <th class="text-nowrap">Hora / Método</th>
                                    <th class="text-end text-nowrap" style="width: 110px;">Manual</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($estudiantes)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted small py-4">
                                            No hay estudiantes matriculados en esta aula.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($estudiantes as $est):
                                        $estaPresente = !empty($est['id_asistencia']);
                                    ?>
                                        <tr class="fila-estudiante" data-id-estudiante="<?= (int) $est['id_usuario'] ?>">
                                            <td class="small text-muted tnum fw-semibold"><?= esc($est['codigo_usuario'] ?? '—') ?></td>
                                            <td class="fw-semibold"><?= esc($est['apellidos'] . ', ' . $est['nombres']) ?></td>
                                            <td class="col-estado">
                                                <?php if ($estaPresente): ?>
                                                    <span class="badge bg-success">Presente</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Pendiente</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted text-nowrap col-hora tnum">
                                                <?= !empty($est['hora_registro']) ? esc(substr($est['hora_registro'], 0, 5)) . ' (' . esc($est['metodo']) . ')' : '—' ?>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <form action="<?= base_url('docente/asistencia/marcar-manual') ?>" method="post" class="d-inline form-asistencia-manual">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id_asignacion" value="<?= $aula_sel['id_asignacion'] ?>">
                                                    <input type="hidden" name="id_estudiante" value="<?= $est['id_usuario'] ?>">
                                                    <button type="submit" class="btn btn-sm fw-semibold text-nowrap <?= $estaPresente ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-toggle-asistencia">
                                                        <i class="bi <?= $estaPresente ? 'bi-x-circle' : 'bi-check-circle' ?> me-1"></i><?= $estaPresente ? 'Quitar' : 'Marcar' ?>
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

                <!-- VISTA MÓVIL (< 768px): Tarjetas compactas sin scroll horizontal -->
                <div class="d-md-none p-3">
                    <?php if (empty($estudiantes)): ?>
                        <div class="text-center text-muted small py-3">
                            No hay estudiantes matriculados en esta aula.
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($estudiantes as $est):
                                $estaPresente = !empty($est['id_asistencia']);
                            ?>
                                <div class="asistencia-mobile-card fila-estudiante" data-id-estudiante="<?= (int) $est['id_usuario'] ?>">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-semibold text-dark lh-sm text-break">
                                                <?= esc($est['apellidos'] . ', ' . $est['nombres']) ?>
                                            </div>
                                            <div class="text-muted tnum mt-1" style="font-size: 0.76rem;">
                                                Código: <?= esc($est['codigo_usuario'] ?? '—') ?>
                                            </div>
                                        </div>
                                        <span class="col-estado flex-shrink-0">
                                            <?php if ($estaPresente): ?>
                                                <span class="badge bg-success">Presente</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Pendiente</span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                                        <div class="small text-muted col-hora tnum min-w-0 text-truncate">
                                            <?= !empty($est['hora_registro']) ? esc(substr($est['hora_registro'], 0, 5)) . ' (' . esc($est['metodo']) . ')' : 'Sin registro hoy' ?>
                                        </div>
                                        <form action="<?= base_url('docente/asistencia/marcar-manual') ?>" method="post" class="flex-shrink-0 form-asistencia-manual">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id_asignacion" value="<?= $aula_sel['id_asignacion'] ?>">
                                            <input type="hidden" name="id_estudiante" value="<?= $est['id_usuario'] ?>">
                                            <button type="submit" class="btn btn-sm fw-semibold text-nowrap px-3 <?= $estaPresente ? 'btn-outline-danger' : 'btn-outline-success' ?> btn-toggle-asistencia">
                                                <i class="bi <?= $estaPresente ? 'bi-x-circle' : 'bi-check-circle' ?> me-1"></i><?= $estaPresente ? 'Quitar' : 'Marcar' ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('btnGenerarPin').addEventListener('click', function() {
    const semana   = document.getElementById('semanaAsistencia').value;
    const formData = new FormData();
    formData.append('id_asignacion', '<?= $aula_sel['id_asignacion'] ?>');
    formData.append('numero_semana', semana);
    formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');

    fetch('<?= base_url('docente/asistencia/generar-pin') ?>', {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) { alert(data.mensaje); return; }
            document.getElementById('cajaPinActivo').classList.remove('d-none');
            document.getElementById('textoPin').textContent    = data.pin;
            document.getElementById('textoExpira').textContent = 'Válido hasta: ' + data.expira_en;
            const qrDiv = document.getElementById('contenedorQr');
            qrDiv.innerHTML = '';
            new QRCode(qrDiv, { text: data.url_qr, width: 130, height: 130 });
        })
        .catch(() => alert('Error al generar PIN.'));
});

document.querySelectorAll('.form-asistencia-manual').forEach(form => {
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const fila       = this.closest('.fila-estudiante');
        const idEst      = fila ? fila.dataset.idEstudiante : '';
        const btn        = this.querySelector('.btn-toggle-asistencia');
        const badgeTotal = document.getElementById('badgeConteoPresentes');
        const alertaErr  = document.getElementById('alertaAsistenciaAjax');
        const csrfName   = '<?= csrf_token() ?>';

        alertaErr.classList.add('d-none');
        btn.disabled = true;

        fetch(this.action, {
            method: 'POST',
            body: new FormData(this),
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(data => {
            if (!data.ok) {
                alertaErr.textContent = data.mensaje || 'No se pudo actualizar la asistencia.';
                alertaErr.classList.remove('d-none');
                return;
            }

            // Sincronizar fila de escritorio y tarjeta móvil para este estudiante
            const filas = idEst
                ? document.querySelectorAll(`.fila-estudiante[data-id-estudiante="${idEst}"]`)
                : [fila];

            filas.forEach(item => {
                if (!item) return;
                const colEstado = item.querySelector('.col-estado');
                const colHora   = item.querySelector('.col-hora');
                const itemBtn   = item.querySelector('.btn-toggle-asistencia');
                const esMovil   = item.classList.contains('asistencia-mobile-card');

                if (data.presente) {
                    if (colEstado) colEstado.innerHTML = '<span class="badge bg-success">Presente</span>';
                    if (colHora) colHora.textContent = (data.hora || '—') + (data.metodo ? ' (' + data.metodo + ')' : '');
                    if (itemBtn) {
                        itemBtn.className = 'btn btn-sm fw-semibold text-nowrap ' + (esMovil ? 'px-3 ' : '') + 'btn-outline-danger btn-toggle-asistencia';
                        itemBtn.innerHTML = '<i class="bi bi-x-circle me-1"></i>Quitar';
                    }
                } else {
                    if (colEstado) colEstado.innerHTML = '<span class="badge bg-secondary">Pendiente</span>';
                    if (colHora) colHora.textContent = esMovil ? 'Sin registro hoy' : '—';
                    if (itemBtn) {
                        itemBtn.className = 'btn btn-sm fw-semibold text-nowrap ' + (esMovil ? 'px-3 ' : '') + 'btn-outline-success btn-toggle-asistencia';
                        itemBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i>Marcar';
                    }
                }
            });

            if (badgeTotal && typeof data.presentes !== 'undefined' && typeof data.total !== 'undefined') {
                badgeTotal.textContent = `${data.presentes} / ${data.total} Presentes`;
            }

            if (data.csrf_hash) {
                document.querySelectorAll(`input[name="${csrfName}"]`).forEach(inp => {
                    inp.value = data.csrf_hash;
                });
            }
        })
        .catch(() => {
            alertaErr.textContent = 'Error de conexión al actualizar asistencia.';
            alertaErr.classList.remove('d-none');
        })
        .finally(() => {
            btn.disabled = false;
        });
    });
});
</script>
</body>
</html>
