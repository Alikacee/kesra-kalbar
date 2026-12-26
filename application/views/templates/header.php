<?php
$this->load->view('templates/head');
$nama = trim((string)$this->session->userdata('nama_lengkap')) ?: 'Petugas';
$active = in_array($halaman_aktif,['tambah','edit']) ? 'dashboard' : $halaman_aktif;
$menu = [
 'ringkasan'=>['dashboard','layout-dashboard','Dashboard'],
 'dashboard'=>['pengajuan','clipboard-list','Pengajuan'],
 'log'=>['pengajuan/log','history','Riwayat arsip'],
 'ekstrak'=>['pengajuan/ekstrak','file-down','Ekspor data'],
 'gis'=>['gis','map-pin','Tambah data GIS']
];
?>
<body class="admin">
<header class="mobile"><button type="button" class="iconbtn" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false" id="toggle"><?=ikon('menu')?></button> Biro Kesra</header>
<button hidden id="shade" aria-label="Tutup navigasi"></button>
<aside id="sidebar">
<?php $this->load->view('templates/brand') ?>
<nav aria-label="Menu utama"><p class="eyebrow">Menu utama</p>
<?php foreach ($menu as $key=>[$url,$icon,$label]): ?>
<a href="<?=site_url($url)?>" <?=$key===$active?'aria-current="page"':''?>><?=ikon($icon).$label?></a>
<?php endforeach ?>
<hr><a href="<?=site_url('landing')?>"><?=ikon('book-open')?> Persyaratan hibah <?=ikon('arrow-up-right')?></a>
</nav>
<div class="profile"><span class="avatar"><?=esc_k(mb_strtoupper(mb_substr($nama,0,1)))?></span>
<div><b><?=esc_k($nama)?></b><small>Petugas Kesra</small></div>
<button type="button" class="iconbtn" data-action="<?=site_url('auth/logout')?>" data-confirm="Keluar" aria-label="Keluar"><?=ikon('log-out')?></button></div>
</aside>
<main class="workspace">
<?php if ($pesan = $this->session->flashdata('pesan_aksi')): ?>
<p class="notice <?=$this->session->flashdata('pesan_tipe')==='error'?'error':''?>" role="status"><?=esc_k($pesan)?></p>
<?php endif ?>
