<?php

namespace App\Http\Controllers;

use App\Helpers\AuditLogHelper;
use App\Models\Dosen;
use App\Models\Matkul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\DataTables;

class MatkulController extends Controller
{
    public function index()
    {
    }

    public function getMatkulPenilaian($kode = null)
    {
        $param = explode('-', $kode); // krs_ta_id
        $ta = $param[0];
        $data = Matkul::whereJsonContains('matkul_dosen', json_encode(Auth::id()))
            ->whereHas('krs', function ($query) use ($ta) {
                $query->where('krs_ta_id', $ta);
            })
            ->with(['jurusan', 'ruang'])
            ->get();

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('jadwal', function ($row) {
                return $row->matkul_jadwal . ' - ' . $row->matkul_end;
            })
            ->addColumn('jurnama', function ($row) {
                return $row->jurusan->jur_nama .
                    ' (' .
                    $row->jurusan->jur_jenjang .
                    ')';
            })
            ->addColumn('menu', function ($row) use ($ta) {
                $kode = $ta . '-' . $row->matkul_id;
                $raw =
                    '<a href="' .
                    route('lecturer.penilaian.detail', $kode) .
                    '" class="btn btn-sm btn-round hor-grd btn-grd-info "><i class="icofont icofont-safety"></i> Detail Nilai</a>';
                return $raw;
            })
            ->rawColumns(['menu'])
            ->make(true);
    }

    public function getDetailJadwal(Request $request)
    {
        $data['matkul'] = Matkul::where('matkul_id', $request->matkul_id)
            ->with(['jurusan', 'ruang'])
            ->first();
        $data['msiswa'] = $data['matkul']
            ->krs()
            ->where('krs_ta_id', $request->krs_ta_id)
            ->whereHas('mahasiswa')
            ->get();
        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function data($kode = 'all', Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $level = 0;
        $takenMatkulIds = [];
        if ($guard == 'admin') {
            if ($kode == 'all') {
                $data = Matkul::select('*');
            } else {
                $data = Matkul::where('matkul_jur_id', $kode);
            }
            $data
                ->orderBy('matkul_jur_id', 'ASC')
                ->orderBy('matkul_semester', 'ASC')
                ->orderBy('matkul_hari_order', 'ASC')
                ->with(['ruang', 'jurusan']);
        } else {
            $user = Auth::user();
            if (@$user->ds_level == 1) {
                $level = 1;
                $data = Matkul::where('matkul_jur_id', $user->ds_jur_id)
                    ->orderBy('matkul_semester', 'ASC')
                    ->orderBy('matkul_hari_order', 'ASC')
                    ->with(['ruang', 'jurusan'])
                    ->get();
            } else {
                $param = explode('-', (string) $kode); // tipe , jurusan
                $data = Matkul::where('matkul_tipe', $param[0] ?? '')
                    ->where('matkul_jur_id', $param[1] ?? 0)
                    ->orderBy('matkul_semester', 'ASC')
                    ->orderBy('matkul_hari_order', 'ASC')
                    ->with(['ruang', 'jurusan'])
                    ->get();

                if ($guard == 'student' && $request->filled('ta_id')) {
                    $takenMatkulIds = \App\Models\Krs::where('krs_mhs_id', Auth::id())
                        ->where('krs_ta_id', $request->ta_id)
                        ->pluck('krs_matkul_id')
                        ->flip()
                        ->all();
                }
            }
        }

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('ruang_nama', function ($row) {
                return $row->ruang ? $row->ruang->ruang_nama : '-';
            })
            ->addColumn('jadwal', function ($row) {
                $raw =
                    ($row->matkul_hari ?: '-') .
                    '<br>' .
                    ($row->matkul_jadwal ?: '-') .
                    ' - ' .
                    ($row->matkul_end ?: '-');
                return $raw;
            })
            ->addColumn('dosens', function ($row) {
                $id_ds = json_decode($row->matkul_dosen, true) ?? [];
                $arrDsn = [];
                if (is_array($id_ds)) {
                    foreach ($id_ds as $dns) {
                        if (!$dns) {
                            continue;
                        }
                        $xx = Dosen::select(['ds_nama', 'ds_gelar'])
                            ->where('ds_id', $dns)
                            ->first();
                        if ($xx) {
                            $arrDsn[] = $xx;
                        }
                    }
                }
                return $arrDsn;
            })
            ->addColumn('periode', function ($row) {
                return $row->matkul_semester . ' (' . $row->matkul_tipe . ')';
            })
            ->addColumn('menu', function ($row) use ($guard, $level, $takenMatkulIds) {
                $raw = '';
                if ($guard == 'admin' || $level == 1) {
                    $raw =
                        '<a class="dropdown-toggle addon-btn" data-toggle="dropdown" aria-expanded="true">
                                <i class="icofont icofont-navigation-menu"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item pointer" onclick="initEdit(' .
                        $row->matkul_id .
                        ')"><i class="icofont icofont-ui-edit"></i>Edit</a>
                                <div role="separator" class="dropdown-divider"></div>
                                <a class="dropdown-item pointer" onclick="initDelete(`deleteMatkul`, ' .
                        $row->matkul_id .
                        ')"><i class="icofont icofont-trash text-danger"></i>Hapus</a>
                            </div>';
                } else {
                    if (isset($takenMatkulIds[$row->matkul_id])) {
                        $raw = '<span class="badge badge-secondary"><i class="icofont icofont-check-circled"></i> Sudah Diambil</span>';
                    } else {
                        $raw =
                            '<button type="button" onclick="ambilKuliah(' .
                            $row->matkul_id .
                            ')" class="btn btn-sm btn-mat btn-success">Ambil</button>';
                    }
                }
                return $raw;
            })
            ->rawColumns(['jadwal', 'menu'])
            ->make(true);
    }

    public function get($id)
    {
        $data = Matkul::where('matkul_id', $id)->first();
        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function _cekKode($kode, $jur_id = null)
    {
        $qr = Matkul::where('matkul_kode', $kode);
        if ($jur_id) {
            $qr->where('matkul_jur_id', $jur_id);
        }
        if ($qr->count() > 0) {
            return true;
        } else {
            return false;
        }
    }

    public function create(Request $request)
    {
        try {
            if ($this->_cekKode(@$request->matkul_kode, @$request->matkul_jur_id)) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Kode mata kuliah sudah ada, harap menggunakan kode yang lain',
                ]);
            }
            $dsn = [@$request->matkul_dosen1, @$request->matkul_dosen2];
            $matkul = Matkul::create([
                'matkul_jur_id' => $request->matkul_jur_id,
                'matkul_dosen' => json_encode($dsn),
                'matkul_ruang_id' => $request->matkul_ruang_id,
                'matkul_kode' => $request->matkul_kode,
                'matkul_nama' => $request->matkul_nama,
                'matkul_semester' => $request->matkul_semester,
                'matkul_sks' => $request->matkul_sks,
                'matkul_hari_order' => $request->matkul_hari_order,
                'matkul_jadwal' => $request->matkul_jadwal,
                'matkul_end' => $request->matkul_end,
                'matkul_tipe' => $request->matkul_tipe,
            ]);
            $matkul->setNamaHari();
            $matkul->save();
            AuditLogHelper::log(
                'PENGATURAN_AKADEMIK',
                'TAMBAH_MATA_KULIAH',
                "MK: {$matkul->matkul_kode} - {$matkul->matkul_nama}",
                "Menambahkan mata kuliah baru ({$matkul->matkul_kode} - {$matkul->matkul_nama}, {$matkul->matkul_sks} SKS, Semester {$matkul->matkul_semester})."
            );
            return response()->json([
                'status' => true,
                'msg' => 'Mata Kuliah berhasil ditambahkan',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'msg' => 'Terjadi kesalahan. Mohon periksa data anda',
                'detail' => $th->getMessage(),
            ]);
        }
    }

    public function update(Request $request)
    {
        try {
            $matkul = Matkul::find($request->matkul_id);
            if ($matkul->matkul_kode != $request->matkul_kode) {
                if ($this->_cekKode(@$request->matkul_kode, @$request->matkul_jur_id)) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Kode mata kuliah sudah ada, harap menggunakan kode yang lain',
                    ]);
                }
            }

            $dsn = [@$request->matkul_dosen1, @$request->matkul_dosen2];
            Matkul::where('matkul_id', $request->matkul_id)->update([
                'matkul_jur_id' => $request->matkul_jur_id,
                'matkul_dosen' => $dsn,
                'matkul_ruang_id' => $request->matkul_ruang_id,
                'matkul_kode' => $request->matkul_kode,
                'matkul_nama' => $request->matkul_nama,
                'matkul_semester' => $request->matkul_semester,
                'matkul_sks' => $request->matkul_sks,
                'matkul_hari_order' => $request->matkul_hari_order,
                'matkul_jadwal' => $request->matkul_jadwal,
                'matkul_end' => $request->matkul_end,
                'matkul_tipe' => $request->matkul_tipe,
            ]);

            $matkul = Matkul::find($request->matkul_id);
            $matkul->setNamaHari();
            $matkul->save();
            AuditLogHelper::log(
                'PENGATURAN_AKADEMIK',
                'EDIT_MATA_KULIAH',
                "MK: {$matkul->matkul_kode} - {$matkul->matkul_nama}",
                "Memperbarui data/jadwal mata kuliah ({$matkul->matkul_kode} - {$matkul->matkul_nama}, {$matkul->matkul_hari} {$matkul->matkul_jadwal}-{$matkul->matkul_end})."
            );
            return response()->json([
                'status' => true,
                'msg' => 'Perubahan tersimpan',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'msg' => 'Terjadi kesalahan. Mohon periksa data anda',
                'detail' => $th->getMessage(),
            ]);
        }
    }

    public function delete(Request $request)
    {
        try {
            $mkDel = Matkul::find($request->id);
            Matkul::where('matkul_id', $request->id)->delete();
            if ($mkDel) {
                AuditLogHelper::log(
                    'PENGATURAN_AKADEMIK',
                    'HAPUS_MATA_KULIAH',
                    "MK: {$mkDel->matkul_kode} - {$mkDel->matkul_nama}",
                    "Menghapus mata kuliah ({$mkDel->matkul_kode} - {$mkDel->matkul_nama})."
                );
            }
            return response()->json([
                'status' => true,
                'msg' => 'Mata Kuliah berhasil dihapus',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'msg' => 'Data tidak diijinkan untuk dihapus!',
            ]);
        }
    }
}
