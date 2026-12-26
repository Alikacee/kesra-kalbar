<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        /* Ukuran kertas F4 Landscape (330mm x 215mm) dengan margin Kiri 3cm & Kanan 0.5cm */
        @page {
            size: 330mm 215mm;
            margin: 1cm 0.5cm 1cm 3cm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 6.2pt;
            color: #1e342d;
            margin: 0;
            padding: 0;
        }

        .judul-utama {
            text-align: center;
            font-size: 11pt;
            color: #18654c;
            font-weight: bold;
            margin: 0 0 10px 0;
        }

        .judul-kategori {
            font-size: 7.5pt;
            font-weight: bold;
            margin: 0 0 4px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        th, td {
            border: 0.5pt solid #9eb9ac;
            padding: 3px 4px;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        th {
            font-weight: bold;
            text-align: center;
            background-color: #d6eee0;
            color: #143e32;
            font-size: 5.2pt;
            line-height: 1.25;
            padding: 4px 2px;
        }

        td.center { text-align: center; }
        td.right  { text-align: right; }
        td.left   { text-align: left; }

        .nowrap {
            white-space: nowrap;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
<?php
$format_tgl_pdf = function ($tgl_str) {
    $tgl_str = trim((string) $tgl_str);
    if ($tgl_str === '' || $tgl_str === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl_str);
    return ($ts !== false) ? date('d/m/Y', $ts) : $tgl_str;
};

$tampil_ri = empty($filters['kategori']) || $filters['kategori'] === 'rumah_ibadah';
$tampil_lk = empty($filters['kategori']) || $filters['kategori'] === 'lembaga_keagamaan';
?>

<?php if ($tampil_ri): ?>
    <div class="judul-utama">Agenda Proposal Masuk Biro Kesra Setda Prov. Kalbar <?= !empty($filters['tahun']) ? 'Tahun '.(int)$filters['tahun'] : '· Semua tahun' ?></div>
    <div class="judul-kategori">KATEGORI 1: RUMAH IBADAH</div>
    <table>
        <thead>
            <tr>
                <th style="width: 2.2%;">No</th>
                <th style="width: 5.1%;">Tanggal<br>Terima</th>
                <th style="width: 7.8%;">Asal Proposal</th>
                <th style="width: 9.6%;">Alamat</th>
                <th style="width: 6.4%;">Kontak<br>Pengurus</th>
                <th style="width: 8.3%;">Nomor Pengajuan<br>Proposal</th>
                <th style="width: 5.1%;">Tanggal<br>Proposal</th>
                <th style="width: 5.4%;">Surat<br>Permohonan ke<br>Gubernur Kalbar</th>
                <th style="width: 3.7%;">Proposal</th>
                <th style="width: 4.5%;">SK<br>Panitia/<br>Pengurus</th>
                <th style="width: 4.4%;">Rencana<br>Anggaran<br>Biaya</th>
                <th style="width: 4.8%;">Bank a.n<br>Rumah<br>Ibadah</th>
                <th style="width: 4.3%;">Foto Copy<br>KTP<br>Pengurus</th>
                <th style="width: 4.6%;">Gambar<br>Desain/ Foto<br>Bangunan</th>
                <th style="width: 4.6%;">Domisili<br>Desa/<br>Kelurahan</th>
                <th style="width: 5.2%;">Rekomendasi<br>Kecamatan</th>
                <th style="width: 5.2%;">Rekomendasi<br>Kemenag<br>Kab/Kota</th>
                <th style="width: 7.8%;">Nilai RAB</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($pengajuan_rumah_ibadah)): ?>
                <?php $no = 1; foreach ($pengajuan_rumah_ibadah as $p): ?>
                <?php $kontak_ri = trim((string) ($p->kontak_pengurus ?? '')); ?>
                <tr>
                    <td class="center"><?= $no++; ?></td>
                    <td class="center nowrap"><?= htmlspecialchars($format_tgl_pdf($p->tanggal_terima ?? '')); ?></td>
                    <td class="left"><?= htmlspecialchars($p->asal_surat ?? '-'); ?></td>
                    <td class="left"><?= htmlspecialchars($p->alamat ?? '-'); ?></td>
                    <td class="left nowrap"><?= htmlspecialchars($kontak_ri !== '' ? $kontak_ri : '-'); ?></td>
                    <td class="left"><?= htmlspecialchars($p->nomor_surat ?? '-'); ?></td>
                    <td class="center nowrap"><?= htmlspecialchars($format_tgl_pdf($p->tanggal_proposal ?? '')); ?></td>
                    <td class="center"><?= !empty($p->surat_permohonan_gubernur) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->proposal) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->sk_pengurus_panitia) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kabupaten_kota) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= htmlspecialchars($p->bank ?? '-'); ?></td>
                    <td class="center"><?= !empty($p->ktp) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->gambar_desain_foto) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="center"><?= !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak'; ?></td>
                    <td class="right nowrap">Rp<?= number_format((float) ($p->rab ?? 0), 2, ',', '.'); ?></td>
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

<?php if ($tampil_lk): ?>
    <div class="<?= $tampil_ri ? 'page-break' : ''; ?>">
        <div class="judul-utama">Agenda Proposal Masuk Biro Kesra Setda Prov. Kalbar <?= !empty($filters['tahun']) ? 'Tahun '.(int)$filters['tahun'] : '· Semua tahun' ?></div>
        <div class="judul-kategori">KATEGORI 2: LEMBAGA / ORGANISASI KEAGAMAAN</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 2.1%;">No</th>
                    <th style="width: 4.9%;">Tanggal<br>Terima</th>
                    <th style="width: 8.8%;">Asal Proposal</th>
                    <th style="width: 8.6%;">Alamat</th>
                    <th style="width: 6.2%;">Kontak<br>Pengurus</th>
                    <th style="width: 8.5%;">Nomor Pengajuan<br>Proposal</th>
                    <th style="width: 4.9%;">Tanggal<br>Proposal</th>
                    <th style="width: 5.2%;">Surat<br>Permohonan ke<br>Gubernur Kalbar</th>
                    <th style="width: 3.6%;">Proposal</th>
                    <th style="width: 4.3%;">SK<br>Panitia/<br>Pengurus</th>
                    <th style="width: 4.2%;">Rencana<br>Anggaran<br>Biaya</th>
                    <th style="width: 4.3%;">Bank</th>
                    <th style="width: 4.1%;">Foto Copy<br>KTP<br>Pengurus</th>
                    <th style="width: 3.7%;">Akta<br>Notaris</th>
                    <th style="width: 3.7%;">NPWP<br>Lembaga</th>
                    <th style="width: 4.4%;">Domisili<br>Desa/<br>Kelurahan</th>
                    <th style="width: 5.0%;">Rekomendasi<br>Kecamatan</th>
                    <th style="width: 5.0%;">Rekomendasi<br>Kemenag<br>Kab/Kota</th>
                    <th style="width: 7.5%;">Nilai RAB</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pengajuan_lembaga)): ?>
                    <?php $no = 1; foreach ($pengajuan_lembaga as $p): ?>
                    <?php $kontak_lk = trim((string) ($p->kontak_pengurus ?? '')); ?>
                    <tr>
                        <td class="center"><?= $no++; ?></td>
                        <td class="center nowrap"><?= htmlspecialchars($format_tgl_pdf($p->tanggal_terima ?? '')); ?></td>
                        <td class="left"><?= htmlspecialchars($p->asal_surat ?? '-'); ?></td>
                        <td class="left"><?= htmlspecialchars($p->alamat ?? '-'); ?></td>
                        <td class="left nowrap"><?= htmlspecialchars($kontak_lk !== '' ? $kontak_lk : '-'); ?></td>
                        <td class="left"><?= htmlspecialchars($p->nomor_surat ?? '-'); ?></td>
                        <td class="center nowrap"><?= htmlspecialchars($format_tgl_pdf($p->tanggal_proposal ?? '')); ?></td>
                        <td class="center"><?= !empty($p->surat_permohonan_gubernur) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->proposal) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->sk_pengurus_panitia) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->rekomendasi_kabupaten_kota) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= htmlspecialchars($p->bank ?? '-'); ?></td>
                        <td class="center"><?= !empty($p->ktp) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->akta_notaris) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->npwp_lembaga) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="center"><?= !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak'; ?></td>
                        <td class="right nowrap">Rp<?= number_format((float) ($p->rab ?? 0), 2, ',', '.'); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="19" class="center">Tidak ada data kategori Lembaga / Organisasi Keagamaan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</body>
</html>