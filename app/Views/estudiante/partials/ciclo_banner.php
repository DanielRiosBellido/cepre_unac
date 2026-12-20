<?php
$matriculasLista = $matriculas ?? [];
$matActual       = $matricula ?? null;
$esSoloLectura   = !empty($solo_lectura);
$mostrarBarra    = $esSoloLectura || count($matriculasLista) >= 2;

if (!$mostrarBarra) {
    return;
}
?>
<div class="mb-3 d-flex flex-column gap-2">
    <?php if (count($matriculasLista) >= 2 && $matActual): ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 rounded border bg-white shadow-sm">
            <div class="small text-muted d-flex align-items-center gap-2 min-w-0">
                <i class="bi bi-clock-history text-primary flex-shrink-0"></i>
                <span class="fw-semibold text-dark">Ciclo seleccionado:</span>
                <span class="text-truncate"><?= esc($matActual['ciclo_nombre']) ?></span>
            </div>
            <div class="dropdown flex-shrink-0">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle fw-semibold" type="button"
                        id="selectorCicloEst" data-bs-toggle="dropdown" aria-expanded="false">
                    Cambiar ciclo (<?= count($matriculasLista) ?>)
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="selectorCicloEst">
                    <?php foreach ($matriculasLista as $mItem):
                        $esEste   = ((int) $mItem['id_matricula'] === (int) $matActual['id_matricula']);
                        $esActivo = ((int) ($mItem['ciclo_activo'] ?? 0) === 1);
                    ?>
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center gap-3 <?= $esEste ? 'active' : '' ?>"
                               href="<?= base_url('estudiante/cambiar-ciclo/' . (int) $mItem['id_matricula']) ?>">
                                <span>
                                    <span class="fw-semibold d-block"><?= esc($mItem['ciclo_nombre']) ?></span>
                                    <small class="<?= $esEste ? 'text-white-50' : 'text-muted' ?>">
                                        <?= esc($mItem['grupo_nombre'] ?: 'Grupo único') ?> · <?= esc($mItem['aula_nombre']) ?>
                                    </small>
                                </span>
                                <span class="badge <?= $esActivo ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $esActivo ? 'Activo' : 'Finalizado' ?>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($esSoloLectura): ?>
        <div class="apple-callout d-flex align-items-start gap-2 small" role="status" id="bannerSoloLectura">
            <i class="bi bi-archive-fill text-primary mt-1 flex-shrink-0"></i>
            <div class="min-w-0">
                <strong>Ciclo finalizado · Modo solo lectura</strong> — puedes descargar tus materiales, revisar puntajes y usar el simulador.
            </div>
        </div>
    <?php endif; ?>
</div>
