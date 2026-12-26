<?php
$archive = $path === 'pengajuan/log';
$export = $path === 'pengajuan/ekstrak';
$query = array_intersect_key($filters,array_flip(['kategori','bulan','tahun','bank','asal_surat','kelengkapan','sort_tgl']));
if ($archive) {
    unset($query['kelengkapan']);
    $query['status']=$filter_status;
}
$cat = $query['kategori'] ?: ($export ? '' : 'rumah_ibadah');
$query['kategori']=$cat;
$reset = $export ? [] : array_intersect_key($query,array_flip(['kategori','status']));
$choices = kategori_k();
$select = static function($key,$label,$options,$empty) use ($query) { ?>
<label><span><?=esc_k($label)?></span><select name="<?=$key?>">
<?php if($empty): ?><option value=""><?=$empty?></option><?php endif ?>
<?php foreach($options as $value=>$name): ?>
<option value="<?=esc_k($value)?>" <?=(string)$value===(string)$query[$key]?'selected':''?>><?=esc_k($name)?></option>
<?php endforeach ?>
</select></label>
<?php };
$months=[];
foreach(bulan_k() as $num=>$name) $months[sprintf('%02d',$num)]=$name;
$years = $daftar_tahun ?: range((int)date('Y'),2020);
if ($query['tahun'] && !in_array($query['tahun'],$years)) $years[]=$query['tahun'];
?>
<section class="panel">
<?php if(!$export): ?>
<div class="between bar">
<nav class="tabs"><?php foreach($choices as $key=>$name): ?>
<a <?=$cat===$key?'aria-current="page"':''?> href="<?=tautan($path,['kategori'=>$key]+$query)?>"><?=$name?> <small><?=count($groups[$key])?></small></a>
<?php endforeach ?></nav>
<?php if($archive): ?>
<nav class="tabs"><?php foreach([''=>'Semua','ditolak'=>'Ditolak','dihapus'=>'Dihapus'] as $key=>$name): ?>
<a <?=$filter_status===$key?'aria-current="page"':''?> href="<?=tautan($path,['status'=>$key]+$query)?>"><?=$name?></a>
<?php endforeach ?></nav>
<?php else: ?><a href="<?=tautan($path,['kelengkapan'=>'belum_lengkap']+$query)?>">Lihat yang belum lengkap <?=ikon('arrow-right')?></a><?php endif ?>
</div>
<?php endif ?>
<form method="get" action="<?=site_url($path)?>" class="filters <?=$export?'export':''?>">
<?php if($export): $select('kategori','Kategori',$choices,'Semua kategori'); else: ?>
<input type="hidden" name="kategori" value="<?=$cat?>">
<input type="hidden" name="sort_tgl" value="<?=$query['sort_tgl']?>">
<?php endif ?>
<?php if($archive): ?><input type="hidden" name="status" value="<?=esc_k($filter_status)?>"><?php endif ?>
<label class="search"><span>Asal proposal</span><input type="search" name="asal_surat" placeholder="Cari asal proposal" value="<?=esc_k($query['asal_surat'])?>"></label>
<?php
$select('tahun','Tahun terima',array_combine($years,$years),'Semua tahun');
$select('bulan','Bulan terima',$months,'Semua bulan');
if(!$archive) $select('kelengkapan','Kelengkapan',['lengkap'=>'Lengkap','belum_lengkap'=>'Belum lengkap'],'Semua status');
?>
<label><span>Bank</span><input name="bank" placeholder="Semua bank" value="<?=esc_k($query['bank'])?>"></label>
<?php if($export) $select('sort_tgl','Urutan terima',['asc'=>'Terlama dahulu','desc'=>'Terbaru dahulu'],null); ?>
<div class="actions"><button class="btn <?=!$export?'alt':''?>"><?=ikon('list-filter')?> Terapkan</button>
<a href="<?=tautan($path,$reset)?>">Atur ulang</a></div>
</form>
<?php
$rows = $cat ? $groups[$cat] : array_merge(...array_values($groups));
if (!$cat) {
    $dir = $query['sort_tgl']==='desc' ? -1 : 1;
    usort($rows,static function($a,$b) use ($dir){
        return $dir*([$a->tanggal_terima,$a->id]<=>[$b->tanggal_terima,$b->id]);
    });
}
if($export): ?><div class="between bar"><h2>Pratinjau data</h2><span><?=count($rows)?> pengajuan</span></div><?php endif ?>
<?php require __DIR__.'/table.php' ?>
</section>
