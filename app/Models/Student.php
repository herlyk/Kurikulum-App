<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $guarded = [];

    public const FIELD_GROUPS = [
        'Identitas dan Kontak' => [
            'nama' => ['label' => 'Nama', 'type' => 'text'],
            'nipd' => ['label' => 'NIPD', 'type' => 'text'],
            'jenis_kelamin' => ['label' => 'Jenis Kelamin', 'type' => 'text'],
            'nisn' => ['label' => 'NISN', 'type' => 'text'],
            'tempat_lahir' => ['label' => 'Tempat Lahir', 'type' => 'text'],
            'tanggal_lahir' => ['label' => 'Tanggal Lahir', 'type' => 'date'],
            'nik' => ['label' => 'NIK', 'type' => 'text'],
            'agama' => ['label' => 'Agama', 'type' => 'text'],
            'alamat' => ['label' => 'Alamat', 'type' => 'text'],
            'rt' => ['label' => 'RT', 'type' => 'text'],
            'rw' => ['label' => 'RW', 'type' => 'text'],
            'dusun' => ['label' => 'Dusun', 'type' => 'text'],
            'kelurahan' => ['label' => 'Kelurahan', 'type' => 'text'],
            'kecamatan' => ['label' => 'Kecamatan', 'type' => 'text'],
            'kode_pos' => ['label' => 'Kode Pos', 'type' => 'text'],
            'jenis_tinggal' => ['label' => 'Jenis Tinggal', 'type' => 'text'],
            'alat_transportasi' => ['label' => 'Alat Transportasi', 'type' => 'text'],
            'telepon' => ['label' => 'Telepon', 'type' => 'text'],
            'no_hp' => ['label' => 'No HP', 'type' => 'text'],
            'email' => ['label' => 'E-Mail', 'type' => 'email'],
            'skhun' => ['label' => 'SKHUN', 'type' => 'text'],
            'penerima_kps' => ['label' => 'Penerima KPS', 'type' => 'text'],
            'no_kps' => ['label' => 'No. KPS', 'type' => 'text'],
        ],
        'Data Ayah' => [
            'nama_ayah' => ['label' => 'Nama Ayah', 'type' => 'text'],
            'tahun_lahir_ayah' => ['label' => 'Tahun Lahir', 'type' => 'text'],
            'jenjang_pendidikan_ayah' => ['label' => 'Jenjang Pendidikan', 'type' => 'text'],
            'pekerjaan_ayah' => ['label' => 'Pekerjaan', 'type' => 'text'],
            'penghasilan_ayah' => ['label' => 'Penghasilan', 'type' => 'text'],
            'nik_ayah' => ['label' => 'NIK', 'type' => 'text'],
        ],
        'Data Ibu' => [
            'nama_ibu' => ['label' => 'Nama Ibu', 'type' => 'text'],
            'tahun_lahir_ibu' => ['label' => 'Tahun Lahir', 'type' => 'text'],
            'jenjang_pendidikan_ibu' => ['label' => 'Jenjang Pendidikan', 'type' => 'text'],
            'pekerjaan_ibu' => ['label' => 'Pekerjaan', 'type' => 'text'],
            'penghasilan_ibu' => ['label' => 'Penghasilan', 'type' => 'text'],
            'nik_ibu' => ['label' => 'NIK', 'type' => 'text'],
        ],
        'Data Wali' => [
            'nama_wali' => ['label' => 'Nama Wali', 'type' => 'text'],
            'tahun_lahir_wali' => ['label' => 'Tahun Lahir', 'type' => 'text'],
            'jenjang_pendidikan_wali' => ['label' => 'Jenjang Pendidikan', 'type' => 'text'],
            'pekerjaan_wali' => ['label' => 'Pekerjaan', 'type' => 'text'],
            'penghasilan_wali' => ['label' => 'Penghasilan', 'type' => 'text'],
            'nik_wali' => ['label' => 'NIK', 'type' => 'text'],
        ],
        'Akademik dan Bantuan' => [
            'rombel_saat_ini' => ['label' => 'Rombel Saat Ini', 'type' => 'text'],
            'no_peserta_ujian_nasional' => ['label' => 'No Peserta Ujian Nasional', 'type' => 'text'],
            'no_seri_ijazah' => ['label' => 'No Seri Ijazah', 'type' => 'text'],
            'penerima_kip' => ['label' => 'Penerima KIP', 'type' => 'text'],
            'nomor_kip' => ['label' => 'Nomor KIP', 'type' => 'text'],
            'nama_di_kip' => ['label' => 'Nama di KIP', 'type' => 'text'],
            'nomor_kks' => ['label' => 'Nomor KKS', 'type' => 'text'],
            'no_registrasi_akta_lahir' => ['label' => 'No Registrasi Akta Lahir', 'type' => 'text'],
            'bank' => ['label' => 'Bank', 'type' => 'text'],
            'nomor_rekening_bank' => ['label' => 'Nomor Rekening Bank', 'type' => 'text'],
            'rekening_atas_nama' => ['label' => 'Rekening Atas Nama', 'type' => 'text'],
            'layak_pip' => ['label' => 'Layak PIP (usulan dari sekolah)', 'type' => 'text'],
            'alasan_layak_pip' => ['label' => 'Alasan Layak PIP', 'type' => 'text'],
            'kebutuhan_khusus' => ['label' => 'Kebutuhan Khusus', 'type' => 'text'],
            'sekolah_asal' => ['label' => 'Sekolah Asal', 'type' => 'text'],
            'anak_ke' => ['label' => 'Anak ke-berapa', 'type' => 'text'],
        ],
        'Kesehatan dan Data Lainnya' => [
            'lintang' => ['label' => 'Lintang', 'type' => 'text'],
            'bujur' => ['label' => 'Bujur', 'type' => 'text'],
            'no_kk' => ['label' => 'No KK', 'type' => 'text'],
            'berat_badan' => ['label' => 'Berat Badan', 'type' => 'text'],
            'tinggi_badan' => ['label' => 'Tinggi Badan', 'type' => 'text'],
            'lingkar_kepala' => ['label' => 'Lingkar Kepala', 'type' => 'text'],
            'jml_saudara_kandung' => ['label' => 'Jml. Saudara Kandung', 'type' => 'text'],
            'jarak_rumah_ke_sekolah_km' => ['label' => 'Jarak Rumah ke Sekolah (KM)', 'type' => 'text'],
        ],
    ];

    public static function fieldKeys(): array
    {
        $fields = [];

        foreach (self::FIELD_GROUPS as $group) {
            $fields = array_merge($fields, array_keys($group));
        }

        return $fields;
    }

    public static function dapodikHeaders(): array
    {
        $headers = [];

        foreach (self::FIELD_GROUPS as $group) {
            foreach ($group as $field => $definition) {
                $headers[$field] = $definition['label'];
            }
        }

        $headers['tahun_lahir_ayah'] = 'Tahun Lahir Ayah';
        $headers['jenjang_pendidikan_ayah'] = 'Jenjang Pendidikan Ayah';
        $headers['pekerjaan_ayah'] = 'Pekerjaan Ayah';
        $headers['penghasilan_ayah'] = 'Penghasilan Ayah';
        $headers['nik_ayah'] = 'NIK Ayah';
        $headers['tahun_lahir_ibu'] = 'Tahun Lahir Ibu';
        $headers['jenjang_pendidikan_ibu'] = 'Jenjang Pendidikan Ibu';
        $headers['pekerjaan_ibu'] = 'Pekerjaan Ibu';
        $headers['penghasilan_ibu'] = 'Penghasilan Ibu';
        $headers['nik_ibu'] = 'NIK Ibu';
        $headers['tahun_lahir_wali'] = 'Tahun Lahir Wali';
        $headers['jenjang_pendidikan_wali'] = 'Jenjang Pendidikan Wali';
        $headers['pekerjaan_wali'] = 'Pekerjaan Wali';
        $headers['penghasilan_wali'] = 'Penghasilan Wali';
        $headers['nik_wali'] = 'NIK Wali';

        return $headers;
    }
}
