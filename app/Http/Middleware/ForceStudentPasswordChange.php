<?php

namespace App\Http\Middleware;

use App\Helpers\PasswordPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ForceStudentPasswordChange
{
    /**
     * Redirect mahasiswa atau dosen ke halaman ganti password (/student/akun atau /lecturer/akun)
     * apabila masih menggunakan password default atau wajib ganti password saat pertama kali login.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::guard('student')->check()) {
            $mhs = Auth::guard('student')->user();

            if ($mhs && PasswordPolicy::needsPasswordChange($mhs)) {
                session()->put('force_change_password', true);

                $allowedRoutes = [
                    'student.akun',
                    'student.akun.updatePass',
                    'logout.gas',
                ];

                $currentRoute = $request->route() ? $request->route()->getName() : null;

                if (!in_array($currentRoute, $allowedRoutes, true)) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'status' => false,
                            'msg' => 'Anda wajib mengganti password default terlebih dahulu di menu Akun.',
                        ], 403);
                    }

                    return redirect()
                        ->route('student.akun')
                        ->with('warning', 'Menu lainnya masih terkunci sementara. Silakan ganti password Anda terlebih dahulu pada halaman ini agar seluruh menu dapat diakses.');
                }
            }
        } elseif (Auth::guard('lecturer')->check()) {
            $dosen = Auth::guard('lecturer')->user();

            if ($dosen && PasswordPolicy::needsPasswordChange($dosen)) {
                session()->put('force_change_password', true);

                $allowedRoutes = [
                    'lecturer.akun',
                    'lecturer.akun.updatePass',
                    'logout.gas',
                ];

                $currentRoute = $request->route() ? $request->route()->getName() : null;

                if (!in_array($currentRoute, $allowedRoutes, true)) {
                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'status' => false,
                            'msg' => 'Anda wajib mengganti password default terlebih dahulu di menu Akun.',
                        ], 403);
                    }

                    return redirect()
                        ->route('lecturer.akun')
                        ->with('warning', 'Menu lainnya masih terkunci sementara. Silakan ganti password Anda terlebih dahulu pada halaman ini agar seluruh menu dapat diakses.');
                }
            }
        }

        return $next($request);
    }
}
