<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preinscripciones | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .diff-amber {
            background: rgba(255, 159, 10, 0.16);
            color: #8A4B00;
            border-radius: 6px;
            padding: 2px 6px;
            font-weight: 600;
        }
        .voucher-preview-box {
            min-height: 320px;
            background: #F2F2F7;
            border-radius: 14px;
            border: 1px solid rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }
        .voucher-preview-box img {
            max-width: 100%;
            max-height: 520px;
            object-fit: contain;
        }
        .voucher-preview-box iframe {
            width: 100%;
            height: 480px;
            border: 0;
        }
        .admin-foto-carne {
            width: 82px;
            aspect-ratio: 3 / 4;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(15, 23, 42, 0.12);
            background: #F2F2F7;
            flex-shrink: 0;
        }
        .admin-foto-carne img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'preinscripciones']) ?>

<?php
$queryParams = array_filter([
    'ciclo'  => $filtro_ciclo > 0 ? $filtro_ciclo : null,
    'estado' => $filtro_estado !== '' ? $filtro_estado : null,
    'q'      => $filtro_q !== '' ? $filtro_q : null,
]);
$urlExportarCsv = base_url('admin/preinscripciones/exportar-csv') . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');
?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Personas</li>
            <li class="breadcrumb-item active" aria-current="page">Preinscripciones</li>
        </ol>
    </nav>

    <!-- Cabecera -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-inbox-fill text-primary me-2"></i>Preinscripciones Públicas</h4>
            <small class="text-muted">Revisión de ficha completa, cuotas, comprobantes privados y matrícula automática por orden de llegada</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= esc($urlExportarCsv) ?>" class="btn btn-outline-success btn-sm fw-semibold btn-mobile-touch" id="btnExportarCsvPre">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Exportar CSV
            </a>
            <a href="<?= base_url('admin/estudiantes/importar') ?>" class="btn btn-outline-primary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-mortarboard me-1"></i>Estudiantes
            </a>
            <a href="<?= base_url('admin/oferta') ?>" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-sliders me-1"></i>Oferta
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

    <?php if (!empty($errores_lote)): ?>
        <div class="alert alert-warning py-2 small">
            <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Observaciones durante la aprobación por lote:</div>
            <ul class="mb-0 ps-3">
                <?php foreach ($errores_lote as $errItem): ?>
                    <li><?= esc($errItem) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($tiene_csv_credenciales)): ?>
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <div class="small">
                <i class="bi bi-key-fill me-1"></i>
                Tienes <strong><?= (int) $total_csv_credenciales ?> credencial(es) recién generada(s)</strong> lista(s) para descarga única.
            </div>
            <a href="<?= base_url('admin/preinscripciones/descargar-credenciales') ?>" class="btn btn-sm btn-warning fw-semibold">
                <i class="bi bi-download me-1"></i>Descargar CSV de claves (una vez)
            </a>
        </div>
    <?php endif; ?>

    <!-- KPIs (5 estados incluyendo Por pagar) -->
    <div class="row row-cols-2 row-cols-md-5 g-3 mb-4">
        <div class="col">
            <div class="card border-0 shadow-sm border-start border-4 border-secondary h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.68rem;">Por pagar</small>
                    <div class="h3 fw-bold mb-0 tnum text-secondary" id="kpiPorPagar"><?= (int) ($kpis['por_pagar'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.68rem;">Pendientes</small>
                    <div class="h3 fw-bold mb-0 tnum text-primary"><?= (int) ($kpis['pendiente'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.68rem;">Observadas</small>
                    <div class="h3 fw-bold mb-0 tnum text-warning"><?= (int) ($kpis['observada'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.68rem;">Aprobadas</small>
                    <div class="h3 fw-bold mb-0 tnum text-success"><?= (int) ($kpis['aprobada'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border-0 shadow-sm border-start border-4 border-danger h-100">
                <div class="card-body py-3">
                    <small class="text-muted fw-bold text-uppercase d-block" style="font-size: 0.68rem;">Rechazadas</small>
                    <div class="h3 fw-bold mb-0 tnum text-danger"><?= (int) ($kpis['rechazada'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtros -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-3">
            <form action="<?= base_url('admin/preinscripciones') ?>" method="get" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="filtroCicloPre" class="form-label small fw-semibold mb-1">Ciclo</label>
                    <select name="ciclo" id="filtroCicloPre" class="form-select form-select-sm">
                        <option value="">Todos los ciclos</option>
                        <?php foreach ($ciclos as $c): ?>
                            <option value="<?= (int) $c['id_ciclo'] ?>" <?= $filtro_ciclo === (int) $c['id_ciclo'] ? 'selected' : '' ?>>
                                <?= esc($c['nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="filtroEstadoPre" class="form-label small fw-semibold mb-1">Estado</label>
                    <select name="estado" id="filtroEstadoPre" class="form-select form-select-sm">
                        <option value="" <?= $filtro_estado === '' ? 'selected' : '' ?>>Todos</option>
                        <option value="por_pagar" <?= $filtro_estado === 'por_pagar' ? 'selected' : '' ?>>Por pagar</option>
                        <option value="pendiente" <?= $filtro_estado === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
                        <option value="observada" <?= $filtro_estado === 'observada' ? 'selected' : '' ?>>Observadas</option>
                        <option value="aprobada" <?= $filtro_estado === 'aprobada' ? 'selected' : '' ?>>Aprobadas</option>
                        <option value="rechazada" <?= $filtro_estado === 'rechazada' ? 'selected' : '' ?>>Rechazadas</option>
                    </select>
                </div>
                <div class="col-6 col-md-4">
                    <label for="filtroQPre" class="form-label small fw-semibold mb-1">Buscar</label>
                    <input type="text" name="q" id="filtroQPre" class="form-control form-control-sm"
                           placeholder="Documento, nombre, PRE-26-..., N° operación"
                           value="<?= esc($filtro_q) ?>">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-grow-1">Filtrar</button>
                    <?php if ($filtro_ciclo > 0 || $filtro_estado !== '' || $filtro_q !== ''): ?>
                        <a href="<?= base_url('admin/preinscripciones') ?>" class="btn btn-outline-secondary btn-sm" title="Limpiar">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Bandeja con selección por lote -->
    <form action="<?= base_url('admin/preinscripciones/aprobar-lote') ?>" method="post" id="formAprobarLote">
        <?= csrf_field() ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-bold"><i class="bi bi-table text-primary me-1"></i>Solicitudes</span>
                    <span class="badge bg-secondary tnum"><?= count($solicitudes) ?></span>
                </div>
                <button type="submit" class="btn btn-success btn-sm fw-semibold" id="btnAprobarLote" disabled
                        onclick="return confirm('¿Aprobar y matricular todas las solicitudes seleccionadas?');">
                    <i class="bi bi-check2-all me-1"></i>Aprobar seleccionadas (<span id="conteoLote">0</span>)
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 34px;" class="text-center">
                                <input type="checkbox" class="form-check-input" id="chkSeleccionarTodas" title="Seleccionar pendientes con voucher">
                            </th>
                            <th>Seguimiento / Fecha</th>
                            <th>Postulante / Cruce Doc.</th>
                            <th>Oferta / Postulación</th>
                            <th>Cuotas / Pago</th>
                            <th class="text-center">Estado</th>
                            <th class="text-end">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($solicitudes)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No hay solicitudes registradas para los filtros seleccionados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($solicitudes as $sol):
                                $idPre   = (int) $sol['id_preinscripcion'];
                                $est     = (string) $sol['estado'];
                                $esPend  = ($est === 'pendiente');
                                $esRev   = in_array($est, ['por_pagar', 'pendiente', 'observada'], true);
                                $badgeEst = match ($est) {
                                    'aprobada'  => 'bg-success',
                                    'por_pagar' => 'bg-secondary',
                                    'observada' => 'bg-warning text-dark',
                                    'rechazada' => 'bg-danger',
                                    default     => 'bg-primary',
                                };
                                $labelEst = match ($est) {
                                    'por_pagar' => 'Por pagar',
                                    'aprobada'  => 'Aprobada',
                                    'observada' => 'Observada',
                                    'rechazada' => 'Rechazada',
                                    default     => 'Pendiente',
                                };
                                $c1 = $sol['cuota_1'];
                                $c2 = $sol['cuota_2'];
                                $horarioMostrar = (string) ($sol['oferta_horario'] ?: (($sol['turno'] === 'Tarde') ? '15:00 a 20:00' : '08:00 a 14:20'));

                                $cuotasPayload = [];
                                foreach ($sol['cuotas'] as $cq) {
                                    $nQ = (int) $cq['numero_cuota'];
                                    $tipoArc = ($nQ === 2) ? 'voucher2' : 'voucher';
                                    $cuotasPayload[] = [
                                        'id_pago'           => (int) $cq['id_pago'],
                                        'numero_cuota'      => $nQ,
                                        'concepto'          => (string) $cq['concepto'],
                                        'monto'             => number_format((float) $cq['monto'], 2),
                                        'fecha_vencimiento' => !empty($cq['fecha_vencimiento']) ? date('d/m/Y', strtotime((string) $cq['fecha_vencimiento'])) : 'Según cronograma',
                                        'numero_operacion'  => (string) ($cq['numero_operacion'] ?? ''),
                                        'fecha_pago'        => !empty($cq['fecha_pago']) ? date('d/m/Y', strtotime((string) $cq['fecha_pago'])) : '—',
                                        'estado'            => (string) $cq['estado'],
                                        'tiene_voucher'     => !empty($cq['voucher_ruta']),
                                        'voucher_url'       => !empty($cq['voucher_ruta']) ? base_url("admin/preinscripciones/archivo/{$idPre}/{$tipoArc}") : '',
                                        'voucher_mime'      => (string) ($cq['voucher_mime'] ?? ''),
                                    ];
                                }

                                $payloadModal = [
                                    'id'                   => $idPre,
                                    'codigo_seguimiento'   => (string) $sol['codigo_seguimiento'],
                                    'estado'               => $est,
                                    'estado_label'         => $labelEst,
                                    'ciclo'                => (string) $sol['ciclo_nombre'],
                                    'grupo'                => (string) ($sol['grupo_nombre'] ?: 'Automático'),
                                    'sede'                 => (string) $sol['sede_nombre'],
                                    'modalidad'            => (string) $sol['modalidad'],
                                    'turno'                => (string) $sol['turno'],
                                    'horario'              => $horarioMostrar,
                                    'carrera_1'            => (string) $sol['carrera_1_nombre'],
                                    'carrera_2'            => (string) ($sol['carrera_2_nombre'] ?? '—'),
                                    'tipo_documento'       => (string) ($sol['tipo_documento'] ?: 'DNI'),
                                    'dni'                  => (string) $sol['dni'],
                                    'nacionalidad'         => (string) ($sol['nacionalidad'] ?: 'Peruana'),
                                    'nombres'              => (string) $sol['nombres'],
                                    'apellidos'            => (string) $sol['apellidos'],
                                    'apellido_paterno'     => (string) ($sol['apellido_paterno'] ?? ''),
                                    'apellido_materno'     => (string) ($sol['apellido_materno'] ?? ''),
                                    'sexo'                 => (string) ($sol['sexo'] ?? ''),
                                    'fecha_nacimiento'     => !empty($sol['fecha_nacimiento']) ? date('d/m/Y', strtotime((string) $sol['fecha_nacimiento'])) : '—',
                                    'correo'               => (string) $sol['correo'],
                                    'telefono'             => (string) ($sol['telefono'] ?? '—'),
                                    'direccion_actual'     => (string) ($sol['direccion_actual'] ?? '—'),
                                    'ie_procedencia'       => (string) ($sol['ie_procedencia'] ?? '—'),
                                    'ie_tipo'              => (string) ($sol['ie_tipo'] ?? ''),
                                    'anio_egreso'          => (string) ($sol['anio_egreso'] ?? '—'),
                                    'veces_preparacion'    => (string) ($sol['veces_preparacion'] ?? '—'),
                                    'apoderado_dni'        => (string) ($sol['apoderado_dni'] ?? ''),
                                    'apoderado_apellidos'  => (string) ($sol['apoderado_apellidos'] ?? ''),
                                    'apoderado_nombres'    => (string) ($sol['apoderado_nombres'] ?? ''),
                                    'apoderado_telefono'   => (string) ($sol['apoderado_telefono'] ?? ''),
                                    'apoderado_correo'     => (string) ($sol['apoderado_correo'] ?? ''),
                                    'tiene_discapacidad'   => !empty($sol['tiene_discapacidad']),
                                    'tipo_discapacidad'    => (string) ($sol['tipo_discapacidad'] ?? ''),
                                    'numero_conadis'       => (string) ($sol['numero_conadis'] ?? ''),
                                    'conadis_url'          => !empty($sol['conadis_ruta']) ? base_url("admin/preinscripciones/archivo/{$idPre}/conadis") : '',
                                    'conadis_mime'         => (string) ($sol['conadis_mime'] ?? ''),
                                    'foto_url'             => !empty($sol['foto_ruta']) ? base_url("admin/preinscripciones/archivo/{$idPre}/foto") : '',
                                    'tiene_voucher_c1'     => !empty($sol['voucher_ruta']) || !empty($c1['voucher_ruta']),
                                    'voucher_url'          => (!empty($sol['voucher_ruta']) || !empty($c1['voucher_ruta'])) ? base_url("admin/preinscripciones/archivo/{$idPre}/voucher") : '',
                                    'voucher_mime'         => (string) ($c1['voucher_mime'] ?? $sol['voucher_mime'] ?? ''),
                                    'creado_en'            => date('d/m/Y H:i', strtotime((string) $sol['creado_en'])),
                                    'observacion_admin'    => (string) ($sol['observacion_admin'] ?? ''),
                                    'cuotas'               => $cuotasPayload,
                                    'es_recurrente'        => (bool) $sol['es_recurrente'],
                                    'usr_codigo'           => (string) ($sol['usr_codigo'] ?? ''),
                                    'usr_nombres'          => (string) ($sol['usr_nombres'] ?? ''),
                                    'usr_apellidos'        => (string) ($sol['usr_apellidos'] ?? ''),
                                    'usr_email'            => (string) ($sol['usr_email'] ?? 'Sin correo'),
                                    'diff_nombres'         => (bool) $sol['diff_nombres'],
                                    'diff_apellidos'       => (bool) $sol['diff_apellidos'],
                                    'diff_correo'          => (bool) $sol['diff_correo'],
                                ];
                            ?>
                                <tr>
                                    <td class="text-center">
                                        <?php if ($esPend): ?>
                                            <input type="checkbox" class="form-check-input chk-lote-pre" name="ids[]" value="<?= $idPre ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <div class="fw-bold text-primary tnum"><?= esc($sol['codigo_seguimiento']) ?></div>
                                        <div class="text-muted tnum" style="font-size: 0.72rem;"><?= date('d/m/Y H:i', strtotime((string) $sol['creado_en'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($sol['apellidos'] . ', ' . $sol['nombres']) ?></div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                            <span class="text-muted tnum" style="font-size: 0.75rem;"><?= esc(($sol['tipo_documento'] ?: 'DNI') . ' ' . $sol['dni']) ?></span>
                                            <?php if ($sol['es_recurrente']): ?>
                                                <span class="badge bg-info text-dark">
                                                    Alumno recurrente · <?= esc($sol['usr_codigo'] ?: 'Cuenta') ?>
                                                </span>
                                                <?php if ($sol['tiene_diferencias']): ?>
                                                    <span class="badge bg-warning text-dark" title="Existen diferencias respecto a la cuenta registrada">
                                                        <i class="bi bi-exclamation-triangle-fill"></i> Revisar datos
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border">Nuevo</span>
                                            <?php endif; ?>
                                            <?php if (!empty($sol['tiene_discapacidad'])): ?>
                                                <span class="badge bg-light text-dark border">CONADIS</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($sol['ciclo_nombre']) ?> · <?= esc($sol['grupo_nombre'] ?: 'Auto') ?></div>
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            <?= esc($sol['sede_nombre']) ?> · <?= esc($sol['modalidad']) ?> · <?= esc($sol['turno']) ?> (<?= esc($horarioMostrar) ?>)
                                        </div>
                                        <div class="text-muted" style="font-size: 0.72rem;"><?= esc($sol['carrera_1_nombre']) ?></div>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($c1): ?>
                                            <div class="fw-bold tnum">1.ª: S/ <?= number_format((float) $c1['monto'], 2) ?>
                                                <span class="badge bg-light text-dark border ms-1"><?= esc(ucfirst(str_replace('_', ' ', (string) $c1['estado']))) ?></span>
                                            </div>
                                            <?php if (!empty($c1['numero_operacion'])): ?>
                                                <div class="text-muted tnum" style="font-size: 0.72rem;">Op. <?= esc($c1['numero_operacion']) ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <div class="text-muted small">Sin cuota</div>
                                        <?php endif; ?>
                                        <?php if ($c2): ?>
                                            <div class="text-muted tnum" style="font-size: 0.72rem;">
                                                2.ª: S/ <?= number_format((float) $c2['monto'], 2) ?> ·
                                                <span class="<?= $c2['estado'] === 'en_revision' ? 'text-primary fw-bold' : '' ?>">
                                                    <?= esc(ucfirst(str_replace('_', ' ', (string) $c2['estado']))) ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $badgeEst ?>"><?= esc($labelEst) ?></span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary fw-semibold js-ver-detalle-pre"
                                                data-detalle="<?= esc(json_encode($payloadModal, JSON_UNESCAPED_UNICODE), 'attr') ?>">
                                            <i class="bi bi-eye me-1"></i><?= $esRev ? 'Revisar' : 'Detalle' ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<!-- ========================================================================= -->
<!-- MODAL DETALLE AMPLIADO + FOTO + CUOTAS + VOUCHERS + CRUCE DNI + ACCIONES -->
<!-- ========================================================================= -->
<div class="modal fade" id="modalDetallePre" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="min-w-0">
                    <h5 class="modal-title fw-bold mb-0">
                        Solicitud <span class="text-primary tnum" id="detCodigo"></span>
                        <span class="badge ms-2" id="detEstadoBadge"></span>
                    </h5>
                    <small class="text-muted" id="detSubtitulo"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <!-- Columna Izquierda: Foto + Ficha completa + Cruce DNI + Cuotas + Acciones -->
                    <div class="col-12 col-lg-7 d-flex flex-column gap-3">
                        <!-- Bloque cruce seguro Alumno recurrente -->
                        <div id="bloqueRecurrente" class="p-3 rounded border d-none" style="background: rgba(0,113,227,0.05); border-color: rgba(0,113,227,0.22) !important;">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <span class="badge bg-info text-dark"><i class="bi bi-person-check-fill me-1"></i>Alumno recurrente</span>
                                <span class="small fw-bold tnum text-primary" id="detUsrCodigo"></span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm mb-0 small bg-white rounded">
                                    <thead>
                                        <tr>
                                            <th>Campo</th>
                                            <th>Registrado en sistema</th>
                                            <th>Enviado en formulario</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-muted fw-semibold">Nombres</td>
                                            <td id="cmpSisNombres"></td>
                                            <td id="cmpFormNombres"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold">Apellidos</td>
                                            <td id="cmpSisApellidos"></td>
                                            <td id="cmpFormApellidos"></td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted fw-semibold">Correo</td>
                                            <td id="cmpSisCorreo" class="text-break"></td>
                                            <td id="cmpFormCorreo" class="text-break"></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Ficha completa del postulante + foto carné -->
                        <div class="p-3 rounded border surface-2 small">
                            <div class="d-flex gap-3 align-items-start mb-2">
                                <div class="admin-foto-carne d-none" id="detFotoWrap">
                                    <img id="detFotoImg" src="" alt="Foto del postulante">
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="row g-2">
                                        <div class="col-6"><span class="text-muted d-block">Documento</span><strong class="tnum" id="detDoc"></strong></div>
                                        <div class="col-6"><span class="text-muted d-block">Nacionalidad / Sexo</span><strong id="detNacSexo"></strong></div>
                                        <div class="col-12"><span class="text-muted d-block">Apellidos y Nombres</span><strong id="detNombreCompleto"></strong></div>
                                        <div class="col-6"><span class="text-muted d-block">Nacimiento</span><strong class="tnum" id="detFechaNac"></strong></div>
                                        <div class="col-6"><span class="text-muted d-block">Teléfono</span><strong class="tnum" id="detTelefono"></strong></div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-2 border-top pt-2">
                                <div class="col-12 col-sm-6"><span class="text-muted d-block">Correo</span><strong id="detCorreo" class="text-break"></strong></div>
                                <div class="col-12 col-sm-6"><span class="text-muted d-block">Dirección</span><strong id="detDireccion"></strong></div>
                                <div class="col-12 col-sm-7 border-top pt-2"><span class="text-muted d-block">Colegio de procedencia</span><strong id="detColegio"></strong></div>
                                <div class="col-12 col-sm-5 border-top pt-2"><span class="text-muted d-block">Preparación</span><strong id="detPreparacion"></strong></div>
                                <div class="col-12 border-top pt-2"><span class="text-muted d-block">Apoderado</span><strong id="detApoderado"></strong></div>
                                <div class="col-12 border-top pt-2 d-none" id="detDiscapacidadWrap">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <div><span class="text-muted d-block">Discapacidad / CONADIS</span><strong id="detDiscapacidad"></strong></div>
                                        <button type="button" class="btn btn-sm btn-outline-primary d-none" id="btnVerConadis">
                                            <i class="bi bi-file-earmark-medical me-1"></i>Ver carné CONADIS
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 border-top pt-2"><span class="text-muted d-block">Oferta Académica</span><strong id="detAcademico"></strong></div>
                                <div class="col-6"><span class="text-muted d-block">1ra Opción</span><strong id="detCarrera1"></strong></div>
                                <div class="col-6"><span class="text-muted d-block">2da Opción</span><strong id="detCarrera2"></strong></div>
                            </div>
                        </div>

                        <!-- Tabla de cuotas + validación 2.ª cuota -->
                        <div class="p-3 rounded border bg-white small">
                            <div class="fw-bold text-primary mb-2"><i class="bi bi-cash-coin me-1"></i>Cuotas y Comprobantes</div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Cuota</th>
                                            <th class="text-end">Monto</th>
                                            <th>Operación / Fecha</th>
                                            <th class="text-center">Estado</th>
                                            <th class="text-end">Archivo</th>
                                        </tr>
                                    </thead>
                                    <tbody id="detTablaCuotas"></tbody>
                                </table>
                            </div>
                            <!-- Bloque CSRF para validar 2.ª cuota cuando esté en_revision -->
                            <div id="bloqueValidarCuota2" class="mt-3 pt-2 border-top d-none">
                                <div class="fw-semibold text-primary mb-2">Validación de 2.ª cuota en revisión</div>
                                <div class="d-flex flex-wrap gap-2">
                                    <form id="formAprobarCuota2" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="accion" value="pagado">
                                        <button type="submit" class="btn btn-success btn-sm fw-semibold"
                                                onclick="return confirm('¿Validar la 2.ª cuota como Pagada?');">
                                            <i class="bi bi-check2-circle me-1"></i>Validar 2.ª cuota como Pagada
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Observación previa si existe -->
                        <div id="bloqueObsPrevia" class="alert alert-warning py-2 small mb-0 d-none">
                            <div class="fw-bold mb-1">Observación registrada:</div>
                            <div id="detObsTexto"></div>
                        </div>

                        <!-- Acciones de revisión (por_pagar / pendiente / observada) -->
                        <div id="bloqueAccionesRevision" class="d-flex flex-column gap-3 border-top pt-3">
                            <form id="formAprobarIndividual" method="post">
                                <?= csrf_field() ?>
                                <div id="bloqueConfirmManualWrap" class="alert alert-warning py-2 small mb-2 d-none">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="confirmar_pago_manual" id="chkConfirmarPagoManual" value="1">
                                        <label class="form-check-label fw-semibold" for="chkConfirmarPagoManual">
                                            Esta solicitud está en <strong>Por pagar</strong> sin voucher adjunto. Confirmo validación bancaria manual de la 1.ª cuota.
                                        </label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-success w-100 fw-semibold btn-mobile-touch" id="btnAprobarIndividual">
                                    <i class="bi bi-check-circle-fill me-1"></i>Aprobar (marcar 1.ª cuota pagada) y Matricular
                                </button>
                            </form>

                            <div class="row g-2">
                                <div class="col-12 col-sm-6">
                                    <form id="formObservarIndividual" method="post" class="p-2 rounded border bg-white">
                                        <?= csrf_field() ?>
                                        <label class="form-label small fw-semibold mb-1">Observar (motivo obligatorio)</label>
                                        <textarea name="observacion_admin" rows="2" class="form-control form-control-sm mb-2"
                                                  placeholder="Ej. Voucher borroso, confirmar monto..." minlength="5" required></textarea>
                                        <button type="submit" class="btn btn-outline-warning text-dark btn-sm w-100 fw-semibold">
                                            <i class="bi bi-exclamation-circle me-1"></i>Observar
                                        </button>
                                    </form>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <form id="formRechazarIndividual" method="post" class="p-2 rounded border bg-white">
                                        <?= csrf_field() ?>
                                        <label class="form-label small fw-semibold mb-1">Rechazar (libera operación)</label>
                                        <textarea name="observacion_admin" rows="2" class="form-control form-control-sm mb-2"
                                                  placeholder="Ej. Pago no verificado en banco..." minlength="5" required></textarea>
                                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 fw-semibold"
                                                onclick="return confirm('¿Rechazar esta solicitud y liberar el número de operación?');">
                                            <i class="bi bi-x-circle me-1"></i>Rechazar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Columna Derecha: Vista previa del comprobante / documento privado -->
                    <div class="col-12 col-lg-5 d-flex flex-column">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <span class="small fw-bold text-dark" id="tituloPreviewArchivo">
                                <i class="bi bi-file-earmark-lock text-primary me-1"></i>Documento privado
                            </span>
                            <a href="#" id="btnDescargarArchivo" class="btn btn-sm btn-outline-secondary fw-semibold d-none" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-download me-1"></i>Descargar
                            </a>
                        </div>
                        <div class="voucher-preview-box d-flex align-items-center justify-content-center p-2 flex-grow-1" id="voucherPreviewContenedor">
                            <span class="text-muted small text-center px-3">Sin comprobante adjunto.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($credencial_unica)): ?>
<!-- MODAL ÚNICO DE CREDENCIAL GENERADA AL APROBAR -->
<div class="modal fade" id="modalCredencialPre" tabindex="-1" aria-hidden="true">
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
                    Esta clave temporal se muestra <strong>una sola vez</strong>. Al iniciar sesión, el estudiante deberá definir su contraseña personal.
                </div>
                <div class="p-3 rounded border surface-2 mb-3">
                    <div class="small text-muted mb-1"><?= esc($credencial_unica['nombre']) ?> · <?= esc($credencial_unica['correo']) ?></div>
                    <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                        <span class="small text-muted">Código de usuario</span>
                        <code class="fs-6 fw-bold tnum text-primary" id="credPreCodigo"><?= esc($credencial_unica['codigo_usuario']) ?></code>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <span class="small text-muted">Clave temporal</span>
                        <code class="fs-6 fw-bold tnum text-dark" id="credPreClave"><?= esc($credencial_unica['clave_temporal']) ?></code>
                    </div>
                </div>
                <div class="small text-muted">
                    <?php if (!empty($credencial_unica['correo_encolado'])): ?>
                        <i class="bi bi-envelope-check text-success me-1"></i>Correo de bienvenida encolado automáticamente.
                    <?php else: ?>
                        <i class="bi bi-info-circle me-1"></i>Comparte estas credenciales al postulante por un canal seguro.
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnCopiarCredPre" onclick="copiarCredencialPre()">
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
const BASE_ADMIN_PRE = '<?= base_url('admin/preinscripciones') ?>';
let requiereManualActual = false;

function actualizarConteoLote() {
    const chks = document.querySelectorAll('.chk-lote-pre:checked');
    const btn  = document.getElementById('btnAprobarLote');
    const cnt  = document.getElementById('conteoLote');
    if (cnt) cnt.textContent = String(chks.length);
    if (btn) btn.disabled = (chks.length === 0);
}

document.getElementById('chkSeleccionarTodas')?.addEventListener('change', function() {
    document.querySelectorAll('.chk-lote-pre').forEach(c => { c.checked = this.checked; });
    actualizarConteoLote();
});

document.querySelectorAll('.chk-lote-pre').forEach(c => {
    c.addEventListener('change', actualizarConteoLote);
});

function pintarCeldaComp(el, texto, diff) {
    if (!el) return;
    el.textContent = texto || '—';
    el.classList.toggle('diff-amber', Boolean(diff));
}

function mostrarPreviewPrivado(url, mime, titulo) {
    const box     = document.getElementById('voucherPreviewContenedor');
    const btnDesc = document.getElementById('btnDescargarArchivo');
    const titEl   = document.getElementById('tituloPreviewArchivo');

    if (titEl) {
        titEl.innerHTML = `<i class="bi bi-file-earmark-lock text-primary me-1"></i>${titulo}`;
    }
    box.innerHTML = '';

    if (!url) {
        btnDesc?.classList.add('d-none');
        box.innerHTML = '<span class="text-muted small text-center px-3">Aún no se ha adjuntado comprobante para esta cuota.</span>';
        return;
    }

    if (btnDesc) {
        btnDesc.href = `${url}?descargar=1`;
        btnDesc.classList.remove('d-none');
    }

    if (mime === 'application/pdf') {
        const ifr = document.createElement('iframe');
        ifr.src = url;
        ifr.title = titulo;
        box.appendChild(ifr);
    } else {
        const img = document.createElement('img');
        img.src = url;
        img.alt = titulo;
        box.appendChild(img);
    }
}

document.getElementById('formAprobarIndividual')?.addEventListener('submit', function(e) {
    const chkManual = document.getElementById('chkConfirmarPagoManual');
    if (requiereManualActual && chkManual && !chkManual.checked) {
        e.preventDefault();
        alert('Marca la casilla de confirmación explícita de validación bancaria manual antes de aprobar una solicitud sin voucher.');
        chkManual.focus();
        return;
    }
    if (!confirm('¿Aprobar esta preinscripción, marcar la 1.ª cuota como pagada y generar matrícula automática?')) {
        e.preventDefault();
    }
});

document.querySelectorAll('.js-ver-detalle-pre').forEach(btn => {
    btn.addEventListener('click', function() {
        const d = JSON.parse(this.dataset.detalle || '{}');
        document.getElementById('detCodigo').textContent = d.codigo_seguimiento || '';
        document.getElementById('detSubtitulo').textContent = `Registrada el ${d.creado_en || ''}`;

        const badge = document.getElementById('detEstadoBadge');
        badge.textContent = (d.estado_label || d.estado || '').toUpperCase();
        badge.className = 'badge ms-2 ' + (
            d.estado === 'aprobada' ? 'bg-success' :
            d.estado === 'por_pagar' ? 'bg-secondary' :
            d.estado === 'observada' ? 'bg-warning text-dark' :
            d.estado === 'rechazada' ? 'bg-danger' : 'bg-primary'
        );

        // Foto carné
        const fWrap = document.getElementById('detFotoWrap');
        const fImg  = document.getElementById('detFotoImg');
        if (d.foto_url) {
            fImg.src = d.foto_url;
            fWrap.classList.remove('d-none');
        } else {
            fImg.src = '';
            fWrap.classList.add('d-none');
        }

        const sexoTxt = d.sexo === 'M' ? 'Masculino' : (d.sexo === 'F' ? 'Femenino' : '—');
        document.getElementById('detDoc').textContent = `${d.tipo_documento || 'DNI'} ${d.dni || ''}`;
        document.getElementById('detNacSexo').textContent = `${d.nacionalidad || 'Peruana'} · ${sexoTxt}`;
        document.getElementById('detNombreCompleto').textContent = `${d.apellidos || ''}, ${d.nombres || ''}`;
        document.getElementById('detFechaNac').textContent = d.fecha_nacimiento || '—';
        document.getElementById('detTelefono').textContent = d.telefono || '—';
        document.getElementById('detCorreo').textContent = d.correo || '';
        document.getElementById('detDireccion').textContent = d.direccion_actual || '—';
        document.getElementById('detColegio').textContent = `${d.ie_procedencia || '—'}${d.ie_tipo ? ' (' + d.ie_tipo + ')' : ''}${d.anio_egreso && d.anio_egreso !== '—' ? ' · ' + d.anio_egreso : ''}`;
        document.getElementById('detPreparacion').textContent = d.veces_preparacion || '—';

        const apodFull = `${d.apoderado_apellidos || ''} ${d.apoderado_nombres || ''}`.trim();
        document.getElementById('detApoderado').textContent = (apodFull || d.apoderado_dni)
            ? `${apodFull}${d.apoderado_dni ? ' (Doc. ' + d.apoderado_dni + ')' : ''}${d.apoderado_telefono ? ' · ' + d.apoderado_telefono : ''}${d.apoderado_correo ? ' · ' + d.apoderado_correo : ''}`
            : 'No registrado (mayor de edad)';

        // Discapacidad / CONADIS
        const discWrap = document.getElementById('detDiscapacidadWrap');
        const btnCon   = document.getElementById('btnVerConadis');
        if (d.tiene_discapacidad) {
            discWrap.classList.remove('d-none');
            document.getElementById('detDiscapacidad').textContent =
                `${d.tipo_discapacidad || 'Sí'}${d.numero_conadis ? ' · CONADIS ' + d.numero_conadis : ''}`;
            if (d.conadis_url) {
                btnCon.classList.remove('d-none');
                btnCon.onclick = () => mostrarPreviewPrivado(d.conadis_url, d.conadis_mime, 'Carné CONADIS');
            } else {
                btnCon.classList.add('d-none');
            }
        } else {
            discWrap.classList.add('d-none');
        }

        document.getElementById('detAcademico').textContent =
            `${d.ciclo} · ${d.grupo} · ${d.sede} (${d.modalidad} · ${d.turno} · ${d.horario || ''})`;
        document.getElementById('detCarrera1').textContent = d.carrera_1 || '';
        document.getElementById('detCarrera2').textContent = d.carrera_2 || '—';

        // Tabla de cuotas
        const tbodyC = document.getElementById('detTablaCuotas');
        const bValC2 = document.getElementById('bloqueValidarCuota2');
        const fAprobC2 = document.getElementById('formAprobarCuota2');
        tbodyC.innerHTML = '';
        bValC2.classList.add('d-none');

        (d.cuotas || []).forEach(c => {
            const tr = document.createElement('tr');
            const badgeCls = c.estado === 'pagado' ? 'bg-success' :
                c.estado === 'en_revision' ? 'bg-primary' :
                c.estado === 'observado' ? 'bg-warning text-dark' :
                c.estado === 'rechazado' ? 'bg-danger' : 'bg-secondary';

            tr.innerHTML = `
                <td class="fw-semibold">${c.concepto}</td>
                <td class="text-end tnum fw-bold">S/ ${c.monto}</td>
                <td class="tnum text-muted">${c.numero_operacion || '—'}<div style="font-size:0.70rem;">${c.fecha_pago}</div></td>
                <td class="text-center"><span class="badge ${badgeCls}">${c.estado.replace('_', ' ')}</span></td>
                <td class="text-end"></td>
            `;
            const tdAcc = tr.lastElementChild;
            if (c.tiene_voucher && c.voucher_url) {
                const btnV = document.createElement('button');
                btnV.type = 'button';
                btnV.className = 'btn btn-xs btn-outline-primary btn-sm py-0 px-2';
                btnV.innerHTML = '<i class="bi bi-eye"></i> Ver';
                btnV.onclick = () => mostrarPreviewPrivado(c.voucher_url, c.voucher_mime, `Comprobante Cuota ${c.numero_cuota}`);
                tdAcc.appendChild(btnV);
            } else {
                tdAcc.innerHTML = '<span class="text-muted">—</span>';
            }
            tbodyC.appendChild(tr);

            if (c.numero_cuota === 2 && c.estado === 'en_revision') {
                bValC2.classList.remove('d-none');
                fAprobC2.action = `${BASE_ADMIN_PRE}/validar-cuota/${c.id_pago}`;
            }
        });

        // Cruce seguro por DNI
        const bRec = document.getElementById('bloqueRecurrente');
        if (d.es_recurrente) {
            bRec.classList.remove('d-none');
            document.getElementById('detUsrCodigo').textContent = `Código: ${d.usr_codigo || 'Sin código'}`;
            document.getElementById('cmpSisNombres').textContent = d.usr_nombres || '—';
            document.getElementById('cmpSisApellidos').textContent = d.usr_apellidos || '—';
            document.getElementById('cmpSisCorreo').textContent = d.usr_email || 'Sin correo';
            pintarCeldaComp(document.getElementById('cmpFormNombres'), d.nombres, d.diff_nombres);
            pintarCeldaComp(document.getElementById('cmpFormApellidos'), d.apellidos, d.diff_apellidos);
            pintarCeldaComp(document.getElementById('cmpFormCorreo'), d.correo, d.diff_correo);
        } else {
            bRec.classList.add('d-none');
        }

        // Observación previa
        const bObs = document.getElementById('bloqueObsPrevia');
        if (d.observacion_admin) {
            bObs.classList.remove('d-none');
            document.getElementById('detObsTexto').textContent = d.observacion_admin;
        } else {
            bObs.classList.add('d-none');
        }

        // Acciones
        const bAcc = document.getElementById('bloqueAccionesRevision');
        const revisable = (d.estado === 'por_pagar' || d.estado === 'pendiente' || d.estado === 'observada');
        bAcc.classList.toggle('d-none', !revisable);

        requiereManualActual = (d.estado === 'por_pagar' && !d.tiene_voucher_c1);
        const wrapManual = document.getElementById('bloqueConfirmManualWrap');
        const chkManual  = document.getElementById('chkConfirmarPagoManual');
        if (wrapManual) wrapManual.classList.toggle('d-none', !requiereManualActual);
        if (chkManual) chkManual.checked = false;

        if (revisable) {
            document.getElementById('formAprobarIndividual').action = `${BASE_ADMIN_PRE}/aprobar/${d.id}`;
            document.getElementById('formObservarIndividual').action = `${BASE_ADMIN_PRE}/observar/${d.id}`;
            document.getElementById('formRechazarIndividual').action = `${BASE_ADMIN_PRE}/rechazar/${d.id}`;
        }

        // Preview inicial: voucher cuota 1 si existe, o cuota 2 si existe, o vacío
        const c2Obj = (d.cuotas || []).find(c => c.numero_cuota === 2 && c.tiene_voucher);
        if (d.voucher_url) {
            mostrarPreviewPrivado(d.voucher_url, d.voucher_mime, 'Comprobante 1.ª cuota');
        } else if (c2Obj) {
            mostrarPreviewPrivado(c2Obj.voucher_url, c2Obj.voucher_mime, 'Comprobante 2.ª cuota');
        } else {
            mostrarPreviewPrivado('', '', 'Comprobante privado');
        }

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetallePre')).show();
    });
});

function copiarCredencialPre() {
    const cod = document.getElementById('credPreCodigo')?.textContent?.trim() || '';
    const clv = document.getElementById('credPreClave')?.textContent?.trim() || '';
    const txt = `Código de usuario: ${cod}\nClave temporal: ${clv}`;
    const btn = document.getElementById('btnCopiarCredPre');
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => {
            if (btn) btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copiado';
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const mCred = document.getElementById('modalCredencialPre');
    if (mCred) {
        bootstrap.Modal.getOrCreateInstance(mCred).show();
    }
});
</script>
</body>
</html>
