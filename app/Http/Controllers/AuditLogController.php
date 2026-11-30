<?php

namespace App\Http\Controllers;

use App\Helpers\AuditLogHelper;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class AuditLogController extends Controller
{
    public function data(Request $request)
    {
        AuditLogHelper::ensureTableExists();

        $query = AuditLog::query()->orderBy('log_id', 'DESC');

        if ($request->filled('role') && $request->role !== 'all') {
            if ($request->role === 'dosen_all') {
                $query->whereIn('log_role', ['dosen', 'kaprodi']);
            } elseif ($request->role === 'admin_all') {
                $query->whereIn('log_role', ['admin', 'admin_keuangan']);
            } else {
                $query->where('log_role', $request->role);
            }
        }

        if ($request->filled('kategori') && $request->kategori !== 'all') {
            $query->where('log_kategori', $request->kategori);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('waktu', function ($row) {
                return $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '-';
            })
            ->addColumn('pelaku', function ($row) {
                $badgeMap = [
                    'admin' => '<span class="label label-primary">Admin</span>',
                    'admin_keuangan' => '<span class="label label-info">Admin Keuangan</span>',
                    'kaprodi' => '<span class="label label-warning">Kaprodi</span>',
                    'dosen' => '<span class="label label-success">Dosen</span>',
                    'mahasiswa' => '<span class="label label-default">Mahasiswa</span>',
                ];
                $badge = $badgeMap[$row->log_role] ?? '<span class="label label-default">' . e($row->log_role) . '</span>';
                return $badge . '<br><strong>' . e($row->log_user_nama) . '</strong><br><small class="text-muted">' . e($row->log_user_kode) . '</small>';
            })
            ->addColumn('aksi_badge', function ($row) {
                $color = 'label-info';
                if (stripos($row->log_aksi, 'HAPUS') !== false || stripos($row->log_aksi, 'TOLAK') !== false || stripos($row->log_aksi, 'RESET') !== false) {
                    $color = 'label-danger';
                } elseif (stripos($row->log_aksi, 'VALIDASI') !== false || stripos($row->log_aksi, 'TAMBAH') !== false) {
                    $color = 'label-success';
                } elseif (stripos($row->log_aksi, 'NILAI') !== false || stripos($row->log_aksi, 'PASSWORD') !== false) {
                    $color = 'label-warning';
                }
                return '<span class="label ' . $color . '">' . e($row->log_aksi) . '</span><br><small class="text-muted">' . e($row->log_kategori) . '</small>';
            })
            ->editColumn('log_target', function ($row) {
                return '<strong>' . e($row->log_target) . '</strong>';
            })
            ->editColumn('log_deskripsi', function ($row) {
                return '<div style="white-space: normal; max-width: 340px; font-size: 9pt;">' . nl2br(e($row->log_deskripsi)) . '</div>';
            })
            ->addColumn('info_ip', function ($row) {
                return '<code>' . e($row->log_ip ?? '-') . '</code>';
            })
            ->filterColumn('pelaku', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('log_user_nama', 'like', "%{$keyword}%")
                        ->orWhere('log_user_kode', 'like', "%{$keyword}%")
                        ->orWhere('log_role', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('aksi_badge', function ($query, $keyword) {
                $query->where(function ($q) use ($keyword) {
                    $q->where('log_aksi', 'like', "%{$keyword}%")
                        ->orWhere('log_kategori', 'like', "%{$keyword}%");
                });
            })
            ->rawColumns(['pelaku', 'aksi_badge', 'log_target', 'log_deskripsi', 'info_ip'])
            ->make(true);
    }
}
