<?php
$daftar_bulan = [
    '01' => 'Januari',   '02' => 'Februari', '03' => 'Maret',    '04' => 'April',
    '05' => 'Mei',       '06' => 'Juni',     '07' => 'Juli',     '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober',  '11' => 'November', '12' => 'Desember',
];

$filter_tahun       = $filters['tahun'] ?? '';
$filter_bulan       = $filters['bulan'] ?? '';
$filter_kelengkapan = $filters['kelengkapan'] ?? '';

// Tentukan tahun pada judul
$tahun_judul = date('Y');
if (!empty($filter_tahun) && preg_match('/^\d{4}$/', (string) $filter_tahun)) {
    // 1) Prioritas: tahun yang dipilih pada filter
    $tahun_judul = $filter_tahun;
} else {
    // 2) Jika tahun tidak difilter, ambil dari tahun data pertama
    $all_rows = array_merge($pengajuan_rumah_ibadah ?? [], $pengajuan_lembaga ?? []);
    if (!empty($all_rows) && !empty($all_rows[0]->tanggal_terima)) {
        $parsed_year = date('Y', strtotime($all_rows[0]->tanggal_terima));
        if (!empty($parsed_year)) {
            $tahun_judul = $parsed_year;
        }
    }
}

// Teks periode untuk keterangan di bawah judul
$teks_periode = 'Semua';
if ($filter_bulan !== '' && $filter_tahun !== '') {
    $teks_periode = ($daftar_bulan[$filter_bulan] ?? $filter_bulan) . ' ' . $filter_tahun;
} elseif ($filter_tahun !== '') {
    $teks_periode = 'Tahun ' . $filter_tahun;
} elseif ($filter_bulan !== '') {
    $teks_periode = 'Bulan ' . ($daftar_bulan[$filter_bulan] ?? $filter_bulan) . ' (semua tahun)';
}

// Teks status berkas
$teks_status_berkas = 'Semua';
if ($filter_kelengkapan === 'belum_lengkap') {
    $teks_status_berkas = 'Belum Lengkap';
} elseif ($filter_kelengkapan === 'lengkap') {
    $teks_status_berkas = 'Lengkap';
}
?>
<!DOCTYPE html>
<html lang="id" xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 12px; margin-bottom: 24px; }
        th, td { border: 1px solid #000000; padding: 6px 8px; vertical-align: top; }
        th { background-color: #0f5132; color: #ffffff; font-weight: bold; vertical-align: middle; }
        h4 { margin: 16px 0 6px; font-family: Arial, sans-serif; color: #093621; }
        .center { text-align: center; }
        .right { text-align: right; }
        .text-str { mso-number-format:"\@"; }
        /* Batasi lebar kolom Alamat agar teks turun ke bawah, tidak memanjang ke samping */
        th.col-alamat, td.col-alamat {
            width: 250px;
            max-width: 250px;
            white-space: normal;
            word-wrap: break-word;
        }
    </style>
</head>
<body>
    <h3>Agenda Proposal Masuk Biro Kesra Setda Prov. Kalbar Tahun <?= htmlspecialchars($tahun_judul); ?></h3>
    <p>
        Kategori: <?= htmlspecialchars(!empty($filters['kategori']) ? ($filters['kategori'] === 'lembaga_keagamaan' ? 'Lembaga / Organisasi Keagamaan' : 'Rumah Ibadah') : 'Semua (2 Kategori)'); ?> |
        Periode: <?= htmlspecialchars($teks_periode); ?> |
        Status Berkas: <?= htmlspecialchars($teks_status_berkas); ?> |
        Asal Proposal: <?= htmlspecialchars(!empty($filters['asal_surat']) ? $filters['asal_surat'] : 'Semua'); ?> |
        Bank: <?= htmlspecialchars(!empty($filters['bank']) ? $filters['bank'] : 'Semua'); ?>
    </p>

    <?php if (empty($filters['kategori']) || $filters['kategori'] === 'rumah_ibadah'): ?>
    <h4>KATEGORI 1: RUMAH IBADAH</h4>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Terima</th>
                <th>Asal Proposal</th>
                <th class="col-alamat">Alamat</th>
                <th>Kontak Pengurus</th>
                <th>Nomor Pengajuan Proposal</th>
                <th>Tanggal Proposal</th>
                <th class="center">Surat Permohonan ke Gubernur Kalbar</th>
                <th class="center">Proposal</th>
                <th class="center">SK Panitia/Pengurus</th>
                <th class="center">Rencana Anggaran Biaya</th>
                <th>Bank a.n. Rumah Ibadah</th>
                <th class="center">Foto Copy KTP Pengurus</th>
                <th class="center">Gambar Desain/Foto Bangunan</th>
                <th class="center">Domisili Desa/Kelurahan</th>
                <th class="center">Rekomendasi Kecamatan</th>
                <th class="center">Rekomendasi Kemenag Kab/Kota</th>
                <th class="right">Nilai RAB</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($pengajuan_rumah_ibadah)): ?>
                <?php $no = 1; foreach ($pengajuan_rumah_ibadah as $p): ?>
                <?php $kontak_ri = trim((string) ($p->kontak_pengurus ?? '')); ?>
                <tr>
                    <td class="center"><?= $no++; ?></td>
                    <td><?= htmlspecialchars($p->tanggal_terima); ?></td>
                    <td><?= htmlspecialchars($p->asal_surat); ?></td>
                    <td class="col-alamat"><?= htmlspecialchars($p->alamat ?? '-'); ?></td>
                    <td class="text-str" style="mso-number-format:'\@';"<?= $kontak_ri !== '' ? ' x:str' : ''; ?>><?= htmlspecialchars($kontak_ri !== '' ? $kontak_ri : '-'); ?></td>
                    <td><?= htmlspecialchars($p->nomor_surat); ?></td>
                    <td><?= htmlspecialchars($p->tanggal_proposal ?? '-'); ?></td>
                    <td class="center"><?= !empty($p->surat_permohonan_gubernur) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->proposal) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->sk_pengurus_panitia) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kabupaten_kota) ? 'Ada' : 'Tidak'; ?></td>
                    <td><?= htmlspecialchars($p->bank ?? '-'); ?></td>
                    <td class="center"><?= !empty($p->ktp) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->gambar_desain_foto) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="right"><?= number_format((float) $p->rab, 2, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="18" class="center">Tidak ada data kategori Rumah Ibadah.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (empty($filters['kategori']) || $filters['kategori'] === 'lembaga_keagamaan'): ?>
    <h4>KATEGORI 2: LEMBAGA / ORGANISASI KEAGAMAAN</h4>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal Terima</th>
                <th>Asal Proposal</th>
                <th class="col-alamat">Alamat</th>
                <th>Kontak Pengurus</th>
                <th>Nomor Pengajuan Proposal</th>
                <th>Tanggal Proposal</th>
                <th class="center">Surat Permohonan ke Gubernur Kalbar</th>
                <th class="center">Proposal</th>
                <th class="center">SK Panitia/Pengurus</th>
                <th class="center">Rencana Anggaran Biaya</th>
                <th>Bank</th>
                <th class="center">Foto Copy KTP Pengurus</th>
                <th class="center">Akta Notaris</th>
                <th class="center">NPWP Lembaga</th>
                <th class="center">Domisili Desa/Kelurahan</th>
                <th class="center">Rekomendasi Kecamatan</th>
                <th class="center">Rekomendasi Kemenag Kab/Kota</th>
                <th class="right">Nilai RAB</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($pengajuan_lembaga)): ?>
                <?php $no = 1; foreach ($pengajuan_lembaga as $p): ?>
                <?php $kontak_lk = trim((string) ($p->kontak_pengurus ?? '')); ?>
                <tr>
                    <td class="center"><?= $no++; ?></td>
                    <td><?= htmlspecialchars($p->tanggal_terima); ?></td>
                    <td><?= htmlspecialchars($p->asal_surat); ?></td>
                    <td class="col-alamat"><?= htmlspecialchars($p->alamat ?? '-'); ?></td>
                    <td class="text-str" style="mso-number-format:'\@';"<?= $kontak_lk !== '' ? ' x:str' : ''; ?>><?= htmlspecialchars($kontak_lk !== '' ? $kontak_lk : '-'); ?></td>
                    <td><?= htmlspecialchars($p->nomor_surat); ?></td>
                    <td><?= htmlspecialchars($p->tanggal_proposal ?? '-'); ?></td>
                    <td class="center"><?= !empty($p->surat_permohonan_gubernur) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->proposal) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->sk_pengurus_panitia) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kabupaten_kota) ? 'Ada' : 'Tidak'; ?></td>
                    <td><?= htmlspecialchars($p->bank ?? '-'); ?></td>
                    <td class="center"><?= !empty($p->ktp) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->akta_notaris) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->npwp_lembaga) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="right"><?= number_format((float) $p->rab, 2, ',', '.'); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="19" class="center">Tidak ada data kategori Lembaga / Organisasi Keagamaan.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    <?php endif; ?>
</body>
</html>