<?php
$activo     = $activo ?? '';
$esAcademico = in_array($activo, ['ciclos', 'aulas', 'mapa', 'oferta', 'comunicados', 'correos'], true);
$esPersonas  = in_array($activo, ['estudiantes', 'docentes', 'preinscripciones'], true);
$esEval      = in_array($activo, ['sumativos', 'merito'], true);

// Resolver ciclo activo con ingreso directo y conteo de preinscripciones pendientes
$urlMerito          = base_url('admin/sumativos');
$prePendientesBadge = 0;
try {
    $dbNav          = \Config\Database::connect();
    $cicloMeritoRow = $dbNav
        ->table('ciclos')
        ->select('id_ciclo')
        ->where(['activo' => 1, 'ingreso_directo' => 1])
        ->orderBy('id_ciclo', 'ASC')
        ->get()->getRowArray();
    if (!empty($cicloMeritoRow['id_ciclo'])) {
        $urlMerito = base_url('admin/sumativos/merito/' . (int) $cicloMeritoRow['id_ciclo']);
    }
    $prePendientesBadge = (int) $dbNav->table('preinscripciones')
        ->where('estado', 'pendiente')
        ->countAllResults();
} catch (\Throwable $e) {
    // Fallback seguro
}
?>
<nav class="navbar navbar-expand-lg navbar-light navbar-glass">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('admin/dashboard') ?>">
            <span class="brand-mark"><i class="bi bi-shield-lock-fill"></i></span>
            CEPRE-UNAC
            <span class="portal-tag">Admin</span>
        </a>
        <div class="d-flex align-items-center gap-1 d-lg-none">
            <button type="button"
                    class="btn btn-sm nav-cmd-btn-mobile js-open-cmd-palette"
                    aria-label="Búsqueda rápida y atajos"
                    title="Buscar módulo o estudiante">
                <i class="bi bi-search"></i>
            </button>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navAdmin" aria-controls="navAdmin" aria-expanded="false" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="navAdmin">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <!-- 1. Inicio -->
                <li class="nav-item">
                    <a class="nav-link <?= $activo === 'dashboard' ? 'active' : '' ?>"
                       <?= $activo === 'dashboard' ? 'aria-current="page"' : '' ?>
                       href="<?= base_url('admin/dashboard') ?>">
                        <i class="bi bi-speedometer2 me-1"></i>Inicio
                    </a>
                </li>

                <!-- 2. Académico -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $esAcademico ? 'active' : '' ?>"
                       href="#" id="navAdminAcademico" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-layers me-1"></i>Académico
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navAdminAcademico">
                        <li>
                            <a class="dropdown-item <?= $activo === 'ciclos' ? 'active' : '' ?>" href="<?= base_url('admin/ciclos') ?>">
                                <i class="bi bi-calendar2-week me-2"></i>Ciclos y Grupos
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'oferta' ? 'active' : '' ?>" href="<?= base_url('admin/oferta') ?>">
                                <i class="bi bi-sliders me-2"></i>Sedes y Oferta
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'aulas' ? 'active' : '' ?>" href="<?= base_url('admin/aulas?tab=secciones') ?>">
                                <i class="bi bi-diagram-3 me-2"></i>Secciones y Horarios
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'mapa' ? 'active' : '' ?>" href="<?= base_url('admin/aulas?tab=mapa') ?>">
                                <i class="bi bi-building me-2"></i>Mapa / Aforo en vivo
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'comunicados' ? 'active' : '' ?>" href="<?= base_url('admin/comunicados') ?>">
                                <i class="bi bi-megaphone me-2"></i>Comunicados
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'correos' ? 'active' : '' ?>" href="<?= base_url('admin/correos') ?>">
                                <i class="bi bi-envelope-paper me-2"></i>Cola de Correos
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- 3. Personas -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $esPersonas ? 'active' : '' ?>"
                       href="#" id="navAdminPersonas" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-people me-1"></i>Personas
                        <?php if ($prePendientesBadge > 0): ?>
                            <span class="badge bg-primary ms-1 tnum" style="font-size: 0.68rem;"><?= $prePendientesBadge ?></span>
                        <?php endif; ?>
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navAdminPersonas">
                        <li>
                            <a class="dropdown-item d-flex justify-content-between align-items-center gap-2 <?= $activo === 'preinscripciones' ? 'active' : '' ?>"
                               href="<?= base_url('admin/preinscripciones') ?>">
                                <span><i class="bi bi-inbox me-2"></i>Preinscripciones</span>
                                <?php if ($prePendientesBadge > 0): ?>
                                    <span class="badge bg-primary tnum"><?= $prePendientesBadge ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'estudiantes' ? 'active' : '' ?>" href="<?= base_url('admin/estudiantes/importar') ?>">
                                <i class="bi bi-mortarboard me-2"></i>Estudiantes y Matrículas
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'docentes' ? 'active' : '' ?>" href="<?= base_url('admin/docentes') ?>">
                                <i class="bi bi-person-badge me-2"></i>Plana Docente
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- 4. Evaluaciones -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle <?= $esEval ? 'active' : '' ?>"
                       href="#" id="navAdminEval" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-award me-1"></i>Evaluaciones
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="navAdminEval">
                        <li>
                            <a class="dropdown-item <?= $activo === 'sumativos' ? 'active' : '' ?>" href="<?= base_url('admin/sumativos') ?>">
                                <i class="bi bi-clipboard2-data me-2"></i>Exámenes Sumativos
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'merito' ? 'active' : '' ?>" href="<?= $urlMerito ?>">
                                <i class="bi bi-trophy me-2"></i>Cuadro de Mérito
                            </a>
                        </li>
                    </ul>
                </li>

                <!-- 5. Repositorio -->
                <li class="nav-item">
                    <a class="nav-link <?= $activo === 'repositorio' ? 'active' : '' ?>"
                       <?= $activo === 'repositorio' ? 'aria-current="page"' : '' ?>
                       href="<?= base_url('admin/repositorio') ?>">
                        <i class="bi bi-archive me-1"></i>Repositorio
                    </a>
                </li>
            </ul>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <button type="button"
                        id="btnAbrirPaletaAdmin"
                        class="btn btn-sm nav-cmd-btn d-none d-lg-inline-flex align-items-center gap-2 js-open-cmd-palette"
                        title="Búsqueda rápida y atajos (Ctrl+K)"
                        aria-label="Abrir búsqueda rápida y atajos (Ctrl+K)">
                    <i class="bi bi-search"></i>
                    <span class="d-none d-xl-inline">Buscar</span>
                    <kbd class="cmd-kbd">Ctrl K</kbd>
                </button>
                <div class="dropdown">
                    <button class="btn btn-sm nav-user dropdown-toggle border-0 bg-transparent" type="button"
                            id="navAdminCuenta" data-bs-toggle="dropdown" aria-expanded="false"
                            title="<?= esc(session()->get('nombre_completo')) ?>">
                        <i class="bi bi-person-circle"></i>
                        <span class="tnum fw-semibold"><?= esc(session()->get('codigo_usuario') ?: 'Admin') ?></span>
                        <span class="d-none d-xxl-inline ms-1"><?= esc(session()->get('nombre_completo')) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navAdminCuenta">
                        <li class="px-3 py-1 small text-muted border-bottom mb-1">
                            <div class="fw-semibold text-dark"><?= esc(session()->get('nombre_completo')) ?></div>
                            <div class="tnum"><?= esc(session()->get('codigo_usuario') ?: '') ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('cambiar-password') ?>">
                                <i class="bi bi-key me-2"></i>Cambiar contraseña
                            </a>
                        </li>
                    </ul>
                </div>
                <a href="<?= base_url('logout') ?>" class="btn btn-sm btn-logout" title="Cerrar sesión">Salir</a>
            </div>
        </div>
    </div>
</nav>

<?= view('admin/partials/command_palette', [
    'urlMerito'          => $urlMerito,
    'prePendientesBadge' => $prePendientesBadge,
]) ?>

<!-- Bottom Navigation Móvil (< 768px) — Portal Admin -->
<nav class="mobile-bottom-nav d-md-none d-print-none" aria-label="Navegación rápida móvil">
    <a href="<?= base_url('admin/dashboard') ?>" class="mobile-bottom-item <?= $activo === 'dashboard' ? 'is-active' : '' ?>">
        <i class="bi bi-speedometer2"></i>
        <span>Inicio</span>
    </a>
    <a href="<?= base_url('admin/preinscripciones') ?>" class="mobile-bottom-item <?= $activo === 'preinscripciones' ? 'is-active' : '' ?>">
        <span class="position-relative d-inline-flex">
            <i class="bi bi-inbox"></i>
            <?php if ($prePendientesBadge > 0): ?>
                <span class="mobile-bottom-badge tnum"><?= $prePendientesBadge > 99 ? '99+' : $prePendientesBadge ?></span>
            <?php endif; ?>
        </span>
        <span>Preinscr.</span>
    </a>
    <a href="<?= base_url('admin/aulas?tab=secciones') ?>" class="mobile-bottom-item <?= in_array($activo, ['aulas', 'mapa'], true) ? 'is-active' : '' ?>">
        <i class="bi bi-diagram-3"></i>
        <span>Secciones</span>
    </a>
    <a href="<?= base_url('admin/estudiantes/importar') ?>" class="mobile-bottom-item <?= $activo === 'estudiantes' ? 'is-active' : '' ?>">
        <i class="bi bi-mortarboard"></i>
        <span>Estudiantes</span>
    </a>
    <button type="button" class="mobile-bottom-item js-open-cmd-palette" aria-label="Abrir búsqueda y atajos">
        <i class="bi bi-search"></i>
        <span>Buscar</span>
    </button>
</nav>
