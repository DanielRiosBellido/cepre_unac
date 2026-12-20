<?php
/**
 * Partial compartido del Carné Institucional CR80 Vertical (54mm x 85.6mm).
 * Variables esperadas:
 *   - array $carnet
 *   - bool  $mostrar_corte (true en modo lote A4 para líneas punteadas de corte)
 */
$mostrarCorte = (bool) ($mostrar_corte ?? false);
$logoSrc      = is_file(FCPATH . 'assets/img/logo-cepre.png')
    ? base_url('assets/img/logo-cepre.png')
    : base_url('assets/img/favicon.svg');
$tieneFoto    = !empty($carnet['foto_url']);
$nombreUpper  = mb_strtoupper(trim((string) ($carnet['apellidos'] ?? '')), 'UTF-8');
$nombresUpper = mb_strtoupper(trim((string) ($carnet['nombres'] ?? '')), 'UTF-8');
?>
<div class="carnet-par <?= $mostrarCorte ? 'carnet-par-lote' : '' ?>" data-carnet-codigo="<?= esc($carnet['codigo_usuario']) ?>">
    <!-- ANVERSO CR80 (54mm x 85.6mm) -->
    <article class="cr80-card cr80-front <?= $mostrarCorte ? 'cr80-cutline' : '' ?>" aria-label="Anverso carné <?= esc($carnet['codigo_usuario']) ?>">
        <header class="cr80-header">
            <img src="<?= esc($logoSrc) ?>" alt="CEPRE-UNAC" class="cr80-logo">
            <div class="cr80-header-txt">
                <div class="cr80-uni">UNIVERSIDAD NACIONAL DEL CALLAO</div>
                <div class="cr80-brand">CEPRE-UNAC</div>
            </div>
        </header>

        <div class="cr80-ciclo-bar">
            <?= esc($carnet['ciclo_nombre']) ?>
        </div>

        <div class="cr80-body">
            <div class="cr80-foto-box <?= $tieneFoto ? '' : 'cr80-foto-vacia' ?>">
                <?php if ($tieneFoto): ?>
                    <img src="<?= esc($carnet['foto_url']) ?>" alt="Foto <?= esc($carnet['codigo_usuario']) ?>">
                <?php else: ?>
                    <span>SIN FOTO<br>3:4</span>
                <?php endif; ?>
            </div>

            <div class="cr80-identidad">
                <div class="cr80-apellidos"><?= esc($nombreUpper) ?></div>
                <div class="cr80-nombres"><?= esc($nombresUpper) ?></div>
                <div class="cr80-codigo tnum"><?= esc($carnet['codigo_usuario']) ?></div>
                <div class="cr80-doc tnum"><?= esc($carnet['tipo_documento'] . ': ' . $carnet['dni']) ?></div>
            </div>

            <div class="cr80-meta-grid">
                <div><span>Sede</span><strong><?= esc($carnet['sede_nombre']) ?></strong></div>
                <div><span>Grupo</span><strong><?= esc($carnet['grupo_nombre']) ?></strong></div>
                <div><span>Sección</span><strong><?= esc($carnet['salon_label']) ?></strong></div>
                <div><span>Turno / Mod.</span><strong><?= esc($carnet['turno'] . ' · ' . $carnet['modalidad']) ?></strong></div>
            </div>
        </div>

        <footer class="cr80-barcode-wrap">
            <div class="cr80-barcode-svg">
                <?= $carnet['barcode_svg'] ?>
            </div>
        </footer>
    </article>

    <!-- REVERSO CR80 (54mm x 85.6mm) -->
    <article class="cr80-card cr80-back <?= $mostrarCorte ? 'cr80-cutline' : '' ?>" aria-label="Reverso carné <?= esc($carnet['codigo_usuario']) ?>">
        <header class="cr80-back-header">
            <img src="<?= esc($logoSrc) ?>" alt="CEPRE-UNAC" class="cr80-logo-sm">
            <span>CARNÉ DE ESTUDIANTE · CEPRE-UNAC</span>
        </header>

        <div class="cr80-back-body">
            <div class="cr80-section-title">NORMAS DE INGRESO PRESENCIAL</div>
            <ul class="cr80-normas">
                <li>Este carné es personal e intransferible y acredita tu condición de estudiante del ciclo vigente.</li>
                <li>Preséntalo al ingreso de la sede junto con tu documento de identidad cuando sea requerido.</li>
                <li>En caso de pérdida o deterioro, repórtalo inmediatamente en secretaría CEPRE-UNAC.</li>
            </ul>

            <div class="cr80-emergencia">
                <div class="cr80-section-title">CONTACTO DE EMERGENCIA</div>
                <?php if (!empty($carnet['apoderado_nombre']) || !empty($carnet['apoderado_telefono'])): ?>
                    <div class="cr80-em-nombre"><?= esc($carnet['apoderado_nombre'] ?: 'Apoderado registrado') ?></div>
                    <div class="cr80-em-tel tnum">Tel: <?= esc($carnet['apoderado_telefono'] ?: 'No registrado') ?></div>
                <?php else: ?>
                    <div class="cr80-em-tel">No registrado en el perfil del estudiante.</div>
                <?php endif; ?>
            </div>

            <div class="cr80-back-footer">
                <div class="cr80-emision tnum">Emisión: <?= esc($carnet['fecha_emision']) ?></div>
                <div class="cr80-dir">Av. Juan Pablo II N° 310 — Bellavista, Callao</div>
            </div>
        </div>
    </article>
</div>
