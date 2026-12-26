<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth_model extends CI_Model {

    private $table = 'users';

    public function cek_login($username, $password)
    {
        $user = $this->db->get_where($this->table, ['username' => trim($username)])->row();

        if ($user && hash_equals($user->password, md5($password))) {
            return $user;
        }

        return false;
    }
}