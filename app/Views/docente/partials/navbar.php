<?php
/**
 * Navbar unificada del Portal Docente (Liquid Glass claro) + Bottom Nav móvil (< 768px).
 * Variables: $activo = 'cursos' | 'asistencias' | 'horario' | ''
 */
$activo = $activo ?? '';

// Resolver asignación prioritaria o primera asignación activa para acceso en 1 clic a Asistencia
$urlAsistenciaRapida = base_url('docente/dashboard?tab=hoy');
try {
    $idDocNav = (int) session()->get('id_usuario');
    if ($idDocNav > 0) {
        $dbNav     = \Config\Database::connect();
        $ahoraLima = new \DateTimeImmutable('now', new \DateTimeZone('America/Lima'));
        $diasNav   = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado'];
        $diaNav    = ((int) $ahoraLima->format('N') === 7) ? 'Lunes' : ($diasNav[(int) $ahoraLima->format('N')] ?? 'Lunes');
        $horaNav   = $ahoraLima->format('H:i:s');

        $hoyRows = $dbNav->table('horarios h')
            ->select('a.id_asignacion, h.hora_inicio, h.hora_fin')
            ->join('asignaciones a', 'a.id_asignacion = h.id_asignacion')
            ->join('aulas au', 'au.id_aula = a.id_aula')
            ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
            ->where(['a.id_docente' => $idDocNav, 'ci.activo' => 1, 'h.dia_semana' => $diaNav])
            ->orderBy('h.hora_inicio', 'ASC')
            ->get()->getResultArray();

        $idPick = 0;
        foreach ($hoyRows as $r) {
            if ((string) $r['hora_inicio'] <= $horaNav && (string) $r['hora_fin'] >= $horaNav) {
                $idPick = (int) $r['id_asignacion'];
                break;
            }
        }
        if ($idPick === 0) {
            foreach ($hoyRows as $r) {
                if ((string) $r['hora_inicio'] > $horaNav) {
                    $idPick = (int) $r['id_asignacion'];
                    break;
                }
            }
        }
        if ($idPick === 0 && !empty($hoyRows)) {
            $idPick = (int) $hoyRows[0]['id_asignacion'];
        }
        if ($idPick === 0) {
            $primera = $dbNav->table('asignaciones a')
                ->select('a.id_asignacion')
                ->join('aulas au', 'au.id_aula = a.id_aula')
                ->join('ciclos ci', 'ci.id_ciclo = au.id_ciclo')
                ->where(['a.id_docente' => $idDocNav, 'ci.activo' => 1])
                ->orderBy('a.id_asignacion', 'ASC')
                ->limit(1)
                ->get()->getRowArray();
            $idPick = (int) ($primera['id_asignacion'] ?? 0);
        }
        if ($idPick > 0) {
            $urlAsistenciaRapida = base_url('docente/curso/' . $idPick . '/asistencias?asig=' . $idPick);
        }
    }
} catch (\Throwable $e) {
    // Fallback seguro
}
$uriPathDoc = trim((string) service('uri')->getPath(), '/');
$esDashDoc  = str_ends_with($uriPathDoc, 'docente/dashboard');
$tabDocGet  = (string) service('request')->getGet('tab');
?>
<nav class="navbar navbar-expand-lg navbar-light navbar-glass">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('docente/dashboard') ?>">
            <span class="brand-mark"><i class="bi bi-easel2-fill"></i></span>
            CEPRE-UNAC
            <span class="portal-tag">Docente</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navDocente" aria-controls="navDocente" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navDocente">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $activo === 'cursos' ? 'active' : '' ?>" href="<?= base_url('docente/dashboard') ?>">
                        <i class="bi bi-grid me-2 me-lg-1"></i>Mi Panel
                    </a>
                </li>
            </ul>
            <div class="nav-mobile-footer d-flex align-items-center justify-content-between justify-content-lg-end gap-2 flex-shrink-0">
                <div class="dropdown">
                    <button class="btn btn-sm nav-user dropdown-toggle border-0 bg-transparent" type="button"
                            id="navDocCuenta" data-bs-toggle="dropdown" aria-expanded="false"
                            title="<?= esc(session()->get('nombre_completo')) ?>">
                        <i class="bi bi-person-circle"></i>
                        <span class="tnum fw-semibold"><?= esc(session()->get('codigo_usuario') ?: '') ?></span>
                        <span class="d-none d-md-inline text-truncate ms-1"><?= esc(session()->get('nombre_completo')) ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navDocCuenta">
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
                <a href="<?= base_url('logout') ?>" class="btn btn-sm btn-logout">Salir</a>
            </div>
        </div>
    </div>
</nav>

<!-- Bottom Navigation Móvil (< 768px) — Portal Docente -->
<nav class="mobile-bottom-nav d-md-none d-print-none" aria-label="Navegación rápida docente">
    <a href="<?= base_url('docente/dashboard?tab=hoy') ?>"
       class="mobile-bottom-item <?= ($esDashDoc && ($tabDocGet === '' || $tabDocGet === 'hoy')) ? 'is-active' : '' ?>"
       data-doc-tab="hoy">
        <i class="bi bi-house"></i>
        <span>Inicio</span>
    </a>
    <a href="<?= esc($urlAsistenciaRapida) ?>"
       class="mobile-bottom-item <?= $activo === 'asistencias' ? 'is-active' : '' ?>">
        <i class="bi bi-qr-code-scan"></i>
        <span>Asistencia</span>
    </a>
    <a href="<?= base_url('docente/dashboard?tab=horario') ?>"
       class="mobile-bottom-item <?= ($esDashDoc && $tabDocGet === 'horario') ? 'is-active' : '' ?>"
       data-doc-tab="horario">
        <i class="bi bi-calendar-week"></i>
        <span>Horario</span>
    </a>
    <a href="<?= base_url('docente/dashboard?tab=cursos') ?>"
       class="mobile-bottom-item <?= (($esDashDoc && $tabDocGet === 'cursos') || (!$esDashDoc && $activo === 'cursos')) ? 'is-active' : '' ?>"
       data-doc-tab="cursos">
        <i class="bi bi-collection"></i>
        <span>Cursos</span>
    </a>
</nav>
