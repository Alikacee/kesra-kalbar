<?php
$summary = $summary ?? false;
$archive = $archive ?? false;
$export = $export ?? false;
$query = $query ?? [];
$limit=10;
$total=count($rows);
$pages=max(1,(int)ceil($total/$limit));
$page=min($pages,max(1,(int)$this->input->get('halaman')));
$start=($page-1)*$limit;
$sort=($query['sort_tgl']??'')==='desc';
if (!$total): ?>
<div class="empty"><?=ikon('search')?><h2>Belum ada data</h2>
<?php if(!$summary): ?><p>Coba kata kunci lain atau atur ulang filter.</p><a class="btn alt" href="<?=tautan($path,$reset)?>">Atur ulang filter</a><?php endif ?></div>
<?php else: ?>
<div class="tablewrap"><table>
<thead><tr><th>Asal proposal</th>
<?php if($archive): ?><th>Waktu arsip</th><?php endif ?>
<th><?php if($summary): ?>Tanggal terima<?php else: ?><a href="<?=tautan($path,['sort_tgl'=>$sort?'asc':'desc']+$query)?>">Tgl. terima <?=ikon($sort?'arrow-down':'arrow-up')?></a><?php endif ?></th>
<?php if($archive): ?><th>Status</th><th>Alasan</th><?php else: ?><th>Bank</th><th>Nilai RAB</th><th>Kelengkapan</th><?php endif ?>
<th aria-label="Aksi"></th></tr></thead>
<?php foreach(array_slice($rows,$start,$limit) as $p):
$id=(int)$p->id;
$category=$p->kategori==='lembaga_keagamaan'?'lembaga_keagamaan':'rumah_ibadah';
$args=['kategori'=>$category]+$query;
$complete=$this->Pengajuan_model->cek_baris_lengkap($p);
$amount='Rp'.number_format((float)$p->rab,2,',','.');
$edit=tautan('pengajuan/edit/'.$id,$args);
?>
<tbody>
<tr class="record">
<td><button class="reveal" aria-expanded="false" aria-controls="detail-<?=$id?>"><?=ikon('chevron-right')?><span><?=esc_k($p->asal_surat)?><small><?=esc_k($p->nomor_surat)?><?=($summary||$export)?' · '.kategori_k()[$category]:''?></small></span></button></td>
<?php if($archive): ?><td><?=tanggal_k($p->logged_at)?><small><?=esc_k(substr($p->logged_at,11,5))?> WIB</small></td><?php endif ?>
<td><?=tanggal_k($p->tanggal_terima)?></td>
<?php if($archive): ?><td><span class="badge <?=$p->status_log==='ditolak'?'red':'gray'?>"><?=esc_k(ucfirst($p->status_log))?></span></td><td><?=esc_k($p->alasan_penolakan ?: '—')?></td>
<?php else: ?><td><?=esc_k($p->bank ?: '—')?></td><td class="amount"><?=$amount?></td>
<td><span class="badge <?=$complete?'':'amber'?>"><?=$complete?'Lengkap':'Belum lengkap'?></span></td><?php endif ?>
<td><?php if(!$export): ?>
<?php if ($archive): ?><button class="iconbtn danger" data-action="<?=tautan('pengajuan/hapus_log/'.$id,$args)?>" data-confirm="Hapus permanen" aria-label="Hapus arsip"><?=ikon('trash-2')?></button>
<?php else: ?><a class="iconbtn" data-edit href="<?=$edit?>" aria-label="Edit pengajuan"><?=ikon('pencil')?></a><?php endif ?>
<?php endif ?></td></tr>
<tr id="detail-<?=$id?>" hidden><td colspan="6">
<div class="detail">
<div class="between"><div><b><?=esc_k($p->alamat ?: 'Alamat belum diisi')?></b><small>Kontak pengurus · <?=esc_k($p->kontak_pengurus ?: '—')?></small></div>
<div><b><?=esc_k($p->perihal)?></b><small>Tanggal proposal · <?=tanggal_k($p->tanggal_proposal)?></small></div></div>
<?php if ($archive): ?><p><?=esc_k($p->bank ?: '—')?> · <?=$amount?></p><?php endif ?>
<div class="docgrid"><?php foreach(dokumen_k($category) as $field=>$label): ?>
<span><i class="<?=empty($p->$field)?'danger':''?>" aria-label="<?=empty($p->$field)?'Tidak ada':'Ada'?>"><?=ikon(empty($p->$field)?'circle-x':'circle-check')?></i><?=$label?></span>
<?php endforeach ?></div>
<?php if(!$archive && !$export): ?><div class="actions">
<a class="btn" data-edit href="<?=$edit?>"><?=ikon('pencil')?> Edit pengajuan</a>
<button class="btn alt" data-action="<?=tautan('pengajuan/tolak/'.$id,$args)?>" data-confirm="Tolak">Tolak</button>
<button class="btn red" data-action="<?=tautan('pengajuan/hapus/'.$id,$args)?>" data-confirm="Hapus">Hapus</button>
</div><?php endif ?>
</div></td></tr>
</tbody>
<?php endforeach ?>
</table></div>
<?php if(!$summary): ?>
<div class="between bar pagination"><span><?=$start+1?>–<?=min($total,$start+$limit)?> dari <?=$total?> catatan</span><nav>
<?php for($n=1;$n<=$pages;$n++): if($n!==1 && $n!==$pages && abs($n-$page)>1){if(abs($n-$page)===2) echo ' … ';continue;} ?>
<a <?=$n===$page?'aria-current="page"':''?> href="<?=tautan($path,['halaman'=>$n]+$query)?>"><?=$n?></a>
<?php endfor ?></nav></div>
<?php endif; endif ?>
