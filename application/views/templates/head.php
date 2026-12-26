<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= esc_k($judul ?? 'Layanan hibah') ?> · Biro Kesra Kalbar</title>
<link rel="icon" href="<?=base_url('assets/img/logo.png')?>">
<link rel="preload" href="<?=base_url('assets/inter.woff2')?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?=base_url('assets/kesra.css')?>">
<script defer src="<?=base_url('assets/kesra.js')?>"></script>
<?php if (isset($gis_siapan)): ?>
<link rel="stylesheet" href="<?=base_url('assets/leaflet/leaflet.css')?>">
<link rel="stylesheet" href="<?=base_url('assets/select2.min.css')?>">
<link rel="stylesheet" href="<?=base_url('assets/gis.css?v=kalbar1')?>">
<?php if ($gis_siapan): ?>
<script defer src="<?=base_url('assets/jquery.min.js')?>"></script>
<script defer src="<?=base_url('assets/select2.min.js')?>"></script>
<script defer src="<?=base_url('assets/leaflet/leaflet.js')?>"></script>
<script defer src="<?=base_url('assets/gis.js?v=kalbar1')?>"></script>
<?php endif; endif ?>
</head>
