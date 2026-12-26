<?php if (!$gis_siapan): ?>
<p class="notice">Untuk mengaktifkan peta, impor GIS-Pontianak.sql pada database Kesra.</p>
<?php return; endif; ?>
<?php $this->load->view('gis/data'); ?>
<section class="panel geo">
<div class="between bar"><div><h2>Sebaran masjid</h2><p>Pilih wilayah untuk melihat jumlah dan lokasi masjid. Data tersedia untuk Kota Pontianak.</p></div>
<div class="actions"><b><?=count($masjid)?> masjid &nbsp; / &nbsp; 14 wilayah</b>
<a class="btn alt" href="<?=site_url('gis')?>"><?=ikon('map-pin')?> Tambah data GIS</a></div></div>
<div class="geogrid">
<?php $this->load->view('gis/map') ?>
<div class="geolist">
<div class="between"><b>Kabupaten / Kota</b><small>Masjid</small></div>
<div id="districts"></div>
</div>
</div>
</section>
<dialog id="region-detail" aria-labelledby="region-name">
<div class="between"><div><h2 id="region-name"></h2><b id="region-count"></b></div>
<button type="button" class="iconbtn" data-close aria-label="Tutup">×</button></div>
<div class="geomap" id="detail-map" aria-label="Peta lokasi masjid"></div>
<div class="between"><small id="map-summary"></small><button class="btn alt" data-close>Tutup</button></div>
<div id="places"></div>
<small>Batas indikatif · BPS / HDX 2020</small>
</dialog>
