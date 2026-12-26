<?php
$this->load->view('templates/head');
$docs = require __DIR__.'/dokumen.php';
$labels = ['Rumah ibadah','Lembaga / ormas keagamaan','Lembaga nirlaba dan sosial','Pendidikan · Kegiatan','Pendidikan · Prasarana','Pemerintah, BUMN & parpol'];
$icons = ['landmark','users','heart-handshake','graduation-cap','book-open','building-2'];
$logged = $this->session->userdata('is_logged_in');
?>
<body>
<header class="wrap between publicnav">
<?php $this->load->view('templates/brand') ?>
<nav><a href="#syarat">Persyaratan hibah</a><a href="#kantor">Lokasi kantor</a>
<?php if ($logged): ?><a class="btn" href="<?=site_url('dashboard')?>">Dashboard <?=ikon('arrow-right')?></a>
<a href="<?=site_url('auth/logout')?>" onclick="return confirm('Keluar dari akun?')" aria-label="Keluar"><?=ikon('log-out')?></a>
<?php else: ?><a class="btn" id="login-open" href="<?=site_url('auth')?>"><?=ikon('log-in')?> Masuk petugas</a><?php endif ?>
</nav></header>
<main>
<section class="hero">
<div><p class="eyebrow">Bagian Bina Mental Spiritual</p>
<h1>Persyaratan proposal<br>bantuan hibah</h1>
<p>Pilih kategori pemohon untuk melihat dokumen yang perlu Anda siapkan sebelum mengajukan proposal.</p>
<a href="#syarat"><?=ikon('book-open')?> Pergub Kalimantan Barat No. 26 Tahun 2024</a></div>
<div class="photo" role="img" aria-label="Kantor Gubernur Kalimantan Barat"></div>
</section>
<div class="wrap requirements" id="syarat">
<nav aria-label="Kategori pemohon"><h2>Kategori pemohon</h2>
<button data-cat="all"><?=ikon('files')?> Semua kategori</button>
<?php foreach($labels as $i=>$label): ?><button data-cat="<?=$i?>"><?=ikon($icons[$i])?> <?=$label?></button><?php endforeach ?>
</nav>
<div id="documents" aria-live="polite">
<?php foreach ($docs as $i=>$list): ?>
<article data-doc="<?=$i?>">
<div class="between"><h2><?=$labels[$i]?></h2><b><?=count($list)?> dokumen</b></div>
<?php if ($i===5): ?><p>Pemerintah pusat dan daerah, BUMN, BUMD serta partai politik.</p><?php endif ?>
<ol><?php foreach ($list as $j=>$item): ?><li><?php if ($j===2): ?><span class="eyebrow">Lampiran proposal</span><?php endif ?><div><?=esc_k($item)?></div></li><?php endforeach ?></ol>
<?php if ($i===5): ?><div class="notice"><h3>Evaluasi nilai manfaat proposal</h3><p>Manfaat bagi pemerintahan, pembangunan daerah Kalbar, dan partisipasi masyarakat.</p>4 · Sangat bermanfaat &nbsp; 3 · Bermanfaat &nbsp; 2 · Kurang bermanfaat &nbsp; 1 · Tidak bermanfaat</div><?php endif ?>
</article>
<?php endforeach ?>
</div></div></main>
<footer id="kantor"><div class="wrap between"><div><h3>Kantor Gubernur Kalimantan Barat</h3>Jl. Jenderal Ahmad Yani No. 1, Akcaya, Pontianak Selatan, Kota Pontianak 78124</div>
<a class="btn alt" href="https://www.google.com/maps?q=-0.061389,109.352778" rel="noopener" target="_blank"><?=ikon('map-pin')?> Buka di Google Maps</a></div></footer>
<?php if (!$logged): ?>
<dialog id="login" aria-labelledby="login-title" <?=$this->session->flashdata('error')?'data-error':''?>>
<button class="iconbtn" data-close aria-label="Tutup"><?=ikon('x')?></button>
<?php $this->load->view('auth/fields') ?>
</dialog>
<?php endif ?>
</body></html>
