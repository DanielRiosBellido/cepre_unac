<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($curso['curso_nombre']) ?> | Aula Virtual CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-estudiante bg-light">
<?= view('estudiante/partials/navbar', ['activo' => 'cursos']) ?>

<div class="container py-4">
    <!-- Cabecera del curso -->
    <div class="mb-3">
        <a href="<?= base_url('estudiante/dashboard') ?>" class="text-decoration-none small fw-semibold d-inline-flex align-items-center mb-1">
            <i class="bi bi-arrow-left me-1"></i>Volver a mi panel
        </a>
        <h3 class="fw-bold mb-1 text-balance"><?= esc($curso['curso_nombre']) ?></h3>
        <div class="text-muted small d-flex flex-wrap align-items-center gap-2">
            <span><i class="bi bi-person-video3 me-1"></i>Docente: <?= $curso['docente_nombre'] ? esc($curso['docente_nombre']) : 'Por asignar' ?></span>
            <span class="d-none d-sm-inline">·</span>
            <span><?= esc($curso['aula_nombre']) ?> (<?= esc($curso['turno']) ?> · <?= esc($curso['modalidad'] ?? 'Presencial') ?>)</span>
            <?php if (!empty($curso['grupo_nombre'])): ?>
                <span class="d-none d-sm-inline">·</span>
                <span><?= esc($curso['grupo_nombre']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?= view('estudiante/partials/ciclo_banner', [
        'matricula'    => $matricula ?? null,
        'matriculas'   => $matriculas ?? [],
        'solo_lectura' => !empty($solo_lectura),
    ]) ?>

    <?php if (empty($solo_lectura)): ?>
    <!-- (a) Tarjeta destacada de Asistencia por PIN -->
    <div class="attendance-pin-card p-3 p-sm-4 mb-4">
        <form action="<?= base_url('estudiante/asistencia/marcar') ?>" method="post" class="row g-3 align-items-center">
            <?= csrf_field() ?>
            <div class="col-12 col-lg-6">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="ios-resource-icon is-video">
                        <i class="bi bi-qr-code-scan"></i>
                    </span>
                    <div class="min-w-0">
                        <div class="fw-bold text-dark">Asistencia por PIN de clase</div>
                        <div class="small text-muted">Ingresa el código de 6 dígitos que muestra tu docente</div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <input type="text"
                           name="codigo_pin"
                           class="form-control attendance-pin-input flex-grow-1"
                           maxlength="6"
                           pattern="\d{6}"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           placeholder="000000"
                           aria-label="Código PIN de 6 dígitos"
                           required>
                    <button type="submit" class="btn btn-success fw-semibold px-4 flex-shrink-0 btn-touch">
                        <i class="bi bi-check2-circle me-1"></i>Marcar asistencia
                    </button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php
        $semanaActual = (int) ($semana_actual ?? 1);
        $mesActual    = min(4, max(1, (int) ceil($semanaActual / 4)));
        $mesesConfig  = [
            1 => ['titulo' => 'Mes 1: Sem 1-4',   'sub' => '1er Parcial',  'inicio' => 1,  'fin' => 4],
            2 => ['titulo' => 'Mes 2: Sem 5-8',   'sub' => '2do Parcial',  'inicio' => 5,  'fin' => 8],
            3 => ['titulo' => 'Mes 3: Sem 9-12',  'sub' => '3er Parcial',  'inicio' => 9,  'fin' => 12],
            4 => ['titulo' => 'Mes 4: Sem 13-16', 'sub' => 'Examen Final', 'inicio' => 13, 'fin' => 16],
        ];
    ?>

    <!-- (b) 4 Pestañas Mensuales en grilla 2x2 móvil / 4 columnas escritorio -->
    <ul class="nav nav-pills month-grid mb-3" id="tabsMesesCurso" role="tablist">
        <?php foreach ($mesesConfig as $numMes => $cfg): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $numMes === $mesActual ? 'active' : 'bg-white text-dark border' ?> fw-semibold"
                        id="tab-mes-<?= $numMes ?>-btn"
                        data-bs-toggle="tab"
                        data-bs-target="#tab-mes-<?= $numMes ?>"
                        type="button" role="tab">
                    <span><?= esc($cfg['titulo']) ?></span>
                    <small class="d-block fw-normal opacity-75" style="font-size: 0.72rem;"><?= esc($cfg['sub']) ?></small>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="tab-content" id="tabsMesesCursoContent">
        <?php foreach ($mesesConfig as $numMes => $cfg): ?>
            <div class="tab-pane fade <?= $numMes === $mesActual ? 'show active' : '' ?>" id="tab-mes-<?= $numMes ?>" role="tabpanel">
                <div class="accordion shadow-sm" id="acordeonMes<?= $numMes ?>">
                    <?php for ($s = $cfg['inicio']; $s <= $cfg['fin']; $s++):
                        $esFutura   = ($s > $semanaActual);
                        $contenido  = $esFutura ? null : ($semanas[$s] ?? null);
                        $examenes   = $esFutura ? [] : ($examenesPorSemana[$s] ?? []);
                        $dudasSem   = $esFutura ? [] : ($foroPorSemana[$s] ?? []);
                        $esActual   = ($s === $semanaActual);
                        $abierto    = $esActual ? 'show' : '';
                        $colapsado  = $esActual ? '' : 'collapsed';

                        $numDudas   = count($dudasSem);
                        $pendDudas  = 0;
                        foreach ($dudasSem as $dCheck) {
                            if (!$dCheck['eliminado'] && (int) ($dCheck['resuelto'] ?? 0) !== 1) {
                                $pendDudas++;
                            }
                        }
                    ?>
                        <div class="accordion-item border-0 mb-2 rounded overflow-hidden">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?= $colapsado ?> fw-semibold bg-white" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#semana-<?= $s ?>">
                                    <div class="d-flex flex-column flex-sm-row align-items-start align-items-sm-center gap-1 gap-sm-2 w-100 min-w-0 pe-2">
                                        <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                                            <span class="badge <?= $esFutura ? 'bg-secondary' : 'text-white' ?>"
                                                  <?= !$esFutura ? 'style="background-color: ' . esc($curso['color_hex'], 'attr') . ';"' : '' ?>>
                                                Semana <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?>
                                            </span>
                                            <?php if ($esActual): ?>
                                                <span class="badge bg-warning text-dark">Semana actual</span>
                                            <?php elseif ($esFutura): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border">
                                                    <i class="bi bi-lock-fill me-1"></i>Aún no disponible
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($contenido && (int) $contenido['visto'] > 0): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex d-sm-none align-items-center">
                                                    <i class="bi bi-check2-circle me-1"></i>Revisado
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="min-w-0 flex-grow-1">
                                            <?php if ($esFutura): ?>
                                                <span class="text-muted fw-normal fst-italic d-block">Se desbloquea en la Semana <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?></span>
                                            <?php elseif ($contenido && !empty($contenido['titulo'])): ?>
                                                <span class="text-balance d-block"><?= esc($contenido['titulo']) ?></span>
                                            <?php else: ?>
                                                <span class="text-muted fw-normal fst-italic d-block">Contenido aún no publicado</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($contenido && (int) $contenido['visto'] > 0): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle d-none d-sm-inline-flex align-items-center flex-shrink-0 ms-sm-auto me-sm-2">
                                                <i class="bi bi-check2-circle me-1"></i>Revisado
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </button>
                            </h2>

                            <div id="semana-<?= $s ?>" class="accordion-collapse collapse <?= $abierto ?>" data-bs-parent="#acordeonMes<?= $numMes ?>">
                                <div class="accordion-body bg-white border-top">
                                    <?php if ($esFutura): ?>
                                        <div class="d-flex align-items-center gap-3 p-3 rounded surface-2 text-muted small">
                                            <i class="bi bi-lock fs-5 flex-shrink-0"></i>
                                            <div>
                                                <div class="fw-semibold text-dark">Semana aún no disponible</div>
                                                <div>El material y el foro de la Semana <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?> se habilitarán automáticamente cuando tu grupo avance a esta semana.</div>
                                            </div>
                                        </div>
                                    <?php else: ?>

                                        <?php if (!$contenido && empty($examenes)): ?>
                                            <p class="text-muted small mb-3">El docente aún no ha publicado material ni evaluaciones para esta semana.</p>
                                        <?php else: ?>
                                            <!-- (d) Indicaciones del docente: callout suave estilo Apple -->
                                            <?php if (!empty($contenido['descripcion'])): ?>
                                                <div class="apple-callout mb-3">
                                                    <div class="apple-callout-title mb-1">
                                                        <i class="bi bi-info-circle-fill me-1"></i>Indicaciones del docente
                                                    </div>
                                                    <p class="mb-0 small"><?= nl2br(esc($contenido['descripcion'])) ?></p>
                                                </div>
                                            <?php endif; ?>

                                            <!-- (e) Recursos: tarjetas-fila prominentes estilo iOS -->
                                            <?php
                                                $tieneRecursos = !empty($contenido['archivos']) || !empty($contenido['enlace_video']) || !empty($examenes);
                                            ?>
                                            <?php if ($tieneRecursos): ?>
                                                <div class="d-flex flex-column gap-2 mb-4">
                                                    <?php if (!empty($contenido['archivos'])): ?>
                                                        <?php foreach ($contenido['archivos'] as $arch):
                                                            $extArch = strtoupper(pathinfo((string) $arch['nombre_original'], PATHINFO_EXTENSION) ?: 'ARCHIVO');
                                                        ?>
                                                            <a href="<?= base_url('estudiante/material/descargar-archivo/' . $arch['id_archivo']) ?>"
                                                               class="ios-resource-row">
                                                                <span class="ios-resource-icon is-pdf">
                                                                    <i class="bi <?= $extArch === 'PDF' ? 'bi-file-earmark-pdf-fill' : 'bi-file-earmark-arrow-down-fill' ?>"></i>
                                                                </span>
                                                                <div class="flex-grow-1 min-w-0">
                                                                    <div class="ios-resource-title"><?= esc($arch['nombre_original']) ?></div>
                                                                    <div class="ios-resource-sub">Material descargable · <?= esc($extArch) ?></div>
                                                                </div>
                                                                <i class="bi bi-chevron-right text-muted flex-shrink-0"></i>
                                                            </a>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>

                                                    <?php if (!empty($contenido['enlace_video'])): ?>
                                                        <a href="<?= esc($contenido['enlace_video']) ?>" target="_blank" rel="noopener noreferrer"
                                                           class="ios-resource-row">
                                                            <span class="ios-resource-icon is-video">
                                                                <i class="bi bi-play-circle-fill"></i>
                                                            </span>
                                                            <div class="flex-grow-1 min-w-0">
                                                                <div class="ios-resource-title">Ver Clase Grabada</div>
                                                                <div class="ios-resource-sub">Abrir video de la sesión en una pestaña nueva</div>
                                                            </div>
                                                            <i class="bi bi-box-arrow-up-right text-muted flex-shrink-0"></i>
                                                        </a>
                                                    <?php endif; ?>

                                                    <?php foreach ($examenes as $ex): ?>
                                                        <?php if (!empty($solo_lectura)): ?>
                                                            <div class="ios-resource-row opacity-75">
                                                                <span class="ios-resource-icon is-exam">
                                                                    <i class="bi bi-lock-fill"></i>
                                                                </span>
                                                                <div class="flex-grow-1 min-w-0">
                                                                    <div class="ios-resource-title text-balance">Práctica: <?= esc($ex['titulo']) ?></div>
                                                                    <div class="ios-resource-sub">Ciclo finalizado · Evaluación cerrada</div>
                                                                </div>
                                                            </div>
                                                        <?php else: ?>
                                                            <a href="<?= base_url('estudiante/examen/rendir/' . $ex['id_examen']) ?>"
                                                               class="ios-resource-row">
                                                                <span class="ios-resource-icon is-exam">
                                                                    <i class="bi bi-pencil-square"></i>
                                                                </span>
                                                                <div class="flex-grow-1 min-w-0">
                                                                    <div class="ios-resource-title text-balance">Práctica: <?= esc($ex['titulo']) ?></div>
                                                                    <div class="ios-resource-sub">Evaluación en línea · <?= (int) $ex['duracion_minutos'] ?> min</div>
                                                                </div>
                                                                <i class="bi bi-chevron-right text-muted flex-shrink-0"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                        <!-- (f) Foro de Consultas semanal por (ciclo, grupo, curso, semana) — CERRADO por defecto -->
                                        <div class="forum-shell">
                                            <button type="button"
                                                    class="forum-toggle-bar"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#foroSemana-<?= $s ?>"
                                                    aria-expanded="false"
                                                    aria-controls="foroSemana-<?= $s ?>">
                                                <span class="d-flex flex-wrap align-items-center gap-2 min-w-0">
                                                    <i class="bi bi-chat-left-text text-primary flex-shrink-0"></i>
                                                    <span>Foro de consultas</span>
                                                    <span class="badge bg-dark rounded-pill"><?= $numDudas ?></span>
                                                    <?php if ($numDudas === 0): ?>
                                                        <span class="badge bg-secondary">Sin dudas</span>
                                                    <?php elseif ($pendDudas > 0): ?>
                                                        <span class="badge bg-warning"><?= $pendDudas ?> pendiente<?= $pendDudas > 1 ? 's' : '' ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Resuelto</span>
                                                    <?php endif; ?>
                                                </span>
                                                <i class="bi bi-chevron-down forum-chevron"></i>
                                            </button>

                                            <div class="collapse border-top" id="foroSemana-<?= $s ?>">
                                                <div class="p-3">
                                                    <!-- Barra superior del foro -->
                                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                                        <span class="small text-muted">
                                                            <?= esc($curso['grupo_nombre']) ?> · Semana <?= str_pad((string) $s, 2, '0', STR_PAD_LEFT) ?>
                                                        </span>
                                                        <?php if (empty($solo_lectura)): ?>
                                                            <button type="button"
                                                                    class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#formForoSemana-<?= $s ?>"
                                                                    aria-expanded="false"
                                                                    aria-controls="formForoSemana-<?= $s ?>">
                                                                <i class="bi bi-plus-lg me-1"></i>Nueva consulta
                                                            </button>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">Solo lectura</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <?php if (empty($solo_lectura)): ?>
                                                    <!-- Formulario colapsable de nueva consulta -->
                                                    <div class="collapse mb-3" id="formForoSemana-<?= $s ?>">
                                                        <form action="<?= base_url('estudiante/foro/publicar') ?>" method="post"
                                                              enctype="multipart/form-data"
                                                              class="bg-white p-3 rounded border">
                                                            <?= csrf_field() ?>
                                                            <input type="hidden" name="id_asignacion" value="<?= (int) $curso['id_asignacion'] ?>">
                                                            <input type="hidden" name="numero_semana" value="<?= $s ?>">
                                                            <div class="mb-2">
                                                                <label class="form-label small mb-1" for="consultaSem-<?= $s ?>">Tu consulta</label>
                                                                <textarea name="consulta" id="consultaSem-<?= $s ?>" rows="3" class="form-control form-control-sm"
                                                                          placeholder="Escribe tu duda sobre el boletín o teoría de esta semana..." required></textarea>
                                                            </div>
                                                            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2 mt-2">
                                                                <div class="file-picker-apple">
                                                                    <input type="file"
                                                                           name="imagen_problema"
                                                                           id="imgForo-<?= $s ?>"
                                                                           accept="image/*"
                                                                           class="d-none input-foro-archivo"
                                                                           data-label-target="#nombreImgForo-<?= $s ?>">
                                                                    <label for="imgForo-<?= $s ?>" class="btn btn-outline-secondary btn-sm file-picker-label mb-0">
                                                                        <i class="bi bi-image"></i>
                                                                        <span>Adjuntar imagen</span>
                                                                    </label>
                                                                    <span id="nombreImgForo-<?= $s ?>" class="small text-muted text-truncate min-w-0">Opcional</span>
                                                                </div>
                                                                <button type="submit" class="btn btn-primary btn-sm px-3 flex-shrink-0">
                                                                    <i class="bi bi-send me-1"></i>Publicar Consulta
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                    <?php endif; ?>

                                                    <!-- Listado de hilos -->
                                                    <?php if (empty($dudasSem)): ?>
                                                        <div class="text-muted small text-center py-2">
                                                            Aún no hay consultas en esta semana. ¡Sé el primero en preguntar!
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="d-flex flex-column gap-2">
                                                            <?php foreach ($dudasSem as $duda):
                                                                $resuelto    = ((int) $duda['resuelto'] === 1);
                                                                $numResp     = count($duda['respuestas']);
                                                                $tieneImagen = (!$duda['eliminado'] && !empty($duda['imagen_problema']));
                                                                if (!$tieneImagen) {
                                                                    foreach ($duda['respuestas'] as $rImg) {
                                                                        if (!$rImg['eliminado'] && !empty($rImg['imagen_solucion'])) {
                                                                            $tieneImagen = true;
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                $idHilo = 'hiloDuda-' . (int) $duda['id_duda'];
                                                            ?>
                                                                <div class="forum-thread-card" data-duda-id="<?= (int) $duda['id_duda'] ?>">
                                                                    <button type="button"
                                                                            class="forum-thread-trigger"
                                                                            data-bs-toggle="collapse"
                                                                            data-bs-target="#<?= $idHilo ?>"
                                                                            aria-expanded="false"
                                                                            aria-controls="<?= $idHilo ?>">
                                                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                                                            <div class="d-flex flex-wrap align-items-center gap-1 min-w-0">
                                                                                <span class="fw-semibold small text-truncate">
                                                                                    <?= esc($duda['autor_nombre']) ?>
                                                                                </span>
                                                                                <?php if (!empty($duda['aula_nombre'])): ?>
                                                                                    <span class="badge bg-light text-muted border fw-normal" style="font-size: 0.68rem;">
                                                                                        <?= esc($duda['aula_nombre']) ?>
                                                                                    </span>
                                                                                <?php endif; ?>
                                                                                <?php if ($duda['editado']): ?>
                                                                                    <span class="text-muted fst-italic" style="font-size: 0.70rem;">(editado)</span>
                                                                                <?php endif; ?>
                                                                            </div>
                                                                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                                                <?php if (!$duda['eliminado']): ?>
                                                                                    <?php if ($resuelto): ?>
                                                                                        <span class="badge bg-success">Resuelto</span>
                                                                                    <?php else: ?>
                                                                                        <span class="badge bg-secondary">Pendiente</span>
                                                                                    <?php endif; ?>
                                                                                <?php endif; ?>
                                                                                <i class="bi bi-chevron-down forum-chevron small"></i>
                                                                            </div>
                                                                        </div>

                                                                        <?php if ($duda['eliminado']): ?>
                                                                            <div class="forum-preview fst-italic text-muted mb-2">Pregunta eliminada</div>
                                                                        <?php else: ?>
                                                                            <div class="forum-preview mb-2"><?= esc($duda['consulta']) ?></div>
                                                                        <?php endif; ?>

                                                                        <div class="d-flex flex-wrap align-items-center gap-3 text-muted" style="font-size: 0.75rem;">
                                                                            <span>
                                                                                <i class="bi bi-chat-dots me-1"></i><?= $numResp ?> <?= $numResp === 1 ? 'respuesta' : 'respuestas' ?>
                                                                            </span>
                                                                            <?php if ($tieneImagen): ?>
                                                                                <span class="text-primary">
                                                                                    <i class="bi bi-image me-1"></i>Incluye imagen
                                                                                </span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </button>

                                                                    <div class="collapse border-top" id="<?= $idHilo ?>">
                                                                        <div class="p-3">
                                                                            <?php if ($duda['eliminado']): ?>
                                                                                <p class="small fst-italic text-muted mb-2">Pregunta eliminada</p>
                                                                            <?php else: ?>
                                                                                <p class="small mb-2 text-break"><?= nl2br(esc($duda['consulta'])) ?></p>

                                                                                <?php if (!empty($duda['imagen_problema'])): ?>
                                                                                    <div class="mb-3">
                                                                                        <button type="button"
                                                                                                class="forum-thumb-btn js-open-lightbox"
                                                                                                data-img-src="<?= esc(base_url($duda['imagen_problema']), 'attr') ?>"
                                                                                                data-img-title="Imagen de consulta — <?= esc($duda['autor_nombre'], 'attr') ?>">
                                                                                            <img src="<?= esc(base_url($duda['imagen_problema']), 'attr') ?>" alt="Imagen de ejercicio">
                                                                                            <span class="forum-thumb-badge"><i class="bi bi-arrows-angle-expand me-1"></i>Ampliar</span>
                                                                                        </button>
                                                                                    </div>
                                                                                <?php endif; ?>

                                                                                <?php if ($duda['puede_editar'] || $duda['puede_eliminar']): ?>
                                                                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                                                                        <?php if ($duda['puede_editar']): ?>
                                                                                            <button type="button"
                                                                                                    class="btn btn-outline-secondary btn-sm py-1 px-2"
                                                                                                    data-bs-toggle="collapse"
                                                                                                    data-bs-target="#editDuda-<?= (int) $duda['id_duda'] ?>"
                                                                                                    aria-expanded="false">
                                                                                                <i class="bi bi-pencil me-1"></i>Editar
                                                                                            </button>
                                                                                        <?php endif; ?>
                                                                                        <?php if ($duda['puede_eliminar']): ?>
                                                                                            <form action="<?= base_url('estudiante/foro/duda/eliminar') ?>" method="post" class="d-inline"
                                                                                                  onsubmit="return confirm('¿Eliminar esta pregunta? Se mantendrán las respuestas del hilo.');">
                                                                                                <?= csrf_field() ?>
                                                                                                <input type="hidden" name="id_duda" value="<?= (int) $duda['id_duda'] ?>">
                                                                                                <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">
                                                                                                    <i class="bi bi-trash3 me-1"></i>Eliminar
                                                                                                </button>
                                                                                            </form>
                                                                                        <?php endif; ?>
                                                                                    </div>

                                                                                    <?php if ($duda['puede_editar']): ?>
                                                                                        <div class="collapse mb-3" id="editDuda-<?= (int) $duda['id_duda'] ?>">
                                                                                            <form action="<?= base_url('estudiante/foro/duda/editar') ?>" method="post" class="p-2 rounded surface-2 border">
                                                                                                <?= csrf_field() ?>
                                                                                                <input type="hidden" name="id_duda" value="<?= (int) $duda['id_duda'] ?>">
                                                                                                <textarea name="consulta" rows="2" class="form-control form-control-sm mb-2" required><?= esc($duda['consulta']) ?></textarea>
                                                                                                <div class="d-flex justify-content-end gap-2">
                                                                                                    <button type="button" class="btn btn-light btn-sm"
                                                                                                            data-bs-toggle="collapse"
                                                                                                            data-bs-target="#editDuda-<?= (int) $duda['id_duda'] ?>">Cancelar</button>
                                                                                                    <button type="submit" class="btn btn-primary btn-sm">Guardar cambios</button>
                                                                                                </div>
                                                                                            </form>
                                                                                        </div>
                                                                                    <?php endif; ?>
                                                                                <?php endif; ?>
                                                                            <?php endif; ?>

                                                                            <!-- Respuestas del hilo (se mantienen intactas incluso si la pregunta fue eliminada) -->
                                                                            <?php if (!empty($duda['respuestas'])): ?>
                                                                                <div class="d-flex flex-column gap-2 mt-2 mb-3">
                                                                                    <?php foreach ($duda['respuestas'] as $resp):
                                                                                        $esDocente = ($resp['autor_rol'] === 'docente' || (int) $resp['es_solucion_oficial'] === 1);
                                                                                    ?>
                                                                                        <div class="<?= $esDocente && !$resp['eliminado'] ? 'forum-reply-box' : 'p-2 p-sm-3 rounded surface-2 border' ?>"
                                                                                             data-respuesta-id="<?= (int) $resp['id_respuesta'] ?>">
                                                                                            <?php if ($resp['eliminado']): ?>
                                                                                                <p class="small fst-italic text-muted mb-0">Comentario eliminado</p>
                                                                                            <?php else: ?>
                                                                                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mb-1">
                                                                                                    <div class="small fw-bold <?= $esDocente ? 'text-primary' : 'text-dark' ?> d-flex flex-wrap align-items-center gap-1 min-w-0">
                                                                                                        <span><?= esc($resp['autor_nombre']) ?></span>
                                                                                                        <?php if ($esDocente): ?>
                                                                                                            <span class="badge bg-primary">Docente</span>
                                                                                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                                                                                <i class="bi bi-patch-check-fill me-1"></i>Solución oficial
                                                                                                            </span>
                                                                                                        <?php else: ?>
                                                                                                            <span class="badge bg-secondary-subtle text-secondary fw-normal">Compañero</span>
                                                                                                        <?php endif; ?>
                                                                                                        <?php if ($resp['editado']): ?>
                                                                                                            <span class="text-muted fw-normal fst-italic" style="font-size: 0.70rem;">(editado)</span>
                                                                                                        <?php endif; ?>
                                                                                                    </div>

                                                                                                    <?php if ($resp['puede_editar'] || $resp['puede_eliminar']): ?>
                                                                                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                                                                            <?php if ($resp['puede_editar']): ?>
                                                                                                                <button type="button"
                                                                                                                        class="btn btn-link btn-sm p-1 text-decoration-none text-muted"
                                                                                                                        data-bs-toggle="collapse"
                                                                                                                        data-bs-target="#editResp-<?= (int) $resp['id_respuesta'] ?>"
                                                                                                                        title="Editar comentario">
                                                                                                                    <i class="bi bi-pencil"></i>
                                                                                                                </button>
                                                                                                            <?php endif; ?>
                                                                                                            <?php if ($resp['puede_eliminar']): ?>
                                                                                                                <form action="<?= base_url('estudiante/foro/respuesta/eliminar') ?>" method="post" class="d-inline"
                                                                                                                      onsubmit="return confirm('¿Eliminar este comentario?');">
                                                                                                                    <?= csrf_field() ?>
                                                                                                                    <input type="hidden" name="id_respuesta" value="<?= (int) $resp['id_respuesta'] ?>">
                                                                                                                    <button type="submit" class="btn btn-link btn-sm p-1 text-decoration-none text-danger" title="Eliminar comentario">
                                                                                                                        <i class="bi bi-trash3"></i>
                                                                                                                    </button>
                                                                                                                </form>
                                                                                                            <?php endif; ?>
                                                                                                        </div>
                                                                                                    <?php endif; ?>
                                                                                                </div>

                                                                                                <p class="small mb-2 text-break"><?= nl2br(esc($resp['respuesta'])) ?></p>

                                                                                                <?php if (!empty($resp['imagen_solucion'])): ?>
                                                                                                    <div class="mb-2">
                                                                                                        <button type="button"
                                                                                                                class="forum-thumb-btn js-open-lightbox"
                                                                                                                data-img-src="<?= esc(base_url($resp['imagen_solucion']), 'attr') ?>"
                                                                                                                data-img-title="Imagen adjunta — <?= esc($resp['autor_nombre'], 'attr') ?>">
                                                                                                            <img src="<?= esc(base_url($resp['imagen_solucion']), 'attr') ?>" alt="Imagen de respuesta">
                                                                                                            <span class="forum-thumb-badge"><i class="bi bi-arrows-angle-expand me-1"></i>Ampliar</span>
                                                                                                        </button>
                                                                                                    </div>
                                                                                                <?php endif; ?>

                                                                                                <?php if ($resp['puede_editar']): ?>
                                                                                                    <div class="collapse mt-2" id="editResp-<?= (int) $resp['id_respuesta'] ?>">
                                                                                                        <form action="<?= base_url('estudiante/foro/respuesta/editar') ?>" method="post" class="bg-white p-2 rounded border">
                                                                                                            <?= csrf_field() ?>
                                                                                                            <input type="hidden" name="id_respuesta" value="<?= (int) $resp['id_respuesta'] ?>">
                                                                                                            <textarea name="respuesta" rows="2" class="form-control form-control-sm mb-2" required><?= esc($resp['respuesta']) ?></textarea>
                                                                                                            <div class="d-flex justify-content-end gap-2">
                                                                                                                <button type="button" class="btn btn-light btn-sm"
                                                                                                                        data-bs-toggle="collapse"
                                                                                                                        data-bs-target="#editResp-<?= (int) $resp['id_respuesta'] ?>">Cancelar</button>
                                                                                                                <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                                                                                            </div>
                                                                                                        </form>
                                                                                                    </div>
                                                                                                <?php endif; ?>
                                                                                            <?php endif; ?>
                                                                                        </div>
                                                                                    <?php endforeach; ?>
                                                                                </div>
                                                                            <?php endif; ?>

                                                                            <!-- Formulario para que un estudiante responda a la consulta -->
                                                                            <?php if (empty($solo_lectura) && !$duda['eliminado']): ?>
                                                                                <div class="pt-2 border-top">
                                                                                    <button type="button"
                                                                                            class="btn btn-outline-secondary btn-sm btn-mobile-touch"
                                                                                            data-bs-toggle="collapse"
                                                                                            data-bs-target="#formRespDuda-<?= (int) $duda['id_duda'] ?>"
                                                                                            aria-expanded="false">
                                                                                        <i class="bi bi-reply me-1"></i>Responder en este hilo
                                                                                    </button>

                                                                                    <div class="collapse mt-2" id="formRespDuda-<?= (int) $duda['id_duda'] ?>">
                                                                                        <form action="<?= base_url('estudiante/foro/responder') ?>" method="post"
                                                                                              enctype="multipart/form-data"
                                                                                              class="p-3 rounded surface-2 border">
                                                                                            <?= csrf_field() ?>
                                                                                            <input type="hidden" name="id_duda" value="<?= (int) $duda['id_duda'] ?>">
                                                                                            <div class="mb-2">
                                                                                                <textarea name="respuesta" rows="2" class="form-control form-control-sm"
                                                                                                          placeholder="Aporta tu solución o comentario para ayudar a tu compañero..." required></textarea>
                                                                                            </div>
                                                                                            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center justify-content-between gap-2">
                                                                                                <div class="file-picker-apple">
                                                                                                    <input type="file"
                                                                                                           name="imagen_solucion"
                                                                                                           id="imgResp-<?= (int) $duda['id_duda'] ?>"
                                                                                                           accept="image/*"
                                                                                                           class="d-none input-foro-archivo"
                                                                                                           data-label-target="#nombreImgResp-<?= (int) $duda['id_duda'] ?>">
                                                                                                    <label for="imgResp-<?= (int) $duda['id_duda'] ?>" class="btn btn-outline-secondary btn-sm file-picker-label mb-0">
                                                                                                        <i class="bi bi-image"></i>
                                                                                                        <span>Imagen</span>
                                                                                                    </label>
                                                                                                    <span id="nombreImgResp-<?= (int) $duda['id_duda'] ?>" class="small text-muted text-truncate min-w-0">Opcional</span>
                                                                                                </div>
                                                                                                <button type="submit" class="btn btn-primary btn-sm px-3 flex-shrink-0">
                                                                                                    <i class="bi bi-send me-1"></i>Responder
                                                                                                </button>
                                                                                            </div>
                                                                                        </form>
                                                                                    </div>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>

                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Lightbox para imágenes del Foro -->
<div class="modal fade" id="modalLightboxForo" tabindex="-1" aria-labelledby="lightboxForoTitulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-truncate pe-3" id="lightboxForoTitulo">Vista previa de imagen</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body text-center bg-light p-3">
                <img id="lightboxForoImg" src="" alt="Vista ampliada" class="img-fluid rounded" style="max-height: 72vh; object-fit: contain;">
            </div>
            <div class="modal-footer justify-content-between">
                <a id="lightboxForoLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Abrir original
                </a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Mantener el estilo de las pills inactivas al cambiar de pestaña mensual
document.querySelectorAll('#tabsMesesCurso button[data-bs-toggle="tab"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', function() {
        document.querySelectorAll('#tabsMesesCurso button').forEach(b => {
            if (!b.classList.contains('active')) {
                b.classList.add('bg-white', 'text-dark', 'border');
            } else {
                b.classList.remove('bg-white', 'text-dark', 'border');
            }
        });
    });
});

// Selector de archivo estilizado: mostrar nombre sin texto cortado
document.querySelectorAll('.input-foro-archivo').forEach(input => {
    input.addEventListener('change', function() {
        const targetSel = this.dataset.labelTarget;
        const labelEl   = targetSel ? document.querySelector(targetSel) : null;
        if (!labelEl) return;
        labelEl.textContent = (this.files && this.files.length > 0) ? this.files[0].name : 'Opcional';
    });
});

// Modal Lightbox para miniaturas del foro
(function() {
    const modalEl = document.getElementById('modalLightboxForo');
    if (!modalEl) return;
    const modalObj = new bootstrap.Modal(modalEl);
    const imgEl    = document.getElementById('lightboxForoImg');
    const titleEl  = document.getElementById('lightboxForoTitulo');
    const linkEl   = document.getElementById('lightboxForoLink');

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
