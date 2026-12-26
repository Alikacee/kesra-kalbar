<?php
defined('BASEPATH') OR exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use Dompdf\Options as DompdfOptions;

class Pengajuan extends CI_Controller {

    private $nama_bulan = [
        '01' => 'Januari',   '02' => 'Februari', '03' => 'Maret',    '04' => 'April',
        '05' => 'Mei',       '06' => 'Juni',     '07' => 'Juli',     '08' => 'Agustus',
        '09' => 'September', '10' => 'Oktober',  '11' => 'November', '12' => 'Desember',
    ];

    private $whitelist_filter = [
        'kategori',
        'tahun',
        'bulan',
        'kelengkapan',
        'asal_surat',
        'bank',
        'sort_tgl',
    ];

    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('is_logged_in')) {
            redirect('auth');
        }
        $this->load->model('Pengajuan_model');
        $this->load->model('Gis_model');
    }

    /**
     * Validasi dan sanitasi parameter filter berdasarkan whitelist agar aman
     * dari input tidak valid maupun injeksi parameter.
     */
    private function sanitasi_filters(array $raw = [])
    {
        $kategori = trim((string) ($raw['kategori'] ?? ''));
        if (!in_array($kategori, ['rumah_ibadah', 'lembaga_keagamaan'], true)) {
            $kategori = '';
        }

        // Filter kelengkapan berkas: '' (semua), 'lengkap', atau 'belum_lengkap'
        $kelengkapan = trim((string) ($raw['kelengkapan'] ?? ''));
        if (!in_array($kelengkapan, ['lengkap', 'belum_lengkap'], true)) {
            $kelengkapan = '';
        }

        $tahun = trim((string) ($raw['tahun'] ?? ''));
        $bulan = trim((string) ($raw['bulan'] ?? ''));

        // Kompatibilitas: parameter lama "bulan_tahun" (format YYYY-MM) dipecah
        // menjadi tahun & bulan jika filter baru belum diisi.
        $bulan_tahun_lama = trim((string) ($raw['bulan_tahun'] ?? ''));
        if ($bulan_tahun_lama !== '' && $tahun === '' && $bulan === ''
            && preg_match('/^(\d{4})-(\d{2})$/', $bulan_tahun_lama, $m)) {
            $tahun = $m[1];
            $bulan = $m[2];
        }

        // Validasi tahun: harus 4 digit
        if (!preg_match('/^\d{4}$/', $tahun)) {
            $tahun = '';
        }

        // Validasi bulan: 1-12, dinormalisasi menjadi 2 digit
        if (ctype_digit($bulan) && (int) $bulan >= 1 && (int) $bulan <= 12) {
            $bulan = sprintf('%02d', (int) $bulan);
        } else {
            $bulan = '';
        }

        // Disediakan juga untuk view lama yang masih membaca bulan_tahun
        $bulan_tahun = ($tahun !== '' && $bulan !== '') ? $tahun . '-' . $bulan : '';

        $asal_surat = preg_replace('/[\x00-\x1F\x7F]/u', '', trim((string) ($raw['asal_surat'] ?? '')));
        $asal_surat = mb_substr($asal_surat, 0, 150, 'UTF-8');

        $bank = preg_replace('/[\x00-\x1F\x7F]/u', '', trim((string) ($raw['bank'] ?? '')));
        $bank = mb_substr($bank, 0, 100, 'UTF-8');

        $sort_tgl = strtolower(trim((string) ($raw['sort_tgl'] ?? '')));
        if (!in_array($sort_tgl, ['asc', 'desc'], true)) {
            $sort_tgl = '';
        }

        return [
            'kategori'    => $kategori,
            'kelengkapan' => $kelengkapan,
            'tahun'       => $tahun,
            'bulan'       => $bulan,
            'bulan_tahun' => $bulan_tahun,
            'asal_surat'  => $asal_surat,
            'bank'        => $bank,
            'sort_tgl'    => $sort_tgl,
        ];
    }

    private function ambil_filters_get()
    {
        return $this->sanitasi_filters([
            'kategori'    => $this->input->get('kategori', TRUE),
            'kelengkapan' => $this->input->get('kelengkapan', TRUE),
            'tahun'       => $this->input->get('tahun', TRUE),
            'bulan'       => $this->input->get('bulan', TRUE),
            'bulan_tahun' => $this->input->get('bulan_tahun', TRUE),
            'asal_surat'  => $this->input->get('asal_surat', TRUE),
            'bank'        => $this->input->get('bank', TRUE),
            'sort_tgl'    => $this->input->get('sort_tgl', TRUE),
        ]);
    }

    /**
     * Ambil parameter filter yang sedang aktif saat aksi (Edit/Tolak/Hapus).
     * Sumber utama dari query parameter GET; khusus kategori pada form POST (Tolak)
     * dapat fallback ke POST jika GET kosong.
     */
    private function ambil_filters_aksi($izinkan_post_kategori = false)
    {
        $filters = $this->ambil_filters_get();

        if ($izinkan_post_kategori && $filters['kategori'] === '') {
            $kat_post = trim((string) $this->input->post('kategori', TRUE));
            if (in_array($kat_post, ['rumah_ibadah', 'lembaga_keagamaan'], true)) {
                $filters['kategori'] = $kat_post;
            }
        }

        return $filters;
    }

    /**
     * Susun query string hanya dari parameter filter dalam whitelist yang bernilai aktif.
     */
    private function build_filter_query(array $filters)
    {
        $query = [];
        foreach ($this->whitelist_filter as $key) {
            $val = $filters[$key] ?? '';
            if ($val !== '' && $val !== null) {
                $query[$key] = $val;
            }
        }
        return http_build_query($query);
    }

    private function redirect_ke_dashboard($filters = [])
    {
        if (is_string($filters)) {
            $filters = ['kategori' => $filters];
        }
        $filters_bersih = $this->sanitasi_filters(is_array($filters) ? $filters : []);
        $qs             = $this->build_filter_query($filters_bersih);
        $url            = site_url('pengajuan') . ($qs !== '' ? '?' . $qs : '');
        redirect($url);
    }

    public function dashboard()
    {
        $this->load->view('pengajuan/ringkasan', $this->Gis_model->data_peta() + [
            'judul' => 'Dashboard',
            'halaman_aktif' => 'ringkasan',
            'stats' => $this->Pengajuan_model->get_dashboard_stats(),
            'terbaru' => $this->Pengajuan_model->get_terbaru(6)
        ]);
    }

    public function index()
    {
        $filters = $this->ambil_filters_get();
        $filters['sort_tgl_efektif'] = ($filters['sort_tgl'] === 'desc') ? 'desc' : 'asc';

        $data['judul']                  = 'Pengajuan hibah';
        $data['halaman_aktif']          = 'dashboard';
        $data['filters']                = $filters;
        $data['daftar_tahun']           = $this->Pengajuan_model->get_daftar_tahun();
        $data['pengajuan_rumah_ibadah'] = $this->Pengajuan_model->get_by_kategori('rumah_ibadah', $filters);
        $data['pengajuan_lembaga']      = $this->Pengajuan_model->get_by_kategori('lembaga_keagamaan', $filters);

        $this->load->view('pengajuan/dashboard', $data);
    }

    public function tambah()
    {
        $kategori = $this->input->get('kategori', TRUE);
        $data['judul']            = 'Input Pengajuan Bantuan Hibah';
        $data['halaman_aktif']    = 'tambah';
        $data['kategori_default'] = in_array($kategori, ['rumah_ibadah', 'lembaga_keagamaan'], true) ? $kategori : 'rumah_ibadah';
        $this->load->view('pengajuan/form', $data + $this->Gis_model->data_peta());
    }

    private function simpan_dengan_lokasi($id = null)
    {
        if ($this->input->method() !== 'post') show_404();
        if ($id && !$this->Pengajuan_model->get_by_id($id)) show_404();
        $post = $this->input->post();
        try {
            $location = $this->Gis_model->dari_pengajuan($post);
        } catch (InvalidArgumentException $e) {
            show_error(esc_k($e->getMessage()).' Kembali ke formulir untuk memperbaiki lokasi.', 422);
        }
        $this->db->trans_start();
        if ($id) $this->Pengajuan_model->update($id, $post);
        else $this->Pengajuan_model->insert($post);
        $this->Gis_model->sinkronkan($location);
        $this->db->trans_complete();
        if (!$this->db->trans_status()) show_error('Pengajuan gagal disimpan.',500);
    }

    public function simpan()
    {
        $this->simpan_dengan_lokasi();
        $this->redirect_ke_dashboard(['kategori' => $this->input->post('kategori', TRUE), 'sort_tgl' => 'desc']);
    }

    public function edit($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            show_404();
        }

        $row = $this->Pengajuan_model->get_by_id($id);
        if (!$row) {
            show_404();
        }

        $filters      = $this->ambil_filters_get();
        $filter_query = $this->build_filter_query($filters);

        $data['judul']         = 'Edit Pengajuan Surat';
        $data['halaman_aktif'] = 'edit';
        $data['row']           = $row;
        $data['filters']       = $filters;
        $data['filter_query']  = $filter_query;
        $data['url_kembali']   = site_url('pengajuan') . ($filter_query !== '' ? '?' . $filter_query : '');

        $this->load->view('pengajuan/form', $data + $this->Gis_model->data_peta());
    }

    public function update($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            show_404();
        }

        $filters = $this->ambil_filters_get();
        $this->simpan_dengan_lokasi($id);
        $filters['kategori'] = $this->input->post('kategori', TRUE);
        $this->redirect_ke_dashboard($filters);
    }

    /**
     * Endpoint AJAX (GET): cek data duplikat / serupa berdasarkan Asal Proposal + Alamat
     * pada tahun yang sama dengan Tanggal Terima. Dipanggil dari form input/edit.
     */
    public function cek_duplikat()
    {
        // FALSE = tanpa xss_clean, karena nilai hanya dibandingkan lalu dikirim sebagai JSON
        $asal    = trim((string) $this->input->get('asal_surat', FALSE));
        $alamat  = trim((string) $this->input->get('alamat', FALSE));
        $tanggal = trim((string) $this->input->get('tanggal_terima', TRUE));
        $id      = (int) $this->input->get('id', TRUE);

        $respons = ['duplikat' => false];

        $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
        $tanggal_valid = $dt && $dt->format('Y-m-d') === $tanggal;

        if ($asal !== '' && $alamat !== '' && $tanggal_valid) {
            $hasil = $this->Pengajuan_model->cari_duplikat($asal, $alamat, $tanggal, $id);

            if (!empty($hasil)) {
                $label_kategori = [
                    'rumah_ibadah'      => 'Rumah Ibadah',
                    'lembaga_keagamaan' => 'Lembaga / Organisasi Keagamaan',
                ];

                $daftar     = [];
                $bulan_list = [];

                foreach ($hasil as $r) {
                    $kode_bulan = date('m', strtotime($r->tanggal_terima));
                    $nama_bulan = $this->nama_bulan[$kode_bulan] ?? $kode_bulan;

                    if (!in_array($nama_bulan, $bulan_list, true)) {
                        $bulan_list[] = $nama_bulan;
                    }

                    $daftar[] = [
                        'id'             => (int) $r->id,
                        'asal_surat'     => $r->asal_surat,
                        'alamat'         => $r->alamat,
                        'nomor_surat'    => $r->nomor_surat,
                        'kategori'       => $label_kategori[$r->kategori] ?? $r->kategori,
                        'tanggal_terima' => $r->tanggal_terima,
                        'bulan'          => $nama_bulan,
                        'tahun'          => date('Y', strtotime($r->tanggal_terima)),
                    ];
                }

                $respons = [
                    'duplikat'   => true,
                    'tahun'      => $dt->format('Y'),
                    'bulan_list' => $bulan_list,
                    'daftar'     => $daftar,
                ];
            }
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($respons));
    }

    public function tolak($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            show_404();
        }

        $filters = $this->ambil_filters_aksi(true);
        $row     = $this->Pengajuan_model->get_by_id($id);

        if (!$row) {
            $this->session->set_flashdata('pesan_tipe', 'error');
            $this->session->set_flashdata('pesan_aksi', 'Data pengajuan tidak ditemukan atau sudah dipindahkan sebelumnya.');
            $this->redirect_ke_dashboard($filters);
            return;
        }

        $alasan = $this->input->post('alasan_penolakan', TRUE);
        $hasil  = $this->Pengajuan_model->tolak($id, $alasan);

        if ($hasil) {
            $this->session->set_flashdata('pesan_tipe', 'success');
            $this->session->set_flashdata(
                'pesan_aksi',
                'Pengajuan dari "' . $row->asal_surat . '" (No. ' . $row->nomor_surat . ') berhasil ditolak dan dipindahkan ke Log.'
            );
        } else {
            $this->session->set_flashdata('pesan_tipe', 'error');
            $this->session->set_flashdata('pesan_aksi', 'Gagal menolak data pengajuan. Silakan coba lagi.');
        }

        $this->redirect_ke_dashboard($filters);
    }

    public function hapus($id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            show_404();
        }

        $filters = $this->ambil_filters_aksi();
        $row     = $this->Pengajuan_model->get_by_id($id);

        if (!$row) {
            $this->session->set_flashdata('pesan_tipe', 'error');
            $this->session->set_flashdata('pesan_aksi', 'Data pengajuan tidak ditemukan atau sudah dipindahkan sebelumnya.');
            $this->redirect_ke_dashboard($filters);
            return;
        }

        $hasil = $this->Pengajuan_model->delete($id);

        if ($hasil) {
            $this->session->set_flashdata('pesan_tipe', 'success');
            $this->session->set_flashdata(
                'pesan_aksi',
                'Pengajuan dari "' . $row->asal_surat . '" (No. ' . $row->nomor_surat . ') berhasil dihapus dan dipindahkan ke Log.'
            );
        } else {
            $this->session->set_flashdata('pesan_tipe', 'error');
            $this->session->set_flashdata('pesan_aksi', 'Gagal menghapus data pengajuan. Silakan coba lagi.');
        }

        $this->redirect_ke_dashboard($filters);
    }

    public function log()
    {
        $status = $this->input->get('status', TRUE);
        $status = in_array($status, ['ditolak', 'dihapus'], true) ? $status : '';
        $filters = $this->ambil_filters_get();
        $filters['sort_tgl_efektif'] = ($filters['sort_tgl'] === 'desc') ? 'desc' : 'asc';

        $data['judul']             = 'Log Surat Ditolak & Dihapus';
        $data['halaman_aktif']     = 'log';
        $data['filter_status']     = $status;
        $data['filters']           = $filters;
        $data['daftar_tahun']      = $this->Pengajuan_model->get_daftar_tahun();
        $data['log_stats']         = $this->Pengajuan_model->get_log_stats();
        $data['logs_rumah_ibadah'] = $this->Pengajuan_model->get_logs_by_kategori('rumah_ibadah', $status, $filters);
        $data['logs_lembaga']      = $this->Pengajuan_model->get_logs_by_kategori('lembaga_keagamaan', $status, $filters);

        $this->load->view('pengajuan/log', $data);
    }

    public function hapus_log($id = null)
    {
        $id = (int) $id;
        if ($id <= 0) {
            show_404();
        }

        $filters = $this->ambil_filters_get();
        $status = $this->input->get('status', TRUE);
        $status = in_array($status, ['ditolak', 'dihapus'], true) ? $status : '';

        $dihapus = $this->Pengajuan_model->delete_log($id);
        $this->session->set_flashdata(
            $dihapus ? 'success' : 'error',
            $dihapus ? 'Catatan log berhasil dihapus.' : 'Catatan log gagal dihapus atau tidak ditemukan.'
        );

        $query = [];
        foreach ($this->whitelist_filter as $key) {
            $val = $filters[$key] ?? '';
            if ($val !== '' && $val !== null) {
                $query[$key] = $val;
            }
        }
        if ($status !== '') {
            $query['status'] = $status;
        }

        $redirect_url = site_url('pengajuan/log') . (!empty($query) ? '?' . http_build_query($query) : '');
        redirect($redirect_url);
    }

    public function ekstrak()
    {
        $filters = $this->ambil_filters_get();
        $filters['sort_tgl_efektif'] = ($filters['sort_tgl'] === 'desc') ? 'desc' : 'asc';

        $data['judul']                  = 'Ekstrak Data Pengajuan ke Excel';
        $data['halaman_aktif']          = 'ekstrak';
        $data['filters']                = $filters;
        $data['daftar_tahun']           = $this->Pengajuan_model->get_daftar_tahun();
        $data['pengajuan_rumah_ibadah'] = $this->Pengajuan_model->get_by_kategori('rumah_ibadah', $filters);
        $data['pengajuan_lembaga']      = $this->Pengajuan_model->get_by_kategori('lembaga_keagamaan', $filters);

        $this->load->view('pengajuan/ekstrak', $data);
    }

    public function download_excel()
    {
        $filters = $this->ambil_filters_get();
        $filters['sort_tgl_efektif'] = ($filters['sort_tgl'] === 'desc') ? 'desc' : 'asc';

        $rows_ri = $this->Pengajuan_model->get_by_kategori('rumah_ibadah', $filters);
        $rows_lk = $this->Pengajuan_model->get_by_kategori('lembaga_keagamaan', $filters);

        // Tentukan tahun pada judul
        $tahun_judul = date('Y');
        if (!empty($filters['tahun']) && preg_match('/^\d{4}$/', (string) $filters['tahun'])) {
            $tahun_judul = $filters['tahun'];
        } else {
            $all_rows = array_merge($rows_ri ?? [], $rows_lk ?? []);
            if (!empty($all_rows) && !empty($all_rows[0]->tanggal_terima)) {
                $parsed_year = date('Y', strtotime($all_rows[0]->tanggal_terima));
                if (!empty($parsed_year)) {
                    $tahun_judul = $parsed_year;
                }
            }
        }

        // Susun teks ringkasan filter untuk baris 3
        $teks_periode = 'Semua';
        if ($filters['bulan'] !== '' && $filters['tahun'] !== '') {
            $teks_periode = ($this->nama_bulan[$filters['bulan']] ?? $filters['bulan']) . ' ' . $filters['tahun'];
        } elseif ($filters['tahun'] !== '') {
            $teks_periode = 'Tahun ' . $filters['tahun'];
        } elseif ($filters['bulan'] !== '') {
            $teks_periode = 'Bulan ' . ($this->nama_bulan[$filters['bulan']] ?? $filters['bulan']) . ' (semua tahun)';
        }

        $teks_status = 'Semua';
        if ($filters['kelengkapan'] === 'belum_lengkap') {
            $teks_status = 'Belum Lengkap';
        } elseif ($filters['kelengkapan'] === 'lengkap') {
            $teks_status = 'Lengkap';
        }

        $info_filter = sprintf(
            'Periode: %s | Status Berkas: %s | Asal Proposal: %s | Bank: %s',
            $teks_periode,
            $teks_status,
            $filters['asal_surat'] !== '' ? $filters['asal_surat'] : 'Semua',
            $filters['bank'] !== '' ? $filters['bank'] : 'Semua'
        );

        // Muat file template buatan sendiri
        $template_path = APPPATH . 'templates/template_pengajuan.xlsx';
        if (!file_exists($template_path)) {
            show_error('File template Excel tidak ditemukan di: ' . $template_path, 500);
            return;
        }

        $spreadsheet = IOFactory::load($template_path);

        $judul_excel = 'Agenda Proposal Masuk Biro Kesra Setda Prov. Kalbar '
            . ($filters['tahun'] !== '' ? 'Tahun ' . $filters['tahun'] : '· Semua tahun');

        // Isi sheet Kategori 1 (Rumah Ibadah)
        if (empty($filters['kategori']) || $filters['kategori'] === 'rumah_ibadah') {
            $sheet_ri = $spreadsheet->getSheetByName('Kategori 1');
            if ($sheet_ri) {
                $this->isi_sheet_pengajuan($sheet_ri, $rows_ri, 'rumah_ibadah', $judul_excel, $info_filter);
            }
        } else {
            $sheet_ri = $spreadsheet->getSheetByName('Kategori 1');
            if ($sheet_ri) {
                $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($sheet_ri));
            }
        }

        // Isi sheet Kategori 2 (Lembaga / Organisasi Keagamaan)
        if (empty($filters['kategori']) || $filters['kategori'] === 'lembaga_keagamaan') {
            $sheet_lk = $spreadsheet->getSheetByName('Kategori 2');
            if ($sheet_lk) {
                $this->isi_sheet_pengajuan($sheet_lk, $rows_lk, 'lembaga_keagamaan', $judul_excel, $info_filter);
            }
        } else {
            $sheet_lk = $spreadsheet->getSheetByName('Kategori 2');
            if ($sheet_lk) {
                $spreadsheet->removeSheetByIndex($spreadsheet->getIndex($sheet_lk));
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        // Nama file mengikuti periode dan status berkas yang difilter
        $bagian_periode = '';
        if ($filters['tahun'] !== '') {
            $bagian_periode .= '_' . $filters['tahun'];
        }
        if ($filters['bulan'] !== '') {
            $bagian_periode .= '_' . strtolower($this->nama_bulan[$filters['bulan']]);
        }
        if ($filters['kelengkapan'] !== '') {
            $bagian_periode .= '_' . $filters['kelengkapan'];
        }
        $nama_file = 'data_pengajuan_hibah' . $bagian_periode . '_' . date('Ymd_His') . '.xlsx';

        // Bersihkan semua output buffer (spasi/BOM/notice) agar binary .xlsx tidak corrupt
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nama_file . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Isi data ke worksheet template (Kategori 1: A-R, Kategori 2: A-S)
     * mulai baris ke-6 dengan tetap mempertahankan style template.
     */
    private function isi_sheet_pengajuan($sheet, $rows, $kategori, $judul_excel, $info_filter)
    {
        $last_col  = ($kategori === 'lembaga_keagamaan') ? 'S' : 'R';
        $start_row = 6;

        $sheet->setCellValueExplicit('A1', $judul_excel, DataType::TYPE_STRING);
        // Keep the merged headers and dimensions of the existing template.
        $header = $sheet->getStyle("A4:{$last_col}5");
        $header->getFont()->setBold(true)->getColor()->setRGB('143E32');
        $header->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('D6EEE0');
        $sheet->getStyle("A1:{$last_col}3")->getFont()->getColor()->setRGB('18654C');

        // Paksa ukuran kertas cetak ke Folio / F4, Landscape, Fit to 1 page wide
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_FOLIO);
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setFitToPage(true);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setHorizontalCentered(false);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(4, 5);

        // Kunci margin agar tetap konsisten: ruang kosong di kiri (3 cm) & mepet kanan (0,5 cm)
        // Nilai margin di PhpSpreadsheet dalam satuan inci (1 inci = 2,54 cm)
        $margins = $sheet->getPageMargins();
        $margins->setLeft(3.0 / 2.54);
        $margins->setRight(0.5 / 2.54);
        $margins->setTop(1.0 / 2.54);
        $margins->setBottom(1.0 / 2.54);
        $margins->setHeader(0.8 / 2.54);
        $margins->setFooter(0.8 / 2.54);

        // Hapus sisa baris kosong di bawah baris 6 bawaan template (baris 7-15)
        $highest_row = $sheet->getHighestRow();
        if ($highest_row > $start_row) {
            $sheet->removeRow($start_row + 1, $highest_row - $start_row);
        }

        if (empty($rows)) {
            $pesan = ($kategori === 'lembaga_keagamaan')
                ? 'Tidak ada data kategori Lembaga / Organisasi Keagamaan.'
                : 'Tidak ada data kategori Rumah Ibadah.';
            $sheet->mergeCells("A{$start_row}:{$last_col}{$start_row}");
            $sheet->setCellValue("A{$start_row}", $pesan);
            $sheet->getStyle("A{$start_row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            return;
        }

        $total_rows = count($rows);

        // Gandakan style baris 6 PER KOLOM ke semua baris data berikutnya
        // (duplicateStyle pada range hanya menyalin style sel pertama/A6 ke seluruh baris)
        if ($total_rows > 1) {
            $end_row      = $start_row + $total_rows - 1;
            $last_col_idx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($last_col);
            for ($c = 1; $c <= $last_col_idx; $c++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $sheet->duplicateStyle(
                    $sheet->getStyle("{$col}{$start_row}"),
                    "{$col}" . ($start_row + 1) . ":{$col}{$end_row}"
                );
            }
        }

        $no = 1;
        foreach ($rows as $idx => $p) {
            $r = $start_row + $idx;

            $sheet->setCellValue("A{$r}", $no++);

            // Tanggal Terima (B)
            $this->isi_sel_tanggal($sheet, "B{$r}", $p->tanggal_terima ?? '');

            $sheet->setCellValueExplicit("C{$r}", (string) ($p->asal_surat ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$r}", (string) ($p->alamat ?? '-'), DataType::TYPE_STRING);

            // Kontak Pengurus (E) dipaksa String agar angka 0 di depan tidak hilang
            $kontak = trim((string) ($p->kontak_pengurus ?? ''));
            $sheet->setCellValueExplicit("E{$r}", $kontak !== '' ? $kontak : '-', DataType::TYPE_STRING);

            $sheet->setCellValueExplicit("F{$r}", (string) ($p->nomor_surat ?? '-'), DataType::TYPE_STRING);

            // Tanggal Proposal (G)
            $this->isi_sel_tanggal($sheet, "G{$r}", $p->tanggal_proposal ?? '');

            $sheet->setCellValue("H{$r}", !empty($p->surat_permohonan_gubernur) ? 'Ada' : 'Tidak');
            $sheet->setCellValue("I{$r}", !empty($p->proposal) ? 'Ada' : 'Tidak');
            $sheet->setCellValue("J{$r}", !empty($p->sk_pengurus_panitia) ? 'Ada' : 'Tidak');
            $sheet->setCellValue("K{$r}", !empty($p->rekomendasi_kabupaten_kota) ? 'Ada' : 'Tidak');
            $sheet->setCellValueExplicit("L{$r}", (string) ($p->bank ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("M{$r}", !empty($p->ktp) ? 'Ada' : 'Tidak');

            if ($kategori === 'lembaga_keagamaan') {
                $sheet->setCellValue("N{$r}", !empty($p->akta_notaris) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("O{$r}", !empty($p->npwp_lembaga) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("P{$r}", !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("Q{$r}", !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("R{$r}", !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("S{$r}", (float) ($p->rab ?? 0));
            } else {
                $sheet->setCellValue("N{$r}", !empty($p->gambar_desain_foto) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("O{$r}", !empty($p->rekomendasi_lurah_desa) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("P{$r}", !empty($p->rekomendasi_camat) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("Q{$r}", !empty($p->rekomendasi_kementerian_agama) ? 'Ada' : 'Tidak');
                $sheet->setCellValue("R{$r}", (float) ($p->rab ?? 0));
            }

            // Tinggi baris otomatis menyesuaikan teks panjang
            $sheet->getRowDimension($r)->setRowHeight(-1);
        }
    }

    /**
     * Tulis tanggal ke sel Excel sebagai nilai tanggal asli dengan format dd/mm/yyyy.
     */
    private function isi_sel_tanggal($sheet, $cell_coord, $tgl_str)
    {
        $tgl_str = trim((string) $tgl_str);
        if ($tgl_str === '' || $tgl_str === '0000-00-00') {
            $sheet->setCellValue($cell_coord, '-');
            return;
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', substr($tgl_str, 0, 10), new DateTimeZone('UTC'));
        if ($dt === false) {
            $ts = strtotime($tgl_str);
            if ($ts === false) {
                $sheet->setCellValueExplicit($cell_coord, $tgl_str, DataType::TYPE_STRING);
                return;
            }
            $dt = new DateTimeImmutable(date('Y-m-d', $ts) . ' 00:00:00', new DateTimeZone('UTC'));
        }

        $sheet->setCellValue($cell_coord, ExcelDate::PHPToExcel($dt));
        $sheet->getStyle($cell_coord)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
    }

    /**
     * Export PDF ukuran F4 Landscape (215mm x 330mm), margin kiri 3 cm & kanan 0,5 cm,
     * agar hasil cetak seragam di semua laptop Windows/Mac tanpa atur driver printer.
     */
    public function download_pdf()
    {
        $filters = $this->ambil_filters_get();
        $filters['sort_tgl_efektif'] = ($filters['sort_tgl'] === 'desc') ? 'desc' : 'asc';

        $data['filters']                = $filters;
        $data['pengajuan_rumah_ibadah'] = $this->Pengajuan_model->get_by_kategori('rumah_ibadah', $filters);
        $data['pengajuan_lembaga']      = $this->Pengajuan_model->get_by_kategori('lembaga_keagamaan', $filters);

        $html = $this->load->view('pengajuan/pdf_export', $data, TRUE);

        $options = new DompdfOptions();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Arial');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');

        // F4 dalam satuan point (1 inci = 25.4 mm = 72 pt): 215mm x 330mm
        $f4_paper = [0, 0, (215 * 72) / 25.4, (330 * 72) / 25.4];
        $dompdf->setPaper($f4_paper, 'landscape');
        $dompdf->render();

        $bagian_periode = '';
        if ($filters['tahun'] !== '') {
            $bagian_periode .= '_' . $filters['tahun'];
        }
        if ($filters['bulan'] !== '') {
            $bagian_periode .= '_' . strtolower($this->nama_bulan[$filters['bulan']]);
        }
        if ($filters['kelengkapan'] !== '') {
            $bagian_periode .= '_' . $filters['kelengkapan'];
        }
        $nama_file = 'data_pengajuan_hibah' . $bagian_periode . '_' . date('Ymd_His') . '.pdf';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        // Attachment => false agar langsung terbuka di tab baru (bisa preview & Ctrl+P)
        $dompdf->stream($nama_file, ['Attachment' => false]);
        exit;
    }
}