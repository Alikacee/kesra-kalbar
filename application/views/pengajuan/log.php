<?php
$this->load->view('templates/header');
$path = 'pengajuan/log';
$groups = ['rumah_ibadah'=>$logs_rumah_ibadah,'lembaga_keagamaan'=>$logs_lembaga];
?>
<header class="between title"><div><h1>Riwayat arsip</h1><p>Telusuri proposal yang ditolak atau dihapus.</p></div>
<a class="btn alt" href="<?=site_url('pengajuan')?>"><?=ikon('arrow-left')?> Kembali ke pengajuan</a></header>
<?php foreach(['success','error'] as $type): if($message=$this->session->flashdata($type)): ?>
<p role="status" class="notice <?=$type?>"><?=esc_k($message)?></p>
<?php endif; endforeach; require __DIR__.'/stats.php'; require __DIR__.'/listing.php'; $this->load->view('templates/footer') ?>
