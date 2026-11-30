<?php

namespace App\Http\Controllers\Tools;

use App\Exports\DataMahasiswaExport;
use App\Exports\MhsAkademikExport;
use App\Exports\NilaiMatkulExport;
use App\Exports\TemPenilaianExport;
use App\Helpers\AuditLogHelper;
use App\Http\Controllers\Controller;
use App\Imports\TemPenilaianImport;
use App\Models\Jurusan;
use App\Models\Matkul;
use App\Models\SetNilai;
use App\Models\TahunAjar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ExcelController extends Controller
{
    public function unduhTemPenilaian($kode)
    {
        return Excel::download(
            new TemPenilaianExport($kode),
            'template_penilaian_' . $kode . '_' . time() . '.xlsx'
        );
    }

    public function unduhHasilPenilaian($kode)
    {
        $param = explode('-', $kode); // ta_id, matkul_id

        $ta = TahunAjar::find($param[0]);
        $mk = Matkul::find($param[1]);

        if (!$ta || !$mk) {
            return redirect()
                ->back()
                ->with('error', 'Data tidak tersedia');
        }

        return Excel::download(
            new NilaiMatkulExport($kode),
            'hasil-penilaian_' . Str::slug($mk->matkul_nama) . '-' . $ta->ta_kode . '.xlsx'
        );
    }

    public function importPenilaian(Request $request)
    {
        $rules = [
            'file_nilai' => 'mimes:xlsx,xls|max:1200', // max 10000kb
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->with('error', 'File excel tidak valid');
        }

        $ds = Auth::user();
        $cekSet = SetNilai::where('sn_jur_id', $ds->ds_jur_id)->count();
        if ($cekSet <= 0) {
            return redirect()
                ->back()
                ->with(
                    'error',
                    'Setting penilaian belum dilakukan. Harap menghubungi Ketua Jurusan / Program Studi'
                );
        }
        Excel::import(
            new TemPenilaianImport($request->ta_id, $request->matkul_id),
            $request->file('file_nilai')
        );

        $sukses = session()->get('sukses_import', 0);
        session()->forget('sukses_import');

        $mkImport = Matkul::find($request->matkul_id);
        $taImport = TahunAjar::find($request->ta_id);
        $mkNama = $mkImport ? $mkImport->matkul_nama : "ID {$request->matkul_id}";
        $taKode = $taImport ? $taImport->ta_kode : "ID {$request->ta_id}";
        AuditLogHelper::log(
            'PENILAIAN',
            'IMPORT_NILAI_EXCEL',
            "Mata Kuliah: {$mkNama} (TA {$taKode})",
            "Mengimpor {$sukses} data nilai mahasiswa via file Excel pada mata kuliah {$mkNama} (TA {$taKode})."
        );

        return redirect()
            ->back()
            ->with(
                'success',
                'Import nilai sukses. ' .
                    $sukses .
                    ' Data nilai mahasiswa diimport'
            );
    }

    public function mhsAkademik(Request $request)
    {
        return Excel::download(
            new MhsAkademikExport($request->idds),
            'mhs_bimbingan_' . $request->idds . '_' . time() . '.xlsx'
        );
    }

    public function dataMahasiswa(Request $request)
    {
        $jurId = $request->export_jur_id ?? 'all';
        $angkatan = $request->export_angkatan ?? 'all';

        if ($jurId !== 'all') {
            $jurusan = Jurusan::find($jurId);
            $jurLabel = $jurusan ? $jurusan->jur_nama . '_' . $jurusan->jur_jenjang : 'prodi';
        } else {
            $jurLabel = 'semua_prodi';
        }

        $angLabel = $angkatan !== 'all' ? 'angkatan_' . $angkatan : 'semua_angkatan';
        $new = 'data_mahasiswa_' . $angLabel . '_' . $jurLabel;

        return Excel::download(
            new DataMahasiswaExport($jurId, $angkatan),
            Str::slug($new, '_') . '_' . time() . '.xlsx'
        );
    }
}
