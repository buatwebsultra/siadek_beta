@php
    $isPassLocked = (bool) session('force_change_password', false);
    $mhsAuth = Auth::guard('student')->user();
    $taCfgMenu = \App\Helpers\SkripsiHelper::getConfigByJurusan($mhsAuth ? $mhsAuth->jurusan : null);
@endphp
<div class="pcoded-inner-navbar main-menu">

    <div class="pcoded-navigatio-lavel">Mahasiswa</div>

    <ul class="pcoded-item pcoded-left-item">
        <li class="" id="mn1">
            <a href="{{ route('student') }}">
                <span class="pcoded-micon"><i class="icofont icofont-ui-home text-primary"></i></span>
                <span class="pcoded-mtext">Dashboard {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>

        <li class="" id="mn2">
            <a href="{{ route('student.krs') }}">
                <span class="pcoded-micon"><i class="icofont icofont-hat-alt text-primary"></i></span>
                <span class="pcoded-mtext">KRS {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>

        <li class="" id="mn3">
            <a href="{{ route('student.khs') }}">
                <span class="pcoded-micon"><i class="icofont icofont-medal text-primary"></i></span>
                <span class="pcoded-mtext">KHS {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>

        <li class="" id="mn6">
            <a href="{{ route('student.ukt') }}">
                <span class="pcoded-micon"><i class="icofont icofont-clip-board text-primary"></i></span>
                <span class="pcoded-mtext">Pembayaran UKT {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>

        <li class="" id="mn-skripsi">
            <a href="{{ route('student.skripsi') }}">
                <span class="pcoded-micon"><i class="icofont icofont-graduate-alt text-primary"></i></span>
                <span class="pcoded-mtext">{{ $taCfgMenu['jenis_singkat'] === 'KTI' ? 'Tugas Akhir (KTI)' : ($taCfgMenu['jenis_singkat'] === 'COC' ? 'Continuity Of Care' : 'Skripsi') }} {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>

        <li class="" id="mn4">
            <a href="{{ route('student.data-diri') }}">
                <span class="pcoded-micon"><i class="icofont icofont-user-alt-5 text-primary"></i></span>
                <span class="pcoded-mtext">Data Diri {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>



        <li class="" id="mn5">
            <a href="{{ route('student.akun') }}">
                <span class="pcoded-micon"><i class="icofont icofont-settings-alt text-primary"></i></span>
                <span class="pcoded-mtext">Akun</span>
            </a>
        </li>

        {{-- <li class="pcoded-hasmenu" id="mn">
            <a href="javascript:void(0)">
                <span class="pcoded-micon"><i class="feather icon-home"></i></span>
                <span class="pcoded-mtext">Dashboard</span>
            </a>
            <ul class="pcoded-submenu">
                <li class="" id="mn">
                    <a href="#">
                        <span class="pcoded-mtext">Default</span>
                    </a>
                </li>
            </ul>
        </li> --}}

    </ul>

</div>
