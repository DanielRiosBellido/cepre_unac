<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Materiales Maestros | Portal Docente CEPRE-UNAC</title>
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
    <?= view('docente/partials/curso_tabs', [
        'asignacion'      => $asignacion,
        'aulas_grupo'     => $aulas_grupo,
        'pendientes_foro' => $pendientes_foro,
        'tab_activa'      => 'contenido',
    ]) ?>

    <?php
        $semanaActual    = (int) ($semana_actual ?? 1);
        $infoActual      = $semanas[$semanaActual] ?? null;
        $gruposComparten = $grupos_comparten ?? [];
        $mesActual       = min(4, max(1, (int) ceil($semanaActual / 4)));
        $mesesConfig     = [
            1 => ['titulo' => 'Mes 1: Sem 1-4',   'sub' => '1er Parcial',  'inicio' => 1,  'fin' => 4],
            2 => ['titulo' => 'Mes 2: Sem 5-8',   'sub' => '2do Parcial',  'inicio' => 5,  'fin' => 8],
            3 => ['titulo' => 'Mes 3: Sem 9-12',  'sub' => '3er Parcial',  'inicio' => 9,  'fin' => 12],
            4 => ['titulo' => 'Mes 4: Sem 13-16', 'sub' => 'Examen Final', 'inicio' => 13, 'fin' => 16],
        ];
    ?>

    <!-- Indicador de grupos que comparten este material maestro y su semana_actual -->
    <?php if (!empty($gruposComparten)): ?>
        <div class="apple-callout mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small">
                    <span class="fw-bold text-primary"><i class="bi bi-layers-fill me-1"></i>Material maestro compartido</span>
                    <span class="text-muted"> — Cada grupo desbloquea automáticamente hasta su semana vigente (solo si está en estado <strong>Publicado</strong>):</span>
                </div>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($gruposComparten as $gc): ?>
                        <span class="badge bg-white text-dark border tnum">
                            <?= esc($gc['grupo_nombre']) ?> · Sem. <?= (int) $gc['semana_actual'] ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- (a) Tarjeta Destacada: Semana Actual -->
    <div class="card border-0 shadow-sm border-start border-4 border-success mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div class="min-w-0 flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-warning text-dark fw-bold tnum">
                        <i class="bi bi-star-fill me-1"></i>Semana Actual (Semana <?= str_pad((string) $semanaActual, 2, '0', STR_PAD_LEFT) ?>)
                    </span>
                    <?php if ($infoActual): ?>
                        <?php if ((int) $infoActual['publicado'] === 1): ?>
                            <span class="badge bg-success"><i class="bi bi-eye-fill me-1"></i>Publicado</span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><i class="bi bi-eye-slash me-1"></i>Borrador</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <?php if ($infoActual): ?>
                    <h5 class="fw-bold mb-1 text-balance"><?= esc($infoActual['titulo']) ?></h5>
                    <?php if (!empty($infoActual['descripcion'])): ?>
                        <p class="small text-muted mb-2"><?= esc($infoActual['descripcion']) ?></p>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <?php if (!empty($infoActual['archivos'])): ?>
                            <?php foreach ($infoActual['archivos'] as $arch): ?>
                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1 py-1 px-2">
                                    <i class="bi bi-file-earmark-check"></i>
                                    <span class="text-truncate" style="max-width: 220px;"><?= esc($arch['nombre_original']) ?></span>
                                    <form action="<?= base_url('docente/curso/eliminar-archivo/' . (int) $arch['id_archivo']) ?>" method="post" class="d-inline m-0"
                                          onsubmit="return confirm('¿Eliminar este archivo del material maestro?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_asignacion" value="<?= (int) $asignacion['id_asignacion'] ?>">
                                        <button type="submit" class="btn btn-link p-0 ms-1 text-danger text-decoration-none lh-1 fw-bold" title="Eliminar archivo" aria-label="Eliminar archivo">×</button>
                                    </form>
                                </span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">Sin archivos adjuntos</span>
                        <?php endif; ?>

                        <?php if (!empty($infoActual['enlace_video'])): ?>
                            <a href="<?= esc($infoActual['enlace_video']) ?>" target="_blank" rel="noopener noreferrer" class="badge bg-primary-subtle text-primary text-decoration-none border border-primary-subtle">
                                <i class="bi bi-play-circle-fill me-1"></i>Video enlazado
                            </a>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($infoActual['actualizado_por_nombre']) && !empty($infoActual['actualizado_en'])): ?>
                        <div class="text-muted tnum" style="font-size: 0.74rem;">
                            <i class="bi bi-clock-history me-1"></i>Última edición: <?= esc($infoActual['actualizado_por_nombre']) ?> · <?= date('d/m/Y H:i', strtotime($infoActual['actualizado_en'])) ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <h6 class="fw-bold text-muted mb-1">Aún no se ha registrado material para la Semana <?= str_pad((string) $semanaActual, 2, '0', STR_PAD_LEFT) ?></h6>
                    <p class="small text-muted mb-0">Haz clic en el botón para subir el tema, boletines y enlace de clase grabada para todos los grupos de esta modalidad.</p>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto flex-shrink-0">
                <button type="button"
                        class="btn btn-success btn-sm fw-semibold btn-editar-semana btn-mobile-touch w-100 w-sm-auto"
                        data-bs-toggle="modal"
                        data-bs-target="#modalSemana"
                        data-semana="<?= $semanaActual ?>"
                        data-titulo="<?= esc($infoActual['titulo'] ?? '', 'attr') ?>"
                        data-descripcion="<?= esc($infoActual['descripcion'] ?? '', 'attr') ?>"
                        data-video="<?= esc($infoActual['enlace_video'] ?? '', 'attr') ?>"
                        data-publicado="<?= $infoActual ? (int) $infoActual['publicado'] : 1 ?>">
                    <i class="bi bi-cloud-arrow-up me-1"></i>Publicar / Editar Semana Actual
                </button>
            </div>
        </div>
    </div>

    <!-- (b) 4 Pestañas Mensuales en grilla 2x2 móvil / 4 columnas escritorio -->
    <ul class="nav nav-pills month-grid mb-3" id="tabsMesesDocente" role="tablist">
        <?php foreach ($mesesConfig as $numMes => $cfg): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $numMes === $mesActual ? 'active' : 'bg-white text-dark border' ?> fw-semibold"
                        id="tab-mes-doc-<?= $numMes ?>-btn"
                        data-bs-toggle="tab"
                        data-bs-target="#tab-mes-doc-<?= $numMes ?>"
                        type="button" role="tab">
                    <span><?= esc($cfg['titulo']) ?></span>
                    <small class="d-block fw-normal opacity-75" style="font-size: 0.72rem;"><?= esc($cfg['sub']) ?></small>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="tab-content">
        <?php foreach ($mesesConfig as $numMes => $cfg): ?>
            <div class="tab-pane fade <?= $numMes === $mesActual ? 'show active' : '' ?>" id="tab-mes-doc-<?= $numMes ?>" role="tabpanel">
                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 155px;">Semana</th>
                                    <th>Tema y última edición</th>
                                    <th>Materiales</th>
                                    <th style="width: 135px;">Estado</th>
                                    <th class="text-end" style="width: 135px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($s = $cfg['inicio']; $s <= $cfg['fin']; $s++):
                                    $info     = $semanas[$s] ?? null;
                                    $esActual = ($s === $semanaActual);
                                    $esPub    = $info && ((int) $info['publicado'] === 1);

                                    // Qué grupos ya desbloquearon esta semana según su semana_actual
                                    $gruposDesbloq = [];
                                    foreach ($gruposComparten as $gc) {
                                        if ($s <= (int) $gc['semana_actual']) {
                                            $gruposDesbloq[] = $gc['grupo_nombre'];
                                        }
                                    }
                                ?>
                                    <tr class="<?= $esActual ? 'table-primary' : '' ?>" data-semana-row="<?= $s ?>">
                                        <td class="fw-semibold">
                                            <div class="tnum">Semana <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?></div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php if ($esActual): ?>
                                                    <span class="badge bg-warning text-dark">Actual</span>
                                                <?php endif; ?>
                                                <?php if (!empty($gruposDesbloq)): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;" title="Visible para: <?= esc(implode(', ', $gruposDesbloq), 'attr') ?>">
                                                        <i class="bi bi-unlock-fill me-1"></i><?= esc(implode(', ', $gruposDesbloq)) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">
                                                        <i class="bi bi-lock me-1"></i>Programada
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($info): ?>
                                                <div class="fw-semibold text-balance"><?= esc($info['titulo']) ?></div>
                                                <?php if (!empty($info['descripcion'])): ?>
                                                    <small class="text-muted d-block"><?= esc($info['descripcion']) ?></small>
                                                <?php endif; ?>
                                                <?php if (!empty($info['actualizado_por_nombre']) && !empty($info['actualizado_en'])): ?>
                                                    <small class="text-muted d-block mt-1 tnum" style="font-size: 0.72rem;">
                                                        Última edición: <?= esc($info['actualizado_por_nombre']) ?> · <?= date('d/m/Y H:i', strtotime($info['actualizado_en'])) ?>
                                                    </small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted small fst-italic">Pendiente de registro</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php if ($info && !empty($info['archivos'])): ?>
                                                    <?php foreach ($info['archivos'] as $arch): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                                            <i class="bi bi-file-earmark-check"></i>
                                                            <span class="text-truncate" style="max-width: 170px;"><?= esc($arch['nombre_original']) ?></span>
                                                            <form action="<?= base_url('docente/curso/eliminar-archivo/' . (int) $arch['id_archivo']) ?>" method="post" class="d-inline m-0"
                                                                  onsubmit="return confirm('¿Eliminar este archivo?');">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="id_asignacion" value="<?= (int) $asignacion['id_asignacion'] ?>">
                                                                <button type="submit" class="btn btn-link p-0 ms-1 text-danger text-decoration-none lh-1 fw-bold" title="Eliminar archivo" aria-label="Eliminar archivo">×</button>
                                                            </form>
                                                        </span>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">Sin archivos</span>
                                                <?php endif; ?>

                                                <?php if ($info && !empty($info['enlace_video'])): ?>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                        <i class="bi bi-play-circle me-1"></i>Video
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($info): ?>
                                                <form action="<?= base_url('docente/curso/toggle-publicado') ?>" method="post" class="d-inline form-toggle-publicado">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id_curso_semana" value="<?= (int) $info['id_curso_semana'] ?>">
                                                    <input type="hidden" name="id_asignacion" value="<?= (int) $asignacion['id_asignacion'] ?>">
                                                    <button type="submit"
                                                            class="btn btn-sm fw-semibold text-nowrap <?= $esPub ? 'btn-outline-success' : 'btn-outline-secondary' ?>"
                                                            title="Clic para cambiar entre Publicado y Borrador">
                                                        <i class="bi <?= $esPub ? 'bi-eye-fill' : 'bi-eye-slash' ?> me-1"></i><?= $esPub ? 'Publicado' : 'Borrador' ?>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary">Sin crear</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <button type="button"
                                                    class="btn <?= $info ? 'btn-outline-primary' : 'btn-outline-success' ?> btn-sm btn-editar-semana text-nowrap"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalSemana"
                                                    data-semana="<?= $s ?>"
                                                    data-titulo="<?= esc($info['titulo'] ?? '', 'attr') ?>"
                                                    data-descripcion="<?= esc($info['descripcion'] ?? '', 'attr') ?>"
                                                    data-video="<?= esc($info['enlace_video'] ?? '', 'attr') ?>"
                                                    data-publicado="<?= $info ? (int) $info['publicado'] : 1 ?>">
                                                <i class="bi <?= $info ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-1"></i>
                                                <?= $info ? 'Editar' : 'Crear' ?>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal de Subida / Edición de Semana en curso_semanas -->
<div class="modal fade" id="modalSemana" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('docente/curso/guardar-semana') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id_asignacion" value="<?= (int) $asignacion['id_asignacion'] ?>">
            <input type="hidden" name="numero_semana" id="modalNumeroSemana" value="<?= $semanaActual ?>">

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalTituloHeader">Material Semanal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="modalTitulo">Título del Tema *</label>
                    <input type="text" name="titulo" id="modalTitulo" class="form-control" placeholder="Ej. Cinemática: MRU y MRUV" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="modalDescripcion">Indicaciones para el Estudiante</label>
                    <textarea name="descripcion" id="modalDescripcion" rows="2" class="form-control" placeholder="Indicaciones sobre el boletín o ejercicios..."></textarea>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Subir Materiales (puedes seleccionar varios)</label>
                        <input type="file" name="archivos[]" class="form-control form-control-sm" multiple accept=".pdf,.pptx,.docx,.xlsx,.zip,.png,.jpg,.jpeg">
                        <small class="text-muted">PDF, PPTX, DOCX, imágenes (máx. 15MB c/u).</small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold" for="modalEnlaceVideo">Enlace Clase Grabada (Opcional)</label>
                        <input type="url" name="enlace_video" id="modalEnlaceVideo" class="form-control form-control-sm" placeholder="https://youtube.com/...">
                    </div>
                </div>

                <div class="p-3 rounded surface-2 border d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="publicado" value="1" id="chkPublicadoSemana" checked>
                        <label class="form-check-label small fw-semibold" for="chkPublicadoSemana" id="lblEstadoSwitch">
                            Publicado (visible para los grupos al llegar a esta semana)
                        </label>
                    </div>
                    <span class="badge bg-success" id="badgeEstadoSwitch">Publicado</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">Guardar Material</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function() {
    const chkPub   = document.getElementById('chkPublicadoSemana');
    const lblPub   = document.getElementById('lblEstadoSwitch');
    const badgePub = document.getElementById('badgeEstadoSwitch');

    function syncSwitchUI() {
        if (!chkPub) return;
        if (chkPub.checked) {
            lblPub.textContent   = 'Publicado (visible para los grupos al llegar a esta semana)';
            badgePub.className   = 'badge bg-success';
            badgePub.textContent = 'Publicado';
        } else {
            lblPub.textContent   = 'Borrador (oculto para estudiantes hasta que lo publiques)';
            badgePub.className   = 'badge bg-secondary';
            badgePub.textContent = 'Borrador';
        }
    }

    if (chkPub) {
        chkPub.addEventListener('change', syncSwitchUI);
    }

    document.querySelectorAll('.btn-editar-semana').forEach(btn => {
        btn.addEventListener('click', function() {
            const sem = this.dataset.semana || '1';
            document.getElementById('modalNumeroSemana').value       = sem;
            document.getElementById('modalTituloHeader').textContent = 'Semana ' + sem.padStart(2, '0') + ' — Material Maestro';
            document.getElementById('modalTitulo').value             = this.dataset.titulo || '';
            document.getElementById('modalDescripcion').value        = this.dataset.descripcion || '';
            document.getElementById('modalEnlaceVideo').value        = this.dataset.video || '';
            if (chkPub) {
                chkPub.checked = (this.dataset.publicado !== '0');
                syncSwitchUI();
            }
        });
    });

    document.querySelectorAll('#tabsMesesDocente button[data-bs-toggle="tab"]').forEach(btn => {
        btn.addEventListener('shown.bs.tab', function() {
            document.querySelectorAll('#tabsMesesDocente button').forEach(b => {
                if (!b.classList.contains('active')) {
                    b.classList.add('bg-white', 'text-dark', 'border');
                } else {
                    b.classList.remove('bg-white', 'text-dark', 'border');
                }
            });
        });
    });
})();
</script>
</body>
</html>
