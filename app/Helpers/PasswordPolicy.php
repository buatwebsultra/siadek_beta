<?php

namespace App\Helpers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Support\Facades\Hash;

class PasswordPolicy
{
    /**
     * Daftar kata umum kamus (Indonesia & Inggris) yang tidak boleh dipakai utuh tanpa modifikasi.
     */
    public static array $commonWords = [
        'password', 'passw0rd', 'p@ssword', 'p@ssw0rd',
        'rahasia', 'r4h4s14', 'katasandi', 'sandi',
        'mahasiswa', 'mahasiswi', 'dosen', 'pengajar', 'kaprodi',
        'pelitaibu', 'pelita', 'stikes', 'siadek',
        'akademik', 'kampus', 'kuliah', 'kendari', 'sultra', 'sulawesi', 'indonesia',
        'admin', 'administrator', 'operator', 'username', 'welcome', 'selamat',
        'bismillah', 'alhamdulillah', 'subhanallah', 'assalamualaikum',
        'sayang', 'sayangku', 'cintaku', 'kekasih', 'keluarga', 'bahagia',
        'semangat', 'merdeka', 'pancasila', 'nusantara', 'komputer', 'internet',
        'sekolah', 'kesehatan', 'kebidanan', 'keperawatan', 'farmasi', 'manajemen',
        'iloveyou', 'sunshine', 'princess', 'dragon', 'letmein', 'monkey',
        'shadow', 'master', 'superman', 'batman', 'spiderman', 'naruto',
        'doraemon', 'pokemon', 'football', 'trustno1', 'whatever', 'freedom',
        'secret', 'security', 'default', 'contoh', 'standar',
    ];

    /**
     * Daftar gelar atau kata singkat yang diabaikan saat mengekstrak potongan nama.
     */
    protected static array $ignoredNameTokens = [
        'spd', 'mpd', 'skm', 'mkes', 'skep', 'ners', 'amd', 'keb', 'kep', 'kes',
        'sos', 'kom', 'msi', 'mph', 'ssi', 'apt', 'drs', 'dra', 'prof', 'mkm',
        'str', 'mtr', 'phd', 'drg', 'spog', 'spa', 'sppd', 'mm', 'se', 'sh', 'mh',
        'bpk', 'bapak', 'ibu', 'alm', 'almarhum', 'almarhumah', 'haji', 'hajjah',
        'bin', 'binti', 'dan',
    ];

    /**
     * Deretan urutan keyboard & karakter berurutan yang mudah ditebak.
     */
    public static array $keyboardSequences = [
        '01234567890',
        '09876543210',
        'abcdefghijklmnopqrstuvwxyz',
        'zyxwvutsrqponmlkjihgfedcba',
        'qwertyuiop',
        'poiuytrewq',
        'asdfghjkl',
        'lkjhgfdsa',
        'zxcvbnm',
        'mnbvcxz',
        '!@#$%^&*()',
        ')(*&^%$#@!',
    ];

    /**
     * Ambil daftar kandidat password default untuk akun Mahasiswa atau Dosen.
     */
    protected static function getDefaultCandidates($user): array
    {
        if ($user instanceof Mahasiswa) {
            $idCode = trim((string) $user->mhs_nim);
            if ($idCode === '') {
                return [];
            }
            return array_values(array_unique([
                $idCode,
                strtolower($idCode),
                strtoupper($idCode),
                $idCode . '+Mahasisw@',
                strtolower($idCode) . '+mahasisw@',
                strtoupper($idCode) . '+Mahasisw@',
            ]));
        }

        if ($user instanceof Dosen) {
            $idCode = trim((string) $user->ds_nip);
            if ($idCode === '') {
                return [];
            }
            return array_values(array_unique([
                $idCode,
                strtolower($idCode),
                strtoupper($idCode),
                $idCode . '+D0s3n',
                strtolower($idCode) . '+d0s3n',
                strtoupper($idCode) . '+D0s3n',
            ]));
        }

        return [];
    }

    /**
     * Cek apakah plaintext password adalah password bawaan (default) Mahasiswa atau Dosen.
     */
    public static function isDefaultPassword(string $plainPassword, $user): bool
    {
        foreach (self::getDefaultCandidates($user) as $def) {
            if (hash_equals($def, $plainPassword) || strcasecmp($def, $plainPassword) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah hash password di database saat ini masih merupakan password default.
     */
    public static function hasDefaultPasswordHash($user): bool
    {
        if (empty($user->password)) {
            return false;
        }

        foreach (self::getDefaultCandidates($user) as $candidate) {
            if (Hash::check($candidate, $user->password)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cek apakah pengguna (Mahasiswa / Dosen) wajib mengganti password saat login / mengakses sistem.
     */
    public static function needsPasswordChange($user, ?string $plainPassword = null): bool
    {
        if ($plainPassword !== null) {
            if (self::isDefaultPassword($plainPassword, $user)) {
                return true;
            }
            $validation = self::validate($plainPassword, $user);
            return !$validation['valid'];
        }

        if (session()->has('force_change_password')) {
            return (bool) session('force_change_password');
        }

        if (self::hasDefaultPasswordHash($user)) {
            session()->put('force_change_password', true);
            return true;
        }

        return false;
    }

    /**
     * Ambil daftar token informasi pribadi (Mahasiswa / Dosen) untuk pengecekan backend & frontend.
     */
    public static function getPersonalTokens($user): array
    {
        $tokens = [];

        if ($user instanceof Mahasiswa) {
            // 1. NIM
            if (!empty($user->mhs_nim)) {
                $nim = strtolower(trim($user->mhs_nim));
                if (strlen($nim) >= 3) {
                    $tokens[] = ['value' => $nim, 'label' => 'NIM (' . $user->mhs_nim . ')'];
                }
            }

            // 2. Nama Mahasiswa, Nama Ayah, Nama Ibu
            $nameSources = [
                'Nama Anda' => $user->mhs_nama ?? '',
                'Nama Ayah' => $user->mhs_ayah_nama ?? '',
                'Nama Ibu' => $user->mhs_ibu_nama ?? '',
            ];

            // 3. Tanggal Lahir
            $dateSources = [
                'Tanggal Lahir Anda' => $user->mhs_tgl_lahir ?? null,
                'Tanggal Lahir Ayah' => $user->mhs_ayah_tgl_lahir ?? null,
                'Tanggal Lahir Ibu' => $user->mhs_ibu_tgl_lahir ?? null,
            ];

            // 4. Nomor Telepon
            $phoneRaw = $user->mhs_tlp ?? '';

            // 5. Nomor Identitas (NIK / NISN)
            $idNumbers = [
                'NIK' => $user->mhs_nik ?? '',
                'NISN' => $user->mhs_nisn ?? '',
            ];
        } elseif ($user instanceof Dosen) {
            // 1. NIP / NIDN
            if (!empty($user->ds_nip)) {
                $nip = strtolower(trim($user->ds_nip));
                if (strlen($nip) >= 3) {
                    $tokens[] = ['value' => $nip, 'label' => 'NIP/NIDN (' . $user->ds_nip . ')'];
                }
            }

            // 2. Nama Dosen & Nama Pasangan/Keluarga
            $nameSources = [
                'Nama Anda' => $user->ds_nama ?? '',
                'Nama Keluarga/Pasangan' => $user->ds_pasangan_nama ?? '',
            ];

            // 3. Tanggal Lahir Dosen
            $dateSources = [
                'Tanggal Lahir Anda' => $user->ds_tgl_lahir ?? null,
            ];

            // 4. Nomor Telepon Dosen
            $phoneRaw = $user->ds_tlp ?? '';

            // 5. Nomor Identitas Dosen (NIK / NIP Pasangan)
            $idNumbers = [
                'NIK' => $user->ds_nik ?? '',
                'NIP Pasangan' => $user->ds_pasangan_nip ?? '',
            ];
        } else {
            return [];
        }

        // Proses Nama
        foreach ($nameSources as $label => $fullName) {
            $words = preg_split('/[^a-zA-Z]+/', strtolower((string) $fullName), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($words as $word) {
                if (strlen($word) >= 3 && !in_array($word, self::$ignoredNameTokens, true)) {
                    $tokens[] = ['value' => $word, 'label' => $label . ' (' . $word . ')'];
                }
            }
        }

        // Proses Tanggal Lahir
        foreach ($dateSources as $label => $dateStr) {
            if (!empty($dateStr) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($dateStr), $m)) {
                [, $yyyy, $mm, $dd] = $m;
                $yy = substr($yyyy, 2, 2);
                $dateVariants = array_unique([
                    $yyyy,
                    $dd . $mm . $yyyy,
                    $yyyy . $mm . $dd,
                    $dd . $mm . $yy,
                    $yy . $mm . $dd,
                    $dd . '-' . $mm . '-' . $yyyy,
                    $yyyy . '-' . $mm . '-' . $dd,
                ]);
                if ($label === 'Tanggal Lahir Anda') {
                    $dateVariants[] = $dd . $mm;
                }
                foreach ($dateVariants as $variant) {
                    if (strlen($variant) >= 4) {
                        $tokens[] = ['value' => $variant, 'label' => $label];
                    }
                }
            }
        }

        // Proses Nomor Telepon (potongan >= 5 digit berurutan)
        if (!empty($phoneRaw)) {
            $digits = preg_replace('/\D+/', '', (string) $phoneRaw);
            if (strlen($digits) >= 5) {
                $tokens[] = ['value' => $digits, 'label' => 'Nomor Telepon'];
                for ($i = 0; $i <= strlen($digits) - 5; $i++) {
                    $chunk = substr($digits, $i, 5);
                    $tokens[] = ['value' => $chunk, 'label' => 'Nomor Telepon'];
                }
            }
        }

        // Proses Nomor Identitas (potongan >= 6 digit)
        foreach ($idNumbers as $label => $rawId) {
            $digits = preg_replace('/\D+/', '', (string) $rawId);
            if (strlen($digits) >= 6) {
                $tokens[] = ['value' => $digits, 'label' => $label];
                $tokens[] = ['value' => substr($digits, 0, 6), 'label' => $label];
                $tokens[] = ['value' => substr($digits, -6), 'label' => $label];
            }
        }

        // Deduplicate by value
        $unique = [];
        foreach ($tokens as $item) {
            $val = strtolower($item['value']);
            if (!isset($unique[$val])) {
                $unique[$val] = $item;
            }
        }

        return array_values($unique);
    }

    /**
     * Validasi password baru berdasarkan seluruh ketentuan keamanan.
     *
     * @return array{valid: bool, errors: string[]}
     */
    public static function validate(string $password, $user): array
    {
        $errors = [];

        // 1. Minimal 18 karakter
        $length = mb_strlen($password);
        if ($length < 18) {
            $errors[] = "Password minimal harus 18 karakter (saat ini {$length} karakter).";
        }

        // 2. Kombinasi karakter lengkap (Huruf besar, huruf kecil, angka, simbol)
        $missingParts = [];
        if (!preg_match('/[A-Z]/', $password)) {
            $missingParts[] = 'huruf besar (A-Z)';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $missingParts[] = 'huruf kecil (a-z)';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $missingParts[] = 'angka (0-9)';
        }
        if (!preg_match('/[^A-Za-z0-9\s]/', $password)) {
            $missingParts[] = 'simbol (seperti @, #, $, %)';
        }
        if (preg_match('/\s/', $password)) {
            $errors[] = 'Password tidak boleh mengandung spasi.';
        }
        if (!empty($missingParts)) {
            $errors[] = 'Password harus menggunakan kombinasi lengkap. Belum ada: ' . implode(', ', $missingParts) . '.';
        }

        $lowerPass = strtolower($password);

        // 3. Hindari Informasi Pribadi (NIM/NIP, Nama, Keluarga, Tgl Lahir, No HP)
        $personalTokens = self::getPersonalTokens($user);
        $matchedPersonal = [];
        foreach ($personalTokens as $token) {
            if ($token['value'] !== '' && strpos($lowerPass, $token['value']) !== false) {
                $matchedPersonal[$token['label']] = true;
            }
        }
        if (!empty($matchedPersonal)) {
            $errors[] = 'Password tidak boleh mengandung informasi pribadi: ' . implode(', ', array_keys($matchedPersonal)) . '.';
        }

        // 4. Hindari Pola Urutan yang Mudah Ditebak (123456, qwerty, asdfgh, abcd, karakter berulang)
        $matchedSequence = null;
        foreach (self::$keyboardSequences as $seq) {
            $seqLen = strlen($seq);
            for ($i = 0; $i <= $seqLen - 4; $i++) {
                $sub = substr($seq, $i, 4);
                if (strpos($lowerPass, $sub) !== false) {
                    $matchedSequence = $sub;
                    break 2;
                }
            }
        }
        if ($matchedSequence !== null) {
            $errors[] = "Password mengandung pola urutan yang mudah ditebak (\"{$matchedSequence}\"). Hindari kombinasi berurutan seperti 123456, qwerty, atau asdfgh.";
        } elseif (preg_match('/(.)\1{3,}/i', $password, $mRepeat)) {
            $errors[] = "Password mengandung pengulangan karakter berurutan (\"{$mRepeat[0]}\").";
        }

        // 5. Hindari Kata Umum dari Kamus (satu kata utuh tanpa modifikasi)
        $matchedWords = [];
        foreach (self::$commonWords as $word) {
            if (strpos($lowerPass, $word) !== false) {
                $matchedWords[] = $word;
            }
        }
        if (!empty($matchedWords)) {
            $wordList = implode(', ', array_slice(array_unique($matchedWords), 0, 3));
            $errors[] = "Password mengandung kata umum yang mudah ditebak ({$wordList}). Hindari menggunakan kata utuh tanpa modifikasi.";
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }
}
