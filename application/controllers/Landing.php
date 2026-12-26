<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Landing extends CI_Controller {

    public function index()
    {
        $data['judul'] = 'Layanan Bantuan Hibah - Biro Kesejahteraan Rakyat Setda Prov. Kalbar';
        $this->load->view('landing/index', $data);
    }
}