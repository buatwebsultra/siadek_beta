<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkripsiBimbingan extends Model
{
    protected $table = 'tb_skripsi_bimbingan';
    protected $primaryKey = 'bimb_id';
    protected $guarded = [];

    public function skripsi()
    {
        return $this->belongsTo(Skripsi::class, 'bimb_skripsi_id', 'skripsi_id');
    }

    public function dosen()
    {
        return $this->belongsTo(Dosen::class, 'bimb_dosen_id', 'ds_id');
    }

    public function getStatusBadgeHtml(): string
    {
        $map = [
            0 => '<label class="label label-warning">Menunggu Review</label>',
            1 => '<label class="label label-success">ACC / Lanjut</label>',
            2 => '<label class="label label-danger">Revisi</label>',
        ];

        return $map[$this->bimb_status] ?? '<label class="label label-default">-</label>';
    }
}
