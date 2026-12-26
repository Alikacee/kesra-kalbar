<?php $this->load->view('templates/header') ?>
<header class="between title"><div><h1>Tambah data GIS</h1><p>Daftarkan titik masjid untuk ditampilkan di peta dashboard.</p></div>
<a class="btn alt" href="<?=site_url('dashboard')?>"><?=ikon('arrow-left')?> Kembali ke dashboard</a></header>
<?php if (!$gis_siapan): ?>
<p class="notice">Impor GIS-Pontianak.sql pada database Kesra untuk mengaktifkan fitur ini.</p>
<?php else: ?>
<div class="gis-columns">
<form id="gis-form" class="panel stack" method="post" action="<?=site_url('gis/simpan')?>">
<h2>Lokasi masjid</h2>
<div><label for="masjid">Nama masjid</label>
<select name="masjid_id" id="masjid" required><option></option></select></div>
<p id="gis-address" class="notice" aria-live="polite">Cari nama masjid atau alamatnya di daftar pengajuan Pontianak.</p>
<?php $this->load->view('gis/coordinates') ?>
<p>Isi koordinat atau klik peta untuk menempatkan pin. Geser pin untuk memperbaiki posisi.</p>
<hr><div class="actions"><a class="btn alt" href="<?=site_url('dashboard')?>">Batal</a>
<button class="btn" type="submit" disabled><?=ikon('check')?> <span>Simpan lokasi</span></button></div>
</form>
<section class="panel geo">
<div class="between bar"><h2>Pratinjau lokasi</h2></div>
<?php $this->load->view('gis/map') ?>
<div class="bar actions"><?=ikon("map-pin")?><div><b id="district-name">Kota Pontianak</b><small>Kalimantan Barat</small></div></div>
</section>
</div>
<?php endif; $this->load->view('templates/footer') ?>
