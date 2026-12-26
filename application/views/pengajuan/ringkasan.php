<?php $this->load->view('templates/header'); ?>
<header class="between title"><div><h1>Dashboard</h1><p>Ringkasan hibah dan sebaran masjid di Kalimantan Barat.</p></div>
<a class="btn" href="<?=site_url('pengajuan/tambah')?>"><?=ikon('plus')?> Tambah pengajuan</a></header>
<?php require __DIR__.'/stats.php' ?>
<?php $this->load->view('gis/dashboard') ?>
<section class="panel">
<div class="between bar"><h2>Pengajuan terbaru</h2><a href="<?=site_url('pengajuan')?>">Lihat semua <?=ikon('arrow-right')?></a></div>
<?php $rows=$terbaru; $summary=true; require __DIR__.'/table.php'; ?>
</section>
<?php $this->load->view('templates/footer') ?>
