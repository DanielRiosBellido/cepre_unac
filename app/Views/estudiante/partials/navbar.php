<?php
/**
 * Navbar unificada del Portal Estudiante (Liquid Glass claro).
 * Variables: $activo = 'inicio' | 'notas' | 'simulador' | 'repositorio' | ''
 */
$activo   = $activo ?? '';
$navId    = 'navEstudiante';
$itemsNav = [
    'inicio'      => ['url' => 'estudiante/dashboard',   'icon' => 'bi-house',      'label' => 'Inicio'],
    'notas'       => ['url' => 'estudiante/mis-notas',   'icon' => 'bi-award',      'label' => 'Mis Puntajes'],
    'simulador'   => ['url' => 'estudiante/simulador',   'icon' => 'bi-calculator', 'label' => 'Simulador de Ingreso'],
    'repositorio' => ['url' => 'estudiante/repositorio', 'icon' => 'bi-archive',    'label' => 'Exámenes Pasados'],
];
?>
<nav class="navbar navbar-expand-lg navbar-light navbar-glass">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('estudiante/dashboard') ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            CEPRE-UNAC
            <span class="portal-tag">Estudiante</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $navId ?>" aria-controls="<?= $navId ?>" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="<?= $navId ?>">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php foreach ($itemsNav as $key => $item): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activo === $key ? 'active' : '' ?>"
                           <?= $activo === $key ? 'aria-current="page"' : '' ?>
                           href="<?= base_url($item['url']) ?>">
                            <i class="bi <?= esc($item['icon']) ?> me-2 me-lg-1"></i><?= esc($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-mobile-footer d-flex align-items-center justify-content-between justify-content-lg-end gap-2 flex-shrink-0">
                <div class="dropdown">
                    <button class="btn btn-sm nav-user dropdown-toggle border-0 bg-transparent" type="button"
                            id="navEstCuenta" data-bs-toggle="dropdown" aria-expanded="false"
                            title="<?= esc(session()->get('nombre_completo')) ?>">
                        <i class="bi bi-person-circle"></i>
                        <span class="tnum fw-semibold"><?= esc(session()->get('codigo_usuario') ?: '') ?></span>
                        <span class="d-none d-xxl-inline text-truncate ms-1"><?= esc(session()->get('nombre_completo')) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navEstCuenta">
                        <li class="px-3 py-1 small text-muted border-bottom mb-1">
                            <div class="fw-semibold text-dark"><?= esc(session()->get('nombre_completo')) ?></div>
                            <div class="tnum"><?= esc(session()->get('codigo_usuario') ?: '') ?></div>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'perfil' ? 'active' : '' ?>" href="<?= base_url('estudiante/perfil') ?>">
                                <i class="bi bi-person-vcard me-2"></i>Mi Perfil
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item <?= $activo === 'carnet' ? 'active' : '' ?>" href="<?= base_url('estudiante/carnet') ?>">
                                <i class="bi bi-credit-card-2-front me-2"></i>Mi Carné
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="<?= base_url('cambiar-password') ?>">
                                <i class="bi bi-key me-2"></i>Cambiar contraseña
                            </a>
                        </li>
                    </ul>
                </div>
                <a href="<?= base_url('logout') ?>" class="btn btn-sm btn-logout">Salir</a>
            </div>
        </div>
    </div>
</nav>

<?php
$uriPathEst = trim((string) service('uri')->getPath(), '/');
$esDashEst  = str_ends_with($uriPathEst, 'estudiante/dashboard');
$tabEstGet  = (string) service('request')->getGet('tab');
?>
<!-- Bottom Navigation Móvil (< 768px) — Portal Estudiante -->
<nav class="mobile-bottom-nav d-md-none d-print-none" aria-label="Navegación rápida estudiante">
    <a href="<?= base_url('estudiante/dashboard') ?>"
       class="mobile-bottom-item <?= ($esDashEst && ($tabEstGet === '' || $tabEstGet === 'hoy')) ? 'is-active' : '' ?>"
       data-est-tab="hoy">
        <i class="bi bi-house"></i>
        <span>Inicio</span>
    </a>
    <a href="<?= base_url('estudiante/dashboard?tab=cursos') ?>"
       class="mobile-bottom-item <?= (($esDashEst && $tabEstGet === 'cursos') || $activo === 'cursos') ? 'is-active' : '' ?>"
       data-est-tab="cursos">
        <i class="bi bi-grid"></i>
        <span>Cursos</span>
    </a>
    <a href="<?= base_url('estudiante/mis-notas') ?>"
       class="mobile-bottom-item <?= $activo === 'notas' ? 'is-active' : '' ?>">
        <i class="bi bi-award"></i>
        <span>Notas</span>
    </a>
    <a href="<?= base_url('estudiante/carnet') ?>"
       class="mobile-bottom-item <?= $activo === 'carnet' ? 'is-active' : '' ?>">
        <i class="bi bi-credit-card-2-front"></i>
        <span>Carné</span>
    </a>
    <a href="<?= base_url('estudiante/perfil') ?>"
       class="mobile-bottom-item <?= $activo === 'perfil' ? 'is-active' : '' ?>">
        <i class="bi bi-person-circle"></i>
        <span>Perfil</span>
    </a>
</nav>
