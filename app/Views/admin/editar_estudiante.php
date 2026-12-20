<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Estudiante | Admin CEPRE-UNAC</title>
    <?= view('partials/favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/apple-ui.css') ?>" rel="stylesheet">
    <style>
        .foto-preview-34 {
            width: 132px;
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
        .foto-preview-34 img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body class="portal-admin bg-light">

<?= view('admin/partials/navbar', ['activo' => 'estudiantes']) ?>

<?php
$idEst          = (int) $est['id_usuario'];
$tieneFoto      = !empty($est['foto_path']);
$fotoVerificada = ((int) ($est['foto_verificada'] ?? 0) === 1);
$tieneConadis   = !empty($est['conadis_path']);
$urlFoto        = base_url("admin/estudiantes/archivo/{$idEst}/foto");
$urlConadis     = base_url("admin/estudiantes/archivo/{$idEst}/conadis");
$vecesOpciones  = ['Primera vez', 'Segunda vez', 'Tercera vez a más', 'Academia particular'];
?>

<div class="container py-4">
    <!-- Breadcrumb discreto -->
    <nav aria-label="breadcrumb" class="mb-2">
        <ol class="breadcrumb apple-breadcrumb mb-0 small">
            <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Inicio</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('admin/estudiantes/importar') ?>">Estudiantes</a></li>
            <li class="breadcrumb-item active" aria-current="page">Editar perfil</li>
        </ol>
    </nav>

    <!-- Cabecera -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div class="min-w-0">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <a href="<?= base_url('admin/estudiantes/importar') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i>
                </a>
                <h4 class="fw-bold mb-0 page-title text-truncate">
                    <?= esc($est['apellidos'] . ', ' . $est['nombres']) ?>
                </h4>
                <span class="badge bg-primary tnum"><?= esc($est['codigo_usuario'] ?: 'Sin código') ?></span>
                <?php if ($fotoVerificada): ?>
                    <span class="badge bg-success"><i class="bi bi-patch-check-fill me-1"></i>Foto verificada</span>
                <?php endif; ?>
            </div>
            <small class="text-muted">
                <?= esc(($est['tipo_documento'] ?: 'DNI') . ' ' . $est['dni']) ?>
                <?php if ($matricula): ?>
                    · <?= esc($matricula['ciclo_nombre']) ?> · <?= esc($matricula['grupo_nombre']) ?> · <?= esc($matricula['sede_nombre']) ?>
                <?php endif; ?>
            </small>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="<?= base_url('admin/estudiantes/carnet/' . $idEst) ?>" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnVerCarnetAdmin">
                <i class="bi bi-credit-card-2-front me-1"></i>Ver / Imprimir Carné
            </a>
        </div>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger py-2 small"><?= esc(session()->getFlashdata('error')) ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('mensaje')): ?>
        <div class="alert alert-success py-2 small"><?= esc(session()->getFlashdata('mensaje')) ?></div>
    <?php endif; ?>

    <!-- Segmented Tabs (4 pestañas equilibradas en 1 sola fila móvil) -->
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'personales' ? 'active' : '' ?>" href="<?= base_url("admin/estudiantes/editar/{$idEst}?tab=personales") ?>">
                <i class="bi bi-person-vcard me-1"></i><span class="d-none d-sm-inline">Datos personales</span><span class="d-sm-none">Datos</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'foto' ? 'active' : '' ?>" href="<?= base_url("admin/estudiantes/editar/{$idEst}?tab=foto") ?>">
                <i class="bi bi-camera me-1"></i><span class="d-none d-sm-inline">Foto y carné</span><span class="d-sm-none">Foto</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'academico' ? 'active' : '' ?>" href="<?= base_url("admin/estudiantes/editar/{$idEst}?tab=academico") ?>">
                <i class="bi bi-mortarboard me-1"></i><span class="d-none d-sm-inline">Académico y apoderado</span><span class="d-sm-none">Acad.</span>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link <?= $tab === 'discapacidad' ? 'active' : '' ?>" href="<?= base_url("admin/estudiantes/editar/{$idEst}?tab=discapacidad") ?>">
                <i class="bi bi-universal-access me-1"></i><span class="d-none d-sm-inline">CONADIS</span><span class="d-sm-none">CONADIS</span>
            </a>
        </li>
    </ul>

    <?php if ($tab === 'personales'): ?>
        <!-- TAB 1: DATOS PERSONALES (incluye documento y correo directo sin OTP) -->
        <div class="card border-0 shadow-sm">
            <form action="<?= base_url("admin/estudiantes/actualizar/{$idEst}") ?>" method="post" class="card-body p-3 p-md-4">
                <?= csrf_field() ?>
                <input type="hidden" name="seccion" value="personales">
                <h5 class="h6 fw-bold mb-3">Identidad, contacto y domicilio</h5>

                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <label for="admTipoDoc" class="form-label small fw-semibold">Tipo documento *</label>
                        <select name="tipo_documento" id="admTipoDoc" class="form-select" required>
                            <?php foreach (['DNI' => 'DNI (8 dígitos)', 'CE' => 'CE (9–12 alfanum.)', 'PASAPORTE' => 'Pasaporte (6–12)'] as $k => $lbl): ?>
                                <option value="<?= $k ?>" <?= old('tipo_documento', $est['tipo_documento'] ?: 'DNI') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="admDni" class="form-label small fw-semibold">N° Documento *</label>
                        <input type="text" name="dni" id="admDni" class="form-control tnum text-uppercase" maxlength="15"
                               value="<?= esc(old('dni', $est['dni'])) ?>" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="admNombres" class="form-label small fw-semibold">Nombres *</label>
                        <input type="text" name="nombres" id="admNombres" class="form-control" maxlength="100"
                               value="<?= esc(old('nombres', $est['nombres'])) ?>" required>
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="admApellidos" class="form-label small fw-semibold">Apellidos *</label>
                        <input type="text" name="apellidos" id="admApellidos" class="form-control" maxlength="100"
                               value="<?= esc(old('apellidos', $est['apellidos'])) ?>" required>
                    </div>

                    <div class="col-6 col-md-3">
                        <label for="admSexo" class="form-label small fw-semibold">Sexo</label>
                        <select name="sexo" id="admSexo" class="form-select">
                            <option value="">-- Sin definir --</option>
                            <option value="M" <?= old('sexo', $est['sexo'] ?? '') === 'M' ? 'selected' : '' ?>>Masculino</option>
                            <option value="F" <?= old('sexo', $est['sexo'] ?? '') === 'F' ? 'selected' : '' ?>>Femenino</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="admFechaNac" class="form-label small fw-semibold">Fecha nacimiento</label>
                        <input type="date" name="fecha_nacimiento" id="admFechaNac" class="form-control tnum"
                               max="<?= date('Y-m-d') ?>"
                               value="<?= esc(old('fecha_nacimiento', $est['fecha_nacimiento'] ?? '')) ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="admNacionalidad" class="form-label small fw-semibold">Nacionalidad</label>
                        <input type="text" name="nacionalidad" id="admNacionalidad" class="form-control" maxlength="60"
                               value="<?= esc(old('nacionalidad', $est['nacionalidad'] ?: 'Peruana')) ?>">
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="admLugarNac" class="form-label small fw-semibold">Lugar nacimiento</label>
                        <input type="text" name="lugar_nacimiento" id="admLugarNac" class="form-control" maxlength="120"
                               placeholder="Ej. Callao, Lima"
                               value="<?= esc(old('lugar_nacimiento', $est['lugar_nacimiento'] ?? '')) ?>">
                    </div>

                    <div class="col-12 col-md-5">
                        <label for="admEmail" class="form-label small fw-semibold">Correo electrónico <span class="text-muted fw-normal">(edición directa Admin)</span></label>
                        <input type="email" name="email" id="admEmail" class="form-control" maxlength="190"
                               value="<?= esc(old('email', $est['email'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="admTelefono" class="form-label small fw-semibold">Teléfono</label>
                        <input type="tel" name="telefono" id="admTelefono" class="form-control tnum" maxlength="30"
                               value="<?= esc(old('telefono', $est['telefono'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="admDomicilio" class="form-label small fw-semibold">Domicilio</label>
                        <input type="text" name="domicilio" id="admDomicilio" class="form-control" maxlength="255"
                               value="<?= esc(old('domicilio', $est['domicilio'] ?? '')) ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 btn-mobile-touch" id="btnGuardarPersonalesAdmin">
                        <i class="bi bi-check2 me-1"></i>Guardar datos personales
                    </button>
                </div>
            </form>
        </div>

    <?php elseif ($tab === 'foto'): ?>
        <!-- TAB 2: FOTO Y CARNÉ -->
        <div class="row g-3">
            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-3 p-md-4">
                        <h5 class="h6 fw-bold mb-3">Foto Carné 3:4 (privada)</h5>
                        <div class="d-flex flex-wrap align-items-start gap-3 mb-3">
                            <div class="foto-preview-34" id="boxFotoAdmin">
                                <?php if ($tieneFoto): ?>
                                    <img id="imgFotoAdmin" src="<?= esc($urlFoto) ?>" alt="Foto carné">
                                <?php else: ?>
                                    <span class="text-muted small text-center px-2" id="phFotoAdmin">
                                        <i class="bi bi-person-bounding-box fs-3 d-block mb-1"></i>Sin foto
                                    </span>
                                    <img id="imgFotoAdmin" src="" alt="Vista previa" class="d-none">
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <form action="<?= base_url("admin/estudiantes/actualizar/{$idEst}") ?>" method="post" enctype="multipart/form-data" id="formSubirFotoAdmin">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="seccion" value="foto">
                                    <label for="inputFotoAdmin" class="form-label small fw-semibold">Subir o reemplazar foto (JPG, PNG, WEBP · máx. 3 MB)</label>
                                    <input type="file" name="foto" id="inputFotoAdmin" class="form-control form-control-sm mb-2"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>

                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" id="chkRecortarFotoAdmin" checked>
                                        <label class="form-check-label small" for="chkRecortarFotoAdmin">
                                            Recortar automáticamente al centro en formato 3:4 (600×800 px) antes de subir
                                        </label>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2">
                                        <button type="submit" class="btn btn-primary btn-sm fw-semibold btn-mobile-touch" id="btnSubirFotoAdmin">
                                            <i class="bi bi-upload me-1"></i>Guardar foto
                                        </button>
                                    </div>
                                </form>
                                <?php if ($tieneFoto): ?>
                                    <form action="<?= base_url("admin/estudiantes/eliminar-foto/{$idEst}") ?>" method="post" class="mt-2"
                                          onsubmit="return confirm('¿Quitar la foto actual del perfil del estudiante?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold" id="btnQuitarFotoAdmin">
                                            <i class="bi bi-trash me-1"></i>Quitar foto
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h5 class="h6 fw-bold mb-2">Verificación para Carné</h5>
                            <p class="text-muted small mb-3">
                                Cuando la foto está <strong>verificada</strong>, queda bloqueada para que el estudiante no pueda modificarla sin solicitarlo a Administración.
                            </p>
                            <div class="p-3 rounded border surface-2 small mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted">Estado actual</span>
                                    <span class="badge <?= $fotoVerificada ? 'bg-success' : 'bg-secondary' ?>" id="badgeEstadoFotoVerificada">
                                        <?= $fotoVerificada ? 'Foto verificada' : 'Pendiente de verificación' ?>
                                    </span>
                                </div>
                                <?php if ($fotoVerificada && !empty($est['foto_verificada_en'])): ?>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        Verificada el <?= date('d/m/Y H:i', strtotime((string) $est['foto_verificada_en'])) ?>
                                        <?= !empty($est['verificador_nombre']) ? ' por ' . esc($est['verificador_nombre']) : '' ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <form action="<?= base_url("admin/estudiantes/foto-verificada/{$idEst}") ?>" method="post">
                                <?= csrf_field() ?>
                                <button type="submit" id="btnToggleFotoVerificada"
                                        class="btn btn-sm w-100 fw-semibold btn-mobile-touch <?= $fotoVerificada ? 'btn-outline-secondary' : 'btn-success' ?>"
                                        <?= !$tieneFoto && !$fotoVerificada ? 'disabled' : '' ?>>
                                    <i class="bi <?= $fotoVerificada ? 'bi-unlock' : 'bi-patch-check-fill' ?> me-1"></i>
                                    <?= $fotoVerificada ? 'Quitar verificación (permitir cambio)' : 'Marcar foto como verificada' ?>
                                </button>
                            </form>
                        </div>

                        <a href="<?= base_url("admin/estudiantes/carnet/{$idEst}") ?>" class="btn btn-outline-primary btn-sm w-100 fw-semibold btn-mobile-touch">
                            <i class="bi bi-printer me-1"></i>Abrir vista imprimible del carné CR80
                        </a>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'academico'): ?>
        <!-- TAB 3: ACADÉMICO Y APODERADO -->
        <div class="card border-0 shadow-sm">
            <form action="<?= base_url("admin/estudiantes/actualizar/{$idEst}") ?>" method="post" class="card-body p-3 p-md-4">
                <?= csrf_field() ?>
                <input type="hidden" name="seccion" value="academico">

                <h5 class="h6 fw-bold mb-3">Procedencia Académica</h5>
                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold">Colegio de procedencia</label>
                        <input type="text" name="colegio_procedencia" class="form-control" maxlength="160"
                               value="<?= esc(old('colegio_procedencia', $est['colegio_procedencia'] ?? '')) ?>">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold">Tipo</label>
                        <select name="tipo_colegio" class="form-select">
                            <option value="">--</option>
                            <option value="Nacional" <?= old('tipo_colegio', $est['tipo_colegio'] ?? '') === 'Nacional' ? 'selected' : '' ?>>Nacional</option>
                            <option value="Particular" <?= old('tipo_colegio', $est['tipo_colegio'] ?? '') === 'Particular' ? 'selected' : '' ?>>Particular</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold">Año egreso</label>
                        <input type="number" name="anio_egreso" class="form-control tnum" min="1970" max="<?= (int) date('Y') + 1 ?>"
                               value="<?= esc(old('anio_egreso', $est['anio_egreso'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold">Preparación previa</label>
                        <select name="veces_preparacion" class="form-select">
                            <option value="">-- Sin especificar --</option>
                            <?php foreach ($vecesOpciones as $vo): ?>
                                <option value="<?= esc($vo) ?>" <?= old('veces_preparacion', $est['veces_preparacion'] ?? '') === $vo ? 'selected' : '' ?>><?= esc($vo) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <h5 class="h6 fw-bold mb-3 pt-3 border-top">Datos del Apoderado / Contacto de Emergencia</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold">Documento apoderado</label>
                        <input type="text" name="apoderado_dni" class="form-control tnum text-uppercase" maxlength="15"
                               value="<?= esc(old('apoderado_dni', $est['apoderado_dni'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold">Apellidos del apoderado</label>
                        <input type="text" name="apoderado_apellidos" class="form-control" maxlength="120"
                               value="<?= esc(old('apoderado_apellidos', $est['apoderado_apellidos'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold">Nombres del apoderado</label>
                        <input type="text" name="apoderado_nombres" class="form-control" maxlength="120"
                               value="<?= esc(old('apoderado_nombres', $est['apoderado_nombres'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold">Teléfono apoderado</label>
                        <input type="tel" name="apoderado_telefono" class="form-control tnum" maxlength="30"
                               value="<?= esc(old('apoderado_telefono', $est['apoderado_telefono'] ?? '')) ?>">
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold">Correo apoderado</label>
                        <input type="email" name="apoderado_correo" class="form-control" maxlength="190"
                               value="<?= esc(old('apoderado_correo', $est['apoderado_correo'] ?? '')) ?>">
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 btn-mobile-touch">
                        <i class="bi bi-check2 me-1"></i>Guardar académico y apoderado
                    </button>
                </div>
            </form>
        </div>

    <?php else: ?>
        <!-- TAB 4: DISCAPACIDAD Y CONADIS -->
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <form action="<?= base_url("admin/estudiantes/actualizar/{$idEst}") ?>" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="seccion" value="discapacidad">
                    <h5 class="h6 fw-bold mb-3">Discapacidad y Carné CONADIS</h5>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="tiene_discapacidad" id="admTieneDisc" value="1"
                               <?= !empty($est['tiene_discapacidad']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold" for="admTieneDisc">Estudiante declara condición de discapacidad</label>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-5">
                            <label for="admConadisNum" class="form-label small fw-semibold">N° Carné CONADIS</label>
                            <input type="text" name="carnet_conadis_numero" id="admConadisNum" class="form-control tnum text-uppercase" maxlength="40"
                                   value="<?= esc(old('carnet_conadis_numero', $est['carnet_conadis_numero'] ?? '')) ?>">
                        </div>
                        <div class="col-12 col-md-7">
                            <label for="admConadisArchivo" class="form-label small fw-semibold">Subir / reemplazar archivo CONADIS (JPG, PNG, WEBP, PDF · máx. 5 MB)</label>
                            <input type="file" name="conadis_archivo" id="admConadisArchivo" class="form-control"
                                   accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                        </div>
                    </div>

                    <?php if ($tieneConadis): ?>
                        <div class="p-3 rounded border surface-2 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <div class="small">
                                <i class="bi bi-file-earmark-medical text-primary me-1"></i>
                                <strong>Documento CONADIS registrado en almacenamiento privado.</strong>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="<?= esc($urlConadis) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary fw-semibold">
                                    <i class="bi bi-eye me-1"></i>Ver archivo
                                </a>
                                <a href="<?= esc($urlConadis . '?descargar=1') ?>" class="btn btn-sm btn-outline-secondary fw-semibold">
                                    <i class="bi bi-download me-1"></i>Descargar
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary btn-sm fw-semibold px-4 btn-mobile-touch">
                            <i class="bi bi-check2 me-1"></i>Guardar CONADIS
                        </button>
                    </div>
                </form>

                <?php if ($tieneConadis): ?>
                    <form action="<?= base_url("admin/estudiantes/eliminar-conadis/{$idEst}") ?>" method="post" class="mt-3 pt-3 border-top"
                          onsubmit="return confirm('¿Eliminar el documento CONADIS adjunto del perfil?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                            <i class="bi bi-trash me-1"></i>Eliminar archivo CONADIS
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Preview 3:4 en vivo y recorte centrado opcional en Canvas 600x800 antes de subir
function prepararRecorte34(inputId, imgId, phId, chkId, formId) {
    const input = document.getElementById(inputId);
    const img   = document.getElementById(imgId);
    const ph    = document.getElementById(phId);
    const chk   = document.getElementById(chkId);
    const form  = document.getElementById(formId);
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
                const targetW = 600;
                const targetH = 800;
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
                        dt.items.add(new File([blob], `foto_3x4.${extOut}`, { type: mimeOut }));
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
}

document.addEventListener('DOMContentLoaded', () => {
    prepararRecorte34('inputFotoAdmin', 'imgFotoAdmin', 'phFotoAdmin', 'chkRecortarFotoAdmin', 'formSubirFotoAdmin');
});
</script>
</body>
</html>
