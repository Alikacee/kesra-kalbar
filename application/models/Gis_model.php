<?php
defined('BASEPATH') OR exit;

class Gis_model extends CI_Model
{
    public function daftar()
    {
        return $this->db->select('id,nama,alamat,latitude,longitude,kecamatan')
            ->order_by('nama')->order_by('id')->get('gis_masjid')->result();
    }

    public function data_peta()
    {
        $ready = $this->db->table_exists('gis_masjid');
        $token = $this->session->userdata('gis_token');
        if (!$token) {
            $token = bin2hex(random_bytes(24));
            $this->session->set_userdata('gis_token', $token);
        }
        return ['gis_siapan'=>$ready, 'masjid'=>$ready ? $this->daftar() : [], 'gis_token'=>$token];
    }

    // GeoJSON stores [longitude, latitude]. Exclude interior rings.
    private function dalam_cincin($x, $y, $ring)
    {
        $inside = false;
        $j = count($ring)-1;
        foreach ($ring as $i=>[$xi,$yi]) {
            [$xj,$yj] = $ring[$j];
            if (($yi > $y) !== ($yj > $y) && $x < ($xj-$xi)*($y-$yi)/($yj-$yi)+$xi) {
                $inside = !$inside;
            }
            $j=$i;
        }
        return $inside;
    }

    public function posisi($latitude, $longitude)
    {
        $values = [];
        foreach ([$latitude,$longitude] as $input) {
            if (!is_scalar($input) || !preg_match('/^[+-]?\d{1,3}([.,]\d+)?$/D',trim((string)$input))) {
                throw new InvalidArgumentException('Isi latitude dan longitude dalam angka desimal.');
            }
            $values[] = round((float)str_replace(',', '.', $input),7);
        }
        [$lat,$lng] = $values;
        $map = json_decode(file_get_contents(FCPATH.'assets/pontianak.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($map['features'] as $f) {
            foreach ($f['geometry']['coordinates'] as $rings) {
                if (!$this->dalam_cincin($lng,$lat,$rings[0])) continue;
                foreach (array_slice($rings,1) as $hole) {
                    if ($this->dalam_cincin($lng,$lat,$hole)) continue 2;
                }
                return ['latitude'=>$lat, 'longitude'=>$lng, 'kecamatan'=>$f['properties']['name']];
            }
        }
        throw new InvalidArgumentException('Titik berada di luar batas Kota Pontianak. Periksa urutan latitude dan longitude.');
    }

    public function token_valid($token)
    {
        return is_string($token) && $token !== '' && hash_equals((string)$this->session->userdata('gis_token'),$token);
    }

    public function simpan($id, $posisi)
    {
        if (!$this->db->where('id', $id)->count_all_results('gis_masjid')) {
            throw new InvalidArgumentException('Pilih masjid yang terdaftar.');
        }
        return $this->db->where('id', $id)->update('gis_masjid', $posisi);
    }

    // One master record per normalized name and address, shared by repeated proposals.
    public function dari_pengajuan($post)
    {
        $nama = trim($post['asal_surat'] ?? '');
        $alamat = trim($post['alamat'] ?? '');
        $lat = $post['latitude'] ?? '';
        $lng = $post['longitude'] ?? '';
        $filled = $lat !== '' || $lng !== '';
        $mosque = ($post['kategori'] ?? '') === 'rumah_ibadah'
            && preg_match('/^(masjid|mesjid)\s/iu', $nama);
        if (!$mosque && !$filled) return null;
        if (!$mosque) throw new InvalidArgumentException('Koordinat GIS hanya untuk pengajuan masjid Kota Pontianak.');
        $local = preg_match('/\bpontianak\b/iu',$alamat)
            && !preg_match('/kabupaten pontianak|kab\.? pontianak|kubu raya|mempawah/iu',$alamat);
        if (!$filled && !$local) return null;
        if (!$this->db->table_exists('gis_masjid')) {
            if ($filled) throw new InvalidArgumentException('Impor GIS-Pontianak.sql terlebih dahulu.');
            return null;
        }
        $point = null;
        if ($filled) {
            if (!$this->token_valid($post['gis_token'] ?? null)) show_error('Sesi formulir sudah berakhir. Muat ulang halaman.',403);
            $point=$this->posisi($lat,$lng);
        }
        return compact('nama','alamat','point');
    }

    private function kecamatan_alamat($alamat)
    {
        $features = json_decode(file_get_contents(FCPATH.'assets/pontianak.json'),true)['features'];
        foreach ($features as $f) {
            $name = $f['properties']['name'];
            if (preg_match('/\b'.preg_quote($name,'/').'\b/iu',$alamat)) return $name;
        }
        foreach ($features as $f) {
            foreach ($f['properties']['kelurahan'] as $kel) {
                if (preg_match('/\b(?:kelurahan|kel\.?)\s*'.preg_quote($kel,'/').'\b/iu',$alamat)) {
                    return $f['properties']['name'];
                }
            }
        }
        return null;
    }

    public function sinkronkan($data)
    {
        if (!$data) return;
        $point = $data['point'];
        $sql = 'INSERT INTO gis_masjid (kunci,nama,alamat,latitude,longitude,kecamatan)
                VALUES (SHA2(CONCAT(LOWER(?),CHAR(10),LOWER(?)),256),?,?,?,?,?)
                ON DUPLICATE KEY UPDATE kunci=VALUES(kunci)';
        if ($point) {
            $sql .= ',latitude=VALUES(latitude),longitude=VALUES(longitude),kecamatan=VALUES(kecamatan)';
        }
        $this->db->query($sql,[$data['nama'],$data['alamat'],$data['nama'],$data['alamat'],
            $point['latitude'] ?? null,$point['longitude'] ?? null,$point['kecamatan'] ?? $this->kecamatan_alamat($data['alamat'])]);
    }
}
