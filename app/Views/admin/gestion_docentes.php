<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plana Docente | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'docentes']) ?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Personas</li>
            <li class="breadcrumb-item active" aria-current="page">Plana Docente</li>
        </ol>
    </nav>

    <!-- Cabecera -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-person-badge-fill text-info me-2"></i>Plana Docente Permanente</h4>
            <small class="text-muted">Catálogo reutilizable entre ciclos, estados operativos y gestión de suplencias o reasignaciones</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch js-open-reasignar-docente"
                    data-bs-toggle="modal" data-bs-target="#modalReasignarDocente"
                    id="btnAbrirReasignarDocente">
                <i class="bi bi-arrow-left-right me-1"></i>Reasignar / Suplencia
            </button>
            <button type="button" class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalNuevoDocente">
                <i class="bi bi-person-plus-fill me-1"></i>Nuevo Docente
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalImportarDocentesCsv">
                <i class="bi bi-file-earmark-excel me-1"></i>Importar CSV
            </button>
            <a href="<?= base_url('admin/aulas?tab=horarios') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-calendar-week me-1"></i>Horarios
            </a>
        </div>
    </div>

    <!-- Alerta de docentes en licencia/inactivos que aún tienen bloques activos -->
    <?php if (!empty($docentes_alerta)): ?>
        <div class="alert alert-warning border-warning-subtle py-2 px-3 mb-3 small">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
                Hay <?= count($docentes_alerta) ?> docente(s) en licencia o inactivo(s) con asignaciones activas pendientes de cobertura:
            </div>
            <div class="d-flex flex-wrap gap-2 mt-1">
                <?php foreach ($docentes_alerta as $da): ?>
                    <button type="button"
                            class="btn btn-sm btn-warning fw-semibold js-open-reasignar-docente"
                            data-bs-toggle="modal"
                            data-bs-target="#modalReasignarDocente"
                            data-origen="<?= (int) $da['id_usuario'] ?>"
                            data-ciclo="<?= (int) ($da['id_ciclo_principal'] ?? 0) ?>">
                        <i class="bi bi-arrow-left-right me-1"></i>
                        <?= esc($da['apellidos'] . ', ' . $da['nombres']) ?> (<?= (int) $da['total_bloques'] ?> blq.)
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2" id="alertaErrorDocentes">
            <div><i class="bi bi-exclamation-octagon-fill me-1"></i><?= esc(session()->getFlashdata('error')) ?></div>
            <?php if (!empty($conflictos_reasignacion)): ?>
                <ul class="mb-0 mt-2 small tnum">
                    <?php foreach ($conflictos_reasignacion as $conf): ?>
                        <li><?= esc($conf['texto'] ?? '') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2" id="alertaExitoDocentes"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?php if (!empty($tiene_csv_credenciales)): ?>
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div class="small">
                <i class="bi bi-key-fill me-1"></i>
                Tienes <strong><?= (int) $total_csv_credenciales ?> credencial(es) de docente(s)</strong> lista(s) para descarga única.
            </div>
            <a href="<?= base_url('admin/docentes/descargar-credenciales') ?>" class="btn btn-sm btn-warning fw-semibold">
                <i class="bi bi-download me-1"></i>Descargar CSV de claves (una vez)
            </a>
        </div>
    <?php endif; ?>

    <!-- Listado de Docentes Registrados -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <i class="bi bi-table text-info me-2"></i>Docentes Registrados
                <span class="badge bg-secondary ms-1 tnum" id="contadorDocentes"><?= count($docentes) ?></span>
            </span>
            <div class="input-group input-group-sm" style="max-width: 280px;">
                <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                <input type="text" id="buscarDocentes" class="form-control" placeholder="Buscar por código, DNI o nombre...">
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tablaDocentes">
                <thead class="table-dark">
                    <tr>
                        <th>Código / DNI</th>
                        <th>Apellidos y Nombres</th>
                        <th>Contacto</th>
                        <th class="text-center">Carga (Ciclo Activo)</th>
                        <th class="text-center">Estado Operativo</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($docentes)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No hay docentes registrados aún.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($docentes as $doc):
                            $cantSec  = (int) ($doc['secciones_activas'] ?? 0);
                            $cantCur  = (int) ($doc['cursos_activos'] ?? 0);
                            $cantBlq  = (int) ($doc['bloques_activos'] ?? 0);
                            $codDoc   = (string) ($doc['codigo_usuario'] ?? '');
                            $estadoOp = (string) ($doc['estado_operativo'] ?? ((int) ($doc['estado'] ?? 1) === 1 ? 'activo' : 'inactivo'));
                            $badgeOp  = match ($estadoOp) {
                                'licencia' => ['cls' => 'bg-warning text-dark', 'lbl' => 'En licencia'],
                                'inactivo' => ['cls' => 'bg-secondary', 'lbl' => 'Inactivo'],
                                default    => ['cls' => 'bg-success', 'lbl' => 'Activo'],
                            };
                        ?>
                            <tr class="fila-buscable" data-busqueda="<?= esc(mb_strtolower($codDoc . ' ' . $doc['dni'] . ' ' . $doc['apellidos'] . ' ' . $doc['nombres'] . ' ' . $estadoOp, 'UTF-8'), 'attr') ?>">
                                <td class="text-nowrap tnum">
                                    <div class="fw-bold text-primary"><?= esc($codDoc ?: 'Sin código') ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;">DNI <?= esc($doc['dni']) ?></div>
                                </td>
                                <td class="fw-semibold"><?= esc($doc['apellidos'] . ', ' . $doc['nombres']) ?></td>
                                <td>
                                    <div><?= $doc['email'] ? esc($doc['email']) : '<span class="text-muted">Sin correo</span>' ?></div>
                                    <?php if (!empty($doc['telefono'])): ?>
                                        <small class="text-muted tnum"><?= esc($doc['telefono']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center tnum">
                                    <span class="badge <?= $cantSec > 0 ? 'bg-primary' : 'bg-light text-muted border' ?>">
                                        <?= $cantSec ?> sec. · <?= $cantBlq ?> blq.
                                    </span>
                                    <?php if ($cantCur > 1): ?>
                                        <div class="text-muted mt-1" style="font-size: 0.70rem;"><?= $cantCur ?> cursos</div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center text-nowrap">
                                    <form action="<?= base_url('admin/docentes/estado-operativo/' . $doc['id_usuario']) ?>" method="post" class="d-inline-flex align-items-center gap-1">
                                        <?= csrf_field() ?>
                                        <select name="estado_operativo" class="form-select form-select-sm py-1" style="min-width: 112px; font-size: 0.78rem;"
                                                aria-label="Estado operativo de <?= esc($doc['apellidos'], 'attr') ?>"
                                                onchange="this.form.submit()">
                                            <option value="activo" <?= $estadoOp === 'activo' ? 'selected' : '' ?>>Activo</option>
                                            <option value="licencia" <?= $estadoOp === 'licencia' ? 'selected' : '' ?>>En licencia</option>
                                            <option value="inactivo" <?= $estadoOp === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($cantSec > 0): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-warning fw-semibold me-1 js-open-reasignar-docente"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalReasignarDocente"
                                                data-origen="<?= (int) $doc['id_usuario'] ?>"
                                                title="Transferir bloques o registrar suplencia">
                                            <i class="bi bi-arrow-left-right me-1"></i>Reasignar
                                        </button>
                                    <?php endif; ?>
                                    <form action="<?= base_url('admin/docentes/restablecer-clave/' . $doc['id_usuario']) ?>" method="post" class="d-inline"
                                          onsubmit="return confirm('¿Generar una nueva clave temporal para <?= esc($codDoc ?: $doc['apellidos'], 'js') ?>? Deberá cambiarla al ingresar.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold" title="Generar nueva clave temporal">
                                            <i class="bi bi-key me-1"></i>Clave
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

    <!-- Historial reciente de suplencias y reasignaciones -->
    <div class="card border-0 shadow-sm mt-4" id="historialReasignacionesCard">
        <div class="card-header bg-white py-3 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>
                <i class="bi bi-clock-history text-primary me-2"></i>Historial reciente de suplencias y reasignaciones
                <span class="badge bg-secondary ms-1 tnum"><?= count($historial_reasignaciones ?? []) ?></span>
            </span>
            <small class="text-muted fw-normal">Trazabilidad de contingencias aplicadas sin alterar asistencias ni materiales</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tablaHistorialReasignaciones">
                <thead class="table-dark">
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Saliente → Reemplazo</th>
                        <th>Alcance</th>
                        <th class="text-center">Bloques</th>
                        <th>Motivo / Vigencia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($historial_reasignaciones)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Aún no se han registrado suplencias ni reasignaciones docentes.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($historial_reasignaciones as $hr):
                            $esSup = (($hr['tipo'] ?? '') === 'suplencia');
                            $alcAula = !empty($hr['aula_nombre'])
                                ? formatear_salon((string) $hr['aula_nombre'], $hr['codigo_fisico'] ?? null, (($hr['aula_modalidad'] ?? '') === 'Virtual'))
                                : 'Todas las secciones';
                            $alcCurso = !empty($hr['curso_nombre']) ? (string) $hr['curso_nombre'] : 'Todos los cursos';
                        ?>
                            <tr>
                                <td class="text-nowrap tnum">
                                    <div><?= esc(date('d/m/Y H:i', strtotime((string) $hr['creado_en']))) ?></div>
                                    <div class="text-muted" style="font-size: 0.70rem;">por <?= esc($hr['creador_codigo'] ?: 'Admin') ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge <?= $esSup ? 'bg-warning text-dark' : 'bg-primary' ?>">
                                        <?= $esSup ? 'Suplencia' : 'Reasignación' ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        <?= esc($hr['origen_nombre']) ?>
                                        <i class="bi bi-arrow-right text-muted mx-1"></i>
                                        <span class="text-success"><?= esc($hr['destino_nombre']) ?></span>
                                    </div>
                                    <div class="text-muted tnum" style="font-size: 0.72rem;">
                                        <?= esc($hr['origen_codigo']) ?> → <?= esc($hr['destino_codigo']) ?> · <?= esc($hr['ciclo_nombre']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium"><?= esc($alcCurso) ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= esc($alcAula) ?></div>
                                </td>
                                <td class="text-center tnum">
                                    <span class="badge bg-light text-dark border"><?= (int) $hr['bloques_afectados'] ?> blq.</span>
                                </td>
                                <td>
                                    <div><?= esc($hr['motivo']) ?></div>
                                    <?php if (!empty($hr['fecha_inicio']) || !empty($hr['fecha_fin'])): ?>
                                        <div class="text-muted tnum" style="font-size: 0.72rem;">
                                            Vigencia: <?= esc($hr['fecha_inicio'] ?: '—') ?> a <?= esc($hr['fecha_fin'] ?: '—') ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= view('admin/partials/modal_reasignar_docente', [
    'ciclos_activos'   => $ciclos_activos ?? [],
    'docentes_todos'   => $docentes ?? [],
    'docentes_activos' => $docentes_activos ?? [],
    'cursos_catalogo'  => $cursos_catalogo ?? [],
    'aulas_activas'    => $aulas_activas ?? [],
    'redirect_to'      => 'admin/docentes',
]) ?>

<!-- MODAL 1: NUEVO DOCENTE -->
<div class="modal fade" id="modalNuevoDocente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/docentes/crear-individual') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i>Registrar Nuevo Docente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">DNI (8 dígitos) *</label>
                        <input type="text" name="dni" maxlength="8" pattern="\d{8}" class="form-control form-control-sm tnum"
                               placeholder="Ej. 41234567" value="<?= old('dni') ?>" required>
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Teléfono / Celular</label>
                        <input type="text" name="telefono" maxlength="15" class="form-control form-control-sm tnum"
                               placeholder="987654321" value="<?= old('telefono') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nombres *</label>
                        <input type="text" name="nombres" class="form-control form-control-sm"
                               placeholder="Ej. RICARDO" value="<?= old('nombres') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control form-control-sm"
                               placeholder="Ej. MENDOZA TORRES" value="<?= old('apellidos') ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Correo Institucional / Personal</label>
                        <input type="email" name="email" class="form-control form-control-sm"
                               placeholder="docente@unac.edu.pe" value="<?= old('email') ?>">
                    </div>
                </div>
                <small class="text-muted d-block mt-3">
                    * Se generará un código docente permanente (D<?= date('y') ?>NNN) y una clave temporal aleatoria mostrada una sola vez.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Registrar Docente</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: IMPORTAR DOCENTES CSV -->
<div class="modal fade" id="modalImportarDocentesCsv" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('admin/docentes/procesar-csv') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i>Importar Docentes (.CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">
                    Formato: <code>DNI;NOMBRES;APELLIDOS;EMAIL;TELEFONO</code>. Los DNIs ya existentes se omiten automáticamente sin duplicar cuentas.
                </p>
                <a href="<?= base_url('admin/docentes/descargar-plantilla') ?>" class="btn btn-outline-success btn-sm w-100 fw-semibold mb-3">
                    <i class="bi bi-download me-1"></i>Descargar Plantilla CSV
                </a>
                <label class="form-label small fw-semibold">Archivo CSV *</label>
                <input type="file" name="archivo_csv" class="form-control form-control-sm" accept=".csv" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-upload me-1"></i>Importar Docentes
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($credencial_unica)): ?>
<!-- MODAL ÚNICO DE CREDENCIAL DOCENTE -->
<div class="modal fade" id="modalCredencialDocente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-shield-check text-primary me-2"></i><?= esc($credencial_unica['titulo'] ?? 'Credenciales generadas') ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2 small mb-3">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Esta clave temporal se muestra <strong>una sola vez</strong>. Al iniciar sesión deberá definir una contraseña personal.
                </div>
                <div class="p-3 rounded border surface-2 mb-3">
                    <div class="small text-muted mb-1"><?= esc($credencial_unica['nombre']) ?> · <?= esc($credencial_unica['correo']) ?></div>
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                        <span class="small text-muted">Código de usuario</span>
                        <code class="fs-6 fw-bold tnum text-primary" id="credDocCodigo"><?= esc($credencial_unica['codigo_usuario']) ?></code>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="small text-muted">Clave temporal</span>
                        <code class="fs-6 fw-bold tnum text-dark" id="credDocClave"><?= esc($credencial_unica['clave_temporal']) ?></code>
                    </div>
                </div>
                <div class="small text-muted">
                    <?php if (!empty($credencial_unica['correo_encolado'])): ?>
                        <i class="bi bi-envelope-check text-success me-1"></i>Correo de acceso encolado automáticamente.
                    <?php else: ?>
                        <i class="bi bi-info-circle me-1"></i>Sin correo válido registrado; entrega estas credenciales manualmente.
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnCopiarCredDoc" onclick="copiarCredDoc()">
                    <i class="bi bi-clipboard me-1"></i>Copiar código y clave
                </button>
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function copiarCredDoc() {
    const cod = document.getElementById('credDocCodigo')?.textContent?.trim() || '';
    const clv = document.getElementById('credDocClave')?.textContent?.trim() || '';
    const txt = `Código de usuario: ${cod}\nClave temporal: ${clv}`;
    const btn = document.getElementById('btnCopiarCredDoc');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => {
            if (btn) btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copiado';
        });
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const modalCred = document.getElementById('modalCredencialDocente');
    if (modalCred) {
        bootstrap.Modal.getOrCreateInstance(modalCred).show();
    }
    <?php if (!empty($preseleccion_reasignar) || !empty($abrir_reasignar)): ?>
    if (typeof window.abrirModalReasignarDocente === 'function') {
        window.abrirModalReasignarDocente({
            origen: <?= (int) ($preseleccion_reasignar ?? 0) ?>,
            ciclo: <?= (int) ($preseleccion_ciclo ?? 0) ?>
        });
    }
    <?php endif; ?>
});

document.getElementById('buscarDocentes')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    let visibles = 0;
    document.querySelectorAll('#tablaDocentes tbody tr.fila-buscable').forEach(tr => {
        const match = !q || tr.dataset.busqueda.includes(q);
        tr.classList.toggle('d-none', !match);
        if (match) visibles++;
    });
    const cnt = document.getElementById('contadorDocentes');
    if (cnt) cnt.textContent = visibles;
});
</script>
</body>
</html>
