<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil | Estudiante CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .foto-perfil-34 {
            width: 112px;
            aspect-ratio: 3 / 4;
            border-radius: 16px;
            overflow: hidden;
            border: 1px dashed rgba(15, 23, 42, 0.18);
            background: #F2F2F7;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .foto-perfil-34 img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body class="portal-estudiante bg-light">

<?= view('estudiante/partials/navbar', ['activo' => 'perfil']) ?>

<?php
$tieneFoto      = !empty($usuario['foto_path']);
$fotoVerificada = ((int) ($usuario['foto_verificada'] ?? 0) === 1);
$vecesOpciones  = ['Primera vez', 'Segunda vez', 'Tercera vez a más', 'Academia particular'];
$disabledAttr   = $solo_lectura ? 'disabled' : '';
?>

<div class="container py-4">
    <!-- Cabecera -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-0 page-title"><i class="bi bi-person-vcard-fill text-primary me-2"></i>Mi Perfil</h4>
            <small class="text-muted">Gestiona tus datos de contacto, foto carné y correo electrónico verificado</small>
        </div>
        <a href="<?= base_url('estudiante/carnet') ?>" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch flex-shrink-0" id="btnIrMiCarnet">
            <i class="bi bi-credit-card-2-front me-1"></i>Ver / Imprimir Mi Carné
        </a>
    </div>

    <?php if ($solo_lectura): ?>
        <div class="alert alert-warning py-2 small mb-4" id="avisoPerfilSoloLectura">
            <i class="bi bi-lock-fill me-1"></i>
            <strong>Modo solo lectura:</strong> No tienes una matrícula en un ciclo activo en este momento, por lo que la edición de perfil y el cambio de correo están deshabilitados.
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 small" id="alertaErrorPerfil"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2 small" id="alertaOkPerfil"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- COLUMNA IZQUIERDA: IDENTIDAD SOLO LECTURA + CAMBIO DE CORREO OTP -->
        <div class="col-12 col-lg-5 d-flex flex-column gap-3">
            <!-- Identidad y Matrícula (solo lectura) -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="h6 fw-bold mb-0"><i class="bi bi-shield-lock text-primary me-1"></i>Identidad Institucional</h5>
                        <span class="badge bg-light text-muted border">Solo lectura</span>
                    </div>

                    <div class="p-3 rounded border surface-2 small d-flex flex-column gap-2">
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Código de estudiante</span>
                            <strong class="tnum text-primary"><?= esc($usuario['codigo_usuario'] ?: '—') ?></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Documento</span>
                            <strong class="tnum"><?= esc(($usuario['tipo_documento'] ?: 'DNI') . ' ' . $usuario['dni']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Apellidos y nombres</span>
                            <strong class="text-end"><?= esc($usuario['apellidos'] . ', ' . $usuario['nombres']) ?></strong>
                        </div>
                        <div class="d-flex justify-content-between gap-2">
                            <span class="text-muted">Correo actual</span>
                            <strong class="text-break text-end" id="correoActualTexto"><?= esc($usuario['email'] ?: 'Sin correo registrado') ?></strong>
                        </div>
                        <?php if ($matricula): ?>
                            <div class="border-top pt-2 mt-1">
                                <div class="text-muted mb-1">Matrícula vigente / última</div>
                                <div class="fw-semibold text-dark"><?= esc($matricula['ciclo_nombre']) ?> · <?= esc($matricula['grupo_nombre'] ?: 'Grupo') ?></div>
                                <div class="text-muted" style="font-size: 0.76rem;">
                                    <?= esc($matricula['sede_nombre']) ?> · <?= esc($matricula['modalidad']) ?> · Turno <?= esc($matricula['turno']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="form-text small mt-2">
                        Si necesitas corregir tu documento, nombres o apellidos, solicítalo en secretaría CEPRE-UNAC.
                    </div>
                </div>
            </div>

            <!-- Tarjeta 2 Pasos: Cambiar correo electrónico por OTP -->
            <div class="card border-0 shadow-sm" id="cardCambioCorreo">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="h6 fw-bold mb-0"><i class="bi bi-envelope-check text-primary me-1"></i>Cambiar correo electrónico</h5>
                        <span class="badge bg-primary">Verificación OTP</span>
                    </div>
                    <p class="text-muted small mb-3">
                        Por seguridad, validaremos tu contraseña actual y enviaremos un código de 6 dígitos al nuevo correo (vigencia 15 min).
                    </p>

                    <?php if (session()->getFlashdata('error_correo')): ?>
                        <div class="alert alert-danger py-2 small" id="alertaErrorCorreo"><?= esc(session()->getFlashdata('error_correo')) ?></div>
                    <?php endif; ?>
                    <?php if (session()->getFlashdata('mensaje_correo')): ?>
                        <div class="alert alert-success py-2 small" id="alertaOkCorreo"><?= esc(session()->getFlashdata('mensaje_correo')) ?></div>
                    <?php endif; ?>

                    <?php if (!empty($otp_pendiente)): ?>
                        <!-- PASO 2: CONFIRMAR CÓDIGO DE 6 DÍGITOS -->
                        <div class="p-3 rounded border surface-2 small mb-3" id="bloqueOtpPaso2">
                            <div class="fw-semibold text-primary mb-1">Paso 2: Confirma el código recibido</div>
                            <div class="text-muted mb-1">
                                Nuevo correo pendiente: <strong class="text-dark text-break"><?= esc($otp_pendiente['nuevo_correo']) ?></strong>
                            </div>
                            <div class="text-muted tnum" style="font-size: 0.74rem;">
                                Expira: <?= date('d/m/Y H:i', strtotime((string) $otp_pendiente['expira_en'])) ?> ·
                                Intentos usados: <?= (int) $otp_pendiente['intentos'] ?> / <?= (int) $max_intentos_otp ?>
                            </div>
                        </div>

                        <form action="<?= base_url('estudiante/perfil/confirmar-correo') ?>" method="post" class="mb-2">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label for="inputCodigoOtp" class="form-label small fw-semibold">Código de verificación (6 dígitos) *</label>
                                <input type="text" name="codigo_otp" id="inputCodigoOtp" class="form-control tnum text-center fw-bold"
                                       maxlength="6" inputmode="numeric" pattern="\d{6}" placeholder="000000" required <?= $disabledAttr ?>>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold btn-mobile-touch" id="btnConfirmarOtp" <?= $disabledAttr ?>>
                                <i class="bi bi-check-circle me-1"></i>Confirmar cambio de correo
                            </button>
                        </form>

                        <form action="<?= base_url('estudiante/perfil/cancelar-correo') ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100 fw-semibold" id="btnCancelarOtp" <?= $disabledAttr ?>>
                                Cancelar solicitud y volver a empezar
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- PASO 1: SOLICITAR CÓDIGO -->
                        <form action="<?= base_url('estudiante/perfil/solicitar-correo') ?>" method="post" id="formSolicitarOtp">
                            <?= csrf_field() ?>
                            <div class="mb-2">
                                <label for="otpPasswordActual" class="form-label small fw-semibold">Contraseña actual *</label>
                                <input type="password" name="password_actual" id="otpPasswordActual" class="form-control form-control-sm" required <?= $disabledAttr ?>>
                            </div>
                            <div class="mb-3">
                                <label for="otpNuevoCorreo" class="form-label small fw-semibold">Nuevo correo electrónico *</label>
                                <input type="email" name="nuevo_correo" id="otpNuevoCorreo" class="form-control form-control-sm"
                                       maxlength="190" placeholder="nuevo.correo@ejemplo.com" required <?= $disabledAttr ?>>
                            </div>
                            <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-semibold btn-mobile-touch" id="btnSolicitarOtp" <?= $disabledAttr ?>>
                                <i class="bi bi-send me-1"></i>Enviar código de verificación
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: FORMULARIO EDITABLE DEL PERFIL + FOTO 3:4 -->
        <div class="col-12 col-lg-7">
            <div class="card border-0 shadow-sm">
                <form action="<?= base_url('estudiante/perfil') ?>" method="post" enctype="multipart/form-data" id="formPerfilEstudiante" class="card-body p-3 p-md-4">
                    <?= csrf_field() ?>

                    <!-- Foto carné 3:4 -->
                    <h5 class="h6 fw-bold mb-3"><i class="bi bi-camera text-primary me-1"></i>Foto Carné 3:4</h5>
                    <div class="d-flex flex-wrap align-items-start gap-3 pb-3 mb-3 border-bottom">
                        <div class="foto-perfil-34">
                            <?php if ($tieneFoto): ?>
                                <img id="imgFotoEst" src="<?= base_url('estudiante/archivo/foto') ?>" alt="Mi foto carné">
                            <?php else: ?>
                                <span class="text-muted small text-center px-2" id="phFotoEst">
                                    <i class="bi bi-person-bounding-box fs-3 d-block mb-1"></i>Sin foto
                                </span>
                                <img id="imgFotoEst" src="" alt="Vista previa" class="d-none">
                            <?php endif; ?>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <?php if ($fotoVerificada): ?>
                                <span class="badge bg-success mb-2"><i class="bi bi-patch-check-fill me-1"></i>Foto verificada por Administración</span>
                                <p class="text-muted small mb-0">
                                    Tu foto ya fue validada para tu carné institucional. Si necesitas actualizarla, solicita el cambio en Administración CEPRE-UNAC.
                                </p>
                            <?php else: ?>
                                <label for="inputFotoEst" class="form-label small fw-semibold mb-1">
                                    Subir o reemplazar foto (JPG, PNG, WEBP · máx. 3 MB)
                                </label>
                                <input type="file" name="foto" id="inputFotoEst" class="form-control form-control-sm mb-2"
                                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $disabledAttr ?>>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="chkRecortarFotoEst" checked <?= $disabledAttr ?>>
                                    <label class="form-check-label small" for="chkRecortarFotoEst">
                                        Recortar al centro en proporción 3:4 (600×800 px)
                                    </label>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Datos de contacto y domicilio -->
                    <h5 class="h6 fw-bold mb-3"><i class="bi bi-telephone text-primary me-1"></i>Contacto y Domicilio</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6">
                            <label for="estTelefono" class="form-label small fw-semibold">Teléfono / Celular</label>
                            <input type="tel" name="telefono" id="estTelefono" class="form-control tnum" maxlength="30"
                                   value="<?= esc(old('telefono', $usuario['telefono'] ?? '')) ?>" <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label for="estLugarNac" class="form-label small fw-semibold">Lugar de nacimiento</label>
                            <input type="text" name="lugar_nacimiento" id="estLugarNac" class="form-control" maxlength="120"
                                   placeholder="Ej. Bellavista, Callao"
                                   value="<?= esc(old('lugar_nacimiento', $usuario['lugar_nacimiento'] ?? '')) ?>" <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12">
                            <label for="estDomicilio" class="form-label small fw-semibold">Domicilio actual</label>
                            <input type="text" name="domicilio" id="estDomicilio" class="form-control" maxlength="255"
                                   placeholder="Dirección completa"
                                   value="<?= esc(old('domicilio', $usuario['domicilio'] ?? '')) ?>" <?= $disabledAttr ?>>
                        </div>
                    </div>

                    <!-- Datos académicos opcionales -->
                    <h5 class="h6 fw-bold mb-3 pt-3 border-top"><i class="bi bi-journal-bookmark text-primary me-1"></i>Datos Académicos <span class="text-muted fw-normal small">(opcionales)</span></h5>
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Colegio de procedencia</label>
                            <input type="text" name="colegio_procedencia" class="form-control" maxlength="160"
                                   value="<?= esc(old('colegio_procedencia', $usuario['colegio_procedencia'] ?? '')) ?>" <?= $disabledAttr ?>>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Gestión</label>
                            <select name="tipo_colegio" class="form-select" <?= $disabledAttr ?>>
                                <option value="">--</option>
                                <option value="Nacional" <?= old('tipo_colegio', $usuario['tipo_colegio'] ?? '') === 'Nacional' ? 'selected' : '' ?>>Nacional</option>
                                <option value="Particular" <?= old('tipo_colegio', $usuario['tipo_colegio'] ?? '') === 'Particular' ? 'selected' : '' ?>>Particular</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold">Año egreso</label>
                            <input type="number" name="anio_egreso" class="form-control tnum" min="1970" max="<?= (int) date('Y') + 1 ?>"
                                   value="<?= esc(old('anio_egreso', $usuario['anio_egreso'] ?? '')) ?>" <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Preparación previa</label>
                            <select name="veces_preparacion" class="form-select" <?= $disabledAttr ?>>
                                <option value="">-- Sin especificar --</option>
                                <?php foreach ($vecesOpciones as $vo): ?>
                                    <option value="<?= esc($vo) ?>" <?= old('veces_preparacion', $usuario['veces_preparacion'] ?? '') === $vo ? 'selected' : '' ?>><?= esc($vo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Datos del Apoderado -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pt-3 border-top">
                        <h5 class="h6 fw-bold mb-0"><i class="bi bi-people text-primary me-1"></i>Datos del Apoderado</h5>
                        <span class="badge <?= $es_menor_edad ? 'bg-warning text-dark' : 'bg-light text-muted border' ?>">
                            <?= $es_menor_edad ? 'Obligatorio (menor de 18 años)' : 'Opcional (contacto de emergencia)' ?>
                        </span>
                    </div>
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Documento <?= $es_menor_edad ? '*' : '' ?></label>
                            <input type="text" name="apoderado_dni" class="form-control tnum text-uppercase" maxlength="15"
                                   value="<?= esc(old('apoderado_dni', $usuario['apoderado_dni'] ?? '')) ?>" <?= $es_menor_edad ? 'required' : '' ?> <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Apellidos <?= $es_menor_edad ? '*' : '' ?></label>
                            <input type="text" name="apoderado_apellidos" class="form-control" maxlength="120"
                                   value="<?= esc(old('apoderado_apellidos', $usuario['apoderado_apellidos'] ?? '')) ?>" <?= $es_menor_edad ? 'required' : '' ?> <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Nombres <?= $es_menor_edad ? '*' : '' ?></label>
                            <input type="text" name="apoderado_nombres" class="form-control" maxlength="120"
                                   value="<?= esc(old('apoderado_nombres', $usuario['apoderado_nombres'] ?? '')) ?>" <?= $es_menor_edad ? 'required' : '' ?> <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-md-5">
                            <label class="form-label small fw-semibold">Teléfono <?= $es_menor_edad ? '*' : '' ?></label>
                            <input type="tel" name="apoderado_telefono" class="form-control tnum" maxlength="30"
                                   value="<?= esc(old('apoderado_telefono', $usuario['apoderado_telefono'] ?? '')) ?>" <?= $es_menor_edad ? 'required' : '' ?> <?= $disabledAttr ?>>
                        </div>
                        <div class="col-12 col-md-7">
                            <label class="form-label small fw-semibold">Correo <?= $es_menor_edad ? '*' : '' ?></label>
                            <input type="email" name="apoderado_correo" class="form-control" maxlength="190"
                                   value="<?= esc(old('apoderado_correo', $usuario['apoderado_correo'] ?? '')) ?>" <?= $es_menor_edad ? 'required' : '' ?> <?= $disabledAttr ?>>
                        </div>
                    </div>

                    <?php if (!$solo_lectura): ?>
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 btn-mobile-touch" id="btnGuardarPerfilEst">
                                <i class="bi bi-check2 me-1"></i>Guardar cambios de mi perfil
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('inputFotoEst');
    const img   = document.getElementById('imgFotoEst');
    const ph    = document.getElementById('phFotoEst');
    const chk   = document.getElementById('chkRecortarFotoEst');
    const form  = document.getElementById('formPerfilEstudiante');
    if (!input || !form) return;

    let archivoOriginal = null;

    input.addEventListener('change', function() {
        const file = this.files[0];
        archivoOriginal = file || null;
        if (!file || !img) return;
        const reader = new FileReader();
        reader.onload = e => {
            img.src = String(e.target?.result || '');
            img.classList.remove('d-none');
            ph?.classList.add('d-none');
        };
        reader.readAsDataURL(file);
    });

    form.addEventListener('submit', function(e) {
        if (!archivoOriginal || !chk || !chk.checked || form.dataset.cropped === '1') {
            return;
        }
        e.preventDefault();
        const urlObj = URL.createObjectURL(archivoOriginal);
        const image  = new Image();
        image.onload = () => {
            try {
                const targetW = 600, targetH = 800;
                const targetRatio = targetW / targetH;
                const srcRatio = image.width / image.height;
                let sx = 0, sy = 0, sw = image.width, sh = image.height;
                if (srcRatio > targetRatio) {
                    sw = image.height * targetRatio;
                    sx = (image.width - sw) / 2;
                } else {
                    sh = image.width / targetRatio;
                    sy = (image.height - sh) / 2;
                }
                const canvas = document.createElement('canvas');
                canvas.width = targetW;
                canvas.height = targetH;
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, targetW, targetH);
                ctx.drawImage(image, sx, sy, sw, sh, 0, 0, targetW, targetH);

                const mimeOut = (archivoOriginal.type === 'image/png') ? 'image/png' : 'image/jpeg';
                const extOut  = mimeOut === 'image/png' ? 'png' : 'jpg';
                canvas.toBlob(blob => {
                    URL.revokeObjectURL(urlObj);
                    if (blob && typeof DataTransfer !== 'undefined') {
                        const dt = new DataTransfer();
                        dt.items.add(new File([blob], `mi_foto_3x4.${extOut}`, { type: mimeOut }));
                        input.files = dt.files;
                    }
                    form.dataset.cropped = '1';
                    form.submit();
                }, mimeOut, 0.90);
            } catch (err) {
                URL.revokeObjectURL(urlObj);
                form.dataset.cropped = '1';
                form.submit();
            }
        };
        image.onerror = () => {
            URL.revokeObjectURL(urlObj);
            form.dataset.cropped = '1';
            form.submit();
        };
        image.src = urlObj;
    });
});
</script>
</body>
</html>
