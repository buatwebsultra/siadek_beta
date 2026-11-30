<?php

namespace App\Http\Controllers\Pages;

use App\Helpers\Adr;
use App\Helpers\KrsHelper;
use App\Helpers\PasswordPolicy;
use App\Helpers\SkripsiHelper;
use App\Http\Controllers\Controller;
use App\Models\{
    Agama,
    Bayar,
    Kecamatan,
    Keldes,
    Krs,
    Mahasiswa,
    Nilai,
    Skripsi,
    TahunAjar
};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MahasiswaPageController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:student');
    }

    public function index()
    {
        $id_mhs = Auth::id();
        $data['mhs'] = Mahasiswa::where('mhs_id', $id_mhs)
            ->with(['jurusan', 'pembimbing'])
            ->first();
        $data['mhs']->_updateSemesterData();
        $data['ta'] = TahunAjar::orderBy('ta_kode', 'DESC')
            ->limit(1)
            ->first();
        $data['nilai'] = Nilai::where('nilai_ta_id', $data['ta']->ta_id)
            ->where('nilai_mhs_id', $id_mhs)
            ->first();
        $data['jadwal'] = Krs::where('krs_mhs_id', $id_mhs)
            ->where('krs_ta_id', $data['ta']->ta_id)
            ->whereHas('matkul', function ($query) {
                $query->where('matkul_hari_order', date('N'));
            })
            ->with(['matkul', 'matkul.ruang'])
            ->get()
            ->sortBy(['matkul.matkul_jadwal']);
        $data['totSks'] = Krs::where('krs_ta_id', $data['ta']->ta_id)
            ->where('krs_mhs_id', $id_mhs)
            ->with('matkul')
            ->get()
            ->sum('matkul.matkul_sks');
        $data['ukts'] = Bayar::where('byr_type', 'ukt')
            ->where('byr_mhs_id', $id_mhs)
            ->orderBy('byr_id', 'DESC')
            ->with(['mahasiswa', 'mahasiswa.jurusan'])
            ->get();
        //new
        $data['cekUkt'] = KrsHelper::getLatestUkt($id_mhs, $data['ta']->ta_kode);
        $data['maxSks'] = KrsHelper::getMaxSksByJurusan($data['mhs']->jurusan);

        SkripsiHelper::ensureTablesExist();
        $data['skripsi'] = Skripsi::where('skripsi_mhs_id', $id_mhs)
            ->with(['pembimbing1', 'pembimbing2', 'penguji1', 'penguji2'])
            ->first();
        $data['taConfig'] = SkripsiHelper::getConfigByJurusan($data['mhs']->jurusan);

        return view('mahasiswa.index', $data);
    }

    public function indexKrs()
    {
        $mhsModel = Mahasiswa::where('mhs_id', Auth::id())
            ->with('jurusan')
            ->first();
        if ($mhsModel) {
            $mhsModel->_updateSemesterData();
            $mhsModel->refresh();
        }
        $data['mhs'] = $mhsModel;
        $data['tas'] = TahunAjar::where(
            'ta_kode',
            '>=',
            $mhsModel->mhs_angkatan . '0'
        )
            ->orderBy('ta_kode', 'DESC')
            ->get();
        $data['maxSks'] = KrsHelper::getMaxSksByJurusan($mhsModel ? $mhsModel->jurusan : null);
        $taAktif = KrsHelper::getCurrentTa();
        $data['taAktif'] = $taAktif;
        $data['uktTaAktif'] = ($taAktif && $mhsModel) ? KrsHelper::getLatestUkt($mhsModel->mhs_id, $taAktif->ta_kode) : null;
        $data['totSksTaAktif'] = ($taAktif && $mhsModel)
            ? Krs::where('krs_mhs_id', $mhsModel->mhs_id)
                ->where('krs_ta_id', $taAktif->ta_id)
                ->with('matkul')
                ->get()
                ->sum(function ($item) {
                    return $item->matkul ? (int) $item->matkul->matkul_sks : 0;
                })
            : 0;
        $data['missingBiodataByTab'] = $mhsModel ? $mhsModel->getMissingRequiredFieldsByTab() : [];
        $data['missingBiodataFlat'] = $mhsModel ? $mhsModel->getMissingRequiredFieldsFlat() : [];
        $data['isBiodataComplete'] = empty($data['missingBiodataFlat']);
        return view('mahasiswa.krs', $data);
    }

    public function indexKhs()
    {
        $mhs = Auth::user();
        $data['mhs'] = Mahasiswa::where('mhs_id', $mhs->mhs_id)
            ->with('jurusan')
            ->first();
        $data['tas'] = TahunAjar::where(
            'ta_kode',
            '>=',
            $mhs->mhs_angkatan . '0'
        )
            ->orderBy('ta_kode', 'DESC')
            ->get();
        return view('mahasiswa.khs', $data);
    }

    public function akun()
    {
        $mhs = Mahasiswa::where('mhs_id', Auth::id())
            ->with(['jurusan', 'pembimbing'])
            ->first();
        $data['mhs'] = $mhs;
        $data['personalTokens'] = $mhs ? PasswordPolicy::getPersonalTokens($mhs) : [];
        $data['commonWords'] = PasswordPolicy::$commonWords;
        $data['keyboardSequences'] = PasswordPolicy::$keyboardSequences;
        $data['forceChangePassword'] = $mhs ? PasswordPolicy::needsPasswordChange($mhs) : false;
        return view('mahasiswa.akun', $data);
    }

    public function dataDiri()
    {
        $data['mhs'] = Mahasiswa::where('mhs_id', Auth::id())
            ->with(['jurusan', 'pembimbing', 'kecamatan'])
            ->first();
        // $data['kecs'] = Kecamatan::orderBy('kec_nama', 'ASC')->get();
        $data['kels'] = Keldes::orderBy('kel_nama', 'ASC')->get();
        $data['agama'] = Agama::orderBy('agm_id', 'ASC')->get();
        $data['jalurDaftar'] = Adr::$jalurDaftar;
        $data['jenisDaftar'] = Adr::$jenisDaftar;
        $data['jenisPembiayaan'] = Adr::$jenisPembiayaan;
        $data['isBiodata'] = true;
        return view('pages.data_mhs', $data);
    }

    public function ukt()
    {
        $mhs = Auth::user();
        $data['tas'] = TahunAjar::where(
            'ta_kode',
            '>=',
            $mhs->mhs_angkatan . '0'
        )
            ->orderBy('ta_kode', 'ASC')
            ->get();
        $data['mhs'] = $mhs;
        $data['rejectedUkts'] = Bayar::where('byr_type', 'ukt')
            ->where('byr_mhs_id', $mhs->mhs_id)
            ->where('byr_status', 2)
            ->orderBy('byr_semester', 'DESC')
            ->get();
        $taAktif = KrsHelper::getCurrentTa();
        $data['taAktif'] = $taAktif;
        $data['uktTaAktif'] = $taAktif ? KrsHelper::getLatestUkt($mhs->mhs_id, $taAktif->ta_kode) : null;
        $data['totSksTaAktif'] = $taAktif
            ? Krs::where('krs_mhs_id', $mhs->mhs_id)->where('krs_ta_id', $taAktif->ta_id)->count()
            : 0;
        return view('mahasiswa.ukt', $data);
    }
}
