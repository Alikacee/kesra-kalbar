<script type="application/json" id="gis-data"><?=json_encode([
    'masjid'=>$masjid,
    'pilihan'=>(int)$this->input->get('masjid'),
    'form'=>site_url('gis'),
    'batas'=>json_decode(file_get_contents(FCPATH.'assets/kalbar.json'),true,512,JSON_THROW_ON_ERROR)
],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?></script>
