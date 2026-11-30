<?php

namespace App\Exports;

use App\Helpers\SkripsiHelper;
use App\Models\Jurusan;
use App\Models\Skripsi;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class SkripsiExport extends DefaultValueBinder implements FromView, ShouldAutoSize, WithCustomValueBinder
{
    protected $jur_id;
    protected $ta_id;
    protected $status;

    public function __construct($jur_id = 'all', $ta_id = 'all', $status = 'all')
    {
        $this->jur_id = $jur_id;
        $this->ta_id = $ta_id;
        $this->status = $status;
    }

    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            if (preg_match('/^\d{5,}$/', $trimmed) || (preg_match('/^0\d+$/', $trimmed) && strlen($trimmed) > 1)) {
                $cell->setValueExplicit($trimmed, DataType::TYPE_STRING);
                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }

    public function view(): View
    {
        $query = Skripsi::query()
            ->whereHas('mahasiswa')
            ->with(['mahasiswa', 'jurusan', 'ta', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2']);

        $jurusan = null;
        if ($this->jur_id && $this->jur_id !== 'all') {
            $query->where('skripsi_jur_id', $this->jur_id);
            $jurusan = Jurusan::find($this->jur_id);
        }

        if ($this->ta_id && $this->ta_id !== 'all') {
            $query->where('skripsi_ta_id', $this->ta_id);
        }

        if ($this->status !== null && $this->status !== '' && $this->status !== 'all') {
            if ($this->status === 'plotted') {
                $query->where(function ($q) {
                    $q->whereNotNull('skripsi_pembimbing1_id')
                        ->orWhereNotNull('skripsi_pembimbing2_id')
                        ->orWhereNotNull('skripsi_penguji1_id')
                        ->orWhereNotNull('skripsi_penguji2_id');
                });
            } else {
                $query->where('skripsi_status', $this->status);
            }
        }

        $items = $query->get()->sortBy(function ($row) {
            $hasDosen = ($row->skripsi_pembimbing1_id || $row->skripsi_pembimbing2_id || $row->skripsi_penguji1_id || $row->skripsi_penguji2_id) ? 0 : 1;
            $jur = $row->skripsi_jur_id ?? 0;
            $nim = $row->mahasiswa ? $row->mahasiswa->mhs_nim : '';
            return sprintf('%d_%04d_%s', $hasDosen, $jur, $nim);
        })->values();

        $taConfig = $jurusan ? SkripsiHelper::getConfigByJurusan($jurusan) : [
            'jenis_nama' => 'Skripsi / KTI / COC',
            'jenis_singkat' => 'Skripsi/KTI/COC',
            'punya_pembimbing2' => true,
            'label_pembimbing1' => 'Pembimbing I',
        ];

        return view('_excel.data_skripsi', [
            'items' => $items,
            'jurusan' => $jurusan,
            'taConfig' => $taConfig,
        ]);
    }
}
