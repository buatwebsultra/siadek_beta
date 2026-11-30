<?php

namespace App\Helpers;

use App\Models\AuditLog;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AuditLogHelper
{
    protected static bool $tableChecked = false;

    /**
     * Pastikan tabel tb_audit_log tersedia di database (otomatis dibuat jika belum ada,
     * sehingga aman saat di-deploy ke hosting tanpa perlu import SQL manual).
     */
    public static function ensureTableExists(): void
    {
        if (self::$tableChecked) {
            return;
        }

        if (!Schema::hasTable('tb_audit_log')) {
            Schema::create('tb_audit_log', function (Blueprint $table) {
                $table->bigIncrements('log_id');
                $table->string('log_role', 30)->index();
                $table->unsignedBigInteger('log_user_id')->nullable()->index();
                $table->string('log_user_kode', 100)->nullable();
                $table->string('log_user_nama', 255)->nullable();
                $table->string('log_kategori', 50)->index();
                $table->string('log_aksi', 100)->index();
                $table->string('log_target', 255)->nullable();
                $table->text('log_deskripsi')->nullable();
                $table->string('log_ip', 50)->nullable();
                $table->string('log_user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        self::$tableChecked = true;
    }

    /**
     * Catat aktivitas sensitif ke tabel tb_audit_log.
     */
    public static function log(string $kategori, string $aksi, string $target, string $deskripsi = ''): void
    {
        try {
            self::ensureTableExists();

            $role = 'sistem';
            $userId = null;
            $userKode = '-';
            $userNama = 'Sistem';

            if (Auth::guard('admin')->check()) {
                $u = Auth::guard('admin')->user();
                $role = ($u->user_level == 1) ? 'admin' : 'admin_keuangan';
                $userId = $u->user_id;
                $userKode = $u->user_username;
                $userNama = $u->user_nama;
            } elseif (Auth::guard('lecturer')->check()) {
                $u = Auth::guard('lecturer')->user();
                $role = ($u->ds_level == 1) ? 'kaprodi' : 'dosen';
                $userId = $u->ds_id;
                $userKode = $u->ds_nip;
                $userNama = $u->ds_nama . ($u->ds_gelar ? ', ' . $u->ds_gelar : '');
            } elseif (Auth::guard('student')->check()) {
                $u = Auth::guard('student')->user();
                $role = 'mahasiswa';
                $userId = $u->mhs_id;
                $userKode = $u->mhs_nim;
                $userNama = $u->mhs_nama;
            }

            $req = request();
            $ip = $req ? $req->ip() : null;
            $ua = $req ? substr((string) $req->userAgent(), 0, 250) : null;

            AuditLog::create([
                'log_role' => $role,
                'log_user_id' => $userId,
                'log_user_kode' => $userKode,
                'log_user_nama' => $userNama,
                'log_kategori' => $kategori,
                'log_aksi' => $aksi,
                'log_target' => substr($target, 0, 250),
                'log_deskripsi' => $deskripsi,
                'log_ip' => $ip,
                'log_user_agent' => $ua,
            ]);
        } catch (\Throwable $th) {
            // Jangan sampai kegagalan pencatatan log menghentikan proses utama aplikasi
        }
    }
}
