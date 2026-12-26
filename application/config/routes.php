<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$route['default_controller']      = 'landing';

$route['landing']                 = 'landing/index';

$route['auth']                    = 'auth/index';
$route['auth/proses']             = 'auth/proses';
$route['auth/logout']             = 'auth/logout';

$route['dashboard'] = 'pengajuan/dashboard';
$route['pengajuan']               = 'pengajuan/index';
$route['pengajuan/tambah']        = 'pengajuan/tambah';
$route['pengajuan/simpan']        = 'pengajuan/simpan';
$route['pengajuan/edit/(:num)']   = 'pengajuan/edit/$1';
$route['pengajuan/update/(:num)'] = 'pengajuan/update/$1';
$route['pengajuan/tolak/(:num)']  = 'pengajuan/tolak/$1';
$route['pengajuan/hapus/(:num)']  = 'pengajuan/hapus/$1';
$route['pengajuan/log']           = 'pengajuan/log';
$route['pengajuan/ekstrak']        = 'pengajuan/ekstrak';
$route['pengajuan/download_excel'] = 'pengajuan/download_excel';

$route['404_override']            = '';
$route['translate_uri_dashes']    = FALSE;