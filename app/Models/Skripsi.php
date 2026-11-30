<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skripsi extends Model
{
    protected $table = 'tb_skripsi';
    protected $primaryKey = 'skripsi_id';
    protected $guarded = [];

    public function mahasiswa()
    {
        return $this->belongsTo(Mahasiswa::class, 'skripsi_mhs_id', 'mhs_id');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'skripsi_jur_id', 'jur_id');
    }

    public function ta()
    {
        return $this->belongsTo(TahunAjar::class, 'skripsi_ta_id', 'ta_id');
    }

    public function pembimbing1()
    {
        return $this->belongsTo(Dosen::class, 'skripsi_pembimbing1_id', 'ds_id');
    }

    public function pembimbing2()
    {
        return $this->belongsTo(Dosen::class, 'skripsi_pembimbing2_id', 'ds_id');
    }

    public function penguji1()
    {
        return $this->belongsTo(Dosen::class, 'skripsi_penguji1_id', 'ds_id');
    }

    public function penguji2()
    {
        return $this->belongsTo(Dosen::class, 'skripsi_penguji2_id', 'ds_id');
    }

    public function bimbingans()
    {
        return $this->hasMany(SkripsiBimbingan::class, 'bimb_skripsi_id', 'skripsi_id')->orderBy('bimb_tgl', 'DESC')->orderBy('bimb_id', 'DESC');
    }

    public function getStatusBadgeHtml(): string
    {
        $map = [
            0 => '<label class="label label-warning"><i class="icofont icofont-wall-clock"></i> Menunggu Verifikasi</label>',
            1 => '<label class="label label-info"><i class="icofont icofont-book-alt"></i> Disetujui / Bimbingan</label>',
            2 => '<label class="label label-danger"><i class="icofont icofont-warning-alt"></i> Revisi / Ditolak</label>',
            3 => '<label class="label label-primary"><i class="icofont icofont-presentation"></i> Seminar Proposal</label>',
            4 => '<label class="label label-primary"><i class="icofont icofont-chart-bar-graph"></i> Seminar Hasil</label>',
            5 => '<label class="label label-inverse"><i class="icofont icofont-graduate-alt"></i> Sidang Akhir</label>',
            6 => '<label class="label label-success"><i class="icofont icofont-checked"></i> Lulus / Selesai</label>',
        ];

        return $map[$this->skripsi_status] ?? '<label class="label label-default">Unknown</label>';
    }
}
