<?php
$esVirtualTab = (($asignacion['modalidad'] ?? 'Presencial') === 'Virtual');
?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div class="min-w-0">
        <a href="<?= base_url('docente/dashboard') ?>" class="text-decoration-none small fw-semibold text-success d-inline-flex align-items-center">
            <i class="bi bi-arrow-left me-1"></i>Volver a mis cursos
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
            <h3 class="fw-bold mb-0 text-balance"><?= esc($asignacion['curso']) ?></h3>
            <?php if ($esVirtualTab): ?>
                <span class="badge badge-modalidad-virtual px-2 py-1">
                    <i class="bi bi-camera-video-fill me-1"></i>Virtual
                </span>
            <?php else: ?>
                <span class="badge badge-modalidad-presencial px-2 py-1">
                    <i class="bi bi-building-fill me-1"></i>Presencial
                </span>
            <?php endif; ?>
        </div>
        <div class="text-muted small mt-1">
            <?= esc($asignacion['ciclo_nombre'] ?? '') ?>
            <?php if (!empty($aulas_grupo)): ?>
                · <?= count($aulas_grupo) ?> sección(es) asignada(s)
            <?php endif; ?>
        </div>
    </div>
</div>

<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?= ($tab_activa ?? '') === 'contenido' ? 'active fw-semibold' : '' ?>"
           href="<?= base_url('docente/curso/' . $asignacion['id_asignacion']) ?>">
            <i class="bi bi-journal-text me-1"></i><span>Contenido<span class="d-none d-sm-inline"> Semanal (16 sem.)</span></span>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab_activa ?? '') === 'foro' ? 'active fw-semibold' : '' ?>"
           href="<?= base_url('docente/curso/' . $asignacion['id_asignacion'] . '/foro') ?>">
            <i class="bi bi-chat-dots me-1"></i><span>Foro<span class="d-none d-sm-inline"> de Dudas</span></span>
            <?php if (!empty($pendientes_foro)): ?>
                <span class="badge bg-danger ms-1"><?= (int) $pendientes_foro ?></span>
            <?php endif; ?>
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= ($tab_activa ?? '') === 'asistencias' ? 'active fw-semibold' : '' ?>"
           href="<?= base_url('docente/curso/' . $asignacion['id_asignacion'] . '/asistencias') ?>">
            <i class="bi bi-qr-code-scan me-1"></i><span>Asistencias</span>
        </a>
    </li>
</ul>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('mensaje')): ?>
    <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
<?php endif; ?>
