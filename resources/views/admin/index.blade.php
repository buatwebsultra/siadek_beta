@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Dashboard')
@section('body')
    <div class="page-wrapper">
        <!-- Page-header start -->
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Dashboard</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item">
                                <a href="#"> <i class="feather icon-home"></i>
                                </a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Dashboard</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page-header end -->

        <div class="page-body">
            <div class="row">
                <div class="col-md-12 text-center">
                    <img src="{{ asset($appData->app_logo) }}" alt="" style="width: 230px">
                </div>
                <div class="col-md-12 text-center mb-5 mt-3">
                    <h5 class="cfont1">{{ $appData->app_author }}</h5>
                </div>
            </div>
            @if (Auth::user()->user_level == 1 && (($mhsBelumLengkapAktif ?? 0) > 0 || ($mhsBelumLengkapTotal ?? 0) > 0))
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning icons-alert m-b-20" style="border-left: 5px solid #fe9365;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-warning-alt"></i> Notifikasi Kelengkapan Biodata Mahasiswa Wajib (*)</strong>
                            </p>
                            <p class="m-b-10">
                                Terdapat <strong>{{ $mhsBelumLengkapAktif ?? 0 }} mahasiswa aktif</strong> (total <strong>{{ $mhsBelumLengkapTotal ?? 0 }} mahasiswa</strong> seluruh angkatan/status) yang belum melengkapi kolom wajib bertanda bintang (<strong>*</strong>) pada Detail Mahasiswa.
                            </p>
                            <button type="button" onclick="$('#modal_rekap_incomplete').modal('show')" class="btn btn-sm btn-inverse btn-square m-r-5">
                                <i class="icofont icofont-chart-bar-graph"></i> Lihat Rekap Per Prodi
                            </button>
                            <a href="{{ route('admin.mahasiswa', ['filter' => 'incomplete_aktif']) }}" class="btn btn-sm btn-warning btn-square">
                                <i class="icofont icofont-people"></i> Daftar Data Pokok Mahasiswa Belum Lengkap
                            </a>
                        </div>
                    </div>
                </div>
            @endif
            @if (Auth::user()->user_level == 1 && isset($monKrs['ta']) && $monKrs['ta'] && ($monKrs['belum_krs_total'] ?? 0) > 0)
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info icons-alert m-b-20" style="border-left: 5px solid #4099ff;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-hat-alt"></i> Monitoring KRS Mahasiswa Aktif — Tahun Ajaran {{ $monKrs['ta']->ta_kode }}</strong>
                            </p>
                            <p class="m-b-10">
                                Terdapat <strong>{{ $monKrs['belum_krs_total'] }} mahasiswa aktif belum mengisi KRS</strong>
                                (di antaranya <span class="badge badge-success">{{ $monKrs['ukt_valid_belum_krs_count'] }} Sudah Valid UKT Belum KRS</span> &amp;
                                <span class="badge badge-warning">{{ $monKrs['belum_ukt_belum_krs_count'] }} Belum Valid UKT</span>)
                                &bull; Sudah Mengisi KRS: <strong>{{ $monKrs['sudah_krs_count'] }} Mahasiswa</strong>.
                            </p>
                            <button type="button" onclick="$('#modal_monitoring_krs_admin').modal('show')" class="btn btn-sm btn-primary btn-square">
                                <i class="icofont icofont-list"></i> Daftar Mahasiswa Belum KRS ({{ $monKrs['belum_krs_total'] }})
                            </button>
                        </div>
                    </div>
                </div>
            @endif
            <div class="row">

                <div class="col-md-3">
                    <a onclick="initMhs()" style="cursor: pointer;">
                        <div class="card widget-card-1">
                            <div class="card-block-small">
                                <i class="icofont icofont-users bg-c-yellow card1-icon"></i>
                                <span class="text-c-yellow f-w-600">Mahasiswa</span>
                                <h4>{{ $mhs }}</h4>
                                <div>
                                    <span class="f-left m-t-10 text-muted">
                                        <i class="text-c-yellow f-16 icofont icofont-login m-r-10"></i>...
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3">
                    <a onclick="initDosen()" style="cursor: pointer;">
                        <div class="card widget-card-1">
                            <div class="card-block-small">
                                <i class="icofont icofont-user bg-c-blue card1-icon"></i>
                                <span class="text-c-blue f-w-600">Dosen/Pengajar</span>
                                <h4>{{ $dosen }}</h4>
                                <div>
                                    <span class="f-left m-t-10 text-muted">
                                        <i class="text-c-blue f-16 icofont icofont-login m-r-10"></i>...
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-md-3">
                    <div class="card widget-card-1">
                        <div class="card-block-small">
                            <i class="icofont icofont-briefcase-alt-1 bg-c-pink card1-icon"></i>
                            <span class="text-c-pink f-w-600">Jurusan</span>
                            <h4>{{ $jurusan }}</h4>
                            <div>
                                <span class="f-left m-t-10 text-muted">
                                    <i class="text-c-pink f-16 icofont icofont-login m-r-10"></i>...
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-sm-3" style="margin-top: 20px">
                    <div class="card bg-c-blue text-white widget-visitor-card">
                        <div class="card-block-small text-center">
                            <h2>{{ $newTa }}</h2>
                            <h6>Tahun Ajaran</h6>
                            <i class="feather icon-file-text"></i>
                        </div>
                    </div>
                </div>

            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th colspan="3"><strong>Rekapitulasi Mahasiswa</strong></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($mhs_by_sts as $data5)
                                            @php
                                                $iconMapping = [
                                                    'Aktif' => ['icon' => 'icofont-verification-check', 'color' => 'text-success'],
                                                    'Non Aktif' => ['icon' => 'icofont-ban', 'color' => 'text-warning'],
                                                    'Lulus' => ['icon' => 'icofont-hat-alt', 'color' => 'text-primary'],
                                                    'Cuti' => ['icon' => 'icofont-ui-calendar', 'color' => 'text-info'],
                                                    'Keluar/Mengundurkan diri' => ['icon' => 'icofont-external-link', 'color' => 'text-danger'],
                                                    'Tanpa Keterangan' => ['icon' => 'icofont-info-circle', 'color' => 'text-muted'],
                                                ];
                                                $stsIcon = $iconMapping[$data5['status']] ?? ['icon' => 'icofont-info-circle', 'color' => 'text-muted'];
                                            @endphp
                                            <tr>
                                                <td><i class="icofont {{ $stsIcon['icon'] }} {{ $stsIcon['color'] }} m-r-10 f-18"></i> {{ $data5['status'] }}</td>
                                                <td>{{ $data5['jml'] }}</td>
                                                <td>Mahasiswa</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal1" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content border-top-2">
                <div class="modal-header">
                    <h5 class="modal-title">Data Mahasiswa</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="">
                    <div class="row">
                        <table class="table table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center">Angkatan</th>
                                    <th class="text-center">Jumlah Mahasiswa</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($countMhs as $cmhs)
                                    <tr>
                                        <td class="text-center">{{ $cmhs['mhs_angg'] }}</td>
                                        <td class="text-center">{{ $cmhs['mhs_jml'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default waves-effect btn-round"
                        data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal2" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content border-top-1">
                <div class="modal-header">
                    <h5 class="modal-title">Data Dosen</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="">
                    <div class="row">
                        <table class="table table-hover">
                            <thead class="bg-light">
                                <tr>
                                    <th class="text-center">Prodi</th>
                                    <th class="text-center">Jumlah Dosen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($countDosen as $cdosen)
                                    <tr>
                                        <td class="">{{ $cdosen['jur_nama'] }}</td>
                                        <td class="text-center">{{ $cdosen['jur_dosen'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default waves-effect btn-round"
                        data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    @if (Auth::user()->user_level == 1)
        <div class="modal fade" id="modal_rekap_incomplete" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content border-top-2">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-warning-alt text-warning"></i> Rekap Mahasiswa dengan Biodata Wajib (*) Belum Lengkap</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Program Studi</th>
                                        <th class="text-center">Mahasiswa Aktif Belum Lengkap</th>
                                        <th class="text-center">Total Semua Status</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rekapIncompleteProdi ?? [] as $rk)
                                        <tr>
                                            <td><strong>{{ $rk['prodi'] }}</strong></td>
                                            <td class="text-center"><span class="badge {{ $rk['aktif'] > 0 ? 'badge-danger' : 'badge-success' }}">{{ $rk['aktif'] }}</span></td>
                                            <td class="text-center">{{ $rk['total'] }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('admin.mahasiswa', ['filter' => 'incomplete_aktif', 'jur_id' => $rk['jur_id']]) }}" class="btn btn-sm btn-primary py-0 px-2">
                                                    Periksa
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default waves-effect btn-round" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        @if (isset($monKrs['ta']) && $monKrs['ta'])
            <div class="modal fade" id="modal_monitoring_krs_admin" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document" style="max-width: 980px;">
                    <div class="modal-content border-top-1">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="icofont icofont-hat-alt text-primary"></i> Monitoring Mahasiswa Aktif Belum Mengisi KRS — TA {{ $monKrs['ta']->ta_kode }}</h5>
                            <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        </div>
                        <div class="modal-body">
                            <h6 class="f-w-600 m-b-10">Rekapitulasi per Program Studi</h6>
                            <div class="table-responsive m-b-15">
                                <table class="table table-sm table-bordered table-hover" style="font-size: 9pt;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Program Studi</th>
                                            <th class="text-center">Mhs Aktif</th>
                                            <th class="text-center">Sudah KRS</th>
                                            <th class="text-center">UKT Valid (Belum KRS)</th>
                                            <th class="text-center">Belum Valid UKT</th>
                                            <th class="text-center">Total Belum KRS</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($monKrs['per_prodi'] as $rp)
                                            <tr>
                                                <td><strong>{{ $rp['prodi'] }}</strong></td>
                                                <td class="text-center">{{ $rp['aktif_total'] }}</td>
                                                <td class="text-center"><span class="badge badge-primary">{{ $rp['sudah_krs'] }}</span></td>
                                                <td class="text-center"><span class="badge {{ $rp['ukt_valid_belum_krs'] > 0 ? 'badge-success' : 'badge-default' }}">{{ $rp['ukt_valid_belum_krs'] }}</span></td>
                                                <td class="text-center">{{ $rp['belum_ukt_belum_krs'] }}</td>
                                                <td class="text-center"><span class="badge {{ $rp['belum_krs_total'] > 0 ? 'badge-danger' : 'badge-success' }}">{{ $rp['belum_krs_total'] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <h6 class="f-w-600 m-b-10">Daftar Mahasiswa Aktif Belum Mengisi KRS</h6>
                            <div class="row m-b-10">
                                <div class="col-md-6">
                                    <select id="filter_prodi_admin_krs" class="form-control form-control-sm" onchange="filterModalBelumKrsAdmin()">
                                        <option value="all">-- Semua Program Studi --</option>
                                        @foreach ($monKrs['per_prodi'] as $rp)
                                            <option value="{{ $rp['jur_id'] }}">{{ $rp['prodi'] }} ({{ $rp['belum_krs_total'] }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <select id="filter_ukt_admin_krs" class="form-control form-control-sm" onchange="filterModalBelumKrsAdmin()">
                                        <option value="all">-- Semua Status UKT ({{ $monKrs['belum_krs_total'] }}) --</option>
                                        <option value="valid">Sudah Valid UKT Belum KRS ({{ $monKrs['ukt_valid_belum_krs_count'] }})</option>
                                        <option value="not_valid">Belum Upload / Belum Valid UKT ({{ $monKrs['belum_ukt_belum_krs_count'] }})</option>
                                    </select>
                                </div>
                            </div>
                            <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                                <table class="table table-sm table-bordered table-hover" style="font-size: 9pt;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="35" class="text-center">#</th>
                                            <th>NIM</th>
                                            <th>Nama Mahasiswa</th>
                                            <th>Program Studi</th>
                                            <th class="text-center">Angkatan</th>
                                            <th class="text-center">Status UKT</th>
                                            <th class="text-center">Biodata (*)</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbody_belum_krs_admin">
                                        @forelse ($monKrs['list_belum_krs'] as $idx => $item)
                                            <tr data-jur="{{ $item['jur_id'] }}" data-ukt="{{ $item['ukt_code'] }}">
                                                <td class="text-center row-num-adm-krs">{{ $idx + 1 }}</td>
                                                <td><strong>{{ $item['mhs_nim'] }}</strong></td>
                                                <td>{{ $item['mhs_nama'] }}</td>
                                                <td>{{ $item['prodi'] }}</td>
                                                <td class="text-center">{{ $item['mhs_angkatan'] }}</td>
                                                <td class="text-center">
                                                    @if ($item['ukt_code'] === 'valid')
                                                        <span class="badge badge-success">{{ $item['ukt_label'] }}</span>
                                                    @elseif ($item['ukt_code'] === 'pending')
                                                        <span class="badge badge-info">{{ $item['ukt_label'] }}</span>
                                                    @else
                                                        <span class="badge badge-warning">{{ $item['ukt_label'] }}</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($item['biodata_lengkap'])
                                                        <span class="badge badge-success">Lengkap</span>
                                                    @else
                                                        <span class="badge badge-danger">Belum Lengkap</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    <a href="{{ route('admin.mahasiswa.detail', $item['mhs_id']) }}" class="btn btn-sm btn-primary py-0 px-2">Detail</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">Seluruh mahasiswa aktif telah mengisi KRS.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default waves-effect btn-round" data-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif

@endsection
@section('script')
    <script type="text/javascript">
        $('#mn1').addClass('active');
        //   $('#mn2').addClass('active pcoded-trigger');
        //   $('#mn2-1').addClass('active');

        function initMhs() {
            $('#modal1').modal('show');
        }

        function initDosen() {
            $('#modal2').modal('show');
        }

        function filterModalBelumKrsAdmin() {
            let jurVal = $('#filter_prodi_admin_krs').val();
            let uktVal = $('#filter_ukt_admin_krs').val();
            let no = 1;
            $('#tbody_belum_krs_admin tr[data-ukt]').each(function() {
                let jur = String($(this).data('jur'));
                let code = $(this).data('ukt');
                let matchJur = (jurVal === 'all' || jur === String(jurVal));
                let matchUkt = (uktVal === 'all') || (uktVal === 'valid' && code === 'valid') || (uktVal === 'not_valid' && code !== 'valid');
                if (matchJur && matchUkt) {
                    $(this).show();
                    $(this).find('.row-num-adm-krs').text(no++);
                } else {
                    $(this).hide();
                }
            });
        }
    </script>
@endsection
