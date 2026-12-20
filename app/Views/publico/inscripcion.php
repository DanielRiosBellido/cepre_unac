<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscripción en Línea | CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .foto-carne-preview {
            width: 96px;
            aspect-ratio: 3 / 4;
            border-radius: 14px;
            background: #F2F2F7;
            border: 1px dashed rgba(15, 23, 42, 0.18);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .foto-carne-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .oferta-unica-box {
            background: #F2F2F7;
            border: 1px solid rgba(15, 23, 42, 0.10);
            border-radius: 12px;
            padding: 10px 14px;
        }
    </style>
</head>
<body class="portal-auth bg-light">

<nav class="navbar navbar-light navbar-glass">
    <div class="container">
        <a class="navbar-brand" href="<?= base_url('login') ?>">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            CEPRE-UNAC
            <span class="portal-tag">Admisión</span>
        </a>
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="<?= base_url('inscripcion/estado') ?>" class="btn btn-sm btn-outline-secondary fw-semibold">
                <i class="bi bi-search me-1"></i><span class="d-none d-sm-inline">Consultar estado</span><span class="d-sm-none">Estado</span>
            </a>
            <a href="<?= base_url('login') ?>" class="btn btn-sm btn-primary fw-semibold">Ingresar</a>
        </div>
    </div>
</nav>

<div class="container py-4 py-md-5">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-10 col-xl-9">

            <?php if (!empty($confirmacion)):
                $esPorPagar = (($confirmacion['estado'] ?? '') === 'por_pagar');
            ?>
                <!-- PANTALLA DE CONFIRMACIÓN -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        <div class="mb-3">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                                  style="width: 64px; height: 64px; background: rgba(52,199,89,0.15); color: #1E7B34; font-size: 1.8rem;">
                                <i class="bi bi-check-lg"></i>
                            </span>
                        </div>
                        <h1 class="h4 fw-bold mb-2">
                            <?= $esPorPagar ? '¡Ficha registrada! Falta reportar tu 1.° pago' : '¡Preinscripción enviada con comprobante!' ?>
                        </h1>
                        <p class="text-muted small mb-4 mx-auto" style="max-width: 560px;">
                            <?php if ($esPorPagar): ?>
                                Imprime o guarda tu constancia de inscripción y realiza el pago de la primera cuota (S/ <?= number_format((float) ($confirmacion['cuota_1'] ?? 0), 2) ?>). Luego reporta tu número de operación y voucher en <strong>Consultar estado</strong> para confirmar tu matrícula y obtener tu código de estudiante.
                            <?php else: ?>
                                Tu ficha y el comprobante del 1.° pago fueron registrados correctamente. Nuestro equipo validará el comprobante y te enviará tus credenciales de acceso al correo registrado.
                            <?php endif; ?>
                        </p>

                        <div class="p-3 p-md-4 rounded border surface-2 mx-auto mb-4 text-start" style="max-width: 480px;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small text-muted">Código de seguimiento</span>
                                <span class="badge <?= $esPorPagar ? 'bg-warning text-dark' : 'bg-primary' ?>">
                                    <?= $esPorPagar ? 'Por pagar' : 'Pendiente de revisión' ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                                <code class="fs-4 fw-bold text-primary tnum" id="codigoSeguimientoTexto"><?= esc($confirmacion['codigo_seguimiento']) ?></code>
                                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold flex-shrink-0" id="btnCopiarSeg" onclick="copiarCodigoSeguimiento()">
                                    <i class="bi bi-clipboard me-1"></i>Copiar
                                </button>
                            </div>
                            <div class="small text-muted d-flex justify-content-between gap-2 mb-1">
                                <span>Ciclo / Grupo</span>
                                <span class="fw-semibold text-dark text-end"><?= esc($confirmacion['ciclo_nombre']) ?> · <?= esc($confirmacion['grupo_nombre']) ?></span>
                            </div>
                            <div class="small text-muted d-flex justify-content-between gap-2 mb-1">
                                <span>Sede / Modalidad</span>
                                <span class="fw-semibold text-dark text-end"><?= esc($confirmacion['sede_nombre'] ?? '') ?> · <?= esc($confirmacion['modalidad'] ?? '') ?> (<?= esc($confirmacion['turno'] ?? '') ?>)</span>
                            </div>
                            <div class="small text-muted d-flex justify-content-between gap-2 mb-1">
                                <span>Horario</span>
                                <span class="fw-semibold text-dark tnum"><?= esc($confirmacion['horario_texto'] ?? '') ?></span>
                            </div>
                            <div class="small text-muted d-flex justify-content-between gap-2">
                                <span>Fecha de registro</span>
                                <span class="fw-semibold text-dark tnum"><?= esc($confirmacion['fecha_envio']) ?></span>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                            <a href="<?= base_url('inscripcion/constancia/' . rawurlencode((string) $confirmacion['codigo_seguimiento'])) ?>"
                               class="btn btn-primary fw-semibold btn-mobile-touch" id="btnVerConstanciaConfirmacion">
                                <i class="bi bi-printer me-1"></i>Ver / Imprimir constancia
                            </a>
                            <a href="<?= base_url('inscripcion/estado') ?>" class="btn btn-outline-primary fw-semibold btn-mobile-touch">
                                <i class="bi bi-receipt me-1"></i>Consultar estado / Reportar pago
                            </a>
                            <a href="<?= base_url('login') ?>" class="btn btn-outline-secondary fw-semibold btn-mobile-touch">
                                Ir al acceso
                            </a>
                        </div>
                    </div>
                </div>

            <?php elseif (empty($ofertas)): ?>
                <!-- INSCRIPCIONES CERRADAS -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5 text-center">
                        <span class="auth-logo mb-3"><i class="bi bi-calendar2-x"></i></span>
                        <h1 class="h4 fw-bold mb-2">Inscripciones públicas cerradas</h1>
                        <p class="text-muted small mb-4 mx-auto" style="max-width: 480px;">
                            En este momento no hay ofertas de matrícula públicas abiertas. Si ya registraste tu ficha anteriormente, puedes revisar tu estado o reportar tu comprobante de pago.
                        </p>
                        <div class="d-flex flex-column flex-sm-row justify-content-center gap-2">
                            <a href="<?= base_url('inscripcion/estado') ?>" class="btn btn-primary fw-semibold btn-mobile-touch">
                                <i class="bi bi-search me-1"></i>Consultar estado
                            </a>
                            <a href="<?= base_url('login') ?>" class="btn btn-outline-secondary fw-semibold btn-mobile-touch">
                                Volver al inicio de sesión
                            </a>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- FORMULARIO OFICIAL AMPLIADO -->
                <div class="mb-4">
                    <h1 class="h3 fw-bold mb-1 text-balance">Ficha de Inscripción CEPRE-UNAC</h1>
                    <p class="text-muted small mb-0">Completa tus datos personales, académicos y elige tu oferta vigente. Podrás revisar un resumen antes de confirmar tu registro y descargar tu constancia imprimible.</p>
                </div>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger py-2 small" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif; ?>

                <div id="alertaValidacionJs" class="alert alert-danger py-2 small d-none" role="alert"></div>

                <form action="<?= base_url('inscripcion') ?>" method="post" enctype="multipart/form-data" id="formInscripcionPublica" class="d-flex flex-column gap-3" novalidate>
                    <?= csrf_field() ?>

                    <!-- ===================================================== -->
                    <!-- 1. DATOS DEL ESTUDIANTE                               -->
                    <!-- ===================================================== -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="h6 fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>1. Datos del Estudiante</h2>
                            <div class="row g-3">
                                <div class="col-6 col-md-3">
                                    <label for="preTipoDoc" class="form-label small fw-semibold">Tipo de documento *</label>
                                    <select name="tipo_documento" id="preTipoDoc" class="form-select" required>
                                        <option value="DNI" <?= old('tipo_documento', 'DNI') === 'DNI' ? 'selected' : '' ?>>DNI</option>
                                        <option value="CE" <?= old('tipo_documento') === 'CE' ? 'selected' : '' ?>>Carné de Extranjería (CE)</option>
                                        <option value="PASAPORTE" <?= old('tipo_documento') === 'PASAPORTE' ? 'selected' : '' ?>>Pasaporte</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label for="preDni" class="form-label small fw-semibold" id="lblPreDni">N° de DNI (8 dígitos) *</label>
                                    <input type="text" name="dni" id="preDni" class="form-control tnum text-uppercase"
                                           maxlength="12" placeholder="Ej. 72345678"
                                           value="<?= esc(old('dni') ?? '') ?>" required>
                                    <div class="form-text small" id="hintPreDni">8 dígitos numéricos.</div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="preNacionalidad" class="form-label small fw-semibold">Nacionalidad *</label>
                                    <input type="text" name="nacionalidad" id="preNacionalidad" class="form-control"
                                           maxlength="60" value="<?= esc(old('nacionalidad') ?: 'Peruana') ?>" required>
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="preApPaterno" class="form-label small fw-semibold">Apellido paterno *</label>
                                    <input type="text" name="apellido_paterno" id="preApPaterno" class="form-control"
                                           maxlength="80" placeholder="Primer apellido"
                                           value="<?= esc(old('apellido_paterno') ?? '') ?>" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="preApMaterno" class="form-label small fw-semibold">Apellido materno *</label>
                                    <input type="text" name="apellido_materno" id="preApMaterno" class="form-control"
                                           maxlength="80" placeholder="Segundo apellido"
                                           value="<?= esc(old('apellido_materno') ?? '') ?>" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="preNombres" class="form-label small fw-semibold">Nombres *</label>
                                    <input type="text" name="nombres" id="preNombres" class="form-control"
                                           maxlength="120" placeholder="Nombres completos"
                                           value="<?= esc(old('nombres') ?? '') ?>" required>
                                </div>

                                <div class="col-6 col-md-3">
                                    <label for="preSexo" class="form-label small fw-semibold">Sexo *</label>
                                    <select name="sexo" id="preSexo" class="form-select" required>
                                        <option value="">-- Selecciona --</option>
                                        <option value="M" <?= old('sexo') === 'M' ? 'selected' : '' ?>>Masculino</option>
                                        <option value="F" <?= old('sexo') === 'F' ? 'selected' : '' ?>>Femenino</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label for="preFechaNac" class="form-label small fw-semibold">Fecha de nacimiento *</label>
                                    <input type="date" name="fecha_nacimiento" id="preFechaNac" class="form-control tnum"
                                           max="<?= date('Y-m-d') ?>"
                                           value="<?= esc(old('fecha_nacimiento') ?? '') ?>" required>
                                    <div class="form-text small" id="hintEdadPostulante">Determina si los datos del apoderado son obligatorios.</div>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="preTelefono" class="form-label small fw-semibold">Teléfono / Celular</label>
                                    <input type="tel" name="telefono" id="preTelefono" class="form-control tnum"
                                           maxlength="30" placeholder="Ej. 987654321"
                                           value="<?= esc(old('telefono') ?? '') ?>">
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="preCorreo" class="form-label small fw-semibold">Correo electrónico *</label>
                                    <input type="email" name="correo" id="preCorreo" class="form-control"
                                           maxlength="190" placeholder="postulante@correo.com"
                                           value="<?= esc(old('correo') ?? '') ?>" required>
                                    <div class="form-text small">Aquí recibirás tus credenciales al aprobarse la matrícula.</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="preDireccion" class="form-label small fw-semibold">Dirección actual</label>
                                    <input type="text" name="direccion_actual" id="preDireccion" class="form-control"
                                           maxlength="255" placeholder="Ej. Av. Sáenz Peña 450, Bellavista, Callao"
                                           value="<?= esc(old('direccion_actual') ?? '') ?>">
                                </div>

                                <!-- Foto carné opcional con preview 3:4 -->
                                <div class="col-12 border-top pt-3">
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        <div class="foto-carne-preview" id="boxFotoPreview">
                                            <span class="text-muted small text-center px-2" id="fotoPlaceholder">
                                                <i class="bi bi-person-bounding-box fs-4 d-block mb-1"></i>
                                                <span style="font-size: 0.70rem;">Foto 3:4</span>
                                            </span>
                                            <img id="imgFotoPreview" src="" alt="Vista previa foto carné" class="d-none">
                                        </div>
                                        <div class="flex-grow-1 min-w-0">
                                            <label for="preFoto" class="form-label small fw-semibold mb-1">Foto tamaño carné <span class="text-muted fw-normal">(opcional · JPG, PNG o WEBP · máx. 5 MB)</span></label>
                                            <input type="file" name="foto" id="preFoto" class="form-control form-control-sm"
                                                   accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                                            <div class="form-text small">Se ajustará suavemente al recuadro 3:4 en tu constancia (no se rechaza por proporción).</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Discapacidad / CONADIS -->
                                <div class="col-12 border-top pt-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="chkDiscapacidad" name="tiene_discapacidad" value="1"
                                               <?= old('tiene_discapacidad') ? 'checked' : '' ?>>
                                        <label class="form-check-label small fw-semibold" for="chkDiscapacidad">¿Tiene alguna discapacidad?</label>
                                    </div>
                                    <div id="bloqueDiscapacidad" class="row g-3 mt-1 <?= old('tiene_discapacidad') ? '' : 'd-none' ?>">
                                        <div class="col-12 col-md-4">
                                            <label for="preTipoDiscapacidad" class="form-label small fw-semibold">Tipo de discapacidad *</label>
                                            <select name="tipo_discapacidad" id="preTipoDiscapacidad" class="form-select form-select-sm">
                                                <option value="">-- Selecciona --</option>
                                                <?php foreach ($tipos_discapacidad as $td): ?>
                                                    <option value="<?= esc($td) ?>" <?= old('tipo_discapacidad') === $td ? 'selected' : '' ?>><?= esc($td) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="preConadisNum" class="form-label small fw-semibold">N° Carné CONADIS <span class="text-muted fw-normal">(opcional)</span></label>
                                            <input type="text" name="numero_conadis" id="preConadisNum" class="form-control form-control-sm tnum text-uppercase"
                                                   maxlength="40" placeholder="Ej. 123456-2024"
                                                   value="<?= esc(old('numero_conadis') ?? '') ?>">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label for="preConadisArchivo" class="form-label small fw-semibold">Adjuntar carné <span class="text-muted fw-normal">(opc. · JPG/PNG/WEBP/PDF)</span></label>
                                            <input type="file" name="conadis_archivo" id="preConadisArchivo" class="form-control form-control-sm"
                                                   accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                                        </div>
                                        <div class="col-12 mt-1">
                                            <div class="small text-muted">
                                                <i class="bi bi-info-circle me-1"></i>La documentación CONADIS queda sujeta a verificación manual interna por la administración CEPRE-UNAC.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- 2. DATOS ACADÉMICOS                                   -->
                    <!-- ===================================================== -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="h6 fw-bold mb-3"><i class="bi bi-journal-bookmark text-primary me-2"></i>2. Datos Académicos de Procedencia</h2>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="preIeProcedencia" class="form-label small fw-semibold">Colegio / I.E. de procedencia *</label>
                                    <input type="text" name="ie_procedencia" id="preIeProcedencia" class="form-control"
                                           maxlength="160" placeholder="Ej. I.E. Dos de Mayo"
                                           value="<?= esc(old('ie_procedencia') ?? '') ?>" required>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="preIeTipo" class="form-label small fw-semibold">Gestión *</label>
                                    <select name="ie_tipo" id="preIeTipo" class="form-select" required>
                                        <option value="">-- Selecciona --</option>
                                        <option value="Nacional" <?= old('ie_tipo') === 'Nacional' ? 'selected' : '' ?>>Nacional</option>
                                        <option value="Particular" <?= old('ie_tipo') === 'Particular' ? 'selected' : '' ?>>Particular</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="preAnioEgreso" class="form-label small fw-semibold">Año de egreso *</label>
                                    <input type="number" name="anio_egreso" id="preAnioEgreso" class="form-control tnum"
                                           min="1970" max="<?= (int) date('Y') + 1 ?>" placeholder="<?= date('Y') ?>"
                                           value="<?= esc(old('anio_egreso') ?? '') ?>" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="preVecesPrep" class="form-label small fw-semibold">Preparación previa *</label>
                                    <select name="veces_preparacion" id="preVecesPrep" class="form-select" required>
                                        <option value="">-- Selecciona una opción --</option>
                                        <?php foreach ($veces_preparacion as $vp): ?>
                                            <option value="<?= esc($vp) ?>" <?= old('veces_preparacion') === $vp ? 'selected' : '' ?>><?= esc($vp) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- 3. DATOS DEL APODERADO                                -->
                    <!-- ===================================================== -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="h6 fw-bold mb-0"><i class="bi bi-people text-primary me-2"></i>3. Datos del Apoderado</h2>
                                <span class="badge bg-light text-muted border" id="badgeApoderadoReq">Opcional (mayor de edad)</span>
                            </div>
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label for="preApodDni" class="form-label small fw-semibold">Documento del apoderado <span class="js-apod-ast d-none">*</span></label>
                                    <input type="text" name="apoderado_dni" id="preApodDni" class="form-control tnum text-uppercase js-campo-apoderado"
                                           maxlength="15" placeholder="DNI / CE"
                                           value="<?= esc(old('apoderado_dni') ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="preApodApellidos" class="form-label small fw-semibold">Apellidos del apoderado <span class="js-apod-ast d-none">*</span></label>
                                    <input type="text" name="apoderado_apellidos" id="preApodApellidos" class="form-control js-campo-apoderado"
                                           maxlength="120" placeholder="Apellidos completos"
                                           value="<?= esc(old('apoderado_apellidos') ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="preApodNombres" class="form-label small fw-semibold">Nombres del apoderado <span class="js-apod-ast d-none">*</span></label>
                                    <input type="text" name="apoderado_nombres" id="preApodNombres" class="form-control js-campo-apoderado"
                                           maxlength="120" placeholder="Nombres completos"
                                           value="<?= esc(old('apoderado_nombres') ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="preApodTelefono" class="form-label small fw-semibold">Teléfono del apoderado <span class="js-apod-ast d-none">*</span></label>
                                    <input type="tel" name="apoderado_telefono" id="preApodTelefono" class="form-control tnum js-campo-apoderado"
                                           maxlength="30" placeholder="Ej. 987654321"
                                           value="<?= esc(old('apoderado_telefono') ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-7">
                                    <label for="preApodCorreo" class="form-label small fw-semibold">Correo del apoderado <span class="js-apod-ast d-none">*</span></label>
                                    <input type="email" name="apoderado_correo" id="preApodCorreo" class="form-control js-campo-apoderado"
                                           maxlength="190" placeholder="apoderado@correo.com"
                                           value="<?= esc(old('apoderado_correo') ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- 4. OFERTA ACADÉMICA EN CASCADA ESTRICTA               -->
                    <!-- ===================================================== -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <h2 class="h6 fw-bold mb-3"><i class="bi bi-mortarboard text-primary me-2"></i>4. Oferta Académica y Carrera</h2>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="preCiclo" class="form-label small fw-semibold">Ciclo académico *</label>
                                    <select id="preCiclo" class="form-select" required></select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="preSede" class="form-label small fw-semibold">Sede *</label>
                                    <select id="preSede" class="form-select" required></select>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label for="preGrupo" class="form-label small fw-semibold">Grupo *</label>
                                    <select id="preGrupo" class="form-select" required></select>
                                    <div class="form-text small">Se preselecciona el grupo abierto más reciente.</div>
                                </div>
                                <div class="col-12 col-md-7">
                                    <label for="preOferta" class="form-label small fw-semibold">Turno, Modalidad y Horario *</label>
                                    <select name="id_oferta" id="preOferta" class="form-select" required></select>
                                    <div id="ofertaUnicaBanner" class="oferta-unica-box small d-none mt-1">
                                        <span class="fw-semibold text-dark" id="ofertaUnicaTexto"></span>
                                        <span class="badge bg-primary ms-1">Única oferta disponible</span>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="preCarrera1" class="form-label small fw-semibold">Carrera 1ra opción *</label>
                                    <select name="id_carrera_objetivo" id="preCarrera1" class="form-select" required onchange="filtrarSegundaOpcionPublica()">
                                        <option value="" data-bloque="">-- Selecciona tu carrera --</option>
                                        <?php foreach ($carreras_por_bloque as $blq): ?>
                                            <optgroup label="<?= esc($blq['bloque_nombre']) ?>">
                                                <?php foreach ($blq['carreras'] as $car): ?>
                                                    <option value="<?= (int) $car['id_carrera'] ?>"
                                                            data-bloque="<?= (int) $car['id_bloque'] ?>"
                                                            <?= old('id_carrera_objetivo') == $car['id_carrera'] ? 'selected' : '' ?>>
                                                        <?= esc($car['nombre']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="preCarrera2" class="form-label small fw-semibold">Carrera 2da opción <span class="text-muted fw-normal">(opcional, mismo bloque)</span></label>
                                    <select name="id_carrera_segunda_opcion" id="preCarrera2" class="form-select">
                                        <option value="">-- Sin segunda opción --</option>
                                        <?php foreach ($carreras as $car): ?>
                                            <option value="<?= (int) $car['id_carrera'] ?>"
                                                    data-bloque="<?= (int) $car['id_bloque'] ?>"
                                                    <?= old('id_carrera_segunda_opcion') == $car['id_carrera'] ? 'selected' : '' ?>>
                                                <?= esc($car['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ===================================================== -->
                    <!-- 5. CRONOGRAMA DE PAGOS (SOLO LECTURA) + VOUCHER OPC.  -->
                    <!-- ===================================================== -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-3 p-md-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <h2 class="h6 fw-bold mb-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>5. Cronograma de Pagos</h2>
                                <span class="badge bg-light text-muted border" id="badgeModalidadPago">Cuotas definidas por oferta</span>
                            </div>

                            <div class="table-responsive mb-3">
                                <table class="table table-sm align-middle mb-0 small" id="tablaCronogramaPagos">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Concepto</th>
                                            <th>Vencimiento</th>
                                            <th class="text-end">Importe (S/)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyCronogramaPagos"></tbody>
                                    <tfoot>
                                        <tr class="fw-bold">
                                            <td colspan="2" class="text-end">Total del ciclo</td>
                                            <td class="text-end tnum text-primary" id="totalCronogramaPagos">S/ 0.00</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="p-3 rounded border surface-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="chkYaPago" name="ya_pago_cuota_1" value="1"
                                           <?= old('ya_pago_cuota_1') ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="chkYaPago">
                                        Ya realicé el 1.° pago — subir comprobante ahora
                                    </label>
                                </div>
                                <div class="small text-muted mt-1" id="textoSinPagoAhora">
                                    Si aún no pagas, puedes registrar tu ficha ahora, imprimir tu constancia con el cronograma y reportar tu voucher luego en <strong>Consultar estado</strong>.
                                </div>

                                <div id="bloqueVoucherAhora" class="row g-3 mt-2 <?= old('ya_pago_cuota_1') ? '' : 'd-none' ?>">
                                    <div class="col-12 col-md-6">
                                        <label for="preOperacion" class="form-label small fw-semibold">N° de operación *</label>
                                        <input type="text" name="numero_operacion" id="preOperacion" class="form-control tnum text-uppercase"
                                               maxlength="60" placeholder="Ej. OP00458912"
                                               value="<?= esc(old('numero_operacion') ?? '') ?>">
                                        <div class="form-text small">4 a 60 caracteres alfanuméricos (se normaliza sin espacios ni guiones).</div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label for="preFechaPago" class="form-label small fw-semibold">Fecha de pago *</label>
                                        <input type="date" name="fecha_pago" id="preFechaPago" class="form-control tnum"
                                               max="<?= date('Y-m-d') ?>"
                                               value="<?= esc(old('fecha_pago') ?: date('Y-m-d')) ?>">
                                    </div>
                                    <div class="col-12">
                                        <label for="preVoucher" class="form-label small fw-semibold">Adjuntar comprobante (JPG, PNG, WEBP o PDF · máx. 5 MB) *</label>
                                        <input type="file" name="voucher" id="preVoucher" class="form-control"
                                               accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2 pt-1">
                        <a href="<?= base_url('login') ?>" class="btn btn-outline-secondary fw-semibold btn-mobile-touch">
                            <i class="bi bi-arrow-left me-1"></i>Volver al acceso
                        </a>
                        <button type="button" id="btnAbrirConfirmacion" class="btn btn-primary fw-semibold px-4 btn-mobile-touch" onclick="abrirModalConfirmacion()">
                            <i class="bi bi-check2-square me-1"></i>Revisar y confirmar inscripción
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL PASO PREVIO OBLIGATORIO: REVISA Y CONFIRMA TUS DATOS -->
<div class="modal fade" id="modalConfirmarInscripcion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-clipboard2-check text-primary me-2"></i>Revisa y confirma tus datos</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body small">
                <div class="alert alert-info py-2 mb-3">
                    Verifica que tus apellidos, nombres, documento y oferta académica sean correctos antes de grabar tu ficha.
                </div>

                <div class="d-flex gap-3 align-items-start mb-3">
                    <div class="foto-carne-preview d-none" id="confFotoWrap">
                        <img id="confFotoImg" src="" alt="Foto carné">
                    </div>
                    <div class="flex-grow-1 min-w-0 p-3 rounded border surface-2">
                        <div class="fw-bold text-primary mb-2">Postulante</div>
                        <div class="row g-2">
                            <div class="col-sm-6"><span class="text-muted d-block">Documento</span><strong class="tnum" id="confDoc"></strong></div>
                            <div class="col-sm-6"><span class="text-muted d-block">Nacionalidad / Sexo</span><strong id="confNacSexo"></strong></div>
                            <div class="col-12"><span class="text-muted d-block">Apellidos y Nombres</span><strong id="confNombre"></strong></div>
                            <div class="col-sm-6"><span class="text-muted d-block">Fecha de nacimiento</span><strong class="tnum" id="confFechaNac"></strong></div>
                            <div class="col-sm-6"><span class="text-muted d-block">Teléfono</span><strong class="tnum" id="confTelefono"></strong></div>
                            <div class="col-12"><span class="text-muted d-block">Correo electrónico</span><strong class="text-break" id="confCorreo"></strong></div>
                            <div class="col-12"><span class="text-muted d-block">Dirección</span><strong id="confDireccion"></strong></div>
                            <div class="col-12 d-none" id="confDiscapacidadRow"><span class="text-muted d-block">Discapacidad / CONADIS</span><strong id="confDiscapacidad"></strong></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded border surface-2 h-100">
                            <div class="fw-bold text-primary mb-2">Procedencia Académica</div>
                            <div><span class="text-muted">Colegio:</span> <strong id="confIe"></strong></div>
                            <div><span class="text-muted">Año egreso:</span> <strong class="tnum" id="confAnio"></strong></div>
                            <div><span class="text-muted">Preparación:</span> <strong id="confVeces"></strong></div>
                        </div>
                    </div>
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded border surface-2 h-100">
                            <div class="fw-bold text-primary mb-2">Apoderado</div>
                            <div id="confApoderado"></div>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded border surface-2 mb-3">
                    <div class="fw-bold text-primary mb-2">Oferta Académica Seleccionada</div>
                    <div class="row g-2">
                        <div class="col-sm-6"><span class="text-muted d-block">Ciclo / Grupo</span><strong id="confCicloGrupo"></strong></div>
                        <div class="col-sm-6"><span class="text-muted d-block">Sede</span><strong id="confSede"></strong></div>
                        <div class="col-12"><span class="text-muted d-block">Modalidad / Turno / Horario</span><strong id="confModalidad"></strong></div>
                        <div class="col-sm-6"><span class="text-muted d-block">Carrera 1ra opción</span><strong id="confCarrera1"></strong></div>
                        <div class="col-sm-6"><span class="text-muted d-block">Carrera 2da opción</span><strong id="confCarrera2"></strong></div>
                    </div>
                </div>

                <div class="p-3 rounded border bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-primary">Cronograma de Cuotas</span>
                        <span class="badge" id="confEstadoPagoBadge"></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Concepto</th>
                                    <th>Vencimiento</th>
                                    <th class="text-end">Monto</th>
                                </tr>
                            </thead>
                            <tbody id="confTablaCuotas"></tbody>
                        </table>
                    </div>
                    <div class="mt-2 small text-muted d-none" id="confVoucherDetalle"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold" id="btnVolverEditar" data-bs-dismiss="modal">
                    <i class="bi bi-pencil me-1"></i>Volver a editar
                </button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnConfirmarEnvioFinal" onclick="confirmarEnvioFinal()">
                    <i class="bi bi-check-circle-fill me-1"></i>Confirmar inscripción
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const OFERTAS_PUBLICAS = <?= json_encode($ofertas ?? [], JSON_UNESCAPED_UNICODE) ?>;
const OLD_ID_OFERTA    = <?= (int) (old('id_oferta') ?: 0) ?>;
const HOY_LIMA         = '<?= date('Y-m-d') ?>';

let fotoPreviewDataUrl = '';
let nacionalidadEditadaManualmente = false;

function formatearFechaIso(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return 'Según cronograma';
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
}

function calcularEdadLimaJs(fechaIso) {
    if (!fechaIso || !/^\d{4}-\d{2}-\d{2}$/.test(fechaIso)) return null;
    const [ny, nm, nd] = fechaIso.split('-').map(Number);
    const [hy, hm, hd] = HOY_LIMA.split('-').map(Number);
    let edad = hy - ny;
    if (hm < nm || (hm === nm && hd < nd)) edad--;
    return edad;
}

function normalizarOperacionJs(raw) {
    return (raw || '').trim().replace(/[\s\-]+/g, '').toUpperCase();
}

function actualizarReglasDocumento(inicial) {
    const tipo  = document.getElementById('preTipoDoc')?.value || 'DNI';
    const input = document.getElementById('preDni');
    const lbl   = document.getElementById('lblPreDni');
    const hint  = document.getElementById('hintPreDni');
    const nac   = document.getElementById('preNacionalidad');
    if (!input) return;

    if (tipo === 'DNI') {
        input.maxLength = 8;
        input.inputMode = 'numeric';
        input.placeholder = 'Ej. 72345678';
        if (lbl) lbl.textContent = 'N° de DNI (8 dígitos) *';
        if (hint) hint.textContent = '8 dígitos numéricos.';
        if (!inicial && nac && !nacionalidadEditadaManualmente) nac.value = 'Peruana';
    } else if (tipo === 'CE') {
        input.maxLength = 12;
        input.inputMode = 'text';
        input.placeholder = 'Ej. 001234567';
        if (lbl) lbl.textContent = 'N° de Carné de Extranjería *';
        if (hint) hint.textContent = '9 a 12 caracteres alfanuméricos.';
        if (!inicial && nac && !nacionalidadEditadaManualmente) nac.value = 'Extranjera';
    } else {
        input.maxLength = 12;
        input.inputMode = 'text';
        input.placeholder = 'Ej. PA1234567';
        if (lbl) lbl.textContent = 'N° de Pasaporte *';
        if (hint) hint.textContent = '6 a 12 caracteres alfanuméricos.';
        if (!inicial && nac && !nacionalidadEditadaManualmente) nac.value = 'Extranjera';
    }
}

function actualizarRequisitoApoderado() {
    const fechaNac = document.getElementById('preFechaNac')?.value || '';
    const edad     = calcularEdadLimaJs(fechaNac);
    const esMenor  = (edad !== null && edad >= 0 && edad < 18);

    const badge = document.getElementById('badgeApoderadoReq');
    const hint  = document.getElementById('hintEdadPostulante');
    if (badge) {
        badge.textContent = esMenor ? 'Obligatorio (menor de 18 años)' : 'Opcional (mayor de edad)';
        badge.className   = esMenor ? 'badge bg-warning text-dark' : 'badge bg-light text-muted border';
    }
    if (hint) {
        hint.textContent = (edad !== null && edad >= 0)
            ? `Edad actual: ${edad} años (${esMenor ? 'apoderado obligatorio' : 'mayor de edad'}).`
            : 'Determina si los datos del apoderado son obligatorios.';
    }
    document.querySelectorAll('.js-campo-apoderado').forEach(el => {
        el.required = esMenor;
    });
    document.querySelectorAll('.js-apod-ast').forEach(el => {
        el.classList.toggle('d-none', !esMenor);
    });
}

function actualizarDiscapacidadUI() {
    const chk    = document.getElementById('chkDiscapacidad');
    const bloque = document.getElementById('bloqueDiscapacidad');
    const selTip = document.getElementById('preTipoDiscapacidad');
    if (!chk || !bloque) return;
    const activo = chk.checked;
    bloque.classList.toggle('d-none', !activo);
    if (selTip) selTip.required = activo;
}

function actualizarVoucherUI() {
    const chk    = document.getElementById('chkYaPago');
    const bloque = document.getElementById('bloqueVoucherAhora');
    const txt    = document.getElementById('textoSinPagoAhora');
    const op     = document.getElementById('preOperacion');
    const fp     = document.getElementById('preFechaPago');
    const vo     = document.getElementById('preVoucher');
    if (!chk || !bloque) return;
    const activo = chk.checked;
    bloque.classList.toggle('d-none', !activo);
    if (txt) txt.classList.toggle('d-none', activo);
    if (op) op.required = activo;
    if (fp) fp.required = activo;
    if (vo) vo.required = activo;
}

// =========================================================================
// CASCADA ESTRICTA DE OFERTA ACADÉMICA DESDE OFERTAS_PUBLICAS
// =========================================================================
function obtenerOfertaSeleccionada() {
    const idOf = Number(document.getElementById('preOferta')?.value || 0);
    return OFERTAS_PUBLICAS.find(o => Number(o.id_oferta) === idOf) || null;
}

function inicializarCascadaOferta() {
    const selCiclo = document.getElementById('preCiclo');
    if (!selCiclo || OFERTAS_PUBLICAS.length === 0) return;

    const ofertaPrevia = OLD_ID_OFERTA > 0
        ? OFERTAS_PUBLICAS.find(o => Number(o.id_oferta) === OLD_ID_OFERTA)
        : null;

    // 1. Ciclos únicos
    const ciclosMap = new Map();
    OFERTAS_PUBLICAS.forEach(o => {
        if (!ciclosMap.has(String(o.id_ciclo))) {
            ciclosMap.set(String(o.id_ciclo), `${o.ciclo_nombre} (${o.ciclo_tipo})`);
        }
    });
    selCiclo.innerHTML = '';
    ciclosMap.forEach((label, id) => {
        const opt = document.createElement('option');
        opt.value = id;
        opt.textContent = label;
        selCiclo.appendChild(opt);
    });
    if (ofertaPrevia) selCiclo.value = String(ofertaPrevia.id_ciclo);

    poblarSedes(ofertaPrevia ? String(ofertaPrevia.id_sede) : null, ofertaPrevia ? String(ofertaPrevia.id_grupo) : null, ofertaPrevia ? String(ofertaPrevia.id_oferta) : null);
}

function poblarSedes(sedePreferida = null, grupoPreferido = null, ofertaPreferida = null) {
    const idCiclo = document.getElementById('preCiclo')?.value || '';
    const selSede = document.getElementById('preSede');
    if (!selSede) return;

    const filtradas = OFERTAS_PUBLICAS.filter(o => String(o.id_ciclo) === idCiclo);
    const sedesMap  = new Map();
    filtradas.forEach(o => {
        if (!sedesMap.has(String(o.id_sede))) {
            sedesMap.set(String(o.id_sede), o.sede_nombre);
        }
    });

    selSede.innerHTML = '';
    sedesMap.forEach((label, id) => {
        const opt = document.createElement('option');
        opt.value = id;
        opt.textContent = label;
        selSede.appendChild(opt);
    });
    if (sedePreferida && sedesMap.has(sedePreferida)) {
        selSede.value = sedePreferida;
    }

    poblarGrupos(grupoPreferido, ofertaPreferida);
}

function poblarGrupos(grupoPreferido = null, ofertaPreferida = null) {
    const idCiclo  = document.getElementById('preCiclo')?.value || '';
    const idSede   = document.getElementById('preSede')?.value || '';
    const selGrupo = document.getElementById('preGrupo');
    if (!selGrupo) return;

    const filtradas = OFERTAS_PUBLICAS.filter(o => String(o.id_ciclo) === idCiclo && String(o.id_sede) === idSede);
    // Ya vienen ordenadas por semana_actual ASC, fecha_inicio DESC, id_grupo DESC (el primero es el abierto más reciente)
    const gruposMap = new Map();
    filtradas.forEach(o => {
        if (!gruposMap.has(String(o.id_grupo))) {
            gruposMap.set(String(o.id_grupo), `${o.grupo_nombre} (Semana ${o.semana_actual})`);
        }
    });

    selGrupo.innerHTML = '';
    gruposMap.forEach((label, id) => {
        const opt = document.createElement('option');
        opt.value = id;
        opt.textContent = label;
        selGrupo.appendChild(opt);
    });
    if (grupoPreferido && gruposMap.has(grupoPreferido)) {
        selGrupo.value = grupoPreferido;
    }

    poblarOfertasTurnoModalidad(ofertaPreferida);
}

function poblarOfertasTurnoModalidad(ofertaPreferida = null) {
    const idCiclo   = document.getElementById('preCiclo')?.value || '';
    const idSede    = document.getElementById('preSede')?.value || '';
    const idGrupo   = document.getElementById('preGrupo')?.value || '';
    const selOferta = document.getElementById('preOferta');
    const banner    = document.getElementById('ofertaUnicaBanner');
    const bannerTxt = document.getElementById('ofertaUnicaTexto');
    if (!selOferta) return;

    const filtradas = OFERTAS_PUBLICAS.filter(
        o => String(o.id_ciclo) === idCiclo && String(o.id_sede) === idSede && String(o.id_grupo) === idGrupo
    );

    selOferta.innerHTML = '';
    filtradas.forEach(o => {
        const opt = document.createElement('option');
        opt.value = String(o.id_oferta);
        opt.textContent = `${o.modalidad} · Turno ${o.turno} · ${o.horario_texto}`;
        selOferta.appendChild(opt);
    });

    if (ofertaPreferida && filtradas.some(o => String(o.id_oferta) === ofertaPreferida)) {
        selOferta.value = ofertaPreferida;
    }

    // Si solo hay una oferta disponible, queda fija y preseleccionada
    if (filtradas.length === 1) {
        selOferta.classList.add('d-none');
        if (banner && bannerTxt) {
            bannerTxt.textContent = `${filtradas[0].modalidad} · Turno ${filtradas[0].turno} · ${filtradas[0].horario_texto}`;
            banner.classList.remove('d-none');
        }
    } else {
        selOferta.classList.remove('d-none');
        if (banner) banner.classList.add('d-none');
    }

    renderizarCronogramaPagos();
}

function renderizarCronogramaPagos() {
    const of    = obtenerOfertaSeleccionada();
    const tbody = document.getElementById('tbodyCronogramaPagos');
    const total = document.getElementById('totalCronogramaPagos');
    const badge = document.getElementById('badgeModalidadPago');
    if (!tbody || !of) return;

    const c1 = Number(of.cuota_1 || 0);
    const c2 = Number(of.cuota_2 || 0);
    const esPagoUnico = (c2 <= 0);

    let html = `
        <tr>
            <td class="fw-semibold">${esPagoUnico ? 'Pago único de matrícula' : '1.° Pago (Matrícula y 1.ª cuota)'}</td>
            <td class="tnum text-muted">${formatearFechaIso(of.fecha_venc_1)}</td>
            <td class="text-end tnum fw-bold">S/ ${c1.toFixed(2)}</td>
        </tr>
    `;
    if (!esPagoUnico) {
        html += `
            <tr>
                <td class="fw-semibold">2.° Pago (Saldo de pensión)</td>
                <td class="tnum text-muted">${formatearFechaIso(of.fecha_venc_2)}</td>
                <td class="text-end tnum fw-bold">S/ ${c2.toFixed(2)}</td>
            </tr>
        `;
    }

    tbody.innerHTML = html;
    if (total) total.textContent = `S/ ${(c1 + c2).toFixed(2)}`;
    if (badge) {
        badge.textContent = esPagoUnico ? 'Pago único · Solo lectura' : '2 cuotas · Solo lectura';
        badge.className   = esPagoUnico ? 'badge bg-secondary' : 'badge bg-primary';
    }
}

function filtrarSegundaOpcionPublica() {
    const sel1 = document.getElementById('preCarrera1');
    const sel2 = document.getElementById('preCarrera2');
    if (!sel1 || !sel2) return;

    const id1    = sel1.value;
    const bloque = sel1.selectedOptions[0]?.dataset.bloque || '';
    let vigente  = (sel2.value === '');

    Array.from(sel2.options).forEach(opt => {
        if (!opt.value) return;
        const ok = Boolean(bloque) && opt.dataset.bloque === bloque && opt.value !== id1;
        opt.hidden   = !ok;
        opt.disabled = !ok;
        if (ok && opt.value === sel2.value) vigente = true;
    });

    if (!vigente) sel2.value = '';
    sel2.disabled = !bloque;
}

function mostrarErrorJs(msg) {
    const box = document.getElementById('alertaValidacionJs');
    if (!box) return;
    box.textContent = msg;
    box.classList.remove('d-none');
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function limpiarErrorJs() {
    const box = document.getElementById('alertaValidacionJs');
    if (box) box.classList.add('d-none');
}

function validarFormularioCompleto() {
    limpiarErrorJs();

    const tipoDoc = document.getElementById('preTipoDoc').value;
    const docVal  = (document.getElementById('preDni').value || '').trim().replace(/\s+/g, '').toUpperCase();
    document.getElementById('preDni').value = docVal;

    const docOk = (tipoDoc === 'DNI' && /^\d{8}$/.test(docVal))
        || (tipoDoc === 'CE' && /^[A-Z0-9]{9,12}$/.test(docVal))
        || (tipoDoc === 'PASAPORTE' && /^[A-Z0-9]{6,12}$/.test(docVal));
    if (!docOk) {
        mostrarErrorJs('Número de documento inválido para el tipo seleccionado (DNI: 8 dígitos, CE: 9–12 alfanuméricos, Pasaporte: 6–12 alfanuméricos).');
        document.getElementById('preDni').focus();
        return false;
    }

    const apPat = document.getElementById('preApPaterno').value.trim();
    const apMat = document.getElementById('preApMaterno').value.trim();
    const noms  = document.getElementById('preNombres').value.trim();
    if (!apPat || !apMat || !noms) {
        mostrarErrorJs('Completa apellido paterno, apellido materno y nombres.');
        return false;
    }

    const sexo = document.getElementById('preSexo').value;
    const fNac = document.getElementById('preFechaNac').value;
    const edad = calcularEdadLimaJs(fNac);
    if (!sexo || edad === null || edad < 10 || edad > 95) {
        mostrarErrorJs('Completa sexo y una fecha de nacimiento válida.');
        return false;
    }

    const correo = document.getElementById('preCorreo').value.trim();
    if (!correo || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
        mostrarErrorJs('Ingresa un correo electrónico válido.');
        document.getElementById('preCorreo').focus();
        return false;
    }

    if (document.getElementById('chkDiscapacidad').checked && !document.getElementById('preTipoDiscapacidad').value) {
        mostrarErrorJs('Selecciona el tipo de discapacidad.');
        return false;
    }

    if (!document.getElementById('preIeProcedencia').value.trim()
        || !document.getElementById('preIeTipo').value
        || !document.getElementById('preAnioEgreso').value
        || !document.getElementById('preVecesPrep').value
    ) {
        mostrarErrorJs('Completa todos los datos académicos de procedencia.');
        return false;
    }

    // Apoderado obligatorio si menor de 18
    if (edad < 18) {
        const aDni = (document.getElementById('preApodDni').value || '').trim().replace(/\s+/g, '').toUpperCase();
        const aApe = document.getElementById('preApodApellidos').value.trim();
        const aNom = document.getElementById('preApodNombres').value.trim();
        const aTel = document.getElementById('preApodTelefono').value.trim();
        const aCor = document.getElementById('preApodCorreo').value.trim();
        if (!/^[A-Z0-9]{6,15}$/.test(aDni) || !aApe || !aNom || !aTel || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(aCor)) {
            mostrarErrorJs('Por ser menor de 18 años, todos los datos del apoderado (documento, apellidos, nombres, teléfono y correo válido) son obligatorios.');
            document.getElementById('preApodDni').focus();
            return false;
        }
    }

    if (!obtenerOfertaSeleccionada() || !document.getElementById('preCarrera1').value) {
        mostrarErrorJs('Selecciona una oferta académica válida y tu carrera de 1ra opción.');
        return false;
    }

    if (document.getElementById('chkYaPago').checked) {
        const opNorm = normalizarOperacionJs(document.getElementById('preOperacion').value);
        document.getElementById('preOperacion').value = opNorm;
        const fPago  = document.getElementById('preFechaPago').value;
        const arch   = document.getElementById('preVoucher').files[0];

        if (!/^[A-Z0-9]{4,60}$/.test(opNorm)) {
            mostrarErrorJs('El número de operación debe tener entre 4 y 60 caracteres alfanuméricos.');
            document.getElementById('preOperacion').focus();
            return false;
        }
        if (!fPago || fPago > HOY_LIMA) {
            mostrarErrorJs('Ingresa una fecha de pago válida (no futura).');
            return false;
        }
        if (!arch) {
            mostrarErrorJs('Debes adjuntar el archivo del comprobante de pago o desactivar el interruptor de pago inmediato.');
            return false;
        }
        if (arch.size > 5242880) {
            mostrarErrorJs('El comprobante de pago supera el máximo permitido de 5 MB.');
            return false;
        }
    }

    return true;
}

function abrirModalConfirmacion() {
    if (!validarFormularioCompleto()) return;

    const of      = obtenerOfertaSeleccionada();
    const tipoDoc = document.getElementById('preTipoDoc').value;
    const docVal  = document.getElementById('preDni').value.trim().toUpperCase();
    const apPat   = document.getElementById('preApPaterno').value.trim().toUpperCase();
    const apMat   = document.getElementById('preApMaterno').value.trim().toUpperCase();
    const noms    = document.getElementById('preNombres').value.trim().toUpperCase();
    const sexoTxt = document.getElementById('preSexo').value === 'M' ? 'Masculino' : 'Femenino';
    const nac     = document.getElementById('preNacionalidad').value.trim() || 'Peruana';

    document.getElementById('confDoc').textContent       = `${tipoDoc} ${docVal}`;
    document.getElementById('confNacSexo').textContent   = `${nac} · ${sexoTxt}`;
    document.getElementById('confNombre').textContent    = `${apPat} ${apMat}, ${noms}`;
    document.getElementById('confFechaNac').textContent  = formatearFechaIso(document.getElementById('preFechaNac').value);
    document.getElementById('confTelefono').textContent  = document.getElementById('preTelefono').value.trim() || 'No registrado';
    document.getElementById('confCorreo').textContent    = document.getElementById('preCorreo').value.trim();
    document.getElementById('confDireccion').textContent = document.getElementById('preDireccion').value.trim() || 'No registrada';

    // Foto miniatura
    const fotoWrap = document.getElementById('confFotoWrap');
    const fotoImg  = document.getElementById('confFotoImg');
    if (fotoPreviewDataUrl) {
        fotoImg.src = fotoPreviewDataUrl;
        fotoWrap.classList.remove('d-none');
    } else {
        fotoWrap.classList.add('d-none');
    }

    // Discapacidad
    const discRow = document.getElementById('confDiscapacidadRow');
    if (document.getElementById('chkDiscapacidad').checked) {
        const td  = document.getElementById('preTipoDiscapacidad').value;
        const num = document.getElementById('preConadisNum').value.trim();
        document.getElementById('confDiscapacidad').textContent = td + (num ? ` · CONADIS ${num}` : ' (sin N° CONADIS)');
        discRow.classList.remove('d-none');
    } else {
        discRow.classList.add('d-none');
    }

    // Académicos
    document.getElementById('confIe').textContent    = `${document.getElementById('preIeProcedencia').value.trim()} (${document.getElementById('preIeTipo').value})`;
    document.getElementById('confAnio').textContent  = document.getElementById('preAnioEgreso').value;
    document.getElementById('confVeces').textContent = document.getElementById('preVecesPrep').value;

    // Apoderado
    const aNomFull = `${document.getElementById('preApodApellidos').value.trim()} ${document.getElementById('preApodNombres').value.trim()}`.trim();
    const aDni     = document.getElementById('preApodDni').value.trim();
    const aTel     = document.getElementById('preApodTelefono').value.trim();
    const aCor     = document.getElementById('preApodCorreo').value.trim();
    document.getElementById('confApoderado').innerHTML = (aNomFull || aDni)
        ? `<div><strong>${aNomFull.toUpperCase()}</strong></div><div class="text-muted tnum">Doc: ${aDni || '—'} · Tel: ${aTel || '—'}</div><div class="text-muted text-break">${aCor || ''}</div>`
        : '<span class="text-muted">No aplica / no registrado (mayor de edad).</span>';

    // Oferta
    const c1Txt = document.getElementById('preCarrera1').selectedOptions[0]?.textContent?.trim() || '';
    const c2Sel = document.getElementById('preCarrera2');
    const c2Txt = c2Sel.value ? (c2Sel.selectedOptions[0]?.textContent?.trim() || '') : 'Sin segunda opción';

    document.getElementById('confCicloGrupo').textContent = `${of.ciclo_nombre} · ${of.grupo_nombre}`;
    document.getElementById('confSede').textContent       = of.sede_nombre;
    document.getElementById('confModalidad').textContent  = `${of.modalidad} · Turno ${of.turno} · ${of.horario_texto}`;
    document.getElementById('confCarrera1').textContent   = c1Txt;
    document.getElementById('confCarrera2').textContent   = c2Txt;

    // Cuotas y estado pago
    const yaPago = document.getElementById('chkYaPago').checked;
    const badgeP = document.getElementById('confEstadoPagoBadge');
    badgeP.textContent = yaPago ? 'Con comprobante (En revisión)' : 'Registro sin voucher (Por pagar)';
    badgeP.className   = yaPago ? 'badge bg-primary' : 'badge bg-warning text-dark';

    document.getElementById('confTablaCuotas').innerHTML = document.getElementById('tbodyCronogramaPagos').innerHTML;

    const detVou = document.getElementById('confVoucherDetalle');
    if (yaPago) {
        const opNorm = normalizarOperacionJs(document.getElementById('preOperacion').value);
        const fPago  = formatearFechaIso(document.getElementById('preFechaPago').value);
        const fName  = document.getElementById('preVoucher').files[0]?.name || '';
        detVou.textContent = `1.° Pago reportado: Op. ${opNorm} · Fecha ${fPago} · Archivo: ${fName}`;
        detVou.classList.remove('d-none');
    } else {
        detVou.classList.add('d-none');
    }

    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalConfirmarInscripcion')).show();
}

function confirmarEnvioFinal() {
    const btn = document.getElementById('btnConfirmarEnvioFinal');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Registrando...';
    }
    document.getElementById('formInscripcionPublica').submit();
}

function copiarCodigoSeguimiento() {
    const txt = document.getElementById('codigoSeguimientoTexto')?.textContent?.trim() || '';
    const btn = document.getElementById('btnCopiarSeg');
    if (txt && navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => {
            if (btn) btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copiado';
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('preTipoDoc')?.addEventListener('change', () => actualizarReglasDocumento(false));
    document.getElementById('preNacionalidad')?.addEventListener('input', () => { nacionalidadEditadaManualmente = true; });
    document.getElementById('preFechaNac')?.addEventListener('change', actualizarRequisitoApoderado);
    document.getElementById('chkDiscapacidad')?.addEventListener('change', actualizarDiscapacidadUI);
    document.getElementById('chkYaPago')?.addEventListener('change', actualizarVoucherUI);
    document.getElementById('preCiclo')?.addEventListener('change', () => poblarSedes());
    document.getElementById('preSede')?.addEventListener('change', () => poblarGrupos());
    document.getElementById('preGrupo')?.addEventListener('change', () => poblarOfertasTurnoModalidad());
    document.getElementById('preOferta')?.addEventListener('change', renderizarCronogramaPagos);

    document.getElementById('preFoto')?.addEventListener('change', function() {
        const file = this.files[0];
        const img  = document.getElementById('imgFotoPreview');
        const ph   = document.getElementById('fotoPlaceholder');
        if (!file) {
            fotoPreviewDataUrl = '';
            img?.classList.add('d-none');
            ph?.classList.remove('d-none');
            return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            fotoPreviewDataUrl = String(e.target?.result || '');
            if (img) {
                img.src = fotoPreviewDataUrl;
                img.classList.remove('d-none');
            }
            ph?.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });

    actualizarReglasDocumento(true);
    actualizarRequisitoApoderado();
    actualizarDiscapacidadUI();
    actualizarVoucherUI();
    inicializarCascadaOferta();
    filtrarSegundaOpcionPublica();
});
</script>
</body>
</html>
