<footer class="between"><span>Biro Kesejahteraan Rakyat · Setda Provinsi Kalimantan Barat</span><a href="<?=site_url('landing')?>">Persyaratan hibah <?=ikon('arrow-up-right')?></a></footer>
</main>
<dialog id="confirm" aria-labelledby="question">
<form method="post">
<div class="between"><?=ikon('triangle-alert')?><button class="iconbtn" type="button" data-close aria-label="Tutup"><?=ikon('x')?></button></div>
<h2 id="question"></h2><p id="explain"></p>
<label hidden>Alasan penolakan (opsional)<textarea name="alasan_penolakan" rows="3"></textarea></label>
<div class="actions"><button type="button" class="btn alt" data-close>Batal</button><button class="btn" type="submit"></button></div>
</form></dialog>
</body></html>
