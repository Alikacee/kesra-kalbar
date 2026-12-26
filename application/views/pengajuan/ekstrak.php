<?php
$this->load->view('templates/header');
$path = 'pengajuan/ekstrak';
$groups = ['rumah_ibadah'=>$pengajuan_rumah_ibadah,'lembaga_keagamaan'=>$pengajuan_lembaga];
?>
<header class="between title"><div><h1>Ekspor data</h1><p>Terapkan filter sebelum mengunduh laporan.</p></div>
<div class="actions"><a class="btn alt" target="_blank" rel="noopener" href="<?=tautan('pengajuan/download_pdf',array_diff_key($filters,array_flip(['bulan_tahun','sort_tgl_efektif'])))?>"><?=ikon('file-down')?> Unduh PDF F4</a>
<a class="btn" href="<?=tautan('pengajuan/download_excel',array_diff_key($filters,array_flip(['bulan_tahun','sort_tgl_efektif'])))?>"><?=ikon('download')?> Unduh Excel</a></div></header>
<?php require __DIR__.'/listing.php'; $this->load->view('templates/footer') ?>
