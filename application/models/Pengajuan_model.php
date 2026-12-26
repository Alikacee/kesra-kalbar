<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pengajuan_model extends CI_Model {

    private $table     = 'pengajuan_surat';
    private $log_table = 'log_pengajuan_surat';

    // Ambang kemiripan teks (persen) untuk deteksi data serupa
    private $ambang_asal   = 85;
    private $ambang_alamat = 80;

    private $checklist_rumah_ibadah = [
        'surat_permohonan_gubernur',
        'proposal',
        'sk_pengurus_panitia',
        'rekomendasi_kabupaten_kota', // dipetakan untuk RAB / kelengkapan tambahan sesuai kategori
        'gambar_desain_foto',
        'rekomendasi_lurah_desa',
        'rekomendasi_camat',
        'rekomendasi_kementerian_agama'
    ];

    private $checklist_lembaga_keagamaan = [
        'surat_permohonan_gubernur',
        'proposal',
        'sk_pengurus_panitia',
        'akta_notaris',
        'npwp_lembaga',
        'rekomendasi_lurah_desa',
        'rekomendasi_camat',
        'rekomendasi_kementerian_agama'
    ];

    private $all_checklist_fields = [
        'surat_permohonan_gubernur',
        'proposal',
        'peraturan_gubernur',
        'rekomendasi_kabupaten_kota',
        'rekomendasi_lurah_desa',
        'rekomendasi_camat',
        'rekomendasi_kementerian_agama',
        'sk_pengurus_panitia',
        'gambar_desain_foto',
        'akta_notaris',
        'npwp_lembaga',
        'ktp'
    ];

    public function get_checklist_by_kategori($kategori)
    {
        if ($kategori === 'lembaga_keagamaan') {
            return $this->checklist_lembaga_keagamaan;
        }
        return $this->checklist_rumah_ibadah;
    }

    private function normalisasi_kategori($kategori)
    {
        return ($kategori === 'lembaga_keagamaan') ? 'lembaga_keagamaan' : 'rumah_ibadah';
    }

    private function like_ci($kolom, $kata)
    {
        $this->db->like($kolom, trim($kata));
    }

    /**
     * Daftar tahun yang tersedia pada data (untuk dropdown filter tahun).
     * Selalu menyertakan tahun berjalan, diurutkan dari terbaru.
     */
    public function get_daftar_tahun()
    {
        $this->db->select('YEAR(tanggal_terima) AS tahun', FALSE);
        $this->db->distinct();
        $this->db->where('tanggal_terima IS NOT NULL', null, FALSE);
        $this->db->order_by('tahun', 'DESC');
        $rows = $this->db->get($this->table)->result();

        $tahun = [];
        foreach ($rows as $r) {
            if (!empty($r->tahun)) {
                $tahun[] = (int) $r->tahun;
            }
        }

        $tahun[] = (int) date('Y');
        $tahun   = array_unique($tahun);
        rsort($tahun);

        return $tahun;
    }

    /**
     * Rapikan teks agar perbandingan tidak terpengaruh huruf besar/kecil,
     * tanda baca, spasi ganda, dan singkatan umum pada alamat.
     */
    private function normalisasi_teks($teks)
    {
        $t = mb_strtolower(trim((string) $teks), 'UTF-8');
        $t = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $t);      // buang tanda baca
        $t = preg_replace('/\b(jl|jln)\b/u', 'jalan', $t);     // jl./jln. => jalan
        $t = preg_replace('/\b(no|nomor)\b/u', ' ', $t);       // buang kata "no/nomor"
        $t = preg_replace('/\s+/u', ' ', $t);
        return trim($t);
    }

    /**
     * Apakah dua teks yang sudah dinormalisasi dianggap sama / serupa.
     */
    private function teks_mirip($a, $b, $ambang)
    {
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b) {
            return true;
        }

        // Salah satu memuat yang lain (mis. alamat ditulis lebih lengkap)
        if (min(mb_strlen($a, 'UTF-8'), mb_strlen($b, 'UTF-8')) >= 8
            && (strpos($a, $b) !== false || strpos($b, $a) !== false)) {
            return true;
        }

        // Kemiripan karakter (batasi panjang agar cepat)
        similar_text(mb_substr($a, 0, 255, 'UTF-8'), mb_substr($b, 0, 255, 'UTF-8'), $persen);
        return $persen >= $ambang;
    }

    /**
     * Cari data yang sama / serupa (Asal Proposal DAN Alamat) pada tahun yang sama
     * dengan tanggal terima yang diinput.
     *
     * @param string $asal_surat      Asal proposal yang diinput
     * @param string $alamat          Alamat yang diinput
     * @param string $tanggal_terima  Format Y-m-d (tahun diambil dari sini)
     * @param int    $exclude_id      ID yang dikecualikan (untuk mode edit)
     * @return array Baris pengajuan yang terdeteksi duplikat/serupa
     */
    public function cari_duplikat($asal_surat, $alamat, $tanggal_terima, $exclude_id = 0)
    {
        $asal_baru   = $this->normalisasi_teks($asal_surat);
        $alamat_baru = $this->normalisasi_teks($alamat);

        $ts = strtotime($tanggal_terima);
        if ($asal_baru === '' || $alamat_baru === '' || !$ts) {
            return [];
        }

        $tahun = (int) date('Y', $ts);

        $this->db->select('id, kategori, tanggal_terima, asal_surat, alamat, nomor_surat');
        $this->db->where('tanggal_terima >=', sprintf('%04d-01-01', $tahun));
        $this->db->where('tanggal_terima <', sprintf('%04d-01-01', $tahun + 1));
        if ((int) $exclude_id > 0) {
            $this->db->where('id !=', (int) $exclude_id);
        }
        $this->db->order_by('tanggal_terima', 'ASC');
        $rows = $this->db->get($this->table)->result();

        $hasil = [];
        foreach ($rows as $r) {
            $asal_lama   = $this->normalisasi_teks($r->asal_surat);
            $alamat_lama = $this->normalisasi_teks($r->alamat ?? '');

            if ($this->teks_mirip($asal_baru, $asal_lama, $this->ambang_asal)
                && $this->teks_mirip($alamat_baru, $alamat_lama, $this->ambang_alamat)) {
                $hasil[] = $r;
            }
        }

        return $hasil;
    }

    /**
     * Susun kondisi SQL untuk filter kelengkapan berkas.
     * Aturan lengkap/belum lengkap sama dengan cek_baris_lengkap():
     * seluruh item checklist sesuai kategori harus bernilai 1.
     *
     * @param string $status          'lengkap' atau 'belum_lengkap'
     * @param string $kategori_filter kategori tertentu, atau '' untuk kedua kategori
     * @return string Potongan SQL (sudah dibungkus tanda kurung)
     */
    private function kondisi_kelengkapan($status, $kategori_filter = '')
    {
        $daftar_kategori = in_array($kategori_filter, ['rumah_ibadah', 'lembaga_keagamaan'], true)
            ? [$kategori_filter]
            : ['rumah_ibadah', 'lembaga_keagamaan'];

        $lengkap = ($status === 'lengkap');
        $bagian  = [];

        foreach ($daftar_kategori as $kat) {
            $syarat = [];
            foreach ($this->get_checklist_by_kategori($kat) as $field) {
                // Nama kolom berasal dari daftar internal (bukan input pengguna)
                $syarat[] = $lengkap
                    ? "COALESCE(`{$field}`, 0) = 1"
                    : "COALESCE(`{$field}`, 0) <> 1";
            }

            $sambung  = $lengkap ? ' AND ' : ' OR ';
            $bagian[] = '(kategori = ' . $this->db->escape($kat)
                . ' AND (' . implode($sambung, $syarat) . '))';
        }

        return '(' . implode(' OR ', $bagian) . ')';
    }

    private function terapkan_filter_pencarian($filters = [])
    {
        $kategori_valid = (!empty($filters['kategori'])
            && in_array($filters['kategori'], ['rumah_ibadah', 'lembaga_keagamaan'], true))
            ? $filters['kategori'] : '';

        if ($kategori_valid !== '') {
            $this->db->where('kategori', $kategori_valid);
        }

        // Filter kelengkapan berkas (lengkap / belum lengkap)
        if (!empty($filters['kelengkapan'])
            && in_array($filters['kelengkapan'], ['lengkap', 'belum_lengkap'], true)) {
            $this->db->where($this->kondisi_kelengkapan($filters['kelengkapan'], $kategori_valid), null, FALSE);
        }

        $tahun = (!empty($filters['tahun']) && preg_match('/^\d{4}$/', (string) $filters['tahun']))
            ? (int) $filters['tahun'] : 0;
        $bulan = (!empty($filters['bulan']) && ctype_digit((string) $filters['bulan'])
            && (int) $filters['bulan'] >= 1 && (int) $filters['bulan'] <= 12)
            ? (int) $filters['bulan'] : 0;

        if ($tahun > 0 && $bulan > 0) {
            // Tahun + bulan tertentu
            $awal  = sprintf('%04d-%02d-01', $tahun, $bulan);
            $akhir = date('Y-m-d', strtotime($awal . ' +1 month'));
            $this->db->where('tanggal_terima >=', $awal);
            $this->db->where('tanggal_terima <', $akhir);
        } elseif ($tahun > 0) {
            // Hanya tahun: seluruh bulan pada tahun tersebut
            $this->db->where('tanggal_terima >=', sprintf('%04d-01-01', $tahun));
            $this->db->where('tanggal_terima <', sprintf('%04d-01-01', $tahun + 1));
        } elseif ($bulan > 0) {
            // Hanya bulan: bulan tersebut pada semua tahun
            $this->db->where('MONTH(tanggal_terima) =', $bulan, FALSE);
        }

        if (!empty($filters['asal_surat'])) {
            $this->like_ci('asal_surat', $filters['asal_surat']);
        }

        if (!empty($filters['bank'])) {
            $this->like_ci('bank', $filters['bank']);
        }
    }

    private function arah_urut_tanggal($filters = [])
    {
        $sort = strtolower(trim((string) ($filters['sort_tgl'] ?? '')));
        return ($sort === 'desc') ? 'DESC' : 'ASC';
    }

    public function get_terbaru($limit)
    {
        return $this->db->order_by('tanggal_terima', 'DESC')->order_by('id', 'DESC')
            ->limit((int) $limit)->get($this->table)->result();
    }

    public function get_all($filters = [])
    {
        $this->terapkan_filter_pencarian($filters);
        $arah = $this->arah_urut_tanggal($filters);
        $this->db->order_by('tanggal_terima', $arah);
        $this->db->order_by('id', $arah);
        return $this->db->get($this->table)->result();
    }

    public function get_by_kategori($kategori, $filters = [])
    {
        $kat_filters = $filters;
        $kat_filters['kategori'] = $this->normalisasi_kategori($kategori);
        return $this->get_all($kat_filters);
    }

    public function get_by_id($id)
    {
        return $this->db->get_where($this->table, ['id' => (int) $id])->row();
    }

    public function insert($post_data)
    {
        $kategori = $this->normalisasi_kategori($post_data['kategori'] ?? 'rumah_ibadah');

        $data = [
            'kategori'         => $kategori,
            'tanggal_terima'   => $post_data['tanggal_terima'],
            'asal_surat'       => $post_data['asal_surat'],
            'alamat'           => !empty($post_data['alamat']) ? $post_data['alamat'] : null,
            'kontak_pengurus'  => !empty($post_data['kontak_pengurus']) ? trim($post_data['kontak_pengurus']) : null,
            'nomor_surat'      => $post_data['nomor_surat'],
            'tanggal_proposal' => !empty($post_data['tanggal_proposal']) ? $post_data['tanggal_proposal'] : null,
            'perihal'          => !empty($post_data['perihal']) ? $post_data['perihal'] : ($kategori === 'rumah_ibadah' ? 'Permohonan Bantuan Hibah Rumah Ibadah' : 'Permohonan Bantuan Hibah Lembaga/Organisasi Keagamaan'),
            'bank'             => !empty($post_data['bank']) ? $post_data['bank'] : null,
            'rab'              => !empty($post_data['rab']) ? (float) $post_data['rab'] : 0.00,
            'created_at'       => date('Y-m-d H:i:s')
        ];

        foreach ($this->all_checklist_fields as $field) {
            $data[$field] = isset($post_data[$field]) ? 1 : 0;
        }

        return $this->db->insert($this->table, $data);
    }

    public function update($id, $post_data)
    {
        $id       = (int) $id;
        $existing = $this->get_by_id($id);
        $kategori = $this->normalisasi_kategori($post_data['kategori'] ?? ($existing->kategori ?? 'rumah_ibadah'));

        $data = [
            'kategori'         => $kategori,
            'tanggal_terima'   => $post_data['tanggal_terima'],
            'asal_surat'       => $post_data['asal_surat'],
            'alamat'           => !empty($post_data['alamat']) ? $post_data['alamat'] : null,
            'kontak_pengurus'  => !empty($post_data['kontak_pengurus']) ? trim($post_data['kontak_pengurus']) : null,
            'nomor_surat'      => $post_data['nomor_surat'],
            'tanggal_proposal' => !empty($post_data['tanggal_proposal']) ? $post_data['tanggal_proposal'] : null,
            'perihal'          => !empty($post_data['perihal']) ? $post_data['perihal'] : ($existing->perihal ?? 'Permohonan Bantuan Hibah'),
            'bank'             => !empty($post_data['bank']) ? $post_data['bank'] : null,
            'rab'              => !empty($post_data['rab']) ? (float) $post_data['rab'] : 0.00,
        ];

        foreach ($this->all_checklist_fields as $field) {
            $data[$field] = isset($post_data[$field]) ? 1 : 0;
        }

        $this->db->where('id', $id);
        return $this->db->update($this->table, $data);
    }

    private function catat_log($row, $status_log, $alasan = null)
    {
        $kategori = $this->normalisasi_kategori($row->kategori ?? 'rumah_ibadah');

        $log_data = [
            'pengajuan_id'                  => $row->id,
            'status_log'                    => $status_log,
            'alasan_penolakan'              => $alasan,
            'kategori'                      => $kategori,
            'tanggal_terima'                => $row->tanggal_terima,
            'asal_surat'                    => $row->asal_surat,
            'alamat'                        => $row->alamat ?? null,
            'kontak_pengurus'               => $row->kontak_pengurus ?? null,
            'nomor_surat'                   => $row->nomor_surat,
            'tanggal_proposal'              => $row->tanggal_proposal ?? null,
            'perihal'                       => $row->perihal,
            'surat_permohonan_gubernur'     => (int) ($row->surat_permohonan_gubernur ?? 0),
            'proposal'                      => (int) ($row->proposal ?? 0),
            'peraturan_gubernur'            => (int) ($row->peraturan_gubernur ?? 0),
            'rekomendasi_kabupaten_kota'    => (int) ($row->rekomendasi_kabupaten_kota ?? 0),
            'rekomendasi_lurah_desa'        => (int) ($row->rekomendasi_lurah_desa ?? 0),
            'rekomendasi_camat'             => (int) ($row->rekomendasi_camat ?? 0),
            'rekomendasi_kementerian_agama' => (int) ($row->rekomendasi_kementerian_agama ?? 0),
            'sk_pengurus_panitia'           => (int) ($row->sk_pengurus_panitia ?? 0),
            'gambar_desain_foto'            => (int) ($row->gambar_desain_foto ?? 0),
            'akta_notaris'                  => (int) ($row->akta_notaris ?? 0),
            'npwp_lembaga'                  => (int) ($row->npwp_lembaga ?? 0),
            'bank'                          => $row->bank,
            'ktp'                           => (int) ($row->ktp ?? 0),
            'rab'                           => (float) $row->rab,
            'logged_at'                     => date('Y-m-d H:i:s')
        ];

        return $this->db->insert($this->log_table, $log_data);
    }

    public function tolak($id, $alasan = null)
    {
        $id  = (int) $id;
        $row = $this->get_by_id($id);
        if (!$row) {
            return false;
        }

        $this->db->trans_start();
        $this->catat_log($row, 'ditolak', $alasan);
        $this->db->where('id', $id);
        $this->db->delete($this->table);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function delete($id)
    {
        $id  = (int) $id;
        $row = $this->get_by_id($id);
        if (!$row) {
            return false;
        }

        $this->db->trans_start();
        $this->catat_log($row, 'dihapus', null);
        $this->db->where('id', $id);
        $this->db->delete($this->table);
        $this->db->trans_complete();

        return $this->db->trans_status();
    }

    public function get_logs($filter_status = null, $filters = [])
    {
        if (in_array($filter_status, ['ditolak', 'dihapus'], true)) {
            $this->db->where('status_log', $filter_status);
        }
        $this->terapkan_filter_pencarian($filters);
        $arah = $this->arah_urut_tanggal($filters);
        $this->db->order_by('tanggal_terima', $arah);
        $this->db->order_by('id', $arah);
        return $this->db->get($this->log_table)->result();
    }

    public function get_logs_by_kategori($kategori, $filter_status = null, $filters = [])
    {
        $kat_filters = $filters;
        $kat_filters['kategori'] = $this->normalisasi_kategori($kategori);
        return $this->get_logs($filter_status, $kat_filters);
    }

    public function get_log_stats()
    {
        $all_logs = $this->db->get($this->log_table)->result();
        $ditolak  = 0;
        $dihapus  = 0;

        foreach ($all_logs as $log) {
            if ($log->status_log === 'ditolak') {
                $ditolak++;
            } elseif ($log->status_log === 'dihapus') {
                $dihapus++;
            }
        }

        return [
            'total_log' => count($all_logs),
            'ditolak'   => $ditolak,
            'dihapus'   => $dihapus
        ];
    }

    public function cek_baris_lengkap($row)
    {
        $kategori = $this->normalisasi_kategori($row->kategori ?? 'rumah_ibadah');
        $fields   = $this->get_checklist_by_kategori($kategori);

        foreach ($fields as $field) {
            if ((int) ($row->$field ?? 0) !== 1) {
                return false;
            }
        }
        return true;
    }

    public function delete_log($id)
    {
        $this->db->where('id', (int) $id);
        $this->db->delete($this->log_table);
        return $this->db->affected_rows() > 0;
    }

    public function get_dashboard_stats($filters = [])
    {
        $rows = $this->get_all($filters);

        $total_surat = count($rows);
        $lengkap     = 0;

        foreach ($rows as $row) {
            if ($this->cek_baris_lengkap($row)) {
                $lengkap++;
            }
        }

        return [
            'total_surat'    => $total_surat,
            'berkas_lengkap' => $lengkap,
            'belum_lengkap'  => $total_surat - $lengkap
        ];
    }
}