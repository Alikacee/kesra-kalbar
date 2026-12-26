<?php
defined('BASEPATH') OR exit;
function esc_k($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function ikon($name) {
    return '<svg class="icon" aria-hidden="true"><use href="'.esc_k(base_url('assets/icons.svg').'#'.$name).'"></use></svg>';
}
function tautan($path, $query = []) {
    $q = http_build_query(array_filter($query, static function ($v) { return $v !== '' && $v !== null; }));
    return esc_k(site_url($path).($q ? '?'.$q : ''));
}
function bulan_k() {
    return [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
}
function tanggal_k($value) {
    $ts = $value ? strtotime($value) : false;
    return $ts ? date('d', $ts).' '.substr(bulan_k()[(int)date('n',$ts)],0,3).' '.date('Y',$ts) : '—';
}
function kategori_k() {
    return ['rumah_ibadah'=>'Rumah ibadah','lembaga_keagamaan'=>'Lembaga / ormas keagamaan'];
}
function dokumen_k($kategori) {
    return [
        'surat_permohonan_gubernur'=>'Surat permohonan kepada Gubernur Kalbar',
        'proposal'=>'Proposal',
        'sk_pengurus_panitia'=>'SK pengurus atau panitia',
        'rekomendasi_kabupaten_kota'=>'Rencana anggaran biaya',
        'ktp'=>'Fotokopi KTP pengurus',
    ] + ($kategori === 'lembaga_keagamaan'
        ? ['akta_notaris'=>'Akta notaris','npwp_lembaga'=>'NPWP lembaga']
        : ['gambar_desain_foto'=>'Gambar desain atau foto bangunan']) + [
        'rekomendasi_lurah_desa'=>'Surat keterangan domisili',
        'rekomendasi_camat'=>'Rekomendasi kecamatan',
        'rekomendasi_kementerian_agama'=>'Rekomendasi Kemenag kabupaten/kota'
    ];
}
