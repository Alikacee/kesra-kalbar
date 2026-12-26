<?php
defined('BASEPATH') OR exit;

class Gis extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('is_logged_in')) redirect('auth');
        $this->load->model('Gis_model');
    }

    public function index()
    {
        $this->load->view('gis/form', $this->Gis_model->data_peta() + [
            'judul'=>'Tambah data GIS', 'halaman_aktif'=>'gis',
            'pilihan'=>(int)$this->input->get('masjid')
        ]);
    }

    public function simpan()
    {
        if ($this->input->method() !== 'post') show_404();
        if (!$this->Gis_model->token_valid($this->input->post('gis_token'))) {
            show_error('Sesi formulir sudah berakhir. Muat ulang halaman.',403);
        }
        $id = filter_var($this->input->post('masjid_id'), FILTER_VALIDATE_INT);
        try {
            $point = $this->Gis_model->posisi($this->input->post('latitude'), $this->input->post('longitude'));
            if (!$id || !$this->Gis_model->simpan($id, $point)) {
                throw new InvalidArgumentException('Lokasi belum tersimpan. Periksa pilihan masjid.');
            }
            $this->session->set_flashdata('pesan_aksi', 'Lokasi masjid tersimpan di Kota Pontianak.');
            redirect('dashboard?masjid='.$id);
        } catch (InvalidArgumentException $e) {
            $this->session->set_flashdata('pesan_tipe','error');
            $this->session->set_flashdata('pesan_aksi',$e->getMessage());
            redirect('gis?masjid='.(int)$id);
        }
    }
}
