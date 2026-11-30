@php
    $ds = Auth::user();
    $isPassLocked = (bool) session('force_change_password', false);
@endphp
<div class="pcoded-inner-navbar main-menu">

    <div class="pcoded-navigatio-lavel">Navigation</div>

    <ul class="pcoded-item pcoded-left-item">
        <li class="" id="mn1">
            <a href="{{ route('lecturer') }}">
                <span class="pcoded-micon"><i class="icofont icofont-ui-home text-primary"></i></span>
                <span class="pcoded-mtext">Dashboard {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        @if ($ds->ds_level == 1)
            <li class="pcoded-hasmenu" id="mn7">
                <a href="javascript:void(0)">
                    <span class="pcoded-micon"><i class="icofont icofont-building-alt text-warning"></i></span>
                    <span class="pcoded-mtext">Program Studi {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
                </a>
                <ul class="pcoded-submenu">
                    <li class="" id="mn71">
                        <a href="{{ route('lead.dosen') }}">
                            <span class="pcoded-mtext">Data Dosen</span>
                        </a>
                    </li>
                    <li class="" id="mn72">
                        <a href="{{ route('lead.mahasiswa') }}">
                            <span class="pcoded-mtext">Data Mahasiswa</span>
                        </a>
                    </li>
                    <li class="" id="mn-sts-mhs">
                        <a href="{{ route('lead.sts-mhs') }}">
                            <span class="pcoded-mtext">Statistik Mahasiswa</span>
                        </a>
                    </li>
                    <li class="" id="mn73">
                        <a href="{{ route('lead.matkul') }}">
                            <span class="pcoded-mtext">Mata Kuliah</span>
                        </a>
                    </li>
                    {{-- <li class="" id="mn-jdw-pen">
                        <a href="{{ route('lead.jadwal-pen') }}">
                            <span class="pcoded-mtext">Jadwal Penilaian</span>
                        </a>
                    </li> --}}
                    <li class="" id="mn74">
                        <a href="{{ route('lead.set-penilaian') }}">
                            <span class="pcoded-mtext">Pengaturan Penilaian</span>
                        </a>
                    </li>
                    <li class="" id="mn-lap">
                        <a href="{{ route('lead.laporan') }}">
                            <span class="pcoded-mtext">Laporan</span>
                        </a>
                    </li>
                    <li class="" id="mn-adm-skripsi">
                        <a href="{{ route('lead.skripsi') }}">
                            <span class="pcoded-mtext">Skripsi / KTI / COC</span>
                        </a>
                    </li>
                </ul>
            </li>

            <li class="" id="mn8">
                <a href="{{ route('lead.kemahasiswaan') }}">
                    <span class="pcoded-micon"><i class="icofont icofont-hat-alt text-warning"></i></span>
                    <span class="pcoded-mtext">Kemahasiswaan {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
                </a>
            </li>
        @endif
        <li class="" id="mn2">
            <a href="{{ route('lecturer.jadwal') }}">
                <span class="pcoded-micon"><i class="icofont icofont icofont-clock-time text-primary"></i></span>
                <span class="pcoded-mtext">Jadwal {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        <li class="" id="mn3">
            <a href="{{ route('lecturer.mahasiswa') }}">
                <span class="pcoded-micon"><i class="icofont icofont icofont-ui-user-group text-primary"></i></span>
                <span class="pcoded-mtext">Mahasiswa Bimbingan {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        <li class="" id="mn-dsn-skripsi">
            <a href="{{ route('lecturer.skripsi') }}">
                <span class="pcoded-micon"><i class="icofont icofont-graduate-alt text-primary"></i></span>
                <span class="pcoded-mtext">Bimbingan TA/Skripsi/COC {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        <li class="" id="mn4">
            <a href="{{ route('lecturer.penilaian') }}">
                <span class="pcoded-micon"><i class="icofont icofont icofont-star text-primary"></i></span>
                <span class="pcoded-mtext">Penilaian {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        <li class="" id="mn5">
            <a href="{{ route('lecturer.dataDiri') }}">
                <span class="pcoded-micon"><i class="icofont icofont-user-alt-5 text-primary"></i></span>
                <span class="pcoded-mtext">Data Diri {!! $isPassLocked ? '<i class="icofont icofont-lock text-warning"></i>' : '' !!}</span>
            </a>
        </li>
        <li class="" id="mn6">
            <a href="{{ route('lecturer.akun') }}">
                <span class="pcoded-micon"><i class="icofont icofont-settings-alt text-primary"></i></span>
                <span class="pcoded-mtext">Akun</span>
            </a>
        </li>

    </ul>

</div>
