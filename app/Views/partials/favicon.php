<?php
$tieneLogoPng       = is_file(FCPATH . 'assets/img/logo-cepre.png');
$tieneAppleTouchPng = is_file(FCPATH . 'assets/img/apple-touch-icon.png');
?>
<?php if ($tieneLogoPng): ?>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-cepre.png') ?>">
    <link rel="apple-touch-icon" href="<?= base_url('assets/img/logo-cepre.png') ?>">
<?php else: ?>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/favicon.svg') ?>">
    <link rel="shortcut icon" href="<?= base_url('assets/img/favicon.svg') ?>">
    <?php if ($tieneAppleTouchPng): ?>
        <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/img/apple-touch-icon.png') ?>">
    <?php endif; ?>
<?php endif; ?>
    <meta name="theme-color" content="#0071E3">
