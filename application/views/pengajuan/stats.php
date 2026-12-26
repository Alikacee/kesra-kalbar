<?php
$archive = isset($log_stats);
$metrics = $archive ? [
 ['Total arsip',$log_stats['total_log'],'history',''],
 ['Ditolak',$log_stats['ditolak'],'circle-x','?status=ditolak'],
 ['Dihapus',$log_stats['dihapus'],'trash-2','?status=dihapus']
] : [
 ['Total pengajuan',$stats['total_surat'],'inbox',''],
 ['Berkas lengkap',$stats['berkas_lengkap'],'circle-check','?kelengkapan=lengkap'],
 ['Belum lengkap',$stats['belum_lengkap'],'clock-3','?kelengkapan=belum_lengkap']
];
?>
<section class="stats" aria-label="Statistik">
<?php foreach ($metrics as $idx=>[$label,$number,$icon,$suffix]): ?>
<a href="<?=site_url($archive?'pengajuan/log':'pengajuan').$suffix?>">
<span class="avatar"><?=ikon($icon)?></span><div><?=$label?><strong><?=$number?></strong></div>
<?php if($idx && $metrics[0][1]): ?><b><?=round(100*$number/$metrics[0][1])?>%</b><?php endif ?>
</a>
<?php endforeach ?>
</section>
