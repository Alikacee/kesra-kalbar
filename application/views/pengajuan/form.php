<?php
$this->load->view('templates/header');
$row = $row ?? null;
$editing = isset($row);
$id = $editing ? (int)$row->id : 0;
$cat = $row->kategori ?? $kategori_default ?? 'rumah_ibadah';
$back = esc_k($url_kembali ?? site_url('pengajuan'));
$url = $editing ? site_url('pengajuan/update/'.$id).(!empty($filter_query)?'?'.$filter_query:'') : site_url('pengajuan/simpan');
$value = static function($name,$default='') use ($row) {return esc_k($row->$name ?? $default);};
?>
<header class="between title">
<div><h1><?=$editing?'Edit':'Tambah'?> pengajuan</h1>
<p><?=$editing ? $value('nomor_surat').' · '.$value('asal_surat') : 'Catat informasi surat masuk dan tandai dokumen yang sudah diterima.'?></p></div>
<a class="btn alt" href="<?=$back?>"><?=ikon('arrow-left')?> Kembali ke pengajuan</a></header>
<form id="proposal" method="post" action="<?=esc_k($url)?>" data-id="<?=$id?>" data-check="<?=site_url('pengajuan/cek_duplikat')?>">
<div class="columns">
<section class="panel stack">
<h2>Informasi proposal</h2>
<label>Kategori pemohon<select name="kategori" required>
<?php foreach (kategori_k() as $key=>$label): ?><option value="<?=$key?>" <?=$key===$cat?'selected':''?>><?=$label?></option><?php endforeach ?>
</select></label>
<div class="two">
<label>Tanggal terima<input type="date" name="tanggal_terima" required value="<?=$value('tanggal_terima',date('Y-m-d'))?>"></label>
<label>Tanggal proposal<input type="date" name="tanggal_proposal" required value="<?=$value('tanggal_proposal',$editing?'':date('Y-m-d'))?>"></label>
</div>
<?php if ($gis_siapan): ?>
<div id="masjid-lookup">
<label for="masjid">Masjid Kota Pontianak <small>Opsional untuk pengajuan rumah ibadah</small></label>
<select id="masjid"><option></option></select></div>
<?php endif ?>
<label>Asal proposal<input name="asal_surat" placeholder="Nama rumah ibadah atau lembaga" required value="<?=$value('asal_surat')?>"></label>
<label>Alamat<textarea rows="2" name="alamat" placeholder="Jalan, kecamatan dan kabupaten/kota" required><?=$value('alamat')?></textarea></label>
<?php if ($gis_siapan): ?>
<div id="lokasi-proposal" hidden>
<?php $this->load->view('gis/coordinates') ?>
<small>Opsional untuk masjid di Kota Pontianak. Koordinat yang diisi akan memperbarui lokasi masjid pada dashboard.</small>
</div>
<?php endif ?>
<div class="two">
<label>Kontak pengurus<input name="kontak_pengurus" value="<?=$value('kontak_pengurus')?>" placeholder="Nomor telepon"></label>
<label>Nomor proposal<input name="nomor_surat" value="<?=$value('nomor_surat')?>" required placeholder="Nomor surat pemohon"></label>
</div>
<label>Perihal<input name="perihal" value="<?=$value('perihal','Permohonan Bantuan Hibah')?>" required></label>
<div class="two">
<label>Nama bank<input name="bank" value="<?=$value('bank')?>" placeholder="Masukkan nama bank"></label>
<label>Nilai RAB (Rp)
<?php if($editing): ?><input type="number" name="rab" step="0.01" value="<?=$value('rab','0.00')?>">
<?php else: ?><input id="rabDisplayInput" inputmode="decimal" autocomplete="off" placeholder="0,00"><input type="hidden" name="rab" id="rabRawInput"><?php endif ?>
</label></div>
</section>
<section class="panel stack checks">
<h2>Kelengkapan berkas</h2>
<div class="between"><output id="progress"></output><button class="link" id="all" type="button">Centang semua</button></div>
<progress value="0" max="1"></progress>
<?php foreach(kategori_k() as $key=>$label): ?>
<fieldset data-kind="<?=$key?>" <?=$key===$cat?'':'disabled hidden'?>>
<?php foreach(dokumen_k($key) as $name=>$text): ?>
<?php if($name==='sk_pengurus_panitia'): ?><hr><p class="eyebrow">Lampiran proposal</p><?php endif ?>
<label><input type="checkbox" name="<?=$name?>" value="1" <?=!empty($row->$name)?'checked':''?>><?=$text?></label>
<?php endforeach ?>
</fieldset>
<?php endforeach ?>
<hr><p>Berkas yang belum lengkap tetap bisa disimpan dan diperbarui nanti.</p>
</section></div>
<div class="between submitbar"><p>Periksa kembali data proposal sebelum menyimpan.</p>
<div class="actions"><a class="btn alt" href="<?=$back?>">Batal</a><button type="submit" class="btn"><?=ikon('check')?> <?=$editing?'Simpan perubahan':'Simpan pengajuan'?></button></div></div>
</form>
<dialog id="duplicate">
<?=ikon('triangle-alert')?><h2>Pengajuan serupa ditemukan</h2>
<div id="matches"></div><p>Simpan hanya jika proposal ini berbeda.</p>
<div class="actions"><button class="btn alt" data-close>Periksa kembali</button><button class="btn" id="proceed">Tetap simpan</button></div>
</dialog>
<?php if(!$editing): ?><script defer src="<?=base_url('assets/rupiah.js')?>"></script><?php endif ?>
<?php $this->load->view('templates/footer') ?>
