<?php

namespace App\Models;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class Mahasiswa extends Authenticatable
{
    use Notifiable;

    protected static bool $pernyataanColumnChecked = false;

    public static function ensurePernyataanColumn(): void
    {
        if (self::$pernyataanColumnChecked) {
            return;
        }
        if (Schema::hasTable('tb_mahasiswa') && !Schema::hasColumn('tb_mahasiswa', 'mhs_pernyataan_at')) {
            Schema::table('tb_mahasiswa', function (Blueprint $table) {
                $table->timestamp('mhs_pernyataan_at')->nullable()->after('mhs_kunci_data');
            });
        }
        self::$pernyataanColumnChecked = true;
    }

    protected $table = 'tb_mahasiswa';
    protected $primaryKey = 'mhs_id';
    protected $guarded = [];
    protected $hidden = ['password'];

    public function krs()
    {
        return $this->hasMany(Krs::class, 'krs_mhs_id', 'mhs_id');
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class, 'nilai_mhs_id', 'mhs_id');
    }

    public function ukt()
    {
        return $this->hasMany(Bayar::class, 'byr_mhs_id', 'mhs_id');
    }

    // Belongs

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'mhs_jur_id', 'jur_id');
    }

    public function fakultas()
    {
        return $this->belongsTo(Fakultas::class, 'mhs_fk_id', 'fk_id');
    }

    public function pembimbing()
    {
        return $this->belongsTo(Dosen::class, 'mhs_dosen_id', 'ds_id');
    }

    public function kecamatan()
    {
        return $this->belongsTo(Kecamatan::class, 'mhs_kecamatan', 'kec_id');
    }

    public function keldes()
    {
        return $this->belongsTo(Keldes::class, 'mhs_kelurahan', 'kel_id');
    }

    public function _updateSemesterData()
    {
        // $mhs = self::find($this->mhs_id);
        $tas = TahunAjar::where('ta_kode', '>=', $this->mhs_angkatan.'0')->orderBy('ta_kode', 'ASC')->get();
        $mhs_semester_data = [];
        $index = 1;
        foreach ($tas as $ta) {
            $mhs_semester_data[$ta->ta_kode] = $index;
            $index++;
        }
        $this->mhs_semester_data = json_encode($mhs_semester_data);
        $this->mhs_semester = count($mhs_semester_data);
        $this->save();
    }

    public static function isEmptyRequiredValue($val, string $field = ''): bool
    {
        if ($field === 'mhs_kecamatan') {
            return empty($val) || (int) $val <= 0;
        }
        if ($val === null) {
            return true;
        }
        $trimmed = trim((string) $val);
        return in_array($trimmed, ['', '-', '_', '0000-00-00'], true);
    }

    public function getMissingRequiredFieldsByTab(): array
    {
        $tabs = [
            'Data Mahasiswa' => [
                'mhs_angkatan' => 'Tahun Masuk',
                'mhs_nim' => 'NIM',
                'mhs_nama' => 'Nama',
                'mhs_jk' => 'Jenis Kelamin',
                'mhs_agama' => 'Agama',
                'mhs_tgl_lahir' => 'Tanggal Lahir',
                'mhs_tmpt_lahir' => 'Tempat Lahir',
                'mhs_tlp' => 'No Telepon',
                'mhs_email' => 'Email',
                'mhs_jalur_daftar' => 'Jalur Pendaftaran',
                'mhs_jenis_daftar' => 'Jenis Pendaftaran',
                'mhs_jenis_biaya' => 'Jenis Pembiayaan',
                'mhs_tgl_masuk' => 'Tanggal Masuk Kuliah',
            ],
            'Alamat' => [
                'mhs_wn' => 'Kewarganegaraan',
                'mhs_nik' => 'NIK',
                'mhs_nisn' => 'NISN',
                'mhs_alamat' => 'Alamat',
                'mhs_kelurahan' => 'Kelurahan / Desa',
                'mhs_kecamatan' => 'Kecamatan',
                'mhs_kps' => 'Penerima KPS',
                'mhs_jenis_tinggal' => 'Jenis Tinggal',
                'mhs_transportasi' => 'Alat Transportasi',
            ],
            'Orang Tua' => [
                'mhs_ayah_nama' => 'Nama Ayah',
                'mhs_ibu_nama' => 'Nama Ibu',
            ],
        ];

        if ($this->mhs_kps === 'Ya') {
            $tabs['Alamat']['mhs_kps_no'] = 'No KPS';
        }

        $missing = [];
        foreach ($tabs as $tabName => $fields) {
            $tabMissing = [];
            foreach ($fields as $col => $label) {
                if (self::isEmptyRequiredValue($this->{$col} ?? null, $col)) {
                    $tabMissing[$col] = $label;
                }
            }
            if (!empty($tabMissing)) {
                $missing[$tabName] = $tabMissing;
            }
        }

        return $missing;
    }

    public function getMissingRequiredFieldsFlat(): array
    {
        $byTab = $this->getMissingRequiredFieldsByTab();
        $flat = [];
        foreach ($byTab as $fields) {
            foreach ($fields as $label) {
                $flat[] = $label;
            }
        }
        return $flat;
    }

    public function isBiodataComplete(): bool
    {
        return empty($this->getMissingRequiredFieldsFlat());
    }

    public function scopeIncompleteBiodata($query)
    {
        return $query->where(function ($q) {
            $stringCols = [
                'mhs_angkatan', 'mhs_nim', 'mhs_nama', 'mhs_jk', 'mhs_agama',
                'mhs_tmpt_lahir', 'mhs_tlp', 'mhs_email',
                'mhs_jalur_daftar', 'mhs_jenis_daftar', 'mhs_jenis_biaya',
                'mhs_wn', 'mhs_nik', 'mhs_nisn', 'mhs_alamat', 'mhs_kelurahan',
                'mhs_kps', 'mhs_jenis_tinggal', 'mhs_transportasi',
                'mhs_ayah_nama', 'mhs_ibu_nama',
            ];
            foreach ($stringCols as $col) {
                $q->orWhereNull($col)
                    ->orWhere($col, '')
                    ->orWhere($col, '-')
                    ->orWhere($col, '_');
            }
            $q->orWhereNull('mhs_tgl_lahir')->orWhere('mhs_tgl_lahir', '0000-00-00');
            $q->orWhereNull('mhs_tgl_masuk')->orWhere('mhs_tgl_masuk', '0000-00-00');
            $q->orWhereNull('mhs_kecamatan')->orWhere('mhs_kecamatan', 0);
            $q->orWhere(function ($sub) {
                $sub->where('mhs_kps', 'Ya')
                    ->where(function ($k) {
                        $k->whereNull('mhs_kps_no')
                            ->orWhere('mhs_kps_no', '')
                            ->orWhere('mhs_kps_no', '-')
                            ->orWhere('mhs_kps_no', '_');
                    });
            });
        });
    }
}
