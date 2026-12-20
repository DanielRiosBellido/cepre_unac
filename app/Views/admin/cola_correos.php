<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cola de Correos | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'correos']) ?>

<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item text-muted">Académico</li>
            <li class="breadcrumb-item active" aria-current="page">Cola de Correos</li>
        </ol>
    </nav>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-envelope-paper-fill text-primary me-2"></i>Cola de Correos</h4>
            <small class="text-muted">Despacho asíncrono vía cron CLI con reintentos progresivos y saneamiento automático de claves temporales</small>
        </div>
        <form action="<?= base_url('admin/correos/procesar-lote') ?>" method="post" class="flex-shrink-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-outline-secondary btn-sm fw-semibold btn-mobile-touch">
                <i class="bi bi-play-circle me-1"></i>Procesar lote ahora (15)
            </button>
        </form>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Pendientes</div>
                    <div class="h3 fw-bold mb-0 tnum text-warning"><?= (int) ($kpis['pendientes'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Enviados</div>
                    <div class="h3 fw-bold mb-0 tnum text-success"><?= (int) ($kpis['enviados'] ?? 0) ?></div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-3">
                    <div class="small text-muted fw-semibold">Fallidos</div>
                    <div class="h3 fw-bold mb-0 tnum text-danger"><?= (int) ($kpis['fallidos'] ?? 0) ?></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla filtrable -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold"><i class="bi bi-list-ul text-primary me-2"></i>Últimos registros en cola</span>
            <div class="btn-group btn-group-sm" role="group" aria-label="Filtrar por estado">
                <?php
                $filtros = [
                    ''          => 'Todos',
                    'pendiente' => 'Pendientes',
                    'enviado'   => 'Enviados',
                    'fallido'   => 'Fallidos',
                ];
                foreach ($filtros as $val => $etq):
                    $url = $val === '' ? base_url('admin/correos') : base_url('admin/correos?estado=' . $val);
                    $act = ($filtro_estado === $val);
                ?>
                    <a href="<?= $url ?>" class="btn <?= $act ? 'btn-primary' : 'btn-outline-secondary' ?> fw-semibold">
                        <?= esc($etq) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Destinatario</th>
                        <th>Tipo / Asunto</th>
                        <th class="text-center">Estado</th>
                        <th class="text-center">Intentos</th>
                        <th>Programación / Envío</th>
                        <th class="text-end">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($correos)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No hay correos registrados para este filtro.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($correos as $c):
                            $est = (string) $c['estado'];
                            $badgeClass = match ($est) {
                                'enviado'   => 'bg-success',
                                'fallido'   => 'bg-danger',
                                'enviando'  => 'bg-info',
                                default     => 'bg-warning',
                            };
                        ?>
                            <tr>
                                <td class="fw-bold tnum text-muted">#<?= (int) $c['id_correo'] ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($c['destinatario']) ?></div>
                                    <?php if (!empty($c['nombre_destinatario'])): ?>
                                        <div class="text-muted" style="font-size: 0.74rem;"><?= esc($c['nombre_destinatario']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-secondary mb-1"><?= esc($c['tipo']) ?></span>
                                    <div class="fw-medium"><?= esc($c['asunto']) ?></div>
                                    <?php if (!empty($c['ultimo_error'])): ?>
                                        <div class="text-danger mt-1" style="font-size: 0.73rem;">
                                            <i class="bi bi-exclamation-circle me-1"></i><?= esc($c['ultimo_error']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= $badgeClass ?>"><?= esc(ucfirst($est)) ?></span>
                                </td>
                                <td class="text-center tnum"><?= (int) $c['intentos'] ?> / <?= (int) $c['max_intentos'] ?></td>
                                <td class="tnum text-muted" style="font-size: 0.78rem;">
                                    <?php if ($est === 'enviado' && !empty($c['enviado_en'])): ?>
                                        Enviado: <?= date('d/m/Y H:i', strtotime($c['enviado_en'])) ?>
                                    <?php else: ?>
                                        Próx.: <?= !empty($c['proximo_intento_en']) ? date('d/m/Y H:i', strtotime($c['proximo_intento_en'])) : '—' ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($est !== 'enviado'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary fw-semibold"
                                                onclick="abrirModalReintento(<?= (int) $c['id_correo'] ?>, '<?= esc($c['destinatario'], 'js') ?>')">
                                            <i class="bi bi-arrow-repeat me-1"></i>Editar y reintentar
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">Completado</span>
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

<!-- MODAL EDITAR DESTINATARIO Y REINTENTAR -->
<div class="modal fade" id="modalReintentarCorreo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formReintentarCorreo" method="post" class="modal-content">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-arrow-repeat text-primary me-2"></i>Editar destinatario y reintentar</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Puedes corregir la dirección de destino si rebotó; el correo volverá a estado <strong>pendiente</strong> con 0 intentos.</p>
                <label for="inputDestinatarioReintento" class="form-label small fw-semibold">Correo destinatario *</label>
                <input type="email" id="inputDestinatarioReintento" name="destinatario" class="form-control form-control-sm" maxlength="190" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary btn-sm fw-semibold">Guardar y reintentar</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function abrirModalReintento(idCorreo, destinatarioActual) {
    const form  = document.getElementById('formReintentarCorreo');
    const input = document.getElementById('inputDestinatarioReintento');
    if (!form || !input) return;
    form.action = '<?= base_url('admin/correos/reintentar') ?>/' + idCorreo;
    input.value = destinatarioActual;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReintentarCorreo')).show();
}
</script>
</body>
</html>
