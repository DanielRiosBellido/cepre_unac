<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedes y Oferta | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'oferta']) ?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Académico</li>
            <li class="breadcrumb-item active" aria-current="page">Sedes y Oferta</li>
        </ol>
    </nav>

    <!-- Cabecera -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-sliders text-primary me-2"></i>Sedes, Oferta y Carreras CEPRE</h4>
            <small class="text-muted">Catálogos cerrados que controlan automáticamente la oferta académica, cuotas y escuelas visibles en /inscripcion</small>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= base_url('admin/ciclos') ?>" class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-calendar2-week me-1"></i>Ciclos y Grupos
            </a>
            <a href="<?= base_url('admin/preinscripciones') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-inbox me-1"></i>Preinscripciones
            </a>
            <a href="<?= base_url('inscripcion') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-box-arrow-up-right me-1"></i>Formulario público
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- Segmented Tabs (3 pestañas balanceadas en 1 sola fila móvil) -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'ofertas' ? 'active' : '' ?>" href="<?= base_url('admin/oferta?tab=ofertas') ?>">
                <i class="bi bi-tags me-1"></i><span class="d-none d-sm-inline">Ofertas de Matrícula</span><span class="d-sm-none">Ofertas</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'sedes' ? 'active' : '' ?>" href="<?= base_url('admin/oferta?tab=sedes') ?>">
                <i class="bi bi-geo-alt me-1"></i>Sedes
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'carreras' ? 'active' : '' ?>" href="<?= base_url('admin/oferta?tab=carreras') ?>">
                <i class="bi bi-mortarboard me-1"></i><span class="d-none d-sm-inline">Carreras CEPRE</span><span class="d-sm-none">Carreras</span>
            </a>
        </li>
    </ul>

    <?php if ($tab === 'ofertas'): ?>
        <!-- PESTAÑA 1: OFERTAS DE MATRÍCULA -->
        <div class="apple-callout mb-3 small">
            <i class="bi bi-info-circle-fill text-primary me-1"></i>
            <strong>Control automático de /inscripcion:</strong> solo las combinaciones activas (con ciclo activo, grupo abierto y sede activa) aparecerán en el formulario público. Si la <strong>2.° cuota es S/ 0.00</strong>, la oferta opera como <strong>pago único</strong>.
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form action="<?= base_url('admin/oferta') ?>" method="get" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="hidden" name="tab" value="ofertas">
                    <select name="ciclo" class="form-select form-select-sm" style="width: auto; min-width: 210px;" onchange="this.form.submit()">
                        <option value="">Todos los ciclos</option>
                        <?php foreach ($ciclos as $c): ?>
                            <option value="<?= (int) $c['id_ciclo'] ?>" <?= $filtro_ciclo === (int) $c['id_ciclo'] ? 'selected' : '' ?>>
                                <?= esc($c['nombre']) ?> <?= (int) $c['activo'] === 1 ? '' : '(Inactivo)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="badge bg-secondary tnum"><?= count($ofertas) ?> oferta(s)</span>
                </form>
                <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" onclick="abrirModalOferta()">
                    <i class="bi bi-plus-lg me-1"></i>Nueva Oferta
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>Ciclo / Grupo</th>
                            <th>Sede</th>
                            <th>Modalidad / Turno / Horario</th>
                            <th class="text-end">1.° Cuota</th>
                            <th class="text-end">2.° Cuota</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ofertas)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay ofertas registradas para el filtro seleccionado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($ofertas as $of):
                                $esPagoUnico = ((float) $of['cuota_2'] <= 0.0);
                                $activa      = ((int) $of['activo'] === 1);
                                $payloadOf   = [
                                    'id_oferta'     => (int) $of['id_oferta'],
                                    'id_ciclo'      => (int) $of['id_ciclo'],
                                    'id_grupo'      => (int) $of['id_grupo'],
                                    'id_sede'       => (int) $of['id_sede'],
                                    'modalidad'     => (string) $of['modalidad'],
                                    'turno'         => (string) $of['turno'],
                                    'horario_texto' => (string) $of['horario_texto'],
                                    'cuota_1'       => number_format((float) $of['cuota_1'], 2, '.', ''),
                                    'fecha_venc_1'  => (string) ($of['fecha_venc_1'] ?? ''),
                                    'cuota_2'       => number_format((float) $of['cuota_2'], 2, '.', ''),
                                    'fecha_venc_2'  => (string) ($of['fecha_venc_2'] ?? ''),
                                    'activo'        => $activa,
                                ];
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= esc($of['ciclo_nombre']) ?></div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            <?= esc($of['grupo_nombre']) ?> · Sem. <?= (int) $of['semana_actual'] ?>
                                            <?php if ((int) $of['matricula_abierta'] === 0): ?>
                                                <span class="badge bg-warning text-dark ms-1">Matrícula cerrada</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-medium"><?= esc($of['sede_nombre']) ?></div>
                                        <?php if ((int) $of['sede_activo'] === 0): ?>
                                            <span class="badge bg-secondary">Sede inactiva</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap align-items-center gap-1">
                                            <span class="badge <?= $of['modalidad'] === 'Virtual' ? 'bg-info text-dark' : 'bg-primary' ?>"><?= esc($of['modalidad']) ?></span>
                                            <span class="badge bg-light text-dark border"><?= esc($of['turno']) ?></span>
                                        </div>
                                        <div class="text-muted tnum mt-1" style="font-size: 0.74rem;">
                                            <i class="bi bi-clock me-1"></i><?= esc($of['horario_texto']) ?>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <div class="fw-bold">S/ <?= number_format((float) $of['cuota_1'], 2) ?></div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            <?= !empty($of['fecha_venc_1']) ? 'Vence ' . date('d/m/Y', strtotime((string) $of['fecha_venc_1'])) : 'Sin fecha límite' ?>
                                        </div>
                                    </td>
                                    <td class="text-end text-nowrap tnum">
                                        <?php if ($esPagoUnico): ?>
                                            <span class="badge bg-secondary">Pago único</span>
                                        <?php else: ?>
                                            <div class="fw-bold">S/ <?= number_format((float) $of['cuota_2'], 2) ?></div>
                                            <div class="text-muted" style="font-size: 0.72rem;">
                                                <?= !empty($of['fecha_venc_2']) ? 'Vence ' . date('d/m/Y', strtotime((string) $of['fecha_venc_2'])) : 'Sin fecha límite' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $activa ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $activa ? 'Activa' : 'Inactiva' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold js-editar-oferta"
                                                    data-oferta="<?= esc(json_encode($payloadOf, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                                                <i class="bi bi-pencil"></i> Editar
                                            </button>
                                            <form action="<?= base_url('admin/oferta/estado/' . (int) $of['id_oferta']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm <?= $activa ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold">
                                                    <?= $activa ? 'Desactivar' : 'Activar' ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'sedes'): ?>
        <!-- PESTAÑA 2: SEDES -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Catálogo de Sedes</span>
                    <span class="badge bg-secondary tnum"><?= count($sedes) ?></span>
                </div>
                <button type="button" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" onclick="abrirModalSede()">
                    <i class="bi bi-plus-lg me-1"></i>Nueva Sede
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th>Sede</th>
                            <th>Dirección</th>
                            <th class="text-end">Tarifa Ref.</th>
                            <th class="text-center">Geocerca GPS</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sedes as $sed):
                            $activaSed = ((int) $sed['activo'] === 1);
                            $payloadSed = [
                                'id_sede'        => (int) $sed['id_sede'],
                                'nombre'         => (string) $sed['nombre'],
                                'direccion'      => (string) ($sed['direccion'] ?? ''),
                                'tarifa_regular' => number_format((float) $sed['tarifa_regular'], 2, '.', ''),
                                'radio_metros'   => (int) $sed['radio_metros'],
                                'latitud'        => $sed['latitud'] !== null ? (string) $sed['latitud'] : '',
                                'longitud'       => $sed['longitud'] !== null ? (string) $sed['longitud'] : '',
                                'activo'         => $activaSed,
                            ];
                        ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($sed['nombre']) ?></td>
                                <td class="text-muted"><?= esc($sed['direccion'] ?: 'Sin dirección registrada') ?></td>
                                <td class="text-end tnum fw-semibold">S/ <?= number_format((float) $sed['tarifa_regular'], 2) ?></td>
                                <td class="text-center tnum">
                                    <?php if ($sed['latitud'] !== null && $sed['longitud'] !== null): ?>
                                        <span class="badge bg-success"><?= (int) $sed['radio_metros'] ?> m</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border">Sin GPS</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $activaSed ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $activaSed ? 'Activa' : 'Inactiva' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary fw-semibold js-editar-sede"
                                                data-sede="<?= esc(json_encode($payloadSed, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                                            <i class="bi bi-pencil"></i> Editar
                                        </button>
                                        <form action="<?= base_url('admin/oferta/sede/estado/' . (int) $sed['id_sede']) ?>" method="post" class="d-inline">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm <?= $activaSed ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold">
                                                <?= $activaSed ? 'Desactivar' : 'Activar' ?>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php else: ?>
        <!-- PESTAÑA 3: CARRERAS CEPRE (19 ESCUELAS AGRUPADAS POR BLOQUE) -->
        <div class="apple-callout mb-3 small">
            <i class="bi bi-shield-check text-primary me-1"></i>
            <strong>Catálogo seguro:</strong> ocultar una escuela solo la retira del formulario público <code>/inscripcion</code> (para ciclos donde no haya vacantes CEPRE). <strong>No elimina</strong> registros históricos, matrículas previas ni la oculta del Simulador de Ingreso.
            <span class="ms-2 badge bg-primary tnum"><?= (int) $total_carreras_activas ?> / <?= (int) $total_carreras ?> activas en inscripción</span>
        </div>

        <div class="d-flex flex-column gap-3">
            <?php foreach ($carreras_por_bloque as $blq): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="fw-bold">
                            <i class="bi bi-mortarboard-fill text-primary me-1"></i>
                            <?= esc($blq['bloque_nombre']) ?>
                        </div>
                        <span class="badge bg-light text-dark border tnum">
                            <?= (int) $blq['activas'] ?> / <?= count($blq['carreras']) ?> disponibles en inscripción
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-dark">
                                <tr>
                                    <th>Escuela Profesional</th>
                                    <th class="text-center">Estado en Inscripción CEPRE</th>
                                    <th class="text-end">Disponible en inscripción CEPRE</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($blq['carreras'] as $car):
                                    $hab = ((int) $car['activo_cepre'] === 1);
                                ?>
                                    <tr data-carrera-id="<?= (int) $car['id_carrera'] ?>">
                                        <td class="fw-semibold"><?= esc($car['nombre']) ?></td>
                                        <td class="text-center">
                                            <span class="badge <?= $hab ? 'bg-success' : 'bg-secondary' ?>">
                                                <?= $hab ? 'Visible en /inscripcion' : 'Oculta en /inscripcion' ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <form action="<?= base_url('admin/oferta/carrera/estado/' . (int) $car['id_carrera']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm <?= $hab ? 'btn-outline-secondary' : 'btn-outline-success' ?> fw-semibold js-toggle-carrera-cepre">
                                                    <i class="bi <?= $hab ? 'bi-eye-slash' : 'bi-eye' ?> me-1"></i>
                                                    <?= $hab ? 'Ocultar en inscripción' : 'Habilitar en inscripción' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL CREAR / EDITAR OFERTA DE MATRÍCULA -->
<div class="modal fade" id="modalOferta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= base_url('admin/oferta/guardar') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id_oferta" id="ofIdOferta" value="0">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalOfertaTitulo">Nueva Oferta de Matrícula</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="ofCiclo" class="form-label small fw-semibold">Ciclo *</label>
                        <select name="id_ciclo" id="ofCiclo" class="form-select" required onchange="filtrarGruposOferta()">
                            <option value="">-- Selecciona ciclo --</option>
                            <?php foreach ($ciclos as $c): ?>
                                <option value="<?= (int) $c['id_ciclo'] ?>"><?= esc($c['nombre']) ?> (<?= esc($c['tipo']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="ofGrupo" class="form-label small fw-semibold">Grupo *</label>
                        <select name="id_grupo" id="ofGrupo" class="form-select" required>
                            <option value="">-- Selecciona grupo --</option>
                            <?php foreach ($grupos as $g): ?>
                                <option value="<?= (int) $g['id_grupo'] ?>" data-ciclo="<?= (int) $g['id_ciclo'] ?>">
                                    <?= esc($g['nombre']) ?> (Sem. <?= (int) $g['semana_actual'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="ofSede" class="form-label small fw-semibold">Sede *</label>
                        <select name="id_sede" id="ofSede" class="form-select" required>
                            <?php foreach ($sedes as $sed): ?>
                                <option value="<?= (int) $sed['id_sede'] ?>"><?= esc($sed['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofModalidad" class="form-label small fw-semibold">Modalidad *</label>
                        <select name="modalidad" id="ofModalidad" class="form-select" required>
                            <option value="Presencial">Presencial</option>
                            <option value="Virtual">Virtual</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofTurno" class="form-label small fw-semibold">Turno *</label>
                        <select name="turno" id="ofTurno" class="form-select" required>
                            <option value="Mañana">Mañana</option>
                            <option value="Tarde">Tarde</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="ofHorario" class="form-label small fw-semibold">Horario visible al postulante *</label>
                        <input type="text" name="horario_texto" id="ofHorario" class="form-control" maxlength="60"
                               placeholder="Ej. 08:00 a 14:20" value="08:00 a 14:20" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofCuota1" class="form-label small fw-semibold">1.° Cuota (S/) *</label>
                        <input type="number" name="cuota_1" id="ofCuota1" class="form-control tnum" step="0.01" min="0.01" value="700.00" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofVenc1" class="form-label small fw-semibold">Venc. 1.° Cuota</label>
                        <input type="date" name="fecha_venc_1" id="ofVenc1" class="form-control tnum">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofCuota2" class="form-label small fw-semibold">2.° Cuota (S/)</label>
                        <input type="number" name="cuota_2" id="ofCuota2" class="form-control tnum" step="0.01" min="0" value="500.00">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="ofVenc2" class="form-label small fw-semibold">Venc. 2.° Cuota</label>
                        <input type="date" name="fecha_venc_2" id="ofVenc2" class="form-control tnum">
                    </div>
                    <div class="col-12">
                        <div class="form-text small mt-0">Deja la 2.° cuota en <strong>0.00</strong> para configurar esta oferta como <strong>pago único</strong>. Estos importes controlan el cronograma no editable de <code>/inscripcion</code>.</div>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="activo" id="ofActivo" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="ofActivo">Oferta activa y visible en inscripción pública</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-check2 me-1"></i>Guardar oferta
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL CREAR / EDITAR SEDE -->
<div class="modal fade" id="modalSede" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= base_url('admin/oferta/sede/guardar') ?>" method="post" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id_sede" id="sedIdSede" value="0">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalSedeTitulo">Nueva Sede</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="sedNombre" class="form-label small fw-semibold">Nombre de la sede *</label>
                        <input type="text" name="nombre" id="sedNombre" class="form-control" maxlength="100" required>
                    </div>
                    <div class="col-12">
                        <label for="sedDireccion" class="form-label small fw-semibold">Dirección</label>
                        <input type="text" name="direccion" id="sedDireccion" class="form-control" maxlength="200">
                    </div>
                    <div class="col-6">
                        <label for="sedTarifa" class="form-label small fw-semibold">Tarifa regular ref. (S/)</label>
                        <input type="number" name="tarifa_regular" id="sedTarifa" class="form-control tnum" step="0.01" min="0" value="1200.00" required>
                    </div>
                    <div class="col-6">
                        <label for="sedRadio" class="form-label small fw-semibold">Radio GPS (metros)</label>
                        <input type="number" name="radio_metros" id="sedRadio" class="form-control tnum" min="50" max="5000" value="300" required>
                    </div>
                    <div class="col-6">
                        <label for="sedLat" class="form-label small fw-semibold">Latitud <span class="text-muted fw-normal">(opc.)</span></label>
                        <input type="text" name="latitud" id="sedLat" class="form-control tnum" placeholder="-12.0616000">
                    </div>
                    <div class="col-6">
                        <label for="sedLng" class="form-label small fw-semibold">Longitud <span class="text-muted fw-normal">(opc.)</span></label>
                        <input type="text" name="longitud" id="sedLng" class="form-control tnum" placeholder="-77.1180000">
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="activo" id="sedActivo" value="1" checked>
                            <label class="form-check-label small fw-semibold" for="sedActivo">Sede activa</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-check2 me-1"></i>Guardar sede
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function filtrarGruposOferta(valorGrupoForzado) {
    const selCiclo = document.getElementById('ofCiclo');
    const selGrupo = document.getElementById('ofGrupo');
    if (!selCiclo || !selGrupo) return;

    const idCiclo = selCiclo.value;
    let primeroValido = '';
    let actualValido  = false;
    const objetivo    = (valorGrupoForzado !== undefined && valorGrupoForzado !== null) ? String(valorGrupoForzado) : selGrupo.value;

    Array.from(selGrupo.options).forEach(opt => {
        if (!opt.value) return;
        const ok = Boolean(idCiclo) && opt.dataset.ciclo === idCiclo;
        opt.hidden   = !ok;
        opt.disabled = !ok;
        if (ok) {
            if (!primeroValido) primeroValido = opt.value;
            if (opt.value === objetivo) actualValido = true;
        }
    });

    selGrupo.value = actualValido ? objetivo : primeroValido;
}

function abrirModalOferta(datos) {
    const esEditar = Boolean(datos && datos.id_oferta);
    document.getElementById('modalOfertaTitulo').textContent = esEditar ? 'Editar Oferta de Matrícula' : 'Nueva Oferta de Matrícula';
    document.getElementById('ofIdOferta').value   = esEditar ? String(datos.id_oferta) : '0';
    document.getElementById('ofCiclo').value      = esEditar ? String(datos.id_ciclo) : (document.getElementById('ofCiclo').options[1]?.value || '');
    filtrarGruposOferta(esEditar ? String(datos.id_grupo) : '');
    document.getElementById('ofSede').value       = esEditar ? String(datos.id_sede) : (document.getElementById('ofSede').options[0]?.value || '');
    document.getElementById('ofModalidad').value  = esEditar ? datos.modalidad : 'Presencial';
    document.getElementById('ofTurno').value      = esEditar ? datos.turno : 'Mañana';
    document.getElementById('ofHorario').value    = esEditar ? datos.horario_texto : '08:00 a 14:20';
    document.getElementById('ofCuota1').value     = esEditar ? datos.cuota_1 : '700.00';
    document.getElementById('ofVenc1').value      = esEditar ? (datos.fecha_venc_1 || '') : '';
    document.getElementById('ofCuota2').value     = esEditar ? datos.cuota_2 : '500.00';
    document.getElementById('ofVenc2').value      = esEditar ? (datos.fecha_venc_2 || '') : '';
    document.getElementById('ofActivo').checked   = esEditar ? Boolean(datos.activo) : true;

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalOferta')).show();
}

function abrirModalSede(datos) {
    const esEditar = Boolean(datos && datos.id_sede);
    document.getElementById('modalSedeTitulo').textContent = esEditar ? 'Editar Sede' : 'Nueva Sede';
    document.getElementById('sedIdSede').value    = esEditar ? String(datos.id_sede) : '0';
    document.getElementById('sedNombre').value    = esEditar ? datos.nombre : '';
    document.getElementById('sedDireccion').value = esEditar ? (datos.direccion || '') : '';
    document.getElementById('sedTarifa').value    = esEditar ? datos.tarifa_regular : '1200.00';
    document.getElementById('sedRadio').value     = esEditar ? String(datos.radio_metros) : '300';
    document.getElementById('sedLat').value       = esEditar ? (datos.latitud || '') : '';
    document.getElementById('sedLng').value       = esEditar ? (datos.longitud || '') : '';
    document.getElementById('sedActivo').checked  = esEditar ? Boolean(datos.activo) : true;

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalSede')).show();
}

document.querySelectorAll('.js-editar-oferta').forEach(btn => {
    btn.addEventListener('click', function() {
        abrirModalOferta(JSON.parse(this.dataset.oferta || '{}'));
    });
});

document.querySelectorAll('.js-editar-sede').forEach(btn => {
    btn.addEventListener('click', function() {
        abrirModalSede(JSON.parse(this.dataset.sede || '{}'));
    });
});
</script>
</body>
</html>
