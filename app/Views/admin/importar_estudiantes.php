<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes y Matrículas | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'estudiantes']) ?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Personas</li>
            <li class="breadcrumb-item active" aria-current="page">Estudiantes y Matrículas</li>
        </ol>
    </nav>

    <!-- Cabecera limpia con acciones hacia modales -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-people-fill text-primary me-2"></i>Estudiantes y Matrículas</h4>
            <small class="text-muted">Llenado automático de secciones por orden de llegada y reutilización de cuentas por DNI</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php
            $paramsLote = array_filter([
                'ciclo' => ($filtro_ciclo ?? 0) > 0 ? (int) $filtro_ciclo : null,
                'aula'  => ($filtro_aula ?? 0) > 0 ? (int) $filtro_aula : null,
                'q'     => ($filtro_q ?? '') !== '' ? (string) $filtro_q : null,
            ]);
            $urlLoteCarnets = base_url('admin/estudiantes/carnets') . (!empty($paramsLote) ? '?' . http_build_query($paramsLote) : '');
            ?>
            <a href="<?= esc($urlLoteCarnets) ?>" id="btnCarnetsLote" class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-printer me-1"></i>Imprimir carnés en lote
            </a>
            <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalNuevoEstudiante">
                <i class="bi bi-person-plus-fill me-1"></i>Matricular Estudiante
            </button>
            <button type="button" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" data-bs-toggle="modal" data-bs-target="#modalImportarEstudiantesCsv">
                <i class="bi bi-file-earmark-excel me-1"></i>Importar CSV
            </button>
            <a href="<?= base_url('admin/preinscripciones') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-inbox me-1"></i>Preinscripciones
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <?php if (!empty($tiene_csv_credenciales)): ?>
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div class="small">
                <i class="bi bi-key-fill me-1"></i>
                Tienes <strong><?= (int) $total_csv_credenciales ?> credencial(es) recién generada(s)</strong> lista(s) para descarga única (se borra de sesión al descargar).
            </div>
            <a href="<?= base_url('admin/estudiantes/descargar-credenciales') ?>" class="btn btn-sm btn-warning fw-semibold">
                <i class="bi bi-download me-1"></i>Descargar CSV de claves (una vez)
            </a>
        </div>
    <?php endif; ?>

    <!-- Listado de Estudiantes Matriculados -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold">
                <i class="bi bi-table text-primary me-2"></i>Estudiantes Matriculados en Ciclos Activos
                <span class="badge bg-secondary ms-1 tnum" id="contadorEstudiantes"><?= count($estudiantes) ?></span>
            </span>
            <form action="<?= base_url('admin/estudiantes/importar') ?>" method="get" id="formFiltroEstudiantes" class="d-flex flex-wrap align-items-center gap-2">
                <select name="ciclo" id="filtroCicloEst" class="form-select form-select-sm" style="width: auto; max-width: 190px;" onchange="this.form.submit()">
                    <option value="">Todos los ciclos</option>
                    <?php foreach ($ciclos as $c): ?>
                        <option value="<?= (int) $c['id_ciclo'] ?>" <?= ((int) ($filtro_ciclo ?? 0) === (int) $c['id_ciclo']) ? 'selected' : '' ?>>
                            <?= esc($c['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="aula" id="filtroAulaEst" class="form-select form-select-sm" style="width: auto; max-width: 210px;" onchange="this.form.submit()">
                    <option value="">Todas las secciones</option>
                    <?php foreach ($aulas as $au):
                        $slF = formatear_salon($au['nombre'] ?? '', $au['codigo_fisico'] ?? null, ($au['modalidad'] ?? '') === 'Virtual');
                    ?>
                        <option value="<?= (int) $au['id_aula'] ?>" <?= ((int) ($filtro_aula ?? 0) === (int) $au['id_aula']) ? 'selected' : '' ?>>
                            <?= esc($slF . ' · ' . $au['grupo_nombre'] . ' (' . $au['turno'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="input-group input-group-sm" style="max-width: 240px;">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" id="buscarEstudiantes" class="form-control"
                           value="<?= esc($filtro_q ?? '') ?>" placeholder="Código, DNI, nombre...">
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold">Filtrar</button>
                <?php if (($filtro_ciclo ?? 0) > 0 || ($filtro_aula ?? 0) > 0 || ($filtro_q ?? '') !== ''): ?>
                    <a href="<?= base_url('admin/estudiantes/importar') ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
                        <i class="bi bi-x-lg"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small" id="tablaEstudiantes">
                <thead class="table-dark">
                    <tr>
                        <th>Código / DNI</th>
                        <th>Apellidos y Nombres</th>
                        <th>Ciclo / Sección</th>
                        <th>Carreras Objetivo</th>
                        <th class="text-center">Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($estudiantes)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Aún no hay estudiantes matriculados en ciclos activos.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($estudiantes as $est):
                            $salonEst = formatear_salon($est['aula_nombre'] ?? '', $est['codigo_fisico'] ?? null, ($est['modalidad'] ?? '') === 'Virtual');
                            $codEst   = (string) ($est['codigo_usuario'] ?? '');
                        ?>
                            <tr class="fila-buscable" data-busqueda="<?= esc(mb_strtolower($codEst . ' ' . $est['dni'] . ' ' . $est['apellidos'] . ' ' . $est['nombres'] . ' ' . $salonEst, 'UTF-8'), 'attr') ?>">
                                <td class="text-nowrap tnum">
                                    <div class="fw-bold text-primary"><?= esc($codEst ?: 'Sin código') ?></div>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= esc(($est['tipo_documento'] ?? 'DNI') . ' ' . $est['dni']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($est['apellidos'] . ', ' . $est['nombres']) ?></div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                        <span class="text-muted" style="font-size: 0.74rem;"><?= $est['email'] ? esc($est['email']) : 'Sin correo' ?></span>
                                        <?php if (!empty($est['foto_verificada'])): ?>
                                            <span class="badge bg-success" style="font-size: 0.66rem;">Foto verificada</span>
                                        <?php elseif (!empty($est['foto_path'])): ?>
                                            <span class="badge bg-info text-dark" style="font-size: 0.66rem;">Con foto</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="text-muted" style="font-size: 0.74rem;"><?= esc($est['ciclo_nombre']) ?> · <?= esc($est['grupo_nombre']) ?></div>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <?= esc($salonEst) ?> · <?= esc($est['turno']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?= $est['carrera_nombre'] ? esc($est['carrera_nombre']) : '<span class="text-muted">Sin definir</span>' ?></div>
                                    <?php if (!empty($est['segunda_carrera_nombre'])): ?>
                                        <small class="text-muted">2da: <?= esc($est['segunda_carrera_nombre']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= (int) $est['estado'] === 1
                                        ? '<span class="badge bg-success">Activo</span>'
                                        : '<span class="badge bg-secondary">Inactivo</span>' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('admin/estudiantes/editar/' . $est['id_usuario']) ?>"
                                       class="btn btn-sm btn-outline-primary fw-semibold me-1" title="Editar perfil completo">
                                        <i class="bi bi-pencil-square me-1"></i>Editar
                                    </a>
                                    <a href="<?= base_url('admin/estudiantes/carnet/' . $est['id_usuario']) ?>"
                                       class="btn btn-sm btn-outline-secondary fw-semibold me-1" title="Ver e imprimir carné CR80">
                                        <i class="bi bi-credit-card-2-front me-1"></i>Carné
                                    </a>
                                    <form action="<?= base_url('admin/estudiantes/restablecer-clave/' . $est['id_usuario']) ?>" method="post" class="d-inline"
                                          onsubmit="return confirm('¿Generar una nueva clave temporal para <?= esc($codEst ?: $est['apellidos'], 'js') ?>? Deberá cambiarla al iniciar sesión.');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-primary fw-semibold me-1" title="Generar nueva clave temporal">
                                            <i class="bi bi-key"></i>
                                        </button>
                                    </form>
                                    <form action="<?= base_url('admin/estudiantes/estado/' . $est['id_usuario']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm <?= (int) $est['estado'] === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold">
                                            <?= (int) $est['estado'] === 1 ? 'Desactivar' : 'Activar' ?>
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
</div>

<!-- ============================================================== -->
<!-- MODAL 1: MATRÍCULA INDIVIDUAL (Auto por defecto + Manual)      -->
<!-- ============================================================== -->
<div class="modal fade" id="modalNuevoEstudiante" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('admin/estudiantes/crear-individual') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus-fill text-primary me-2"></i>Matricular Estudiante</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <!-- Datos Personales -->
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">DNI (8 dígitos) *</label>
                        <input type="text" name="dni" maxlength="8" pattern="\d{8}" class="form-control form-control-sm tnum"
                               placeholder="Ej. 72345678" value="<?= old('dni') ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Nombres *</label>
                        <input type="text" name="nombres" class="form-control form-control-sm"
                               placeholder="Ej. JUAN CARLOS" value="<?= old('nombres') ?>" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Apellidos *</label>
                        <input type="text" name="apellidos" class="form-control form-control-sm"
                               placeholder="Ej. PEREZ GOMEZ" value="<?= old('apellidos') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control form-control-sm"
                               placeholder="postulante@correo.com" value="<?= old('email') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">1ra Opción Carrera</label>
                        <select name="id_carrera_objetivo" id="selectPrimeraCarreraEst" class="form-select form-select-sm" onchange="filtrarSegundaCarrera()">
                            <option value="" data-bloque="">-- Opcional --</option>
                            <?php foreach ($carreras as $car): ?>
                                <option value="<?= $car['id_carrera'] ?>" data-bloque="<?= (int) $car['id_bloque'] ?>" <?= old('id_carrera_objetivo') == $car['id_carrera'] ? 'selected' : '' ?>>
                                    <?= esc($car['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">2da Opción (mismo bloque)</label>
                        <select name="id_carrera_segunda_opcion" id="selectSegundaCarrera" class="form-select form-select-sm">
                            <option value="">-- Opcional --</option>
                            <?php foreach ($carreras as $car): ?>
                                <option value="<?= $car['id_carrera'] ?>" data-bloque="<?= (int) $car['id_bloque'] ?>" <?= old('id_carrera_segunda_opcion') == $car['id_carrera'] ? 'selected' : '' ?>>
                                    <?= esc($car['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Modo de Asignación de Sección -->
                <div class="p-3 rounded border surface-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-bold text-dark">Asignación de Sección</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="modo_asignacion" id="modoAutoInd" value="auto" checked onchange="toggleModoEst('ind')">
                            <label class="btn btn-outline-primary fw-semibold" for="modoAutoInd">
                                <i class="bi bi-magic me-1"></i>Automática (orden de llegada)
                            </label>
                            <input type="radio" class="btn-check" name="modo_asignacion" id="modoManualInd" value="manual" onchange="toggleModoEst('ind')">
                            <label class="btn btn-outline-secondary fw-semibold" for="modoManualInd">
                                Manual
                            </label>
                        </div>
                    </div>

                    <div id="bloqueAutoInd" class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Ciclo *</label>
                            <select name="id_ciclo" id="cicloAutoInd" class="form-select form-select-sm" onchange="filtrarGruposModal('cicloAutoInd', 'grupoAutoInd')" required>
                                <?php foreach ($ciclos as $c): ?>
                                    <option value="<?= $c['id_ciclo'] ?>"><?= esc($c['nombre']) ?> (<?= esc($c['tipo']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Grupo *</label>
                            <select name="id_grupo" id="grupoAutoInd" class="form-select form-select-sm" required>
                                <option value="auto" selected>Automático (grupo abierto más reciente)</option>
                                <?php foreach ($grupos as $g):
                                    $matAb = ((int) ($g['matricula_abierta'] ?? 1) === 1);
                                ?>
                                    <option value="<?= $g['id_grupo'] ?>"
                                            data-ciclo="<?= $g['id_ciclo'] ?>"
                                            data-abierta="<?= $matAb ? '1' : '0' ?>"
                                            data-semana="<?= (int) $g['semana_actual'] ?>"
                                            data-inicio="<?= esc($g['fecha_inicio'] ?? '', 'attr') ?>"
                                            data-nombre="<?= esc($g['nombre'], 'attr') ?>">
                                        <?= esc($g['nombre']) ?> (Sem. <?= (int) $g['semana_actual'] ?><?= $matAb ? '' : ' · Matrícula cerrada' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Sede *</label>
                            <select name="id_sede" class="form-select form-select-sm" required>
                                <?php foreach ($sedes as $sed): ?>
                                    <option value="<?= $sed['id_sede'] ?>"><?= esc($sed['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Modalidad *</label>
                            <select name="modalidad" class="form-select form-select-sm" required>
                                <option value="Presencial">Presencial</option>
                                <option value="Virtual">Virtual</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Turno *</label>
                            <select name="turno" class="form-select form-select-sm" required>
                                <option value="Mañana">Mañana</option>
                                <option value="Tarde">Tarde</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <small class="text-muted">Llena la primera sección con cupo; si todas están llenas, abre automáticamente el siguiente salón libre (o Sala Virtual 01/02).</small>
                        </div>
                    </div>

                    <div id="bloqueManualInd" class="d-none">
                        <label class="form-label small fw-semibold mb-1">Elegir Sección Específica *</label>
                        <select name="id_aula" id="selectAulaManualInd" class="form-select form-select-sm">
                            <option value="">-- Seleccione una sección --</option>
                            <?php foreach ($aulas as $aula):
                                $sl = formatear_salon($aula['nombre'] ?? '', $aula['codigo_fisico'] ?? null, ($aula['modalidad'] ?? '') === 'Virtual');
                            ?>
                                <option value="<?= $aula['id_aula'] ?>">
                                    <?= esc($aula['ciclo_nombre']) ?> · <?= esc($aula['grupo_nombre']) ?> · <?= esc($sl) ?> · <?= esc($aula['turno']) ?> (<?= (int) $aula['matriculados'] ?>/<?= (int) $aula['capacidad'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <small class="text-muted d-block mt-2">
                    * Si el DNI ya existe como estudiante se reutiliza su cuenta conservando su código y contraseña actual. Si es nuevo, se genera su código permanente y una clave temporal aleatoria (mostrada una sola vez).
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-check-lg me-1"></i>Registrar y Matricular
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL 2: IMPORTAR ESTUDIANTES CSV (Auto por defecto + Manual)  -->
<!-- ============================================================== -->
<div class="modal fade" id="modalImportarEstudiantesCsv" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="<?= base_url('admin/estudiantes/procesar-csv') ?>" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-excel-fill text-success me-2"></i>Importación Masiva de Estudiantes (.CSV)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-3 rounded border mb-3 gap-2">
                    <div class="small">
                        <strong>Columnas:</strong> <code>DNI;NOMBRES;APELLIDOS;EMAIL;ID_CARRERA_OBJETIVO</code>
                    </div>
                    <a href="<?= base_url('admin/estudiantes/descargar-plantilla') ?>" class="btn btn-success btn-sm fw-semibold">
                        <i class="bi bi-download me-1"></i>Descargar Plantilla CSV
                    </a>
                </div>

                <div class="p-3 rounded border surface-2 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="small fw-bold text-dark">Destino de Matrícula</span>
                        <div class="btn-group btn-group-sm" role="group">
                            <input type="radio" class="btn-check" name="modo_asignacion" id="modoAutoCsv" value="auto" checked onchange="toggleModoEst('csv')">
                            <label class="btn btn-outline-primary fw-semibold" for="modoAutoCsv">
                                <i class="bi bi-magic me-1"></i>Automática (orden de llegada)
                            </label>
                            <input type="radio" class="btn-check" name="modo_asignacion" id="modoManualCsv" value="manual" onchange="toggleModoEst('csv')">
                            <label class="btn btn-outline-secondary fw-semibold" for="modoManualCsv">
                                Sección fija
                            </label>
                        </div>
                    </div>

                    <div id="bloqueAutoCsv" class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Ciclo *</label>
                            <select name="id_ciclo" id="cicloAutoCsv" class="form-select form-select-sm" onchange="filtrarGruposModal('cicloAutoCsv', 'grupoAutoCsv')" required>
                                <?php foreach ($ciclos as $c): ?>
                                    <option value="<?= $c['id_ciclo'] ?>"><?= esc($c['nombre']) ?> (<?= esc($c['tipo']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Grupo *</label>
                            <select name="id_grupo" id="grupoAutoCsv" class="form-select form-select-sm" required>
                                <option value="auto" selected>Automático (grupo abierto más reciente)</option>
                                <?php foreach ($grupos as $g):
                                    $matAb = ((int) ($g['matricula_abierta'] ?? 1) === 1);
                                ?>
                                    <option value="<?= $g['id_grupo'] ?>"
                                            data-ciclo="<?= $g['id_ciclo'] ?>"
                                            data-abierta="<?= $matAb ? '1' : '0' ?>"
                                            data-semana="<?= (int) $g['semana_actual'] ?>"
                                            data-inicio="<?= esc($g['fecha_inicio'] ?? '', 'attr') ?>"
                                            data-nombre="<?= esc($g['nombre'], 'attr') ?>">
                                        <?= esc($g['nombre']) ?> (Sem. <?= (int) $g['semana_actual'] ?><?= $matAb ? '' : ' · Matrícula cerrada' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Sede *</label>
                            <select name="id_sede" class="form-select form-select-sm" required>
                                <?php foreach ($sedes as $sed): ?>
                                    <option value="<?= $sed['id_sede'] ?>"><?= esc($sed['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Modalidad *</label>
                            <select name="modalidad" class="form-select form-select-sm" required>
                                <option value="Presencial">Presencial</option>
                                <option value="Virtual">Virtual</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Turno *</label>
                            <select name="turno" class="form-select form-select-sm" required>
                                <option value="Mañana">Mañana</option>
                                <option value="Tarde">Tarde</option>
                            </select>
                        </div>
                    </div>

                    <div id="bloqueManualCsv" class="d-none">
                        <label class="form-label small fw-semibold mb-1">Sección Fija *</label>
                        <select name="id_aula" id="selectAulaManualCsv" class="form-select form-select-sm">
                            <option value="">-- Seleccione una sección --</option>
                            <?php foreach ($aulas as $aula):
                                $sl = formatear_salon($aula['nombre'] ?? '', $aula['codigo_fisico'] ?? null, ($aula['modalidad'] ?? '') === 'Virtual');
                            ?>
                                <option value="<?= $aula['id_aula'] ?>">
                                    <?= esc($aula['ciclo_nombre']) ?> · <?= esc($aula['grupo_nombre']) ?> · <?= esc($sl) ?> · <?= esc($aula['turno']) ?> (<?= (int) $aula['matriculados'] ?>/<?= (int) $aula['capacidad'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Archivo CSV Completado *</label>
                    <input type="file" name="archivo_csv" class="form-control form-control-sm" accept=".csv" required>
                </div>

                <!-- Referencia compacta de IDs de Carrera -->
                <details class="small">
                    <summary class="fw-semibold text-primary" style="cursor: pointer;">Ver códigos de carrera para la columna 5 (<?= count($carreras) ?> escuelas)</summary>
                    <div class="table-responsive mt-2 border rounded" style="max-height: 170px;">
                        <table class="table table-sm table-striped mb-0 small">
                            <tbody>
                                <?php foreach ($carreras as $car): ?>
                                    <tr>
                                        <td class="text-center fw-bold text-primary tnum" style="width: 44px;"><?= $car['id_carrera'] ?></td>
                                        <td><?= esc($car['nombre']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success btn-sm fw-semibold">
                    <i class="bi bi-upload me-1"></i>Procesar Matrícula Masiva
                </button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($credencial_unica)): ?>
<!-- MODAL ÚNICO DE CREDENCIAL RECIÉN GENERADA -->
<div class="modal fade" id="modalCredencialUnica" tabindex="-1" aria-hidden="true">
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
                    Esta clave temporal se muestra <strong>una sola vez</strong>. Al ingresar, el usuario deberá crear una contraseña personal.
                </div>
                <div class="p-3 rounded border surface-2 mb-3">
                    <div class="small text-muted mb-1"><?= esc($credencial_unica['nombre']) ?> · <?= esc($credencial_unica['correo']) ?></div>
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                        <span class="small text-muted">Código de usuario</span>
                        <code class="fs-6 fw-bold tnum text-primary" id="credCodigoValor"><?= esc($credencial_unica['codigo_usuario']) ?></code>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="small text-muted">Clave temporal</span>
                        <code class="fs-6 fw-bold tnum text-dark" id="credClaveValor"><?= esc($credencial_unica['clave_temporal']) ?></code>
                    </div>
                </div>
                <div class="small text-muted">
                    <?php if (!empty($credencial_unica['correo_encolado'])): ?>
                        <i class="bi bi-envelope-check text-success me-1"></i>También se encoló el correo automático en la Cola de Correos.
                    <?php else: ?>
                        <i class="bi bi-info-circle me-1"></i>No se encoló correo (cuenta sin email válido). Comparte estas credenciales por canal seguro.
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnCopiarCredencial" onclick="copiarCredencialModal()">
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
function copiarCredencialModal() {
    const cod = document.getElementById('credCodigoValor')?.textContent?.trim() || '';
    const clv = document.getElementById('credClaveValor')?.textContent?.trim() || '';
    const txt = `Código de usuario: ${cod}\nClave temporal: ${clv}`;
    const btn = document.getElementById('btnCopiarCredencial');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => {
            if (btn) btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copiado';
        });
    }
}

function filtrarGruposModal(cicloId, grupoId) {
    const cSel = document.getElementById(cicloId);
    const gSel = document.getElementById(grupoId);
    if (!cSel || !gSel) return;
    const idCiclo = cSel.value;

    let optAuto = null;
    let mejorAbierto = null;

    Array.from(gSel.options).forEach(opt => {
        if (opt.value === 'auto') {
            optAuto = opt;
            return;
        }
        const ok = (opt.dataset.ciclo === idCiclo);
        opt.hidden   = !ok;
        opt.disabled = !ok;

        if (ok && opt.dataset.abierta === '1') {
            const sem = parseInt(opt.dataset.semana || '99', 10);
            const ini = opt.dataset.inicio || '';
            if (
                !mejorAbierto
                || sem < mejorAbierto.sem
                || (sem === mejorAbierto.sem && ini > mejorAbierto.ini)
            ) {
                mejorAbierto = { sem, ini, nombre: opt.dataset.nombre || '' };
            }
        }
    });

    if (optAuto) {
        optAuto.textContent = mejorAbierto
            ? `Automático (grupo abierto más reciente: ${mejorAbierto.nombre} · Sem. ${mejorAbierto.sem})`
            : 'Automático (sin grupos con matrícula abierta en este ciclo)';
        gSel.value = 'auto';
    }
}

function toggleModoEst(pref) {
    const isInd   = (pref === 'ind');
    const esAuto  = document.getElementById(isInd ? 'modoAutoInd' : 'modoAutoCsv')?.checked;
    const bAuto   = document.getElementById(isInd ? 'bloqueAutoInd' : 'bloqueAutoCsv');
    const bMan    = document.getElementById(isInd ? 'bloqueManualInd' : 'bloqueManualCsv');
    const selMan  = document.getElementById(isInd ? 'selectAulaManualInd' : 'selectAulaManualCsv');
    if (!bAuto || !bMan || !selMan) return;

    bAuto.classList.toggle('d-none', !esAuto);
    bMan.classList.toggle('d-none', esAuto);
    bAuto.querySelectorAll('select').forEach(s => { s.required = esAuto; });
    selMan.required = !esAuto;
}

function filtrarSegundaCarrera() {
    const primSel = document.getElementById('selectPrimeraCarreraEst');
    const segSel  = document.getElementById('selectSegundaCarrera');
    if (!primSel || !segSel) return;

    const bloque = primSel.selectedOptions[0]?.dataset.bloque || '';
    let seleccionValida = (segSel.value === '');
    Array.from(segSel.options).forEach(opt => {
        if (!opt.value) return;
        const ok = (!bloque || opt.dataset.bloque === bloque);
        opt.hidden   = !ok;
        opt.disabled = !ok;
        if (ok && opt.value === segSel.value) seleccionValida = true;
    });
    if (!seleccionValida) segSel.value = '';
}

function sincronizarUrlLoteCarnets() {
    const btn = document.getElementById('btnCarnetsLote');
    if (!btn) return;
    const params = new URLSearchParams();
    const c = document.getElementById('filtroCicloEst')?.value || '';
    const a = document.getElementById('filtroAulaEst')?.value || '';
    const q = document.getElementById('buscarEstudiantes')?.value?.trim() || '';
    if (c) params.set('ciclo', c);
    if (a) params.set('aula', a);
    if (q) params.set('q', q);
    const qs = params.toString();
    btn.href = '<?= base_url('admin/estudiantes/carnets') ?>' + (qs ? '?' + qs : '');
}

document.getElementById('buscarEstudiantes')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    let visibles = 0;
    document.querySelectorAll('#tablaEstudiantes tbody tr.fila-buscable').forEach(tr => {
        const match = !q || tr.dataset.busqueda.includes(q);
        tr.classList.toggle('d-none', !match);
        if (match) visibles++;
    });
    const cnt = document.getElementById('contadorEstudiantes');
    if (cnt) cnt.textContent = visibles;
    sincronizarUrlLoteCarnets();
});

document.addEventListener('DOMContentLoaded', () => {
    filtrarGruposModal('cicloAutoInd', 'grupoAutoInd');
    filtrarGruposModal('cicloAutoCsv', 'grupoAutoCsv');
    toggleModoEst('ind');
    toggleModoEst('csv');
    filtrarSegundaCarrera();
    const modalCred = document.getElementById('modalCredencialUnica');
    if (modalCred) {
        bootstrap.Modal.getOrCreateInstance(modalCred).show();
    }
});
</script>
</body>
</html>
