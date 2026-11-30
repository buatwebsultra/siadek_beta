<?php

namespace App\Http\Controllers;

use App\Helpers\AuditLogHelper;
use App\Models\Bayar;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Image;

class BayarController extends Controller
{
    public $arrayStatus = [
        '<label class="label label-lg label-warning"><i class="icofont icofont-ui-text-loading"></i> Diproses</label>',
        '<label class="label label-lg label-success"><i class="icofont icofont-checked"></i> Diverifikasi</label>',
        '<label class="label label-lg label-danger"><i class="icofont icofont-warning-alt"></i> Pembayaran tidak vallid</label>',
    ];

    public function get($id = null)
    {
        $data = Bayar::with('mahasiswa')->find($id);
        $data->upload_at = $data->created_at->format('Y-M-d H:i:s');
        return response()->json([
            'status' => true,
            'data' => $data,
        ]);
    }

    public function data($id = 'all')
    {
        $guard = Auth::getDefaultDriver();
        $user = Auth::user();
        $level = 0;

        if ($guard == 'admin') {
            if ($id == 'all') {
                $data = Bayar::where('byr_type', 'ukt')
                    ->orderBy('byr_id', 'DESC')
                    ->with(['mahasiswa', 'mahasiswa.jurusan']);
            } else {
                $data = Bayar::where('byr_type', 'ukt')
                    ->whereHas('mahasiswa', function ($query) use ($id) {
                        $query->where('mhs_jur_id', $id);
                    })
                    ->orderBy('byr_id', 'DESC')
                    ->with(['mahasiswa', 'mahasiswa.jurusan']);
            }
        } elseif ($guard == 'lecturer') {
            $level = $user->ds_level;
            $data = Bayar::where('byr_type', 'ukt')
                ->whereHas('mahasiswa', function ($query) use ($user) {
                    $query->where('mhs_jur_id', $user->ds_jur_id);
                })
                ->orderBy('byr_id', 'DESC')
                ->with(['mahasiswa', 'mahasiswa.jurusan']);
        } else {
            $data = Bayar::where('byr_type', 'ukt')
                ->where('byr_mhs_id', $user->mhs_id)
                ->orderBy('byr_id', 'DESC')
                ->with(['mahasiswa', 'mahasiswa.jurusan']);
        }

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('mhs', function ($row) {
                if (!$row->mahasiswa) {
                    return '<span class="text-danger">ID: ' . $row->byr_mhs_id . ' (Data Tidak Ditemukan)</span>';
                }
                return $row->mahasiswa->mhs_nim .
                    '<br>' .
                    $row->mahasiswa->mhs_nama;
            })
            ->addColumn('status', function ($row) {
                $html = $row->getStatusHtml();
                if ($row->byr_status == 2 && !empty($row->byr_ket) && $row->byr_ket !== '-') {
                    $html .= '<div class="m-t-5 text-danger" style="font-size: 8.5pt; white-space: normal; max-width: 240px; margin-left: auto; margin-right: auto;">'
                        . '<strong><i class="icofont icofont-info-circle"></i> Catatan:</strong> '
                        . e($row->byr_ket)
                        . '</div>';
                }
                return $html;
            })
            ->addColumn('upload_at', function ($row) {
                return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '-';
            })
            ->addColumn('menu', function ($row) use ($guard, $level) {
                $raw = '';
                if ($guard == 'admin' || $level == 1) {
                    $raw =
                        '<button type="button" onclick="initValidasi(`' .
                        $row->byr_bukti .
                        '`, ' .
                        $row->byr_id .
                        ')" class="btn btn-sm btn-success btn-outline-success"><i class="icofont icofont-check-circled"></i>Validasi</button>';
                } else {
                    $reuploadBtn = '';
                    if ($row->byr_status == 2) {
                        $reuploadBtn =
                            '<a class="dropdown-item pointer text-primary" onclick="initReupload(' .
                            $row->byr_id .
                            ')"><i class="icofont icofont-upload-alt text-primary"></i>Unggah Ulang Bukti</a>';
                    }

                    $hps =
                        '<a class="dropdown-item pointer" onclick="initDelete(`deleteUkt`, ' .
                        $row->byr_id .
                        ')"><i class="icofont icofont-trash text-danger"></i>Hapus</a>';

                    if ($row->byr_status == 1) {
                        $hps = '';
                    }
                    $raw =
                        '<a class="dropdown-toggle addon-btn" data-toggle="dropdown" aria-expanded="true">
                                <i class="icofont icofont-navigation-menu"></i>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right">
                                <a class="dropdown-item pointer" onclick="initBukti(`' .
                        $row->byr_id .
                        '`)"><i class="icofont icofont-info-circle"></i>Lihat Bukti</a>' .
                        $reuploadBtn .
                        '<div role="separator" class="dropdown-divider"></div>' .
                        $hps .
                        '</div>';
                }
                return $raw;
            })
            ->filterColumn('mhs', function ($query, $keyword) {
                $query->whereHas('mahasiswa', function ($q) use ($keyword) {
                    $q->where('mhs_nim', 'like', "%{$keyword}%")
                        ->orWhere('mhs_nama', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('mahasiswa.jurusan', function ($query, $keyword) {
                $query->whereHas('mahasiswa.jurusan', function ($q) use ($keyword) {
                    $q->where('jur_nama', 'like', "%{$keyword}%")
                        ->orWhere('jur_jenjang', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('status', function ($query, $keyword) {
                $keywordLower = strtolower($keyword);
                $statuses = [];
                if (strpos('tidak valid', $keywordLower) !== false || strpos('tidak', $keywordLower) !== false) {
                    $statuses[] = 2;
                }
                if (strpos('valid', $keywordLower) !== false || strpos('terverifikasi', $keywordLower) !== false || strpos('diverifikasi', $keywordLower) !== false) {
                    $statuses[] = 1;
                    if (!in_array(2, $statuses)) {
                        $statuses[] = 2;
                    }
                }
                if (strpos('proses', $keywordLower) !== false || strpos('diproses', $keywordLower) !== false) {
                    $statuses[] = 0;
                }

                if (!empty($statuses)) {
                    $query->whereIn('byr_id', function ($q) use ($statuses) {
                        $q->select('byr_id')
                            ->from('tb_bayar')
                            ->whereIn('byr_status', $statuses);
                    });
                }
            })
            ->filterColumn('upload_at', function ($query, $keyword) {
                $query->whereRaw("DATE_FORMAT(tb_bayar.created_at, '%Y-%m-%d %H:%i:%s') like ?", ["%{$keyword}%"]);
            })
            ->rawColumns(['mhs', 'status', 'menu'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $rules = [
            'file_ukt' => 'mimes:jpeg,jpg,png,pdf|max:2000', // max 10000kb
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->with('error', 'File tidak valid (Format harus JPG, PNG, atau PDF maksimal 2 MB)');
        } else {
            $mhs = Auth::user();
            $TASMT = explode('-', $request->byr_ta);
            $existing = null;

            if ($request->filled('byr_id')) {
                $existing = Bayar::where('byr_id', $request->byr_id)
                    ->where('byr_mhs_id', $mhs->mhs_id)
                    ->first();
            }

            if (!$existing && isset($TASMT[1])) {
                $existing = Bayar::where('byr_mhs_id', $mhs->mhs_id)
                    ->where('byr_semester', $TASMT[1])
                    ->first();
            }

            if ($existing) {
                if ($existing->byr_status == 1) {
                    return redirect()
                        ->back()
                        ->with(
                            'error',
                            'Bukti pembayaran semester ' . $existing->byr_semester . ' sudah diverifikasi dan tidak dapat diubah.'
                        );
                }

                if ($existing->byr_status == 0 && !$request->filled('byr_id')) {
                    return redirect()
                        ->back()
                        ->with(
                            'error',
                            'Bukti pembayaran semester ' . $existing->byr_semester . ' sudah ada dan sedang dalam proses verifikasi.'
                        );
                }
            }

            $file = $request->file('file_ukt');
            $ext = $file->getClientOriginalExtension();
            $lokasi = 'komponen/assets/images/ukt/';
            $taCode = $TASMT[0] ?? ($existing ? $existing->byr_ta : '');
            $smtCode = $TASMT[1] ?? ($existing ? $existing->byr_semester : '');
            $newName =
                'ukt_' . $mhs->mhs_nim . '_' . $taCode . '-' . $smtCode . '_' . time();

            if (in_array(strtolower($ext), ['jpg', 'jpeg', 'png'])) {
                $newName = $newName . '.jpg';
                Image::make($file)
                    ->encode('jpg', 100)
                    ->orientate()
                    ->resize(1300, null, function ($constraint) {
                        $constraint->aspectRatio();
                        $constraint->upsize();
                    })
                    ->save($lokasi . $newName);
            } else {
                $newName = $newName . '.' . $ext;
                $file->move($lokasi, $newName);
            }

            $angka = preg_replace("/[^0-9,]/", "", $request->byr_jml_bayar);
            $angka = str_replace(",", ".", $angka);

            if ($existing) {
                if (!empty($existing->byr_bukti) && file_exists($existing->byr_bukti)) {
                    @unlink($existing->byr_bukti);
                }
                $existing->update([
                    'byr_semester' => $smtCode,
                    'byr_ta' => $taCode,
                    'byr_nama' => $request->byr_nama,
                    'byr_bank' => $request->byr_bank,
                    'byr_rek_tuj' => $request->byr_rek_tuj,
                    'byr_tgl_bayar' => $request->byr_tgl_bayar,
                    'byr_jml_bayar' => $angka,
                    'byr_status' => 0,
                    'byr_bukti' => $lokasi . $newName,
                    'created_at' => now(),
                ]);
                $pesanSukses = 'Bukti pembayaran semester ' . $smtCode . ' berhasil diunggah ulang dan sedang diproses verifikasi.';
                AuditLogHelper::log(
                    'KEUANGAN_UKT',
                    'REUPLOAD_BUKTI_UKT',
                    "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
                    "Mengunggah ulang bukti pembayaran UKT Semester {$smtCode} (TA {$taCode}) sebesar Rp " . number_format((float) $angka, 0, ',', '.') . " ({$request->byr_bank})."
                );
            } else {
                Bayar::create([
                    'byr_mhs_id' => $mhs->mhs_id,
                    'byr_type' => 'ukt',
                    'byr_semester' => $smtCode,
                    'byr_ta' => $taCode,
                    'byr_nama' => $request->byr_nama,
                    'byr_bank' => $request->byr_bank,
                    'byr_rek_tuj' => $request->byr_rek_tuj,
                    'byr_tgl_bayar' => $request->byr_tgl_bayar,
                    'byr_jml_bayar' => $angka,
                    'byr_status' => 0,
                    'byr_bukti' => $lokasi . $newName,
                ]);
                $pesanSukses = 'Bukti pembayaran berhasil ditambahkan';
                AuditLogHelper::log(
                    'KEUANGAN_UKT',
                    'UPLOAD_BUKTI_UKT',
                    "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
                    "Mengunggah bukti pembayaran UKT Semester {$smtCode} (TA {$taCode}) sebesar Rp " . number_format((float) $angka, 0, ',', '.') . " ({$request->byr_bank})."
                );
            }

            //UPDATE STATUS MAHASISWA (Aktif)
            Mahasiswa::where('mhs_id', $mhs->mhs_id)->update(['mhs_status' => 1]);

            return redirect()
                ->back()
                ->with('success', $pesanSukses);
        }
    }

    public function delete(Request $request)
    {
        $bayar = Bayar::find($request->byr_id);
        if (!$bayar) {
            return response()->json([
                'status' => false,
                'msg' => 'Data pembayaran tidak ditemukan',
            ]);
        }
        $guard = Auth::getDefaultDriver();
        if ($guard == 'student' && $bayar->byr_mhs_id != Auth::id()) {
            return response()->json([
                'status' => false,
                'msg' => 'Akses dibatasi!',
            ]);
        }
        if ($bayar->byr_status == 1) {
            return response()->json([
                'status' => false,
                'msg' => 'Bukti pembayaran yang sudah divalidasi tidak dapat dihapus!',
            ]);
        }
        if (file_exists($bayar->byr_bukti)) {
            @unlink($bayar->byr_bukti);
        }
        $smtDel = $bayar->byr_semester;
        $taDel = $bayar->byr_ta;
        $bayar->delete();
        AuditLogHelper::log(
            'KEUANGAN_UKT',
            'HAPUS_BUKTI_UKT',
            'Bukti UKT Semester ' . $smtDel . ' (TA ' . $taDel . ')',
            'Menghapus bukti pembayaran UKT Semester ' . $smtDel . ' (TA ' . $taDel . ').'
        );
        return response()->json([
            'status' => true,
            'msg' => 'Bukti pembayaran berhasil dihapus',
        ]);
    }

    public function validasi(Request $request)
    {
        try {
            $ket = trim((string) ($request->byr_ket ?? ''));
            if ($request->byr_status == 2 && ($ket === '' || $ket === '-')) {
                return response()->json([
                    'status' => false,
                    'msg' => 'Mohon isi Keterangan / Alasan Penolakan terlebih dahulu agar mahasiswa mengetahui penyebab bukti pembayaran ditolak.',
                ]);
            }

            $bayarData = Bayar::with('mahasiswa')->where('byr_id', $request->byr_id)->first();
            Bayar::where('byr_id', $request->byr_id)->update([
                'byr_status' => $request->byr_status,
                'byr_ket' => $ket !== '' ? $ket : '-',
            ]);

            if ($bayarData) {
                $mhsLabel = $bayarData->mahasiswa ? "{$bayarData->mahasiswa->mhs_nim} - {$bayarData->mahasiswa->mhs_nama}" : "ID {$bayarData->byr_mhs_id}";
                $aksiKode = ($request->byr_status == 1) ? 'VALIDASI_UKT' : 'TOLAK_UKT';
                $statusTeks = ($request->byr_status == 1) ? 'DIVERIFIKASI (Valid)' : 'DITOLAK (Tidak Valid)';
                AuditLogHelper::log(
                    'KEUANGAN_UKT',
                    $aksiKode,
                    "Mahasiswa: {$mhsLabel}",
                    "Mengubah status UKT Semester {$bayarData->byr_semester} (TA {$bayarData->byr_ta}) menjadi {$statusTeks}. Catatan: " . ($ket !== '' ? $ket : '-')
                );
            }

            return response()->json([
                'status' => true,
                'msg' => 'Tindakan berhasil disimpan',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'msg' => 'Terjadi kesalahan. Mohon periksa data anda',
                'error' => $th,
            ]);
        }
    }
}
