<?php

namespace App\Helpers;

use App\Models\Bayar;
use App\Models\Jurusan;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\TahunAjar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class KrsHelper
{
    protected static bool $columnChecked = false;

    /**
     * Pastikan kolom jur_max_sks tersedia pada tabel tb_jurusan (default 24 SKS).
     */
    public static function ensureMaxSksColumn(): void
    {
        if (self::$columnChecked) {
            return;
        }

        if (Schema::hasTable('tb_jurusan') && !Schema::hasColumn('tb_jurusan', 'jur_max_sks')) {
            Schema::table('tb_jurusan', function (Blueprint $table) {
                $table->unsignedTinyInteger('jur_max_sks')->default(24)->after('jur_jenjang');
            });
        }

        self::$columnChecked = true;
    }

    /**
     * Ambil batas maksimal SKS untuk Program Studi / Mahasiswa tertentu (default 24 SKS).
     */
    public static function getMaxSksByJurusan($jurusanOrId): int
    {
        self::ensureMaxSksColumn();

        $jur = $jurusanOrId instanceof Jurusan
            ? $jurusanOrId
            : ($jurusanOrId ? Jurusan::find($jurusanOrId) : null);

        if ($jur && isset($jur->jur_max_sks) && (int) $jur->jur_max_sks > 0) {
            return (int) $jur->jur_max_sks;
        }

        return 24;
    }

    /**
     * Ambil Tahun Ajaran aktif (atau terbaru jika semua terkunci).
     */
    public static function getCurrentTa(): ?TahunAjar
    {
        return TahunAjar::where('ta_status', 1)->orderBy('ta_kode', 'DESC')->first()
            ?? TahunAjar::orderBy('ta_kode', 'DESC')->first();
    }

    /**
     * Cari data pembayaran UKT terbaru mahasiswa untuk Tahun Ajaran / Semester terkait.
     */
    public static function getLatestUkt($mhsId, $taKode = null, $semester = null): ?Bayar
    {
        if (!empty($taKode)) {
            $byTa = Bayar::where('byr_type', 'ukt')
                ->where('byr_mhs_id', $mhsId)
                ->where('byr_ta', $taKode)
                ->orderBy('byr_id', 'DESC')
                ->first();
            if ($byTa) {
                return $byTa;
            }
        }

        if (!empty($semester)) {
            return Bayar::where('byr_type', 'ukt')
                ->where('byr_mhs_id', $mhsId)
                ->where('byr_semester', $semester)
                ->orderBy('byr_id', 'DESC')
                ->first();
        }

        return null;
    }

    /**
     * Hitung rekap dan daftar mahasiswa aktif yang belum mengisi KRS pada Tahun Ajaran tertentu.
     */
    public static function getMonitoringKrs(?TahunAjar $ta, $jurId = 'all'): array
    {
        if (!$ta) {
            return [
                'ta' => null,
                'sudah_krs_count' => 0,
                'belum_krs_total' => 0,
                'ukt_valid_belum_krs_count' => 0,
                'belum_ukt_belum_krs_count' => 0,
                'per_prodi' => [],
                'list_belum_krs' => collect(),
            ];
        }

        $taId = $ta->ta_id;
        $taKode = $ta->ta_kode;

        $mhsQuery = Mahasiswa::where('mhs_status', 1)->with('jurusan');
        if ($jurId && $jurId !== 'all') {
            $mhsQuery->where('mhs_jur_id', $jurId);
        }
        $activeMhs = $mhsQuery->orderBy('mhs_jur_id', 'ASC')
            ->orderBy('mhs_angkatan', 'DESC')
            ->orderBy('mhs_nama', 'ASC')
            ->get();

        if ($activeMhs->isEmpty()) {
            return [
                'ta' => $ta,
                'sudah_krs_count' => 0,
                'belum_krs_total' => 0,
                'ukt_valid_belum_krs_count' => 0,
                'belum_ukt_belum_krs_count' => 0,
                'per_prodi' => [],
                'list_belum_krs' => collect(),
            ];
        }

        $mhsIds = $activeMhs->pluck('mhs_id')->all();

        $sudahKrsIds = Krs::where('krs_ta_id', $taId)
            ->whereIn('krs_mhs_id', $mhsIds)
            ->distinct()
            ->pluck('krs_mhs_id')
            ->flip();

        $validUktMhsIds = Bayar::where('byr_type', 'ukt')
            ->where('byr_ta', $taKode)
            ->where('byr_status', 1)
            ->whereIn('byr_mhs_id', $mhsIds)
            ->distinct()
            ->pluck('byr_mhs_id')
            ->flip();

        $pendingUktMhsIds = Bayar::where('byr_type', 'ukt')
            ->where('byr_ta', $taKode)
            ->where('byr_status', 0)
            ->whereIn('byr_mhs_id', $mhsIds)
            ->distinct()
            ->pluck('byr_mhs_id')
            ->flip();

        $sudahKrsCount = 0;
        $uktValidBelumKrsCount = 0;
        $belumUktBelumKrsCount = 0;
        $perProdiMap = [];
        $listBelumKrs = [];

        foreach ($activeMhs as $m) {
            $jId = $m->mhs_jur_id;
            $prodiLabel = $m->jurusan ? ($m->jurusan->jur_nama . ' (' . $m->jurusan->jur_jenjang . ')') : 'Belum Ditetapkan';
            if (!isset($perProdiMap[$jId])) {
                $perProdiMap[$jId] = [
                    'jur_id' => $jId,
                    'prodi' => $prodiLabel,
                    'aktif_total' => 0,
                    'sudah_krs' => 0,
                    'ukt_valid_belum_krs' => 0,
                    'belum_ukt_belum_krs' => 0,
                    'belum_krs_total' => 0,
                ];
            }
            $perProdiMap[$jId]['aktif_total']++;

            if ($sudahKrsIds->has($m->mhs_id)) {
                $sudahKrsCount++;
                $perProdiMap[$jId]['sudah_krs']++;
                continue;
            }

            $isUktValid = $validUktMhsIds->has($m->mhs_id);
            $isUktPending = !$isUktValid && $pendingUktMhsIds->has($m->mhs_id);

            if ($isUktValid) {
                $uktValidBelumKrsCount++;
                $perProdiMap[$jId]['ukt_valid_belum_krs']++;
                $statusUktLabel = 'UKT Valid (Siap KRS)';
                $statusUktCode = 'valid';
            } elseif ($isUktPending) {
                $belumUktBelumKrsCount++;
                $perProdiMap[$jId]['belum_ukt_belum_krs']++;
                $statusUktLabel = 'Menunggu Validasi UKT';
                $statusUktCode = 'pending';
            } else {
                $belumUktBelumKrsCount++;
                $perProdiMap[$jId]['belum_ukt_belum_krs']++;
                $statusUktLabel = 'Belum Upload / Ditolak';
                $statusUktCode = 'none';
            }
            $perProdiMap[$jId]['belum_krs_total']++;

            $listBelumKrs[] = [
                'mhs_id' => $m->mhs_id,
                'mhs_nim' => $m->mhs_nim,
                'mhs_nama' => $m->mhs_nama,
                'mhs_angkatan' => $m->mhs_angkatan,
                'jur_id' => $jId,
                'prodi' => $prodiLabel,
                'ukt_code' => $statusUktCode,
                'ukt_label' => $statusUktLabel,
                'biodata_lengkap' => $m->isBiodataComplete(),
            ];
        }

        // Urutkan yang UKT-nya sudah valid namun belum KRS di bagian paling atas
        usort($listBelumKrs, function ($a, $b) {
            $prio = ['valid' => 0, 'pending' => 1, 'none' => 2];
            $pa = $prio[$a['ukt_code']] ?? 3;
            $pb = $prio[$b['ukt_code']] ?? 3;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp($a['mhs_nim'], $b['mhs_nim']);
        });

        return [
            'ta' => $ta,
            'sudah_krs_count' => $sudahKrsCount,
            'belum_krs_total' => $uktValidBelumKrsCount + $belumUktBelumKrsCount,
            'ukt_valid_belum_krs_count' => $uktValidBelumKrsCount,
            'belum_ukt_belum_krs_count' => $belumUktBelumKrsCount,
            'per_prodi' => array_values($perProdiMap),
            'list_belum_krs' => collect($listBelumKrs),
        ];
    }
}
