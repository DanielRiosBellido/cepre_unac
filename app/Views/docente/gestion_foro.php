<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foro por Grupo | Portal Docente CEPRE-UNAC</title>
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
        'pendientes_foro' => $pendientes_foro ?? 0,
        'tab_activa'      => 'foro',
    ]) ?>

    <?php
        $grupoSel       = $grupo_sel ?? ['id_grupo' => 0, 'grupo_nombre' => 'Grupo único', 'semana_actual' => 1];
        $gruposDocente  = $grupos_docente ?? [];
        $semanaFiltro   = (int) ($semana_filtro ?? 0);
        $pendientesGrp  = (int) ($pendientes_grupo ?? 0);
        $totalActivas   = count(array_filter($dudas, static fn($d) => empty($d['eliminado'])));
    ?>

    <!-- Barra de contexto: Grupo + Semana + Estado -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div class="min-w-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h5 class="fw-bold mb-0">
                            <i class="bi bi-chat-dots-fill text-success me-2"></i>Foro · <?= esc($grupoSel['grupo_nombre']) ?>
                        </h5>
                        <span class="badge bg-warning text-dark tnum">Sem. actual <?= (int) $grupoSel['semana_actual'] ?></span>
                        <?php if ($pendientesGrp > 0): ?>
                            <span class="badge bg-danger text-white tnum"><?= $pendientesGrp ?> pendiente<?= $pendientesGrp > 1 ? 's' : '' ?></span>
                        <?php else: ?>
                            <span class="badge bg-success">Al día</span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-muted mt-1">
                        <?= esc($asignacion['curso']) ?> · <?= esc($asignacion['ciclo_nombre']) ?>
                        <?= $semanaFiltro > 0 ? ' · Filtrado: Semana ' . str_pad((string) $semanaFiltro, 2, '0', STR_PAD_LEFT) : ' · Todas las semanas' ?>
                    </div>
                </div>

                <!-- Filtro rápido de estado -->
                <div class="d-flex flex-wrap gap-1 flex-shrink-0" id="filtroDudasDocente">
                    <button type="button" class="btn btn-sm btn-outline-secondary active btn-mobile-touch" data-estado="todos">
                        Todas (<?= count($dudas) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-mobile-touch" data-estado="pendiente">
                        Pendientes (<?= $pendientesGrp ?>)
                    </button>
                </div>
            </div>

            <!-- Selectores rápidos de Grupo y Semana -->
            <form method="get" action="<?= base_url('docente/curso/' . (int) $asignacion['id_asignacion'] . '/foro') ?>" class="row g-2 align-items-end">
                <?php if (count($gruposDocente) > 1): ?>
                    <div class="col-12 col-sm-6 col-md-5">
                        <label class="form-label small mb-1" for="selGrupoForo">Cambiar de grupo</label>
                        <select name="grupo" id="selGrupoForo" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php foreach ($gruposDocente as $gd): ?>
                                <option value="<?= (int) $gd['id_grupo'] ?>" <?= (int) $gd['id_grupo'] === (int) $grupoSel['id_grupo'] ? 'selected' : '' ?>>
                                    <?= esc($gd['grupo_nombre']) ?> (Sem. <?= (int) $gd['semana_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <input type="hidden" name="grupo" value="<?= (int) $grupoSel['id_grupo'] ?>">
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label small mb-1" for="selSemanaForo">Filtrar por semana</label>
                    <select name="semana" id="selSemanaForo" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="0" <?= $semanaFiltro === 0 ? 'selected' : '' ?>>Todas las semanas</option>
                        <?php for ($i = 1; $i <= 16; $i++): ?>
                            <option value="<?= $i ?>" <?= $semanaFiltro === $i ? 'selected' : '' ?>>
                                Semana <?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?><?= $i === (int) $grupoSel['semana_actual'] ? ' (Actual)' : '' ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <?php if ($semanaFiltro > 0): ?>
                    <div class="col-12 col-md-3">
                        <a href="<?= base_url('docente/curso/' . (int) $asignacion['id_asignacion'] . '/foro?grupo=' . (int) $grupoSel['id_grupo']) ?>"
                           class="btn btn-outline-secondary btn-sm btn-mobile-touch w-100 w-md-auto">
                            Ver todas las semanas
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Hilos del foro -->
    <?php if (empty($dudas)): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted small">
                <i class="bi bi-chat-square-text display-6 d-block mb-2 opacity-50"></i>
                Aún no hay consultas publicadas en este grupo<?= $semanaFiltro > 0 ? ' para la Semana ' . str_pad((string) $semanaFiltro, 2, '0', STR_PAD_LEFT) : '' ?>.
            </div>
        </div>
    <?php else: ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($dudas as $duda):
                $idDuda      = (int) $duda['id_duda'];
                $eliminada   = !empty($duda['eliminado']);
                $esPendiente = !$eliminada && ((int) $duda['resuelto'] === 0);
            ?>
                <div class="card border-0 shadow-sm item-duda"
                     data-duda-id="<?= $idDuda ?>"
                     data-pendiente="<?= $esPendiente ? '1' : '0' ?>">
                    <div class="card-body p-3 p-sm-4">
                        <!-- Cabecera del hilo -->
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0 flex-grow-1">
                                <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                    <span class="badge bg-primary tnum">Semana <?= str_pad((string) $duda['numero_semana'], 2, '0', STR_PAD_LEFT) ?></span>
                                    <?php if (!empty($duda['aula_nombre'])): ?>
                                        <span class="badge bg-light text-muted border fw-normal" title="Salón de origen">
                                            <?= esc($duda['aula_nombre']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="fw-bold small text-dark ms-1"><?= esc($duda['estudiante_nombre']) ?></span>
                                    <?php if ($duda['editado']): ?>
                                        <span class="text-muted fst-italic" style="font-size: 0.72rem;">(editado)</span>
                                    <?php endif; ?>
                                </div>
                                <small class="text-muted d-block tnum">
                                    Tema: <?= esc($duda['titulo_tema']) ?> · <?= date('d/m/Y H:i', strtotime($duda['creado_en'])) ?>
                                </small>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                                <?php if (!$eliminada): ?>
                                    <?php if ((int) $duda['resuelto'] === 1): ?>
                                        <span class="badge bg-success"><i class="bi bi-check2-all me-1"></i>Resuelto</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i>Pendiente</span>
                                    <?php endif; ?>

                                    <form action="<?= base_url('docente/foro/duda/estado') ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_duda" value="<?= $idDuda ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Cambiar estado Resuelto / Pendiente">
                                            <i class="bi <?= (int) $duda['resuelto'] === 1 ? 'bi-arrow-counterclockwise' : 'bi-check2' ?> me-1"></i><?= (int) $duda['resuelto'] === 1 ? 'Reabrir' : 'Resolver' ?>
                                        </button>
                                    </form>

                                    <form action="<?= base_url('docente/foro/duda/eliminar') ?>" method="post" class="d-inline"
                                          onsubmit="return confirm('¿Eliminar lógicamente esta pregunta? Las respuestas del hilo se conservarán intactas.');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id_duda" value="<?= $idDuda ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Moderar / eliminar pregunta">
                                            <i class="bi bi-trash3 me-1"></i>Eliminar
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Cuerpo de la duda (0 fuga de texto/imagen cuando eliminada) -->
                        <?php if ($eliminada): ?>
                            <p class="small fst-italic text-muted mb-3">Pregunta eliminada</p>
                        <?php else: ?>
                            <p class="small mb-3 text-break"><?= nl2br(esc($duda['consulta'])) ?></p>

                            <?php if (!empty($duda['imagen_problema'])): ?>
                                <div class="mb-3">
                                    <button type="button"
                                            class="forum-thumb-btn js-open-lightbox"
                                            data-img-src="<?= esc(base_url($duda['imagen_problema']), 'attr') ?>"
                                            data-img-title="Consulta de <?= esc($duda['estudiante_nombre'], 'attr') ?>">
                                        <img src="<?= esc(base_url($duda['imagen_problema']), 'attr') ?>" alt="Imagen de consulta">
                                        <span class="forum-thumb-badge"><i class="bi bi-arrows-angle-expand me-1"></i>Ampliar</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Hilo mixto de respuestas (docentes y estudiantes) -->
                        <?php if (!empty($duda['respuestas'])): ?>
                            <div class="d-flex flex-column gap-2 mb-3">
                                <?php foreach ($duda['respuestas'] as $resp):
                                    $idResp    = (int) $resp['id_respuesta'];
                                    $respElim  = !empty($resp['eliminado']);
                                    $esDocResp = (($resp['autor_rol'] ?? '') === 'docente' || (int) ($resp['es_solucion_oficial'] ?? 0) === 1);
                                ?>
                                    <div class="<?= $esDocResp && !$respElim ? 'forum-reply-box' : 'p-3 rounded surface-2 border' ?>"
                                         data-respuesta-id="<?= $idResp ?>">
                                        <?php if ($respElim): ?>
                                            <p class="small fst-italic text-muted mb-0">Comentario eliminado</p>
                                        <?php else: ?>
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                                <div class="small fw-bold <?= $esDocResp ? 'text-primary' : 'text-dark' ?> d-flex flex-wrap align-items-center gap-1 min-w-0">
                                                    <span><?= esc($resp['autor_nombre']) ?></span>
                                                    <?php if ($esDocResp): ?>
                                                        <span class="badge bg-primary">Docente</span>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <i class="bi bi-patch-check-fill me-1"></i>Solución oficial
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary-subtle text-secondary fw-normal">Estudiante</span>
                                                    <?php endif; ?>
                                                    <?php if ($resp['editado']): ?>
                                                        <span class="text-muted fw-normal fst-italic" style="font-size: 0.71rem;">(editado)</span>
                                                    <?php endif; ?>
                                                </div>

                                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                    <?php if ($resp['puede_editar']): ?>
                                                        <button type="button"
                                                                class="btn btn-outline-secondary btn-sm py-0 px-2"
                                                                data-bs-toggle="collapse"
                                                                data-bs-target="#editRespDoc-<?= $idResp ?>"
                                                                title="Editar mi respuesta">
                                                            <i class="bi bi-pencil me-1"></i>Editar
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($resp['puede_eliminar']): ?>
                                                        <form action="<?= base_url('docente/foro/respuesta/eliminar') ?>" method="post" class="d-inline"
                                                              onsubmit="return confirm('¿Eliminar lógicamente este comentario?');">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="id_respuesta" value="<?= $idResp ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Eliminar comentario">
                                                                <i class="bi bi-trash3"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <p class="small mb-2 text-break"><?= nl2br(esc($resp['respuesta'])) ?></p>

                                            <?php if (!empty($resp['imagen_solucion'])): ?>
                                                <div class="mb-2">
                                                    <button type="button"
                                                            class="forum-thumb-btn js-open-lightbox"
                                                            data-img-src="<?= esc(base_url($resp['imagen_solucion']), 'attr') ?>"
                                                            data-img-title="Respuesta de <?= esc($resp['autor_nombre'], 'attr') ?>">
                                                        <img src="<?= esc(base_url($resp['imagen_solucion']), 'attr') ?>" alt="Imagen de respuesta">
                                                        <span class="forum-thumb-badge"><i class="bi bi-arrows-angle-expand me-1"></i>Ampliar</span>
                                                    </button>
                                                </div>
                                            <?php endif; ?>

                                            <?php if ($resp['puede_editar']): ?>
                                                <div class="collapse mt-2" id="editRespDoc-<?= $idResp ?>">
                                                    <form action="<?= base_url('docente/foro/respuesta/editar') ?>" method="post" class="bg-white p-2 rounded border">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id_respuesta" value="<?= $idResp ?>">
                                                        <textarea name="respuesta" rows="2" class="form-control form-control-sm mb-2" required><?= esc($resp['respuesta']) ?></textarea>
                                                        <div class="d-flex justify-content-end gap-2">
                                                            <button type="button" class="btn btn-light btn-sm"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#editRespDoc-<?= $idResp ?>">Cancelar</button>
                                                            <button type="submit" class="btn btn-success btn-sm fw-semibold">Guardar cambios</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Formulario de respuesta oficial (solo si la duda no fue eliminada) -->
                        <?php if (!$eliminada): ?>
                            <form action="<?= base_url('docente/foro/responder') ?>" method="post" enctype="multipart/form-data" class="pt-3 border-top">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_duda" value="<?= $idDuda ?>">
                                <div class="mb-2">
                                    <textarea name="respuesta" rows="2" class="form-control form-control-sm" placeholder="Escribe la explicación o solución oficial..." required></textarea>
                                </div>
                                <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
                                    <div class="file-picker-apple">
                                        <input type="file"
                                               name="imagen_solucion"
                                               id="imgSolDoc-<?= $idDuda ?>"
                                               accept="image/*"
                                               class="d-none input-foro-archivo"
                                               data-label-target="#lblImgSolDoc-<?= $idDuda ?>">
                                        <label for="imgSolDoc-<?= $idDuda ?>" class="btn btn-outline-secondary btn-sm file-picker-label mb-0">
                                            <i class="bi bi-image"></i>
                                            <span>Adjuntar imagen</span>
                                        </label>
                                        <span id="lblImgSolDoc-<?= $idDuda ?>" class="small text-muted text-truncate min-w-0">Opcional</span>
                                    </div>
                                    <button type="submit" class="btn btn-success btn-sm fw-semibold px-3 flex-shrink-0 btn-mobile-touch">
                                        <i class="bi bi-send me-1"></i>Publicar respuesta oficial
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Lightbox para imágenes del Foro -->
<div class="modal fade" id="modalLightboxForoDoc" tabindex="-1" aria-labelledby="lightboxForoDocTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-truncate pe-3" id="lightboxForoDocTitulo">Vista previa de imagen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center bg-light p-3">
                <img id="lightboxForoDocImg" src="" alt="Vista ampliada" class="img-fluid rounded" style="max-height: 72vh; object-fit: contain;">
            </div>
            <div class="modal-footer justify-content-between">
                <a id="lightboxForoDocLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir original
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('#filtroDudasDocente button').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('#filtroDudasDocente button').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const estado = this.dataset.estado;
        document.querySelectorAll('.item-duda').forEach(card => {
            card.style.display = (estado === 'todos' || card.dataset.pendiente === '1') ? 'block' : 'none';
        });
    });
});

document.querySelectorAll('.input-foro-archivo').forEach(input => {
    input.addEventListener('change', function() {
        const target = this.dataset.labelTarget ? document.querySelector(this.dataset.labelTarget) : null;
        if (!target) return;
        target.textContent = (this.files && this.files.length > 0) ? this.files[0].name : 'Opcional';
    });
});

(function() {
    const modalEl = document.getElementById('modalLightboxForoDoc');
    if (!modalEl) return;
    const modalObj = new bootstrap.Modal(modalEl);
    const imgEl    = document.getElementById('lightboxForoDocImg');
    const titleEl  = document.getElementById('lightboxForoDocTitulo');
    const linkEl   = document.getElementById('lightboxForoDocLink');

    document.querySelectorAll('.js-open-lightbox').forEach(btn => {
        btn.addEventListener('click', function() {
            const src   = this.dataset.imgSrc || '';
            const title = this.dataset.imgTitle || 'Imagen adjunta';
            imgEl.src           = src;
            titleEl.textContent = title;
            linkEl.href         = src;
            modalObj.show();
        });
    });
})();
</script>
</body>
</html>
