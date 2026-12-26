<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Auth_model');
    }

    public function index()
    {
        if ($this->session->userdata('is_logged_in')) {
            redirect('dashboard');
        }

        $data['judul'] = 'Login - Layanan Bantuan Hibah & Kesejahteraan Rakyat';
        $this->load->view('auth/login',$data);
    }

    public function proses()
    {
        $username =$this->input->post('username', TRUE);
        $password =$this->input->post('password');

        if (empty($username) || empty($password)) {$this->session->set_flashdata('error', 'Username dan password wajib diisi.');
            redirect('landing');
        }

        $user =$this->Auth_model->cek_login($username,$password);

        if ($user) {
            $this->session->sess_regenerate(TRUE);$this->session->set_userdata([
                'is_logged_in' => TRUE,
                'user_id'      => $user->id,
                'username'     => $user->username,
                'nama_lengkap' => $user->nama_lengkap,
                'role'         => $user->role
            ]);
            redirect('dashboard');
        }

        $this->session->set_flashdata('error', 'Username atau password tidak sesuai.');
        redirect('landing');
    }

    public function logout()
    {
        $this->session->unset_userdata(['is_logged_in', 'user_id', 'username', 'nama_lengkap', 'role']);$this->session->sess_destroy();
        redirect('landing');
    }
}