<?php

namespace App\Helpers;

use App\Models\Skripsi;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SkripsiHelper
{
    protected static bool $checked = false;

    /**
     * Pastikan tabel tb_skripsi dan tb_skripsi_bimbingan tersedia di database.
     * Otomatis dibuat jika belum ada agar aman saat deploy ke hosting.
     */
    public static function ensureTablesExist(): void
    {
        if (self::$checked) {
            return;
        }

        if (!Schema::hasTable('tb_skripsi')) {
            Schema::create('tb_skripsi', function (Blueprint $table) {
                $table->bigIncrements('skripsi_id');
                $table->unsignedBigInteger('skripsi_mhs_id')->index();
                $table->unsignedBigInteger('skripsi_jur_id')->index();
                $table->unsignedBigInteger('skripsi_ta_id')->nullable()->index();
                $table->string('skripsi_jenis', 40)->default('Skripsi');
                $table->text('skripsi_judul');
                $table->string('skripsi_bidang', 150)->nullable();
                $table->text('skripsi_abstrak')->nullable();
                $table->string('skripsi_file_proposal', 255)->nullable();
                $table->string('skripsi_file_hasil', 255)->nullable();
                $table->unsignedBigInteger('skripsi_pembimbing1_id')->nullable()->index();
                $table->unsignedBigInteger('skripsi_pembimbing2_id')->nullable()->index();
                $table->unsignedBigInteger('skripsi_penguji1_id')->nullable()->index();
                $table->unsignedBigInteger('skripsi_penguji2_id')->nullable()->index();
                $table->string('skripsi_no_sk', 150)->nullable();
                $table->date('skripsi_tgl_disetujui')->nullable();
                $table->tinyInteger('skripsi_status')->default(0)->index();
                $table->text('skripsi_catatan_kaprodi')->nullable();
                $table->tinyInteger('skripsi_acc_p1')->default(0);
                $table->tinyInteger('skripsi_acc_p2')->default(0);
                $table->string('skripsi_sidang_tahap', 80)->nullable();
                $table->date('skripsi_sidang_tgl')->nullable();
                $table->string('skripsi_sidang_jam', 50)->nullable();
                $table->string('skripsi_sidang_ruang', 120)->nullable();
                $table->decimal('skripsi_nilai_p1', 5, 2)->nullable();
                $table->decimal('skripsi_nilai_p2', 5, 2)->nullable();
                $table->decimal('skripsi_nilai_u1', 5, 2)->nullable();
                $table->decimal('skripsi_nilai_u2', 5, 2)->nullable();
                $table->decimal('skripsi_nilai_akhir', 5, 2)->nullable();
                $table->string('skripsi_grade', 10)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tb_skripsi_bimbingan')) {
            Schema::create('tb_skripsi_bimbingan', function (Blueprint $table) {
                $table->bigIncrements('bimb_id');
                $table->unsignedBigInteger('bimb_skripsi_id')->index();
                $table->unsignedBigInteger('bimb_dosen_id')->index();
                $table->date('bimb_tgl');
                $table->string('bimb_bab', 150);
                $table->text('bimb_catatan_mhs')->nullable();
                $table->string('bimb_file', 255)->nullable();
                $table->text('bimb_catatan_dosen')->nullable();
                $table->tinyInteger('bimb_status')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tb_skripsi_config')) {
            Schema::create('tb_skripsi_config', function (Blueprint $table) {
                $table->bigIncrements('cfg_id');
                $table->string('cfg_key', 100)->unique();
                $table->text('cfg_value')->nullable();
                $table->timestamps();
            });
        }

        self::$checked = true;
    }

    /**
     * Ambil pengaturan Penanda Tangan SK Pembimbing & SK Penguji (Jabatan, Nama, NIDK/NIDN/NUPTK).
     *
     * @return array{jabatan: string, nama: string, id_label: string, id_nomor: string}
     */
    public static function getSignatoryConfig(): array
    {
        self::ensureTablesExist();

        $defaults = [
            'jabatan' => 'Rektor Universitas Pelita Ibu',
            'nama' => 'Dr. Dra. Hj. Rosmawati Ibrahim, SST., MS., M.Kes',
            'id_label' => 'NIDK.',
            'id_nomor' => '9940011879',
        ];

        try {
            $rows = \Illuminate\Support\Facades\DB::table('tb_skripsi_config')
                ->whereIn('cfg_key', ['ttd_jabatan', 'ttd_nama', 'ttd_id_label', 'ttd_id_nomor'])
                ->pluck('cfg_value', 'cfg_key');

            return [
                'jabatan' => !empty($rows['ttd_jabatan']) ? $rows['ttd_jabatan'] : $defaults['jabatan'],
                'nama' => !empty($rows['ttd_nama']) ? $rows['ttd_nama'] : $defaults['nama'],
                'id_label' => !empty($rows['ttd_id_label']) ? $rows['ttd_id_label'] : $defaults['id_label'],
                'id_nomor' => !empty($rows['ttd_id_nomor']) ? $rows['ttd_id_nomor'] : $defaults['id_nomor'],
            ];
        } catch (\Throwable $th) {
            return $defaults;
        }
    }

    /**
     * Simpan pengaturan Penanda Tangan SK Pembimbing & SK Penguji.
     */
    public static function saveSignatoryConfig(string $jabatan, string $nama, string $idLabel, string $idNomor): void
    {
        self::ensureTablesExist();

        $pairs = [
            'ttd_jabatan' => trim($jabatan),
            'ttd_nama' => trim($nama),
            'ttd_id_label' => trim($idLabel),
            'ttd_id_nomor' => trim($idNomor),
        ];

        $now = now();
        foreach ($pairs as $k => $v) {
            \Illuminate\Support\Facades\DB::table('tb_skripsi_config')->updateOrInsert(
                ['cfg_key' => $k],
                ['cfg_value' => $v, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    /**
     * Ambil skala grade resmi dari tabel set_nilai sesuai Program Studi (fallback ke standar default jika belum diset).
     */
    public static function getSetNilaiByJurusan(?int $jurId): ?\App\Models\SetNilai
    {
        if (!$jurId) {
            return null;
        }
        return \App\Models\SetNilai::where('sn_jur_id', $jurId)->first();
    }

    /**
     * Tentukan Grade Huruf dan Bobot berdasarkan nilai angka dan pengaturan set_nilai Prodi.
     *
     * @return array{grade: string, bobot: float, min_lulus: float}
     */
    public static function resolveGrade(float $nilaiAvg, ?int $jurId): array
    {
        $setNilai = self::getSetNilaiByJurusan($jurId);
        $nilaiRound = round($nilaiAvg);

        if ($setNilai) {
            $grade = 'E';
            $bobot = 0.0;

            if ($nilaiRound >= $setNilai->sn_gd_a) {
                $grade = 'A';
                $bobot = 4.0;
            } elseif ($setNilai->sn_gd_a_min > 0 && $nilaiRound <= $setNilai->sn_gd_a_min_end && $nilaiRound >= $setNilai->sn_gd_a_min) {
                $grade = 'A-';
                $bobot = 3.5;
            } elseif ($nilaiRound <= $setNilai->sn_gd_b_end && $nilaiRound >= $setNilai->sn_gd_b) {
                $grade = 'B';
                $bobot = 3.0;
            } elseif ($setNilai->sn_gd_b_min > 0 && $nilaiRound <= $setNilai->sn_gd_b_min_end && $nilaiRound >= $setNilai->sn_gd_b_min) {
                $grade = 'B-';
                $bobot = 2.5;
            } elseif ($nilaiRound <= $setNilai->sn_gd_c_end && $nilaiRound >= $setNilai->sn_gd_c) {
                $grade = 'C';
                $bobot = 2.0;
            } elseif ($nilaiRound <= $setNilai->sn_gd_d_end && $nilaiRound >= $setNilai->sn_gd_d) {
                $grade = 'D';
                $bobot = 1.0;
            }

            return [
                'grade' => $grade,
                'bobot' => $bobot,
                'min_lulus' => (float) ($setNilai->sn_gd_b > 0 ? $setNilai->sn_gd_b : 66),
            ];
        }

        // Fallback standar default
        $grade = 'E';
        $bobot = 0.0;
        if ($nilaiRound >= 81) {
            $grade = 'A';
            $bobot = 4.0;
        } elseif ($nilaiRound >= 66) {
            $grade = 'B';
            $bobot = 3.0;
        } elseif ($nilaiRound >= 54) {
            $grade = 'C';
            $bobot = 2.0;
        } elseif ($nilaiRound >= 39) {
            $grade = 'D';
            $bobot = 1.0;
        }

        return [
            'grade' => $grade,
            'bobot' => $bobot,
            'min_lulus' => 66.0,
        ];
    }

    /**
     * Hitung ulang nilai akhir dan grade huruf skripsi berdasarkan nilai pembimbing & penguji
     * mengikuti Pengaturan Penilaian (set_nilai) masing-masing Program Studi.
     */
    public static function recalculateNilai(Skripsi $skripsi): void
    {
        $scores = [];
        foreach (['skripsi_nilai_p1', 'skripsi_nilai_p2', 'skripsi_nilai_u1', 'skripsi_nilai_u2'] as $col) {
            if ($skripsi->{$col} !== null && $skripsi->{$col} !== '' && (float) $skripsi->{$col} > 0) {
                $scores[] = (float) $skripsi->{$col};
            }
        }

        if (empty($scores)) {
            $skripsi->skripsi_nilai_akhir = null;
            $skripsi->skripsi_grade = null;
            $skripsi->save();
            return;
        }

        $avg = round(array_sum($scores) / count($scores), 2);
        $resolved = self::resolveGrade($avg, $skripsi->skripsi_jur_id);

        $skripsi->skripsi_nilai_akhir = $avg;
        $skripsi->skripsi_grade = $resolved['grade'];
        $skripsi->save();
    }

    /**
     * Format tanggal ke bahasa Indonesia (mis. 14 Oktober 2026)
     */
    public static function tanggalIndo(?string $dateStr): string
    {
        if (empty($dateStr)) {
            $dateStr = date('Y-m-d');
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return $dateStr;
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    /**
     * Format hari dalam bahasa Indonesia
     */
    public static function hariIndo(?string $dateStr): string
    {
        if (empty($dateStr)) {
            return '............';
        }
        $ts = strtotime($dateStr);
        if (!$ts) {
            return '............';
        }
        $hari = [
            'Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa',
            'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu',
        ];
        return $hari[date('D', $ts)] ?? '............';
    }

    /**
     * Ambil konfigurasi otomatis Tugas Akhir berdasarkan jenjang Program Studi (tb_jurusan.jur_jenjang):
     * - S1      => Skripsi (2 Pembimbing, 2 Penguji)
     * - D3      => Laporan Tugas Akhir (KTI) (1 Pembimbing, 2 Penguji)
     * - Profesi => Continuity Of Care (COC) (1 Pembimbing, 2 Penguji)
     */
    public static function getConfigByJurusan($jurusan): array
    {
        $jenjang = strtoupper(trim((string) ($jurusan ? $jurusan->jur_jenjang : 'S1')));

        if ($jenjang === 'D3' || $jenjang === 'DIII' || strpos($jenjang, 'D3') !== false) {
            return [
                'jenjang' => 'D3',
                'jenis_nama' => 'Laporan Tugas Akhir (KTI)',
                'jenis_singkat' => 'KTI',
                'jumlah_pembimbing' => 1,
                'jumlah_penguji' => 2,
                'total_tim' => 3,
                'label_pembimbing1' => 'Pembimbing',
                'punya_pembimbing2' => false,
            ];
        }

        if (strpos($jenjang, 'PROFESI') !== false) {
            return [
                'jenjang' => 'Profesi',
                'jenis_nama' => 'Continuity Of Care (COC)',
                'jenis_singkat' => 'COC',
                'jumlah_pembimbing' => 1,
                'jumlah_penguji' => 2,
                'total_tim' => 3,
                'label_pembimbing1' => 'Pembimbing',
                'punya_pembimbing2' => false,
            ];
        }

        return [
            'jenjang' => 'S1',
            'jenis_nama' => 'Skripsi',
            'jenis_singkat' => 'Skripsi',
            'jumlah_pembimbing' => 2,
            'jumlah_penguji' => 2,
            'total_tim' => 4,
            'label_pembimbing1' => 'Pembimbing I',
            'punya_pembimbing2' => true,
        ];
    }

    /**
     * Query scope / filter mata kuliah Skripsi / Laporan Tugas Akhir (KTI) / Continuity Of Care (COC)
     */
    public static function getSkripsiMatkulIds(): array
    {
        return \App\Models\Matkul::where(function ($q) {
            $q->where('matkul_nama', 'like', '%skripsi%')
                ->orWhere('matkul_nama', 'like', '%tugas akhir%')
                ->orWhere('matkul_nama', 'like', '%karya tulis%')
                ->orWhere('matkul_nama', 'like', '%continuity%')
                ->orWhere('matkul_nama', 'like', '%coc%');
        })->pluck('matkul_id')->toArray();
    }

    /**
     * Cek apakah mahasiswa sudah mengambil mata kuliah Skripsi / KTI / COC di KRS.
     * Mengembalikan model Krs terbaru jika ada, atau null jika belum.
     */
    public static function getMahasiswaSkripsiKrs(int $mhsId)
    {
        $matkulIds = self::getSkripsiMatkulIds();
        if (empty($matkulIds)) {
            return null;
        }

        return \App\Models\Krs::where('krs_mhs_id', $mhsId)
            ->whereIn('krs_matkul_id', $matkulIds)
            ->with(['matkul', 'ta'])
            ->orderBy('krs_id', 'DESC')
            ->first();
    }

    /**
     * Deteksi plagiasi / kemiripan judul terhadap seluruh judul yang sudah ada di database tb_skripsi.
     *
     * @return array{max_similarity: float, matches: array}
     */
    public static function cekKemiripanJudul(string $judulBaru, ?int $excludeSkripsiId = null): array
    {
        self::ensureTablesExist();

        $cleanText = function (string $text): string {
            $text = strtolower($text);
            $text = preg_replace('/[^a-z0-9\s]/', ' ', $text);
            $text = preg_replace('/\s+/', ' ', trim($text));
            return $text;
        };

        $stopwords = [
            'dan', 'di', 'ke', 'dari', 'yang', 'pada', 'dengan', 'untuk', 'dalam',
            'terhadap', 'tahun', 'studi', 'kasus', 'tentang', 'antara', 'sebagai',
            'oleh', 'atau', 'di', 'kota', 'kabupaten', 'provinsi', 'sulawesi', 'tenggara',
            'kendari', 'di', 'wilayah', 'kerja', 'puskesmas', 'rumah', 'sakit', 'rsud',
            'the', 'of', 'in', 'and', 'to', 'for', 'a', 'an',
        ];

        $tokenize = function (string $clean) use ($stopwords): array {
            $words = array_filter(explode(' ', $clean), function ($w) use ($stopwords) {
                return strlen($w) >= 3 && !in_array($w, $stopwords, true);
            });
            return array_values(array_unique($words));
        };

        $cleanNew = $cleanText($judulBaru);
        $tokensNew = $tokenize($cleanNew);

        if ($cleanNew === '' || empty($tokensNew)) {
            return ['max_similarity' => 0.0, 'matches' => []];
        }

        $query = Skripsi::with(['mahasiswa', 'jurusan'])
            ->whereNotNull('skripsi_judul')
            ->where('skripsi_judul', '!=', '');

        if ($excludeSkripsiId) {
            $query->where('skripsi_id', '!=', $excludeSkripsiId);
        }

        $existingList = $query->get();
        $matches = [];
        $maxSim = 0.0;

        foreach ($existingList as $row) {
            $cleanOld = $cleanText((string) $row->skripsi_judul);
            if ($cleanOld === '') {
                continue;
            }

            $tokensOld = $tokenize($cleanOld);
            $intersection = count(array_intersect($tokensNew, $tokensOld));
            $union = count(array_unique(array_merge($tokensNew, $tokensOld)));
            $jaccard = $union > 0 ? ($intersection / $union) * 100 : 0.0;

            similar_text($cleanNew, $cleanOld, $charSim);

            // Skor gabungan (60% kemiripan kata kunci + 40% kemiripan string)
            $score = round(($jaccard * 0.6) + ($charSim * 0.4), 1);

            if ($score > $maxSim) {
                $maxSim = $score;
            }

            if ($score >= 35.0) {
                $matches[] = [
                    'skripsi_id' => $row->skripsi_id,
                    'judul' => $row->skripsi_judul,
                    'jenis' => $row->skripsi_jenis,
                    'mahasiswa' => $row->mahasiswa ? ($row->mahasiswa->mhs_nama . ' (' . $row->mahasiswa->mhs_nim . ')') : '-',
                    'prodi' => $row->jurusan ? ($row->jurusan->jur_jenjang . ' ' . $row->jurusan->jur_nama) : '-',
                    'similarity' => $score,
                ];
            }
        }

        usort($matches, function ($a, $b) {
            return $b['similarity'] <=> $a['similarity'];
        });

        return [
            'max_similarity' => $maxSim,
            'matches' => array_slice($matches, 0, 5),
        ];
    }

    /**
     * Sinkronkan nilai akhir Skripsi/KTI/COC ke baris KRS mata kuliah Skripsi/KTI/COC mahasiswa (jika ada).
     * Jika nilai akhir kosong (null) atau $forceReset = true, reset nilai pada baris KRS menjadi 0 agar sinkron.
     */
    public static function syncNilaiToKrs(Skripsi $skripsi, bool $forceReset = false): void
    {
        if (!$skripsi->skripsi_mhs_id) {
            return;
        }

        $krs = self::getMahasiswaSkripsiKrs((int) $skripsi->skripsi_mhs_id);
        if (!$krs) {
            return;
        }

        if ($forceReset || $skripsi->skripsi_nilai_akhir === null) {
            $krs->update([
                'krs_kehadiran' => 0,
                'krs_nilai_tugas' => 0,
                'krs_nilai_kuis' => 0,
                'krs_nilai_mid' => 0,
                'krs_nilai_final' => 0,
                'krs_nilai_avg' => 0,
                'krs_bobot' => 0,
                'krs_grade' => null,
            ]);

            if ($krs->krs_ta_id) {
                NilaiHelper::updateNilai($skripsi->skripsi_mhs_id, $krs->krs_ta_id);
            }
            return;
        }

        $resolved = self::resolveGrade((float) $skripsi->skripsi_nilai_akhir, $skripsi->skripsi_jur_id);

        $krs->update([
            'krs_nilai_avg' => round((float) $skripsi->skripsi_nilai_akhir),
            'krs_bobot' => $resolved['bobot'],
            'krs_grade' => $resolved['grade'],
        ]);

        if ($krs->krs_ta_id) {
            NilaiHelper::updateNilai($skripsi->skripsi_mhs_id, $krs->krs_ta_id);
        }
    }

    /**
     * Cek ketersediaan 5 dokumen resmi Skripsi/KTI/COC secara bertahap berdasarkan
     * hasil plotting Pembimbing/Penguji & Status Tahap Ujian dari Kaprodi/Admin.
     *
     * @return array<string, array{enabled: bool, reason: string}>
     */
    public static function getDocumentAvailability(?Skripsi $skripsi): array
    {
        if (!$skripsi) {
            $locked = ['enabled' => false, 'reason' => 'Belum ada pengajuan'];
            return [
                'sk_pembimbing' => $locked,
                'sk_penguji' => $locked,
                'persetujuan' => $locked,
                'nilai' => $locked,
                'berita_acara' => $locked,
            ];
        }

        $status = (int) $skripsi->skripsi_status;
        $isApproved = ($status >= 1 && $status !== 2);
        $hasPembimbing = !empty($skripsi->skripsi_pembimbing1_id);
        $hasPenguji = !empty($skripsi->skripsi_penguji1_id) || !empty($skripsi->skripsi_penguji2_id);

        $skPembimbingOk = $isApproved && $hasPembimbing;
        $skPengujiOk = $isApproved && $hasPenguji;
        $persetujuanOk = $skPembimbingOk && $skPengujiOk && $status >= 3;
        $nilaiOk = $skPembimbingOk && $skPengujiOk && ($status >= 5 || ($status >= 3 && !empty($skripsi->skripsi_sidang_tgl)));
        $beritaAcaraOk = $skPembimbingOk && $skPengujiOk && $status >= 5;

        return [
            'sk_pembimbing' => [
                'enabled' => $skPembimbingOk,
                'reason' => $skPembimbingOk ? 'Aktif' : 'Menunggu plotting Pembimbing oleh Kaprodi/Admin',
            ],
            'sk_penguji' => [
                'enabled' => $skPengujiOk,
                'reason' => $skPengujiOk ? 'Aktif' : 'Menunggu plotting Penguji oleh Kaprodi/Admin',
            ],
            'persetujuan' => [
                'enabled' => $persetujuanOk,
                'reason' => $persetujuanOk ? 'Aktif' : 'Aktif setelah tahap Seminar Proposal / Hasil / Sidang ditetapkan',
            ],
            'nilai' => [
                'enabled' => $nilaiOk,
                'reason' => $nilaiOk ? 'Aktif' : 'Aktif saat jadwal Seminar/Sidang Akhir sudah ditetapkan',
            ],
            'berita_acara' => [
                'enabled' => $beritaAcaraOk,
                'reason' => $beritaAcaraOk ? 'Aktif' : 'Aktif pada tahap Sidang Akhir / Komprehensif atau Lulus',
            ],
        ];
    }
}
