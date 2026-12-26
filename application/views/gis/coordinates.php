<?php $this->load->view('gis/data') ?>
<input type="hidden" name="gis_token" value="<?=esc_k($gis_token)?>">
<div class="two">
<label>Latitude<input name="latitude" id="latitude" inputmode="text" placeholder="Contoh -0.0263000" autocomplete="off" <?=$halaman_aktif==='gis'?'required':''?>></label>
<label>Longitude<input name="longitude" id="longitude" inputmode="text" placeholder="Contoh 109.3425000" autocomplete="off" <?=$halaman_aktif==='gis'?'required':''?>></label>
</div>
<small role="status" id="coord-status"></small>
