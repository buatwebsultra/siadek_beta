<?php

namespace App\Http\Controllers;

use App\Exports\SkripsiExport;
use App\Helpers\AuditLogHelper;
use App\Helpers\SkripsiHelper;
use App\Models\{Dosen, Jurusan, Mahasiswa, Ruang, Skripsi, SkripsiBimbingan, TahunAjar};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class SkripsiController extends Controller
{
    public function __construct()
    {
        SkripsiHelper::ensureTablesExist();
    }

    /**
     * Halaman Skripsi untuk Mahasiswa (/student/skripsi)
     */
    public function studentIndex()
    {
        $mhs = Mahasiswa::where('mhs_id', Auth::id())
            ->with(['jurusan', 'pembimbing'])
            ->first();

        $skripsi = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)
            ->with(['pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'ta'])
            ->first();

        $krsSkripsi = SkripsiHelper::getMahasiswaSkripsiKrs($mhs->mhs_id);

        $data['mhs'] = $mhs;
        $data['skripsi'] = $skripsi;
        $data['krsSkripsi'] = $krsSkripsi;
        $data['isEligible'] = ($mhs->mhs_status == 1 && $krsSkripsi !== null);
        $data['taConfig'] = SkripsiHelper::getConfigByJurusan($mhs->jurusan);
        return view('mahasiswa.skripsi', $data);
    }

    /**
     * Cek kemiripan / deteksi plagiasi judul terhadap seluruh judul di database
     */
    public function cekKemiripan(Request $request)
    {
        $judul = trim((string) $request->judul);
        if (strlen($judul) < 10) {
            return response()->json([
                'status' => true,
                'max_similarity' => 0,
                'matches' => [],
            ]);
        }

        $mhsId = Auth::guard('student')->id();
        $existing = $mhsId ? Skripsi::where('skripsi_mhs_id', $mhsId)->first() : null;
        $res = SkripsiHelper::cekKemiripanJudul($judul, $existing ? $existing->skripsi_id : null);

        return response()->json([
            'status' => true,
            'max_similarity' => $res['max_similarity'],
            'matches' => $res['matches'],
        ]);
    }

    /**
     * Mahasiswa mengajukan atau memperbarui judul Skripsi / KTI / COC
     */
    public function storePengajuan(Request $request)
    {
        $mhs = Mahasiswa::with('jurusan')->find(Auth::guard('student')->id());
        if (!$mhs) {
            return redirect()->back()->with('error', 'Akses tidak valid.');
        }

        $taConfig = SkripsiHelper::getConfigByJurusan($mhs->jurusan);
        $jenisOtomatis = $taConfig['jenis_nama'];

        if ($mhs->mhs_status != 1) {
            return redirect()->back()->with('error', 'Pengajuan ' . $jenisOtomatis . ' hanya dapat dilakukan oleh mahasiswa berstatus Aktif.');
        }

        $krsSkripsi = SkripsiHelper::getMahasiswaSkripsiKrs($mhs->mhs_id);
        if (!$krsSkripsi) {
            return redirect()->back()->with('error', 'Anda belum mengambil mata kuliah ' . $jenisOtomatis . ' pada KRS. Silakan ambil mata kuliah tersebut di menu KRS terlebih dahulu.');
        }

        $taAktif = TahunAjar::where('ta_status', 1)->first() ?? TahunAjar::orderBy('ta_kode', 'DESC')->first();
        $existing = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)->first();
        $isJudulLocked = ($existing && $existing->skripsi_status >= 1 && $existing->skripsi_status != 2);

        $rules = [
            'skripsi_judul' => $isJudulLocked ? 'nullable|string' : 'required|string|min:10',
            'file_proposal' => 'nullable|mimes:pdf,doc,docx|max:5120',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return redirect()->back()->with('error', 'Mohon lengkapi judul (minimal 10 karakter) dan pastikan file proposal berformat PDF/DOCX (maks 5 MB).');
        }

        // Deteksi plagiasi / kemiripan judul (hanya jika judul belum dikunci/disetujui)
        if (!$isJudulLocked) {
            $cekPlagiasi = SkripsiHelper::cekKemiripanJudul((string) $request->skripsi_judul, $existing ? $existing->skripsi_id : null);
            if ($cekPlagiasi['max_similarity'] >= 75.0) {
                $top = $cekPlagiasi['matches'][0] ?? null;
                $topInfo = $top ? ' ("' . $top['judul'] . '" - ' . $top['mahasiswa'] . ')' : '';
                return redirect()->back()->withInput()->with(
                    'error',
                    'Pengajuan ditolak otomatis! Judul terindikasi memiliki kemiripan sangat tinggi (' . $cekPlagiasi['max_similarity'] . '%) dengan judul yang sudah ada di database' . $topInfo . '. Mohon modifikasi judul Anda.'
                );
            }
        }

        $filePath = $existing ? $existing->skripsi_file_proposal : null;
        if ($request->hasFile('file_proposal')) {
            $lokasi = 'komponen/assets/files/skripsi/';
            if (!is_dir($lokasi)) {
                @mkdir($lokasi, 0775, true);
            }
            if ($filePath && file_exists($filePath)) {
                @unlink($filePath);
            }
            $file = $request->file('file_proposal');
            $ext = strtolower($file->getClientOriginalExtension());
            $newName = 'proposal_' . $mhs->mhs_nim . '_' . time() . '.' . $ext;
            $file->move($lokasi, $newName);
            $filePath = $lokasi . $newName;
        }

        if ($existing) {
            $newStatus = ($existing->skripsi_status == 2) ? 0 : $existing->skripsi_status;
            $updateData = [
                'skripsi_jenis' => $jenisOtomatis,
                'skripsi_abstrak' => $request->skripsi_abstrak,
                'skripsi_file_proposal' => $filePath,
                'skripsi_status' => $newStatus,
            ];
            if (!$isJudulLocked) {
                $updateData['skripsi_judul'] = $request->skripsi_judul;
                $updateData['skripsi_bidang'] = $request->skripsi_bidang;
            }
            $existing->update($updateData);
            AuditLogHelper::log(
                'PENGATURAN_AKADEMIK',
                'UPDATE_PENGAJUAN_SKRIPSI',
                "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
                "Memperbarui data pengajuan {$jenisOtomatis}."
            );
            return redirect()->back()->with('success', 'Data ' . $jenisOtomatis . ' berhasil diperbarui.');
        }

        Skripsi::create([
            'skripsi_mhs_id' => $mhs->mhs_id,
            'skripsi_jur_id' => $mhs->mhs_jur_id,
            'skripsi_ta_id' => $taAktif ? $taAktif->ta_id : null,
            'skripsi_jenis' => $jenisOtomatis,
            'skripsi_judul' => $request->skripsi_judul,
            'skripsi_bidang' => $request->skripsi_bidang,
            'skripsi_abstrak' => $request->skripsi_abstrak,
            'skripsi_file_proposal' => $filePath,
            'skripsi_status' => 0,
        ]);

        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'AJUKAN_JUDUL_SKRIPSI',
            "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
            "Mengajukan judul {$jenisOtomatis}: \"{$request->skripsi_judul}\"."
        );

        return redirect()->back()->with('success', 'Judul ' . $jenisOtomatis . ' berhasil diajukan. Menunggu verifikasi Kaprodi/Admin.');
    }

    /**
     * Mahasiswa menambahkan catatan log bimbingan
     */
    public function storeBimbingan(Request $request)
    {
        $mhs = Auth::guard('student')->user();
        $skripsi = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)->first();

        if (!$skripsi || $skripsi->skripsi_status == 0 || $skripsi->skripsi_status == 2) {
            return redirect()->back()->with('error', 'Judul Skripsi/KTI Anda harus disetujui terlebih dahulu sebelum mengisi log bimbingan.');
        }

        $validator = Validator::make($request->all(), [
            'bimb_dosen_id' => 'required',
            'bimb_tgl' => 'required|date',
            'bimb_bab' => 'required|string|max:150',
            'file_bimb' => 'nullable|mimes:pdf,doc,docx|max:5120',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', 'Mohon lengkapi data bimbingan dan pastikan lampiran berformat PDF/DOCX (maks 5 MB).');
        }

        $filePath = null;
        if ($request->hasFile('file_bimb')) {
            $lokasi = 'komponen/assets/files/skripsi/';
            if (!is_dir($lokasi)) {
                @mkdir($lokasi, 0775, true);
            }
            $file = $request->file('file_bimb');
            $ext = strtolower($file->getClientOriginalExtension());
            $newName = 'bimbingan_' . $mhs->mhs_nim . '_' . time() . '.' . $ext;
            $file->move($lokasi, $newName);
            $filePath = $lokasi . $newName;
        }

        SkripsiBimbingan::create([
            'bimb_skripsi_id' => $skripsi->skripsi_id,
            'bimb_dosen_id' => $request->bimb_dosen_id,
            'bimb_tgl' => $request->bimb_tgl,
            'bimb_bab' => $request->bimb_bab,
            'bimb_catatan_mhs' => $request->bimb_catatan_mhs,
            'bimb_file' => $filePath,
            'bimb_status' => 0,
        ]);

        return redirect()->back()->with('success', 'Catatan bimbingan berhasil ditambahkan.');
    }

    /**
     * Mahasiswa menghapus log bimbingan yang masih berstatus Menunggu Review (0)
     */
    public function deleteBimbingan(Request $request)
    {
        $mhs = Auth::guard('student')->user();
        $bimb = SkripsiBimbingan::with('skripsi')->find($request->bimb_id);

        if (!$bimb || !$bimb->skripsi || $bimb->skripsi->skripsi_mhs_id != $mhs->mhs_id) {
            return response()->json(['status' => false, 'msg' => 'Data bimbingan tidak ditemukan.']);
        }

        if ($bimb->bimb_status != 0) {
            return response()->json(['status' => false, 'msg' => 'Log bimbingan yang sudah direview dosen tidak dapat dihapus.']);
        }

        if ($bimb->bimb_file && file_exists($bimb->bimb_file)) {
            @unlink($bimb->bimb_file);
        }
        $bimb->delete();

        return response()->json(['status' => true, 'msg' => 'Catatan bimbingan berhasil dihapus.']);
    }

    /**
     * Mahasiswa mendaftar Seminar Proposal / Seminar Hasil / Sidang Akhir
     */
    public function daftarSidang(Request $request)
    {
        $mhs = Auth::guard('student')->user();
        $skripsi = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)->first();

        if (!$skripsi || $skripsi->skripsi_status < 1 || $skripsi->skripsi_status == 2) {
            return redirect()->back()->with('error', 'Judul belum disetujui.');
        }

        $validator = Validator::make($request->all(), [
            'tahap_sidang' => 'required|string|max:80',
            'file_naskah' => 'nullable|mimes:pdf,doc,docx|max:10240',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', 'File naskah harus berformat PDF/DOCX (maks 10 MB).');
        }

        if ($request->hasFile('file_naskah')) {
            $lokasi = 'komponen/assets/files/skripsi/';
            if (!is_dir($lokasi)) {
                @mkdir($lokasi, 0775, true);
            }
            if ($skripsi->skripsi_file_hasil && file_exists($skripsi->skripsi_file_hasil)) {
                @unlink($skripsi->skripsi_file_hasil);
            }
            $file = $request->file('file_naskah');
            $ext = strtolower($file->getClientOriginalExtension());
            $newName = 'naskah_' . $mhs->mhs_nim . '_' . time() . '.' . $ext;
            $file->move($lokasi, $newName);
            $skripsi->skripsi_file_hasil = $lokasi . $newName;
        }

        $skripsi->skripsi_sidang_tahap = 'Pengajuan ' . $request->tahap_sidang;
        $skripsi->save();

        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'DAFTAR_SIDANG_SKRIPSI',
            "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
            "Mengajukan pendaftaran {$request->tahap_sidang}."
        );

        return redirect()->back()->with('success', 'Pengajuan ' . $request->tahap_sidang . ' berhasil dikirim ke Program Studi / Admin.');
    }

    /**
     * Halaman Dosen Pembimbing & Penguji (/lecturer/skripsi)
     */
    public function lecturerIndex()
    {
        $dsId = Auth::id();
        $data['sebagaiPembimbing'] = Skripsi::where(function ($q) use ($dsId) {
            $q->where('skripsi_pembimbing1_id', $dsId)
                ->orWhere('skripsi_pembimbing2_id', $dsId);
        })
            ->whereHas('mahasiswa')
            ->with(['mahasiswa', 'jurusan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])
            ->orderBy('skripsi_id', 'DESC')
            ->get();

        $data['sebagaiPenguji'] = Skripsi::where(function ($q) use ($dsId) {
            $q->where('skripsi_penguji1_id', $dsId)
                ->orWhere('skripsi_penguji2_id', $dsId);
        })
            ->whereHas('mahasiswa')
            ->with(['mahasiswa', 'jurusan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])
            ->orderBy('skripsi_id', 'DESC')
            ->get();

        $data['dsId'] = $dsId;
        return view('dosen.skripsi', $data);
    }

    /**
     * Halaman Detail Bimbingan & Penilaian Mahasiswa untuk Dosen (/lecturer/skripsi/detail/{id})
     */
    public function lecturerDetail($id)
    {
        $dsId = Auth::id();
        $skripsi = Skripsi::with(['mahasiswa.jurusan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'bimbingans.dosen'])
            ->findOrFail($id);

        $isAuthorized = in_array($dsId, [
            $skripsi->skripsi_pembimbing1_id,
            $skripsi->skripsi_pembimbing2_id,
            $skripsi->skripsi_penguji1_id,
            $skripsi->skripsi_penguji2_id,
        ]) || (Auth::user()->ds_level == 1 && Auth::user()->ds_jur_id == $skripsi->skripsi_jur_id);

        if (!$isAuthorized) {
            return redirect()->route('lecturer.skripsi')->with('error', 'Akses dibatasi.');
        }

        $data['skripsi'] = $skripsi;
        $data['dsId'] = $dsId;
        return view('dosen.skripsi_detail', $data);
    }

    /**
     * Dosen memberikan respon / catatan revisi / ACC pada log bimbingan mahasiswa
     */
    public function responBimbingan(Request $request)
    {
        $dsId = Auth::id();
        $bimb = SkripsiBimbingan::with('skripsi.mahasiswa')->find($request->bimb_id);

        if (!$bimb || !$bimb->skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data bimbingan tidak ditemukan.']);
        }

        if (!in_array($dsId, [$bimb->bimb_dosen_id, $bimb->skripsi->skripsi_pembimbing1_id, $bimb->skripsi->skripsi_pembimbing2_id])) {
            return response()->json(['status' => false, 'msg' => 'Akses dibatasi.']);
        }

        $bimb->update([
            'bimb_status' => $request->bimb_status,
            'bimb_catatan_dosen' => $request->bimb_catatan_dosen,
        ]);

        return response()->json([
            'status' => true,
            'msg' => 'Catatan review bimbingan berhasil disimpan.',
        ]);
    }

    /**
     * Dosen Pembimbing 1 atau 2 memberikan ACC Maju Seminar Proposal / Sidang Akhir
     */
    public function updateAccDosen(Request $request)
    {
        $dsId = Auth::id();
        $skripsi = Skripsi::with('mahasiswa')->find($request->skripsi_id);

        if (!$skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data skripsi tidak ditemukan.']);
        }

        if ($skripsi->skripsi_pembimbing1_id == $dsId) {
            $skripsi->skripsi_acc_p1 = (int) $request->acc_val;
        } elseif ($skripsi->skripsi_pembimbing2_id == $dsId) {
            $skripsi->skripsi_acc_p2 = (int) $request->acc_val;
        } else {
            return response()->json(['status' => false, 'msg' => 'Anda bukan pembimbing mahasiswa ini.']);
        }

        $skripsi->save();

        $mhsInfo = $skripsi->mahasiswa ? "{$skripsi->mahasiswa->mhs_nim} - {$skripsi->mahasiswa->mhs_nama}" : "ID {$skripsi->skripsi_mhs_id}";
        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'ACC_BIMBINGAN_SKRIPSI',
            "Mahasiswa: {$mhsInfo}",
            "Dosen pembimbing memperbarui status ACC sidang/seminar mahasiswa {$mhsInfo}."
        );

        return response()->json([
            'status' => true,
            'msg' => 'Status ACC Pembimbing berhasil diperbarui.',
        ]);
    }

    /**
     * Dosen Pembimbing / Penguji menyimpan nilai seminar/sidang skripsi
     */
    public function simpanNilaiDosen(Request $request)
    {
        $dsId = Auth::id();
        $skripsi = Skripsi::with('mahasiswa')->find($request->skripsi_id);

        if (!$skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data skripsi tidak ditemukan.']);
        }

        $nilai = (float) $request->nilai;
        if ($nilai < 0 || $nilai > 100) {
            return response()->json(['status' => false, 'msg' => 'Nilai harus berada di rentang 0 - 100.']);
        }

        $peran = [];
        if ($skripsi->skripsi_pembimbing1_id == $dsId) {
            $skripsi->skripsi_nilai_p1 = $nilai;
            $peran[] = 'Pembimbing I';
        }
        if ($skripsi->skripsi_pembimbing2_id == $dsId) {
            $skripsi->skripsi_nilai_p2 = $nilai;
            $peran[] = 'Pembimbing II';
        }
        if ($skripsi->skripsi_penguji1_id == $dsId) {
            $skripsi->skripsi_nilai_u1 = $nilai;
            $peran[] = 'Penguji I';
        }
        if ($skripsi->skripsi_penguji2_id == $dsId) {
            $skripsi->skripsi_nilai_u2 = $nilai;
            $peran[] = 'Penguji II';
        }

        if (empty($peran)) {
            return response()->json(['status' => false, 'msg' => 'Anda tidak terdaftar sebagai pembimbing/penguji pada skripsi ini.']);
        }

        $skripsi->save();
        SkripsiHelper::recalculateNilai($skripsi);

        $mhsInfo = $skripsi->mahasiswa ? "{$skripsi->mahasiswa->mhs_nim} - {$skripsi->mahasiswa->mhs_nama}" : "ID {$skripsi->skripsi_mhs_id}";
        AuditLogHelper::log(
            'PENILAIAN',
            'INPUT_NILAI_SKRIPSI',
            "Mahasiswa: {$mhsInfo}",
            'Menginput nilai skripsi sebagai ' . implode('/', $peran) . ": {$nilai} (Rata-rata: {$skripsi->skripsi_nilai_akhir} / Grade: {$skripsi->skripsi_grade})."
        );

        return response()->json([
            'status' => true,
            'msg' => 'Nilai berhasil disimpan (Rata-rata Akhir: ' . ($skripsi->skripsi_nilai_akhir ?? '-') . ' / Grade: ' . ($skripsi->skripsi_grade ?? '-') . ').',
        ]);
    }

    /**
     * Halaman Manajemen Skripsi untuk Admin (/admin/skripsi) & Kaprodi (/lecturer/lead/skripsi)
     */
    public function adminIndex()
    {
        $guard = Auth::getDefaultDriver();
        if ($guard == 'admin') {
            $data['jurusan'] = Jurusan::orderBy('jur_fk_id', 'ASC')->orderBy('jur_nama', 'ASC')->get();
            $data['dosens'] = Dosen::orderBy('ds_nama', 'ASC')->with('jurusan')->get();
            $data['isKaprodi'] = false;
            $data['pageTitle'] = 'Manajemen Skripsi (S1) / KTI (D3) / COC (Profesi)';
            $data['kaprodiJurId'] = 'all';
        } else {
            $ds = Auth::user();
            $jurProdi = Jurusan::find($ds->ds_jur_id);
            $cfgProdi = SkripsiHelper::getConfigByJurusan($jurProdi);
            $data['jurusan'] = Jurusan::where('jur_id', $ds->ds_jur_id)->get();
            $data['dosens'] = Dosen::orderBy('ds_nama', 'ASC')->with('jurusan')->get();
            $data['isKaprodi'] = true;
            $data['pageTitle'] = 'Manajemen ' . $cfgProdi['jenis_nama'] . ($jurProdi ? ' - ' . $jurProdi->jur_jenjang . ' ' . $jurProdi->jur_nama : '');
            $data['kaprodiJurId'] = $ds->ds_jur_id;
        }
        $data['ruangs'] = Ruang::orderBy('ruang_nama', 'ASC')->get();
        $data['tas'] = TahunAjar::orderBy('ta_kode', 'DESC')->get();
        $data['ttdConfig'] = SkripsiHelper::getSignatoryConfig();
        return view('pages.skripsi_admin', $data);
    }

    /**
     * Admin / Kaprodi menyimpan pengaturan Penanda Tangan SK Pembimbing & SK Penguji
     */
    public function saveSignatory(Request $request)
    {
        $jabatan = trim((string) $request->ttd_jabatan);
        $nama = trim((string) $request->ttd_nama);
        $idLabel = trim((string) $request->ttd_id_label);
        $idNomor = trim((string) $request->ttd_id_nomor);

        if ($jabatan === '' || $nama === '') {
            return response()->json([
                'status' => false,
                'msg' => 'Jabatan dan Nama Penanda Tangan wajib diisi.',
            ]);
        }

        SkripsiHelper::saveSignatoryConfig($jabatan, $nama, $idLabel ?: 'NIDN.', $idNomor);

        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'UBAH_TTD_SK_SKRIPSI',
            'Penanda Tangan SK Pembimbing & Penguji',
            "Mengubah penanda tangan SK menjadi: {$jabatan} — {$nama} ({$idLabel} {$idNomor})."
        );

        return response()->json([
            'status' => true,
            'msg' => 'Pengaturan penanda tangan SK berhasil disimpan.',
            'data' => SkripsiHelper::getSignatoryConfig(),
        ]);
    }

    /**
     * Rekap jumlah bimbingan (P1, P2) dan pengujian (U1, U2) per Dosen untuk Kaprodi & Admin
     */
    public function rekapDosen(Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $jurId = ($guard == 'admin') ? ($request->jur_id ?? 'all') : Auth::user()->ds_jur_id;
        $taId = $request->ta_id ?? 'all';

        $query = Skripsi::whereHas('mahasiswa');
        if ($jurId && $jurId !== 'all') {
            $query->where('skripsi_jur_id', $jurId);
        }
        if ($taId && $taId !== 'all') {
            $query->where('skripsi_ta_id', $taId);
        }

        $rows = $query->get();

        $counts = [];
        $init = function ($dsId) use (&$counts) {
            if (!isset($counts[$dsId])) {
                $counts[$dsId] = ['p1' => 0, 'p2' => 0, 'u1' => 0, 'u2' => 0];
            }
        };

        foreach ($rows as $r) {
            if ($r->skripsi_pembimbing1_id) {
                $init($r->skripsi_pembimbing1_id);
                $counts[$r->skripsi_pembimbing1_id]['p1']++;
            }
            if ($r->skripsi_pembimbing2_id) {
                $init($r->skripsi_pembimbing2_id);
                $counts[$r->skripsi_pembimbing2_id]['p2']++;
            }
            if ($r->skripsi_penguji1_id) {
                $init($r->skripsi_penguji1_id);
                $counts[$r->skripsi_penguji1_id]['u1']++;
            }
            if ($r->skripsi_penguji2_id) {
                $init($r->skripsi_penguji2_id);
                $counts[$r->skripsi_penguji2_id]['u2']++;
            }
        }

        $dosenIds = array_keys($counts);
        $dosens = Dosen::whereIn('ds_id', $dosenIds)->with('jurusan')->get()->keyBy('ds_id');

        $result = [];
        foreach ($counts as $dsId => $c) {
            $ds = $dosens->get($dsId);
            if (!$ds) {
                continue;
            }
            $totBimb = $c['p1'] + $c['p2'];
            $totUji = $c['u1'] + $c['u2'];
            $result[] = [
                'ds_id' => $dsId,
                'ds_nip' => $ds->ds_nip ?? '-',
                'ds_nama' => $ds->ds_nama . ($ds->ds_gelar ? ', ' . $ds->ds_gelar : ''),
                'prodi' => $ds->jurusan ? ($ds->jurusan->jur_jenjang . ' ' . $ds->jurusan->jur_nama) : '-',
                'p1' => $c['p1'],
                'p2' => $c['p2'],
                'total_bimb' => $totBimb,
                'u1' => $c['u1'],
                'u2' => $c['u2'],
                'total_uji' => $totUji,
                'total_semua' => $totBimb + $totUji,
            ];
        }

        usort($result, function ($a, $b) {
            if ($b['total_semua'] !== $a['total_semua']) {
                return $b['total_semua'] <=> $a['total_semua'];
            }
            return strcmp($a['ds_nama'], $b['ds_nama']);
        });

        return response()->json([
            'status' => true,
            'data' => $result,
        ]);
    }

    /**
     * Download Excel Daftar Mahasiswa (NIM, Nama, Judul) + Pembimbing 1,2 & Penguji 1,2 (NIDN/NUPTK & Nama Dosen)
     */
    public function exportExcel(Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $jurId = ($guard == 'admin') ? ($request->jur_id ?? 'all') : Auth::user()->ds_jur_id;
        $taId = $request->ta_id ?? 'all';
        $status = $request->status ?? 'all';

        $jurLabel = 'semua_prodi';
        $jenisPrefix = 'skripsi_kti_coc';
        if ($jurId && $jurId !== 'all') {
            $jur = Jurusan::find($jurId);
            if ($jur) {
                $jurLabel = Str::slug($jur->jur_jenjang . '_' . $jur->jur_nama, '_');
                $cfg = SkripsiHelper::getConfigByJurusan($jur);
                $jenisPrefix = Str::slug($cfg['jenis_singkat'], '_');
            }
        }

        $taLabel = 'semua_ta';
        if ($taId && $taId !== 'all') {
            $ta = TahunAjar::find($taId);
            if ($ta) {
                $taLabel = 'ta_' . $ta->ta_kode;
            }
        }

        $fileName = 'laporan_' . $jenisPrefix . '_' . $jurLabel . '_' . $taLabel . '_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new SkripsiExport($jurId, $taId, $status), $fileName);
    }

    /**
     * Admin / Kaprodi menambahkan data Skripsi / KTI / COC mahasiswa secara langsung
     */
    public function storeByAdmin(Request $request)
    {
        $mhs = Mahasiswa::with('jurusan')->find($request->mhs_id);
        if (!$mhs) {
            return response()->json(['status' => false, 'msg' => 'Mahasiswa tidak ditemukan.']);
        }

        $guard = Auth::getDefaultDriver();
        if ($guard !== 'admin' && Auth::user()->ds_jur_id != $mhs->mhs_jur_id) {
            return response()->json(['status' => false, 'msg' => 'Anda hanya dapat menambahkan mahasiswa dari Program Studi Anda.']);
        }

        $existing = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)->first();
        if ($existing) {
            return response()->json(['status' => false, 'msg' => 'Mahasiswa ' . $mhs->mhs_nama . ' sudah terdaftar dalam daftar Skripsi/KTI/COC. Silakan gunakan menu Edit/Verifikasi pada baris mahasiswa tersebut.']);
        }

        $taAktif = TahunAjar::where('ta_status', 1)->first() ?? TahunAjar::orderBy('ta_kode', 'DESC')->first();
        $cfg = SkripsiHelper::getConfigByJurusan($mhs->jurusan);

        Skripsi::create([
            'skripsi_mhs_id' => $mhs->mhs_id,
            'skripsi_jur_id' => $mhs->mhs_jur_id,
            'skripsi_ta_id' => $taAktif ? $taAktif->ta_id : null,
            'skripsi_jenis' => $cfg['jenis_nama'],
            'skripsi_judul' => $request->skripsi_judul ?: ('Judul ' . $cfg['jenis_nama'] . ' - ' . $mhs->mhs_nama),
            'skripsi_pembimbing1_id' => $request->skripsi_pembimbing1_id ?: null,
            'skripsi_pembimbing2_id' => $cfg['punya_pembimbing2'] ? ($request->skripsi_pembimbing2_id ?: null) : null,
            'skripsi_penguji1_id' => $request->skripsi_penguji1_id ?: null,
            'skripsi_penguji2_id' => $request->skripsi_penguji2_id ?: null,
            'skripsi_no_sk' => $request->skripsi_no_sk,
            'skripsi_tgl_disetujui' => date('Y-m-d'),
            'skripsi_status' => $request->skripsi_status ?? 1,
        ]);

        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'TAMBAH_SKRIPSI_ADMIN',
            "Mahasiswa: {$mhs->mhs_nim} - {$mhs->mhs_nama}",
            "Mendaftarkan mahasiswa ke modul {$cfg['jenis_nama']} beserta penetapan pembimbing/penguji."
        );

        return response()->json([
            'status' => true,
            'msg' => 'Data ' . $cfg['jenis_nama'] . ' untuk ' . $mhs->mhs_nama . ' berhasil ditambahkan.',
        ]);
    }

    /**
     * Endpoint DataTables Daftar Skripsi untuk Admin & Kaprodi
     */
    public function data(Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $user = Auth::user();

        $query = Skripsi::query()
            ->whereHas('mahasiswa')
            ->with(['mahasiswa', 'jurusan', 'ta', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])
            ->orderBy('skripsi_id', 'DESC');

        if ($guard == 'admin') {
            if ($request->filled('jur_id') && $request->jur_id !== 'all') {
                $query->where('skripsi_jur_id', $request->jur_id);
            }
        } else {
            $query->where('skripsi_jur_id', $user->ds_jur_id);
        }

        if ($request->filled('ta_id') && $request->ta_id !== 'all') {
            $query->where('skripsi_ta_id', $request->ta_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'plotted') {
                $query->where(function ($q) {
                    $q->whereNotNull('skripsi_pembimbing1_id')
                        ->orWhereNotNull('skripsi_pembimbing2_id')
                        ->orWhereNotNull('skripsi_penguji1_id')
                        ->orWhereNotNull('skripsi_penguji2_id');
                });
            } else {
                $query->where('skripsi_status', $request->status);
            }
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('mhs_info', function ($row) {
                $prodi = $row->jurusan ? "{$row->jurusan->jur_nama} ({$row->jurusan->jur_jenjang})" : '-';
                $taBadge = $row->ta ? ' <span class="badge badge-primary">TA ' . e($row->ta->ta_kode) . '</span>' : '';
                return '<strong>' . e($row->mahasiswa->mhs_nama) . '</strong>' . $taBadge . '<br>'
                    . '<span class="text-primary">' . e($row->mahasiswa->mhs_nim) . '</span> (' . e($row->mahasiswa->mhs_angkatan) . ')<br>'
                    . '<small class="text-muted">' . e($prodi) . '</small>';
            })
            ->addColumn('judul_info', function ($row) {
                $fileLinks = '';
                if (!empty($row->skripsi_file_proposal)) {
                    $fileLinks .= ' <a href="' . asset($row->skripsi_file_proposal) . '" target="_blank" class="badge badge-info"><i class="icofont icofont-file-pdf"></i> File Proposal</a>';
                }
                if (!empty($row->skripsi_file_hasil)) {
                    $fileLinks .= ' <a href="' . asset($row->skripsi_file_hasil) . '" target="_blank" class="badge badge-success"><i class="icofont icofont-file-pdf"></i> File Naskah</a>';
                }
                return '<span class="badge badge-default">' . e($row->skripsi_jenis) . '</span>' . $fileLinks . '<br>'
                    . '<div style="white-space: normal; max-width: 300px; margin-top: 4px;"><strong>' . e($row->skripsi_judul) . '</strong></div>';
            })
            ->addColumn('pembimbing_info', function ($row) {
                $cfg = SkripsiHelper::getConfigByJurusan($row->jurusan);
                $p1 = $row->pembimbing1 ? ($row->pembimbing1->ds_nama . ($row->pembimbing1->ds_gelar ? ', ' . $row->pembimbing1->ds_gelar : '')) : '<em class="text-muted">Belum ditetapkan</em>';
                $acc1 = $row->skripsi_acc_p1 > 0 ? ' <i class="icofont icofont-check-circled text-success" title="ACC Pembimbing"></i>' : '';
                if (!$cfg['punya_pembimbing2']) {
                    return '<small><strong>Pembimbing:</strong> ' . $p1 . $acc1 . '</small>';
                }
                $p2 = $row->pembimbing2 ? ($row->pembimbing2->ds_nama . ($row->pembimbing2->ds_gelar ? ', ' . $row->pembimbing2->ds_gelar : '')) : '<em class="text-muted">-</em>';
                $acc2 = $row->skripsi_acc_p2 > 0 ? ' <i class="icofont icofont-check-circled text-success" title="ACC Pembimbing 2"></i>' : '';
                return '<small><strong>P1:</strong> ' . $p1 . $acc1 . '<br><strong>P2:</strong> ' . $p2 . $acc2 . '</small>';
            })
            ->addColumn('jadwal_nilai', function ($row) {
                $html = '';
                if (!empty($row->skripsi_sidang_tahap)) {
                    $html .= '<strong>' . e($row->skripsi_sidang_tahap) . '</strong><br>';
                }
                if (!empty($row->skripsi_sidang_tgl)) {
                    $html .= '<small><i class="icofont icofont-calendar"></i> ' . e($row->skripsi_sidang_tgl) . ' (' . e($row->skripsi_sidang_jam ?? '-') . ')<br>'
                        . '<i class="icofont icofont-location-pin"></i> ' . e($row->skripsi_sidang_ruang ?? '-') . '</small><br>';
                }
                if ($row->skripsi_nilai_akhir !== null) {
                    $html .= '<span class="badge badge-primary">Nilai: ' . e($row->skripsi_nilai_akhir) . ' (' . e($row->skripsi_grade) . ')</span>';
                }
                return $html !== '' ? $html : '<span class="text-muted">-</span>';
            })
            ->addColumn('status_html', function ($row) {
                return $row->getStatusBadgeHtml();
            })
            ->addColumn('menu', function ($row) {
                $skUrl = route('print.skripsi.sk', $row->skripsi_id);
                $skPengujiUrl = route('print.skripsi.sk-penguji', $row->skripsi_id);
                $persetujuanUrl = route('print.skripsi.persetujuan', $row->skripsi_id);
                $nilaiUrl = route('print.skripsi.nilai', $row->skripsi_id);
                $kartuUrl = route('print.skripsi.kartu', $row->skripsi_id);
                $baUrl = route('print.skripsi.berita-acara', $row->skripsi_id);

                return '<div class="dropdown">
                        <a class="dropdown-toggle addon-btn" data-toggle="dropdown" data-boundary="window" aria-expanded="false">
                            <i class="icofont icofont-navigation-menu"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item pointer" onclick="initVerifikasi(' . $row->skripsi_id . ')">
                                <i class="icofont icofont-check-circled text-primary"></i> Verifikasi Judul & Pembimbing
                            </a>
                            <a class="dropdown-item pointer" onclick="initJadwalNilai(' . $row->skripsi_id . ')">
                                <i class="icofont icofont-calendar text-info"></i> Jadwal Sidang, Penguji & Nilai
                            </a>
                            <div role="separator" class="dropdown-divider"></div>
                            <a class="dropdown-item" href="' . $skUrl . '" target="_blank">
                                <i class="icofont icofont-file-pdf text-success"></i> Cetak SK Pembimbing
                            </a>
                            <a class="dropdown-item" href="' . $skPengujiUrl . '" target="_blank">
                                <i class="icofont icofont-file-pdf text-info"></i> Cetak SK Penguji
                            </a>
                            <a class="dropdown-item" href="' . $persetujuanUrl . '" target="_blank">
                                <i class="icofont icofont-checked text-primary"></i> Cetak Lembar Persetujuan Seminar
                            </a>
                            <a class="dropdown-item" href="' . $nilaiUrl . '" target="_blank">
                                <i class="icofont icofont-star text-warning"></i> Cetak Format Penilaian Ujian
                            </a>
                            <a class="dropdown-item" href="' . $baUrl . '" target="_blank">
                                <i class="icofont icofont-law-document text-primary"></i> Cetak Berita Acara & Revisi
                            </a>
                            <a class="dropdown-item" href="' . $kartuUrl . '" target="_blank">
                                <i class="icofont icofont-file-document text-secondary"></i> Cetak Kartu Bimbingan
                            </a>
                            <div role="separator" class="dropdown-divider"></div>
                            <a class="dropdown-item pointer text-danger" onclick="initDelete(`deleteSkripsi`, ' . $row->skripsi_id . ')">
                                <i class="icofont icofont-trash text-danger"></i> Hapus
                            </a>
                        </div>
                        </div>';
            })
            ->filterColumn('mhs_info', function ($q, $kw) {
                $q->whereHas('mahasiswa', function ($sub) use ($kw) {
                    $sub->where('mhs_nama', 'like', "%{$kw}%")
                        ->orWhere('mhs_nim', 'like', "%{$kw}%");
                });
            })
            ->filterColumn('judul_info', function ($q, $kw) {
                $q->where('skripsi_judul', 'like', "%{$kw}%");
            })
            ->rawColumns(['mhs_info', 'judul_info', 'pembimbing_info', 'jadwal_nilai', 'status_html', 'menu'])
            ->make(true);
    }

    /**
     * Ambil detail 1 data Skripsi (JSON)
     */
    public function get($id)
    {
        $data = Skripsi::with(['mahasiswa.jurusan', 'jurusan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'bimbingans.dosen'])
            ->find($id);

        if (!$data) {
            return response()->json(['status' => false, 'msg' => 'Data tidak ditemukan.']);
        }

        $jur = $data->jurusan ?? ($data->mahasiswa ? $data->mahasiswa->jurusan : null);
        $data->ta_config = SkripsiHelper::getConfigByJurusan($jur);

        return response()->json(['status' => true, 'data' => $data]);
    }

    /**
     * Admin / Kaprodi memverifikasi judul & menetapkan Dosen Pembimbing 1 & 2
     */
    public function verifikasiJudul(Request $request)
    {
        $skripsi = Skripsi::with('mahasiswa')->find($request->skripsi_id);
        if (!$skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data tidak ditemukan.']);
        }

        $tglDisetujui = $skripsi->skripsi_tgl_disetujui;
        if ($request->skripsi_status >= 1 && $request->skripsi_status != 2 && !$tglDisetujui) {
            $tglDisetujui = date('Y-m-d');
        }

        $skripsi->update([
            'skripsi_judul' => $request->skripsi_judul ?? $skripsi->skripsi_judul,
            'skripsi_status' => $request->skripsi_status,
            'skripsi_pembimbing1_id' => $request->skripsi_pembimbing1_id ?: null,
            'skripsi_pembimbing2_id' => $request->skripsi_pembimbing2_id ?: null,
            'skripsi_no_sk' => $request->skripsi_no_sk,
            'skripsi_tgl_disetujui' => $tglDisetujui,
            'skripsi_catatan_kaprodi' => $request->skripsi_catatan_kaprodi,
        ]);

        $mhsInfo = $skripsi->mahasiswa ? "{$skripsi->mahasiswa->mhs_nim} - {$skripsi->mahasiswa->mhs_nama}" : "ID {$skripsi->skripsi_mhs_id}";
        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'VERIFIKASI_JUDUL_SKRIPSI',
            "Mahasiswa: {$mhsInfo}",
            "Memverifikasi pengajuan skripsi & penetapan pembimbing mahasiswa {$mhsInfo} (Status: {$request->skripsi_status})."
        );

        return response()->json([
            'status' => true,
            'msg' => 'Verifikasi judul & penetapan pembimbing berhasil disimpan.',
        ]);
    }

    /**
     * Admin / Kaprodi mengatur jadwal seminar/sidang, penguji 1 & 2, dan nilai
     */
    public function aturJadwalSidang(Request $request)
    {
        $skripsi = Skripsi::with('mahasiswa')->find($request->skripsi_id);
        if (!$skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data tidak ditemukan.']);
        }

        $canInputNilai = ($request->skripsi_sidang_tahap === 'Sidang Akhir' && (int) $request->skripsi_status === 5);

        $updatePayload = [
            'skripsi_status' => $request->skripsi_status,
            'skripsi_sidang_tahap' => $request->skripsi_sidang_tahap,
            'skripsi_sidang_tgl' => $request->skripsi_sidang_tgl ?: null,
            'skripsi_sidang_jam' => $request->skripsi_sidang_jam,
            'skripsi_sidang_ruang' => $request->skripsi_sidang_ruang,
            'skripsi_penguji1_id' => $request->skripsi_penguji1_id ?: null,
            'skripsi_penguji2_id' => $request->skripsi_penguji2_id ?: null,
        ];

        if ($canInputNilai) {
            $updatePayload['skripsi_nilai_p1'] = ($request->has('skripsi_nilai_p1') && $request->skripsi_nilai_p1 !== '' && $request->skripsi_nilai_p1 !== null) ? $request->skripsi_nilai_p1 : null;
            $updatePayload['skripsi_nilai_p2'] = ($request->has('skripsi_nilai_p2') && $request->skripsi_nilai_p2 !== '' && $request->skripsi_nilai_p2 !== null) ? $request->skripsi_nilai_p2 : null;
            $updatePayload['skripsi_nilai_u1'] = ($request->has('skripsi_nilai_u1') && $request->skripsi_nilai_u1 !== '' && $request->skripsi_nilai_u1 !== null) ? $request->skripsi_nilai_u1 : null;
            $updatePayload['skripsi_nilai_u2'] = ($request->has('skripsi_nilai_u2') && $request->skripsi_nilai_u2 !== '' && $request->skripsi_nilai_u2 !== null) ? $request->skripsi_nilai_u2 : null;
        }

        $skripsi->update($updatePayload);

        if ($canInputNilai) {
            SkripsiHelper::recalculateNilai($skripsi);
            SkripsiHelper::syncNilaiToKrs($skripsi);
        }

        $mhsInfo = $skripsi->mahasiswa ? "{$skripsi->mahasiswa->mhs_nim} - {$skripsi->mahasiswa->mhs_nama}" : "ID {$skripsi->skripsi_mhs_id}";
        AuditLogHelper::log(
            'PENILAIAN',
            'INPUT_NILAI_SKRIPSI',
            "Mahasiswa: {$mhsInfo}",
            "Mengatur jadwal {$request->skripsi_sidang_tahap}, penguji, dan nilai skripsi mahasiswa {$mhsInfo} (Nilai Akhir: " . ($skripsi->skripsi_nilai_akhir ?? '-') . ' / Grade: ' . ($skripsi->skripsi_grade ?? '-') . ').'
        );

        return response()->json([
            'status' => true,
            'msg' => 'Jadwal seminar/sidang, penguji & nilai berhasil disimpan (Nilai Akhir: ' . ($skripsi->skripsi_nilai_akhir ?? '-') . ' / Grade: ' . ($skripsi->skripsi_grade ?? '-') . ').',
        ]);
    }

    /**
     * Tarik otomatis mahasiswa yang sudah mengambil KRS Mata Kuliah Skripsi / KTI / COC ke daftar plotting Admin/Kaprodi
     */
    public function syncFromKrs(Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $jurId = ($guard == 'admin') ? ($request->jur_id ?? 'all') : Auth::user()->ds_jur_id;
        $taId = $request->ta_id ?? 'all';

        $matkulIds = SkripsiHelper::getSkripsiMatkulIds();
        if (empty($matkulIds)) {
            return response()->json(['status' => false, 'msg' => 'Mata kuliah Skripsi / KTI / COC belum ditemukan di referensi mata kuliah.']);
        }

        $krsQuery = \App\Models\Krs::whereIn('krs_matkul_id', $matkulIds)
            ->whereHas('mahasiswa', function ($q) use ($jurId) {
                $q->where('mhs_status', 1);
                if ($jurId && $jurId !== 'all') {
                    $q->where('mhs_jur_id', $jurId);
                }
            })
            ->with(['mahasiswa.jurusan', 'matkul'])
            ->orderBy('krs_id', 'DESC');

        if ($taId && $taId !== 'all') {
            $krsQuery->where('krs_ta_id', $taId);
        }

        $krsRows = $krsQuery->get()->unique('krs_mhs_id');

        $added = 0;
        $already = 0;
        foreach ($krsRows as $krs) {
            $mhs = $krs->mahasiswa;
            if (!$mhs) {
                continue;
            }
            $exists = Skripsi::where('skripsi_mhs_id', $mhs->mhs_id)->exists();
            if (!$exists) {
                $cfg = SkripsiHelper::getConfigByJurusan($mhs->jurusan);
                Skripsi::create([
                    'skripsi_mhs_id' => $mhs->mhs_id,
                    'skripsi_jur_id' => $mhs->mhs_jur_id,
                    'skripsi_ta_id' => $krs->krs_ta_id,
                    'skripsi_jenis' => $cfg['jenis_nama'],
                    'skripsi_judul' => '(Menunggu Pengajuan Judul oleh Mahasiswa)',
                    'skripsi_status' => 0,
                ]);
                $added++;
            } else {
                $already++;
            }
        }

        $taLabel = 'Semua TA';
        if ($taId && $taId !== 'all') {
            $taObj = TahunAjar::find($taId);
            $taLabel = $taObj ? ('TA ' . $taObj->ta_kode) : ('TA ID ' . $taId);
        }

        if ($added > 0) {
            AuditLogHelper::log(
                'PENGATURAN_AKADEMIK',
                'SYNC_KRS_SKRIPSI',
                "Sinkronisasi KRS Skripsi/KTI/COC ({$taLabel})",
                "Menarik {$added} mahasiswa aktif yang mengambil MK Skripsi/KTI/COC pada {$taLabel} untuk plotting pembimbing & penguji."
            );
        }

        return response()->json([
            'status' => true,
            'msg' => $added > 0
                ? "Berhasil menarik {$added} mahasiswa aktif yang mengambil KRS Skripsi/KTI/COC ({$taLabel})."
                : ($already > 0
                    ? "Semua ({$already}) mahasiswa aktif yang mengambil KRS Skripsi/KTI/COC pada {$taLabel} sudah terdaftar."
                    : "Tidak ditemukan mahasiswa aktif yang mengambil KRS mata kuliah Skripsi/KTI/COC pada {$taLabel}."),
        ]);
    }

    /**
     * Hapus data pengajuan skripsi
     */
    public function delete(Request $request)
    {
        $skripsi = Skripsi::with('mahasiswa')->find($request->id);
        if (!$skripsi) {
            return response()->json(['status' => false, 'msg' => 'Data tidak ditemukan.']);
        }

        if ($skripsi->skripsi_file_proposal && file_exists($skripsi->skripsi_file_proposal)) {
            @unlink($skripsi->skripsi_file_proposal);
        }
        if ($skripsi->skripsi_file_hasil && file_exists($skripsi->skripsi_file_hasil)) {
            @unlink($skripsi->skripsi_file_hasil);
        }

        // Reset nilai di baris KRS mata kuliah Skripsi/KTI/COC jika sebelumnya tersinkronisasi
        SkripsiHelper::syncNilaiToKrs($skripsi, true);

        $mhsInfo = $skripsi->mahasiswa ? "{$skripsi->mahasiswa->mhs_nim} - {$skripsi->mahasiswa->mhs_nama}" : "ID {$skripsi->skripsi_mhs_id}";
        SkripsiBimbingan::where('bimb_skripsi_id', $skripsi->skripsi_id)->delete();
        $skripsi->delete();

        AuditLogHelper::log(
            'PENGATURAN_AKADEMIK',
            'HAPUS_DATA_SKRIPSI',
            "Mahasiswa: {$mhsInfo}",
            "Menghapus data pengajuan skripsi mahasiswa {$mhsInfo}."
        );

        return response()->json(['status' => true, 'msg' => 'Data skripsi berhasil dihapus.']);
    }

    /**
     * Cetak SK Penetapan Pembimbing Skripsi (Perorangan - Format Resmi Universitas Pelita Ibu)
     */
    public function printSk($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'ta'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        $isAdminOrKaprodi = ($guard == 'admin') || ($guard == 'lecturer' && Auth::user()->ds_level == 1);
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $docs = SkripsiHelper::getDocumentAvailability($skripsi);
        if (!$isAdminOrKaprodi && !$docs['sk_pembimbing']['enabled']) {
            return redirect()->back()->with('error', 'SK Pembimbing belum aktif: ' . $docs['sk_pembimbing']['reason']);
        }
        $data['tipeSk'] = 'pembimbing';
        $data['listSkripsi'] = collect([$skripsi]);
        $data['jurusan'] = $skripsi->mahasiswa ? $skripsi->mahasiswa->jurusan : null;
        $data['nomorSk'] = $skripsi->skripsi_no_sk ?: '....../UPI/' . date('m') . '/' . date('Y');
        $data['tglSk'] = $skripsi->skripsi_tgl_disetujui ?: date('Y-m-d');
        $data['taLabel'] = $this->formatTaLabel($skripsi->ta ? $skripsi->ta->ta_kode : null);
        $data['ttdConfig'] = SkripsiHelper::getSignatoryConfig();
        return view('pages.print_skripsi_sk', $data);
    }

    /**
     * Cetak SK Penetapan Penguji Proposal & Skripsi (Perorangan - Format Resmi Universitas Pelita Ibu)
     */
    public function printSkPenguji($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'ta'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        $isAdminOrKaprodi = ($guard == 'admin') || ($guard == 'lecturer' && Auth::user()->ds_level == 1);
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $docs = SkripsiHelper::getDocumentAvailability($skripsi);
        if (!$isAdminOrKaprodi && !$docs['sk_penguji']['enabled']) {
            return redirect()->back()->with('error', 'SK Penguji belum aktif: ' . $docs['sk_penguji']['reason']);
        }
        $data['tipeSk'] = 'penguji';
        $data['listSkripsi'] = collect([$skripsi]);
        $data['jurusan'] = $skripsi->mahasiswa ? $skripsi->mahasiswa->jurusan : null;
        $data['nomorSk'] = $skripsi->skripsi_no_sk ?: '....../UPI/' . date('m') . '/' . date('Y');
        $data['tglSk'] = $skripsi->skripsi_sidang_tgl ?: date('Y-m-d');
        $data['taLabel'] = $this->formatTaLabel($skripsi->ta ? $skripsi->ta->ta_kode : null);
        $data['ttdConfig'] = SkripsiHelper::getSignatoryConfig();
        return view('pages.print_skripsi_sk', $data);
    }

    /**
     * Cetak SK Kolektif (SK Pembimbing atau SK Penguji untuk seluruh mahasiswa per Program Studi)
     */
    public function printSkKolektif(Request $request)
    {
        $guard = Auth::getDefaultDriver();
        $tipeSk = $request->tipe_sk === 'penguji' ? 'penguji' : 'pembimbing';
        $jurId = ($guard == 'admin') ? $request->jur_id : Auth::user()->ds_jur_id;

        $query = Skripsi::whereHas('mahasiswa')
            ->with(['mahasiswa', 'jurusan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])
            ->where('skripsi_status', '>=', 1)
            ->where('skripsi_status', '!=', 2);

        $jurusan = null;
        if ($jurId && $jurId !== 'all') {
            $query->where('skripsi_jur_id', $jurId);
            $jurusan = Jurusan::find($jurId);
        }

        if ($tipeSk === 'penguji') {
            $query->where(function ($q) {
                $q->whereNotNull('skripsi_penguji1_id')->orWhereNotNull('skripsi_penguji2_id');
            });
        } else {
            $query->where(function ($q) {
                $q->whereNotNull('skripsi_pembimbing1_id')->orWhereNotNull('skripsi_pembimbing2_id');
            });
        }

        $listSkripsi = $query->get()->sortBy(function ($item) {
            return $item->mahasiswa ? $item->mahasiswa->mhs_nim : '';
        })->values();

        if ($listSkripsi->isEmpty()) {
            return redirect()->back()->with('error', 'Belum ada data mahasiswa yang memiliki penetapan ' . $tipeSk . ' pada Program Studi terpilih.');
        }

        $data['tipeSk'] = $tipeSk;
        $data['listSkripsi'] = $listSkripsi;
        $data['jurusan'] = $jurusan;
        $defaultTtd = SkripsiHelper::getSignatoryConfig();
        $data['ttdConfig'] = [
            'jabatan' => $request->filled('ttd_jabatan') ? trim($request->ttd_jabatan) : $defaultTtd['jabatan'],
            'nama' => $request->filled('ttd_nama') ? trim($request->ttd_nama) : $defaultTtd['nama'],
            'id_label' => $request->filled('ttd_id_label') ? trim($request->ttd_id_label) : $defaultTtd['id_label'],
            'id_nomor' => $request->filled('ttd_id_nomor') ? trim($request->ttd_id_nomor) : $defaultTtd['id_nomor'],
        ];
        $data['nomorSk'] = $request->nomor_sk ?: '....../UPI/' . date('m') . '/' . date('Y');
        $data['tglSk'] = $request->tgl_sk ?: date('Y-m-d');
        $data['taLabel'] = $request->ta_label ?: (date('Y') . '/' . (date('Y') + 1));
        return view('pages.print_skripsi_sk', $data);
    }

    /**
     * Cetak Surat Persetujuan Pelaksanaan Seminar (FORMAT LEMBAR WAKTU PERSETUJUAN SKRIPSI)
     */
    public function printPersetujuan($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        $isAdminOrKaprodi = ($guard == 'admin') || ($guard == 'lecturer' && Auth::user()->ds_level == 1);
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $docs = SkripsiHelper::getDocumentAvailability($skripsi);
        if (!$isAdminOrKaprodi && !$docs['persetujuan']['enabled']) {
            return redirect()->back()->with('error', 'Dokumen Persetujuan belum aktif: ' . $docs['persetujuan']['reason']);
        }
        $data['skripsi'] = $skripsi;
        $data['mhs'] = $skripsi->mahasiswa;
        $data['jurusan'] = $skripsi->mahasiswa->jurusan;
        return view('pages.print_skripsi_persetujuan', $data);
    }

    /**
     * Cetak Lembar Penilaian Ujian Skripsi (FORMAT NILAI UJIAN SKRIPSI)
     */
    public function printNilai($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        $isAdminOrKaprodi = ($guard == 'admin') || ($guard == 'lecturer' && Auth::user()->ds_level == 1);
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $docs = SkripsiHelper::getDocumentAvailability($skripsi);
        if (!$isAdminOrKaprodi && !$docs['nilai']['enabled']) {
            return redirect()->back()->with('error', 'Format Nilai Ujian belum aktif: ' . $docs['nilai']['reason']);
        }
        $data['skripsi'] = $skripsi;
        $data['mhs'] = $skripsi->mahasiswa;
        $data['jurusan'] = $skripsi->mahasiswa->jurusan;
        return view('pages.print_skripsi_nilai', $data);
    }

    protected function formatTaLabel(?string $taKode): string
    {
        if (!empty($taKode) && strlen($taKode) >= 4) {
            $yr = (int) substr($taKode, 0, 4);
            return $yr . '/' . ($yr + 1);
        }
        return date('Y') . '/' . (date('Y') + 1);
    }

    /**
     * Cetak Kartu Kontrol Bimbingan Skripsi
     */
    public function printKartu($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'bimbingans.dosen'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $data['skripsi'] = $skripsi;
        $data['mhs'] = $skripsi->mahasiswa;
        $data['jurusan'] = $skripsi->mahasiswa->jurusan;
        return view('pages.print_skripsi_kartu', $data);
    }

    /**
     * Cetak Berita Acara & Penilaian Seminar / Sidang Skripsi
     */
    public function printBeritaAcara($id)
    {
        $skripsi = Skripsi::with(['mahasiswa.jurusan.pimpinan', 'pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])->findOrFail($id);
        $guard = Auth::getDefaultDriver();
        $isAdminOrKaprodi = ($guard == 'admin') || ($guard == 'lecturer' && Auth::user()->ds_level == 1);
        if ($guard == 'student' && $skripsi->skripsi_mhs_id != Auth::id()) {
            abort(403);
        }
        $docs = SkripsiHelper::getDocumentAvailability($skripsi);
        if (!$isAdminOrKaprodi && !$docs['berita_acara']['enabled']) {
            return redirect()->back()->with('error', 'Berita Acara Sidang belum aktif: ' . $docs['berita_acara']['reason']);
        }
        $data['skripsi'] = $skripsi;
        $data['mhs'] = $skripsi->mahasiswa;
        $data['jurusan'] = $skripsi->mahasiswa->jurusan;
        return view('pages.print_skripsi_ba', $data);
    }
}
