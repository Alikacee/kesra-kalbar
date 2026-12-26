<?php
$this->load->view('templates/header');
$path = 'pengajuan';
$groups = ['rumah_ibadah'=>$pengajuan_rumah_ibadah,'lembaga_keagamaan'=>$pengajuan_lembaga];
?>
<header class="between title"><div><h1>Pengajuan hibah</h1><p>Kelola proposal masuk dan periksa kelengkapan berkas.</p></div>
<a class="btn" href="<?=tautan('pengajuan/tambah',['kategori'=>$filters['kategori']])?>"><?=ikon('plus')?> Tambah pengajuan</a></header>
<?php require __DIR__.'/listing.php'; $this->load->view('templates/footer') ?>
