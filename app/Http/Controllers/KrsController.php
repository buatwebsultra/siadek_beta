<?php

namespace App\Http\Controllers;

use App\Helpers\AuditLogHelper;
use App\Helpers\KrsHelper;
use App\Helpers\SkripsiHelper;
use App\Models\{Bayar, Dosen, Jurusan, Krs, Mahasiswa, Matkul, Skripsi, TahunAjar};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;

class KrsController extends Controller
{
    public function index()
    {
    }

    public function getMahasiswaDetail(Request $request)
    {
        $mhs = Mahasiswa::with('jurusan')->find($request->krs_mhs_id);
        if (!$mhs) {
            return response()->json([
                'status' => false,
                'msg' => 'Data mahasiswa tidak ditemukan.',
            ]);
        }

        $ta = $request->krs_ta_id ? TahunAjar::find($request->krs_ta_id) : null;
        $taKode = $ta ? $ta->ta_kode : $request->krs_ta_kode;
        $ukt = KrsHelper::getLatestUkt($mhs->mhs_id, $taKode, $request->krs_semester);

        if (!$ukt) {
            return response()->json([
                'status' => false,
                'msg' => 'Pembayaran UKT semester ' . $request->krs_semester . ($taKode ? " (TA {$taKode})" : '') . ' belum ada. Silakan unggah bukti pembayaran terlebih dahulu.',
            ]);
        }

        if ($ukt->byr_status == 2) {
            $alasan = (!empty($ukt->byr_ket) && $ukt->byr_ket !== '-') ? ' (Catatan: ' . $ukt->byr_ket . ')' : '';
            return response()->json([
                'status' => false,
                'msg' => 'Pembayaran UKT semester ' . $request->krs_semester . ' Tidak Valid / Ditolak' . $alasan . '. Silakan unggah ulang bukti pembayaran di menu Pembayaran SPP.',
            ]);
        }

        if ($ukt->byr_status != 1) {
            return response()->json([
                'status' => false,
                'msg' => 'Pembayaran UKT semester ' . $request->krs_semester . ($taKode ? " (TA {$taKode})" : '') . ' sedang menunggu validasi Admin Keuangan.',
            ]);
        }

        $krsQuery = Krs::where('krs_mhs_id', $mhs->mhs_id);
        if ($ta) {
            $krsQuery->where('krs_ta_id', $ta->ta_id);
        } else {
            $krsQuery->where('krs_semester', $request->krs_semester);
        }

        $data['totSks'] = $krsQuery->with('matkul')->get()->sum(function ($item) {
            return $item->matkul ? (int) $item->matkul->matkul_sks : 0;
        });
        $data['maxSks'] = KrsHelper::getMaxSksByJurusan($mhs->jurusan);
        $data['isBiodataComplete'] = $mhs->isBiodataComplete();
        $data['missingBiodata'] = $mhs->getMissingRequiredFieldsFlat();

        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function data($kode = null)
    {
        $guard = Auth::getDefaultDriver();
        $data = collect();
        $param = explode('-', (string) $kode); // semester - mhs_id - ta_id
        $taId = $param[2] ?? null;

        if ($guard == 'admin') {
            if (!empty($param[1]) && !empty($taId)) {
                $data = Krs::where('krs_mhs_id', $param[1])
                    ->where('krs_ta_id', $taId)
                    ->whereHas('matkul')
                    ->with(['matkul', 'matkul.ruang'])
                    ->get()
                    ->sortBy([
                        'matkul.matkul_hari_order',
                        'matkul.matkul_jadwal',
                    ]);
            }
        } elseif ($guard == 'student') {
            if (isset($param[1], $taId) && Auth::id() == $param[1]) {
                $data = Krs::where('krs_mhs_id', $param[1])
                    ->where('krs_ta_id', $taId)
                    ->whereHas('matkul')
                    ->orderBy('krs_id', 'DESC')
                    ->with(['matkul', 'matkul.ruang'])
                    ->get()
                    ->sortBy([
                        'matkul.matkul_hari_order',
                        'matkul.matkul_jadwal',
                    ]);
            }
        }

        $taObj = $taId ? TahunAjar::find($taId) : null;
        $ta_status = $taObj ? $taObj->ta_status : 0;

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('ruang_nama', function ($row) {
                return ($row->matkul && $row->matkul->ruang) ? $row->matkul->ruang->ruang_nama : '-';
            })
            ->addColumn('dosens', function ($row) {
                if (!$row->matkul || empty($row->matkul->matkul_dosen)) {
                    return [];
                }
                $id_ds = json_decode($row->matkul->matkul_dosen, true);
                if (!is_array($id_ds)) {
                    return [];
                }
                $id_ds = array_values(array_filter($id_ds));
                if (empty($id_ds)) {
                    return [];
                }
                return Dosen::select(['ds_nama', 'ds_gelar'])
                    ->whereIn('ds_id', $id_ds)
                    ->get()
                    ->toArray();
            })
            ->addColumn('menu', function ($row) use ($guard, $ta_status) {
                $raw = '';
                if ($guard == 'admin') {
                    $raw =
                        '<a class="dropdown-toggle addon-btn" data-toggle="dropdown" aria-expanded="true">
                                <i class="icofont icofont-navigation-menu"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item pointer" onclick="initDelete(`deleteKrs`, ' .
                        $row->krs_id .
                        ')"><i class="icofont icofont-trash text-danger"></i>Hapus</a>
                            </div>';
                } else {
                    if ($ta_status == 1 || $ta_status == '1') {
                        $raw =
                            '<a class="pointer text-danger" onclick="initDelete(`deleteKrs`, ' .
                            $row->krs_id .
                            ')"><i class="icofont icofont-trash text-danger"></i> Hapus</a>';
                    }
                }
                return $raw;
            })
            ->rawColumns(['menu'])
            ->make(true);
    }

    public function get($id)
    {
    }

    public function create(Request $request)
    {
        $ta = TahunAjar::find($request->krs_ta_id);
        if (!$ta || $ta->ta_status != 1) {
            return response()->json([
                'status' => false,
                'msg' => 'Tahun ajaran (' . ($ta ? $ta->ta_kode : '-') . ') terkunci. Pengambilan mata kuliah tidak dapat diproses!',
            ]);
        }
        try {
            $user = Auth::id();
            $mhs = Mahasiswa::with('jurusan')->find($user);
            if (!$mhs) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Data mahasiswa tidak ditemukan.',
                ]);
            }

            if ((int) $mhs->mhs_status !== 1) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Hanya mahasiswa berstatus Aktif yang dapat mengisi KRS.',
                ]);
            }

            // Wajib lengkapi biodata bertanda bintang (*) terlebih dahulu sebelum mengisi KRS
            $missingBiodata = $mhs->getMissingRequiredFieldsFlat();
            if (!empty($missingBiodata)) {
                return response()->json([
                    'status' => false,
                    'msg' => "Anda wajib melengkapi seluruh kolom Data Diri bertanda bintang (*) terlebih dahulu sebelum mengisi KRS!\n\nKolom belum lengkap: " . implode(', ', $missingBiodata),
                ]);
            }

            // Cek pembayaran UKT sudah valid pada Tahun Ajaran / Semester ini
            $ukt = KrsHelper::getLatestUkt($mhs->mhs_id, $ta->ta_kode, $request->krs_semester);
            if (!$ukt || (int) $ukt->byr_status !== 1) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Pembayaran SPP/UKT Anda pada Tahun Ajaran ' . $ta->ta_kode . ' belum divalidasi. Pengambilan KRS tidak dapat diproses.',
                ]);
            }

            $matkul = Matkul::find($request->krs_matkul_id);
            if (!$matkul || (int) $matkul->matkul_jur_id !== (int) $mhs->mhs_jur_id) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Mata kuliah tidak valid untuk Program Studi Anda.',
                ]);
            }

            $cek = Krs::where('krs_mhs_id', $user)
                ->where('krs_matkul_id', $request->krs_matkul_id)
                ->where('krs_ta_id', $request->krs_ta_id)
                ->count();
            if ($cek >= 1) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Mata kuliah ini sudah diambil pada Tahun Ajaran ' . $ta->ta_kode . '!',
                ]);
            }

            $totSks = Krs::where('krs_mhs_id', $user)
                ->where('krs_ta_id', $request->krs_ta_id)
                ->with('matkul')
                ->get()
                ->sum(function ($item) {
                    return $item->matkul ? (int) $item->matkul->matkul_sks : 0;
                });

            $maxSks = KrsHelper::getMaxSksByJurusan($mhs->jurusan);
            if ($totSks + (int) $matkul->matkul_sks > $maxSks) {
                return response()->json([
                    'status' => false,
                    'msg' => "Total SKS melebihi batas maksimal Program Studi ({$maxSks} SKS). Saat ini Anda sudah mengambil {$totSks} SKS + {$matkul->matkul_sks} SKS = " . ($totSks + (int) $matkul->matkul_sks) . ' SKS.',
                    'data' => [
                        $totSks,
                        $matkul->matkul_sks,
                        $totSks + $matkul->matkul_sks,
                    ],
                ]);
            }

            $sudah = Krs::where('krs_mhs_id', $user)
                ->where('krs_matkul_id', $request->krs_matkul_id)
                ->count();
            if ($sudah >= 1) {
                Krs::where('krs_mhs_id', $user)
                    ->where('krs_matkul_id', $request->krs_matkul_id)
                    ->update(['krs_is_pernah' => 1]);
            }

            Krs::create([
                'krs_mhs_id' => $user,
                'krs_matkul_id' => $request->krs_matkul_id,
                'krs_ta_id' => $request->krs_ta_id,
                'krs_semester' => $request->krs_semester,
            ]);
            return response()->json([
                'status' => true,
                'msg' => 'Mata kuliah berhasil diambil (' . ($totSks + (int) $matkul->matkul_sks) . ' / ' . $maxSks . ' SKS).',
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
    }

    public function delete(Request $request)
    {
        try {
            $krs = Krs::find($request->id);
            if (!$krs) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Data KRS tidak ditemukan!',
                ]);
            }
            $guard = Auth::getDefaultDriver();
            if ($guard == 'student') {
                if ($krs->krs_mhs_id != Auth::id()) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Akses dibatasi!',
                    ]);
                }
                $ta = TahunAjar::find($krs->krs_ta_id);
                if (!$ta || (int) $ta->ta_status !== 1) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Tahun ajaran sudah terkunci. Mata kuliah tidak dapat dibatalkan!',
                    ]);
                }
            }
            if ($krs->krs_nilai_avg > 0) {
                return response()->json([
                    'status' => false,
                    'msg' =>
                    'Penilaian sudah ada. Data tidak diijinkan untuk dihapus!',
                ]);
            }

            // Cegah penghapusan KRS Skripsi/KTI/COC jika mahasiswa masih terdaftar di Manajemen Skripsi/KTI/COC
            $skripsiMatkulIds = SkripsiHelper::getSkripsiMatkulIds();
            if (in_array($krs->krs_matkul_id, $skripsiMatkulIds)) {
                SkripsiHelper::ensureTablesExist();
                $stillRegistered = Skripsi::where('skripsi_mhs_id', $krs->krs_mhs_id)->exists();
                if ($stillRegistered) {
                    return response()->json([
                        'status' => false,
                        'msg' => 'Mata kuliah ini masih terdaftar pada Manajemen Skripsi / KTI / COC. Hubungi Admin/Kaprodi untuk menghapus data di Manajemen Skripsi / KTI / COC terlebih dahulu.',
                    ]);
                }
            }

            $krs->delete();
            return response()->json([
                'status' => true,
                'msg' => 'Mata kuliah dibatalkan',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'msg' => 'Data tidak diijinkan untuk dihapus!',
            ]);
        }
    }

    public function print($kode = null)
    {
        try {
            $param = explode('-', (string) $kode); // semester - mhs_id - ta_id
            $data = [];

            $ijin = true;
            $guard = Auth::getDefaultDriver();
            if ($guard == 'student' && Auth::id() != ($param[1] ?? null)) {
                abort(403);
            }

            if ($ijin) {
                $data['mhs'] = Mahasiswa::where('mhs_id', $param[1])
                    ->with(['jurusan', 'pembimbing'])
                    ->firstOrFail();
                $krss = Krs::where('krs_mhs_id', $param[1])
                    ->where('krs_ta_id', $param[2])
                    ->whereHas('matkul')
                    ->orderBy('krs_id', 'DESC')
                    ->with(['matkul', 'matkul.ruang'])
                    ->get()
                    ->sortBy([
                        'matkul.matkul_hari_order',
                        'matkul.matkul_jadwal',
                    ]);

                $krsKirim = [];
                foreach ($krss as $krs) {
                    $id_ds = json_decode($krs->matkul->matkul_dosen, true) ?? [];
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
                    $krs->dosens = $arrDsn;
                    $krsKirim[] = $krs;
                }

                $data['krss'] = $krsKirim;
                $data['ta'] = TahunAjar::find($param[2]);
                $data['jurusan'] = Jurusan::where('jur_id', $data['mhs']->mhs_jur_id)
                    ->with('pimpinan')
                    ->first();
            }
            return view('pages.print_krs', $data);
        } catch (\Throwable $th) {
            return redirect()
                ->back()
                ->with('error', 'Terjadi kesalahan saat mencetak KRS. Mohon periksa data mahasiswa.');
        }
    }

    /**
     * Simpan pengaturan Batas Maksimal SKS KRS per Program Studi (oleh Admin atau Kaprodi)
     */
    public function updateMaxSks(Request $request)
    {
        KrsHelper::ensureMaxSksColumn();
        $guard = Auth::getDefaultDriver();

        if ($guard == 'admin') {
            $limits = $request->input('max_sks', []);
            if (is_array($limits)) {
                foreach ($limits as $jurId => $val) {
                    $sksVal = max(1, min(30, (int) $val));
                    Jurusan::where('jur_id', $jurId)->update(['jur_max_sks' => $sksVal]);
                }
            }
            AuditLogHelper::log(
                'PENGATURAN_AKADEMIK',
                'UBAH_BATAS_SKS_KRS',
                'Seluruh Program Studi',
                'Admin memperbarui batas maksimal SKS KRS per Program Studi.'
            );
            return redirect()->back()->with('success', 'Batas maksimal SKS KRS per Program Studi berhasil disimpan.');
        }

        $jurId = Auth::user()->ds_jur_id;
        $sksVal = max(1, min(30, (int) $request->jur_max_sks));
        Jurusan::where('jur_id', $jurId)->update(['jur_max_sks' => $sksVal]);
        $jur = Jurusan::find($jurId);
        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'UBAH_BATAS_SKS_KRS',
            'Prodi: ' . ($jur ? $jur->jur_nama : $jurId),
            "Kaprodi mengubah batas maksimal SKS KRS menjadi {$sksVal} SKS."
        );
        return redirect()->back()->with('success', "Batas maksimal SKS KRS berhasil diperbarui menjadi {$sksVal} SKS.");
    }
}
