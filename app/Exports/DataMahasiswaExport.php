<?php

namespace App\Exports;

use App\Helpers\Adr;
use App\Models\Jurusan;
use App\Models\Mahasiswa;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class DataMahasiswaExport extends DefaultValueBinder implements FromView, ShouldAutoSize, WithCustomValueBinder
{
    public $jur_id;
    public $angkatan;

    public function __construct($jur_id = 'all', $angkatan = 'all')
    {
        $this->jur_id = $jur_id;
        $this->angkatan = $angkatan;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value) && preg_match('/^(0\d+|\d{10,})$/', $value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function view(): View
    {
        $query = Mahasiswa::query()
            ->with([
                'jurusan',
                'kecamatan',
                'ukt' => function ($q) {
                    $q->orderBy('byr_id', 'ASC');
                },
            ]);

        if ($this->jur_id && $this->jur_id !== 'all') {
            $query->where('mhs_jur_id', $this->jur_id);
            $data['jurusan'] = Jurusan::find($this->jur_id);
        } else {
            $data['jurusan'] = null;
        }

        if ($this->angkatan && $this->angkatan !== 'all') {
            $query->where('mhs_angkatan', $this->angkatan);
        }

        $data['mahasiswa'] = $query
            ->orderBy('mhs_angkatan', 'ASC')
            ->orderBy('mhs_jur_id', 'ASC')
            ->orderBy('mhs_nim', 'ASC')
            ->get();

        $data['jalurMap'] = array_flip(Adr::$jalurDaftar);
        $data['jenisDaftarMap'] = array_flip(Adr::$jenisDaftar);
        $data['jenisBiayaMap'] = array_flip(Adr::$jenisPembiayaan);

        return view('_excel.data_mhs', $data);
    }
}
