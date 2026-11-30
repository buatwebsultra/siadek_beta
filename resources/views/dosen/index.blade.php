@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Dashboard')
@section('body')
    @php
        $ds = Auth::user();
    @endphp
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
            @if ($ds->ds_level == 1 && (($mhsBelumLengkapAktif ?? 0) > 0 || ($mhsBelumLengkapTotal ?? 0) > 0))
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning icons-alert m-b-20" style="border-left: 5px solid #fe9365;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-warning-alt"></i> Notifikasi Kelengkapan Biodata Mahasiswa ({{ $dosen->jurusan->jur_jenjang }} {{ $dosen->jurusan->jur_nama }})</strong>
                            </p>
                            <p class="m-b-10">
                                Terdapat <strong>{{ $mhsBelumLengkapAktif ?? 0 }} mahasiswa aktif</strong> (total <strong>{{ $mhsBelumLengkapTotal ?? 0 }} mahasiswa</strong> di Prodi ini) yang belum melengkapi kolom wajib bertanda bintang (<strong>*</strong>) pada Detail Mahasiswa.
                            </p>
                            <a href="{{ route('lead.mahasiswa', ['filter' => 'incomplete_aktif']) }}" class="btn btn-sm btn-warning btn-square">
                                <i class="icofont icofont-people"></i> Daftar Data Pokok Mahasiswa Belum Lengkap
                            </a>
                        </div>
                    </div>
                </div>
            @endif
            @if ($ds->ds_level == 1 && isset($monKrs['ta']) && $monKrs['ta'] && ($monKrs['belum_krs_total'] ?? 0) > 0)
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-info icons-alert m-b-20" style="border-left: 5px solid #4099ff;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-hat-alt"></i> Monitoring KRS Mahasiswa Aktif — TA {{ $monKrs['ta']->ta_kode }} ({{ $dosen->jurusan->jur_jenjang }} {{ $dosen->jurusan->jur_nama }})</strong>
                            </p>
                            <p class="m-b-10">
                                Terdapat <strong>{{ $monKrs['belum_krs_total'] }} mahasiswa aktif belum mengisi KRS</strong>
                                (di antaranya <span class="badge badge-success">{{ $monKrs['ukt_valid_belum_krs_count'] }} Sudah Valid UKT Belum KRS</span> &amp;
                                <span class="badge badge-warning">{{ $monKrs['belum_ukt_belum_krs_count'] }} Belum Valid UKT</span>)
                                &bull; Sudah Mengisi KRS: <strong>{{ $monKrs['sudah_krs_count'] }} Mahasiswa</strong>.
                            </p>
                            <button type="button" onclick="$('#modal_belum_krs_kaprodi').modal('show')" class="btn btn-sm btn-primary btn-square">
                                <i class="icofont icofont-list"></i> Daftar Mahasiswa Belum KRS ({{ $monKrs['belum_krs_total'] }})
                            </button>
                        </div>
                    </div>
                </div>
            @endif
            <div class="row">
                <div class="col-md-5">
                    <div class="row simple-cards users-card">
                        <div class="col-md-12">
                            <div class="card user-card">
                                <div class="card-header-img">
                                    <img class="img-fluid img-radius" src="{{ asset($dosen->ds_foto) }}" alt="Foto"
                                        style="width: 120px">
                                    <h4>{{ $dosen->ds_nama }}, {{ $dosen->ds_gelar }}</h4>
                                    <h5><a href="" class="">[{{ $dosen->ds_nip }}]</a>
                                    </h5>
                                    <h6>
                                        @if ($dosen->ds_level == 1)
                                            Ketua Jurusan/Prodi
                                        @else
                                            {{ $dosen->ds_jabatan }}
                                        @endif
                                    </h6>
                                    <h6 class="text-warning">
                                        {{ $dosen->jurusan->jur_nama }} ({{ $dosen->jurusan->jur_jenjang }})
                                    </h6>
                                </div>

                                <div>
                                    <a href="{{ route('lecturer.jadwal') }}"
                                        class="btn btn-primary waves-effect waves-light m-r-15"><i
                                            class="icofont icofont-clock-time m-r-5"></i>Jadwal</a>
                                    <a href="{{ route('lecturer.dataDiri') }}"
                                        class="btn btn-success waves-effect waves-light"><i
                                            class="icofont icofont-user m-r-5"></i>Biodata</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="row">
                        {{-- <div class="col-md-12">
                            <div class="card widget-statstic-card">
                                <div class="card-header">
                                    <div class="card-header-left">
                                        <h5>Jurusan/Prodi</h5>
                                        <p class="p-t-10 m-b-0 text-c-yellow">{{ $dosen->jurusan->jur_nama }}</p>
                                    </div>
                                </div>
                                <div class="card-block">
                                    <i class="feather icon-sliders st-icon bg-c-yellow"></i>
                                    <div class="text-left">
                                        <h3 class="d-inline-block">5,456</h3>
                                        <i class="feather icon-arrow-up f-30 text-c-green"></i>
                                        <span class="f-right bg-c-yellow">23%</span>
                                    </div>
                                </div>
                            </div>
                        </div> --}}
                        <div class="col-md-6">
                            <div class="card bg-c-blue text-white widget-visitor-card">
                                <div class="card-block-small text-center">
                                    <h2>{{ $matkul }}</h2>
                                    <h6>Mata Kuliah</h6>
                                    <i class="feather icon-file-text"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <a href="{{ route('lecturer.mahasiswa') }}">
                                <div class="card bg-c-yellow text-white widget-visitor-card">
                                    <div class="card-block-small text-center">
                                        <h2>{{ @count($dosen->mahasiswas) }}</h2>
                                        <h6>Mahasiswa Bimbingan</h6>
                                        <i class="feather icon-award"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                        @if ($ds->ds_level == 1)
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-block">
                                        <div class="row align-items-center m-l-0">
                                            <div class="col-auto">
                                                <i class="feather icon-users f-30 text-c-blue"></i>
                                            </div>
                                            <div class="col-auto">
                                                <h6 class="text-muted m-b-10">Jumlah Dosen</h6>
                                                <h2 class="m-b-0">{{ $jml_dosen }}</h2>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <a onclick="initMhs()" style="cursor: pointer;">
                                    <div class="card">
                                        <div class="card-block">
                                            <div class="row align-items-center m-l-0">
                                                <div class="col-auto">
                                                    <i class="feather icon-users f-30 text-c-pink"></i>
                                                </div>
                                                <div class="col-auto">
                                                    <h6 class="text-muted m-b-10">Jumlah Mahasiswa</h6>
                                                    <h2 class="m-b-0">{{ $jml_mhs }}</h2>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="col-md-12">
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
                        @endif
                    </div>
                </div>

            </div>

            <!-- Rekap Beban Bimbingan & Pengujian Skripsi / KTI / COC Dosen -->
            <div class="row m-t-10">
                <div class="col-md-4">
                    <div class="card bg-c-blue text-white widget-visitor-card">
                        <div class="card-block-small text-center">
                            <h2>{{ $rekapSkripsi['total_bimb'] ?? 0 }}</h2>
                            <h6>Total Bimbingan (Skripsi/KTI/COC)</h6>
                            <small>Pembimbing I: {{ $rekapSkripsi['p1'] ?? 0 }} &nbsp;|&nbsp; Pembimbing II: {{ $rekapSkripsi['p2'] ?? 0 }}</small>
                            <i class="icofont icofont-graduate-alt"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-c-yellow text-white widget-visitor-card">
                        <div class="card-block-small text-center">
                            <h2>{{ $rekapSkripsi['total_uji'] ?? 0 }}</h2>
                            <h6>Total Menguji (Skripsi/KTI/COC)</h6>
                            <small>Penguji I: {{ $rekapSkripsi['u1'] ?? 0 }} &nbsp;|&nbsp; Penguji II: {{ $rekapSkripsi['u2'] ?? 0 }}</small>
                            <i class="icofont icofont-law-document"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-c-green text-white widget-visitor-card">
                        <div class="card-block-small text-center">
                            <h2>{{ $rekapSkripsi['total_semua'] ?? 0 }}</h2>
                            <h6>Total Beban Plotting TA/Skripsi/COC</h6>
                            <small>Bimbingan: {{ $rekapSkripsi['total_bimb'] ?? 0 }} &nbsp;|&nbsp; Menguji: {{ $rekapSkripsi['total_uji'] ?? 0 }}</small>
                            <i class="icofont icofont-chart-bar-graph"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Plotting Skripsi / KTI / COC pada Dashboard Dosen -->
            <div class="row m-t-10">
                <div class="col-md-6">
                    <div class="card border-left-1">
                        <div class="card-header bg-light">
                            <h5><i class="icofont icofont-graduate-alt text-primary"></i> Mahasiswa Bimbingan (Skripsi / KTI / COC)</h5>
                            <span class="badge badge-primary f-right">{{ $mhsBimbinganSkripsi->count() }} Mahasiswa</span>
                        </div>
                        <div class="card-block">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-striped" style="font-size: 9pt;">
                                    <thead>
                                        <tr>
                                            <th width="25">#</th>
                                            <th>Mahasiswa</th>
                                            <th>Judul</th>
                                            <th class="text-center">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($mhsBimbinganSkripsi as $b)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong>{{ $b->mahasiswa->mhs_nama }}</strong><br>
                                                    <small class="text-primary">{{ $b->mahasiswa->mhs_nim }}</small>
                                                    <span class="badge badge-default">{{ $b->skripsi_pembimbing1_id == $ds->ds_id ? 'P1' : 'P2' }}</span>
                                                </td>
                                                <td style="white-space: normal; max-width: 200px;">
                                                    <small>{{ $b->skripsi_judul }}</small>
                                                    @php $db = \App\Helpers\SkripsiHelper::getDocumentAvailability($b); @endphp
                                                    <div class="m-t-5">
                                                        @if ($b->skripsi_file_proposal)
                                                            <a href="{{ asset($b->skripsi_file_proposal) }}" target="_blank" class="badge badge-info"><i class="icofont icofont-file-pdf"></i> Proposal</a>
                                                        @endif
                                                        @if ($db['sk_pembimbing']['enabled'])
                                                            <a href="{{ route('print.skripsi.sk', $b->skripsi_id) }}" target="_blank" class="badge badge-success"><i class="icofont icofont-download"></i> SK Pembimbing</a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    @if ($b->skripsi_nilai_akhir !== null)
                                                        <span class="badge badge-success">{{ $b->skripsi_nilai_akhir }} ({{ $b->skripsi_grade }})</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Belum ada mahasiswa bimbingan yang di-plotting.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card border-left-1">
                        <div class="card-header bg-light">
                            <h5><i class="icofont icofont-law-document text-warning"></i> Mahasiswa Sebagai Dosen Penguji</h5>
                            <span class="badge badge-warning f-right">{{ $mhsPengujiSkripsi->count() }} Mahasiswa</span>
                        </div>
                        <div class="card-block">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover table-striped" style="font-size: 9pt;">
                                    <thead>
                                        <tr>
                                            <th width="25">#</th>
                                            <th>Mahasiswa</th>
                                            <th>Judul &amp; Jadwal</th>
                                            <th class="text-center">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($mhsPengujiSkripsi as $u)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong>{{ $u->mahasiswa->mhs_nama }}</strong><br>
                                                    <small class="text-primary">{{ $u->mahasiswa->mhs_nim }}</small>
                                                    <span class="badge badge-warning">{{ $u->skripsi_penguji1_id == $ds->ds_id ? 'Penguji I' : 'Penguji II' }}</span>
                                                </td>
                                                <td style="white-space: normal; max-width: 200px;">
                                                    <small>{{ $u->skripsi_judul }}</small>
                                                    @if ($u->skripsi_sidang_tgl)
                                                        <br><small class="text-muted"><i class="icofont icofont-calendar"></i> {{ $u->skripsi_sidang_tgl }} ({{ $u->skripsi_sidang_jam ?? '-' }})</small>
                                                    @endif
                                                    @php $du = \App\Helpers\SkripsiHelper::getDocumentAvailability($u); @endphp
                                                    <div class="m-t-5">
                                                        @if ($du['sk_penguji']['enabled'])
                                                            <a href="{{ route('print.skripsi.sk-penguji', $u->skripsi_id) }}" target="_blank" class="badge badge-info"><i class="icofont icofont-download"></i> SK Penguji</a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    @if ($u->skripsi_nilai_akhir !== null)
                                                        <span class="badge badge-success">{{ $u->skripsi_nilai_akhir }} ({{ $u->skripsi_grade }})</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Belum ada mahasiswa yang diuji.</td>
                                            </tr>
                                        @endforelse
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

    @if ($ds->ds_level == 1 && isset($monKrs['ta']) && $monKrs['ta'])
        <div class="modal fade" id="modal_belum_krs_kaprodi" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
                <div class="modal-content border-top-1">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-hat-alt text-primary"></i> Daftar Mahasiswa Aktif Belum Mengisi KRS — TA {{ $monKrs['ta']->ta_kode }}</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row m-b-10">
                            <div class="col-md-6">
                                <label class="f-w-600">Filter Status Pembayaran UKT</label>
                                <select id="filter_ukt_kaprodi_krs" class="form-control form-control-sm" onchange="filterModalBelumKrsKaprodi()">
                                    <option value="all">-- Semua Mahasiswa Belum KRS ({{ $monKrs['belum_krs_total'] }}) --</option>
                                    <option value="valid">Sudah Valid UKT Belum KRS ({{ $monKrs['ukt_valid_belum_krs_count'] }})</option>
                                    <option value="not_valid">Belum Upload / Belum Valid UKT ({{ $monKrs['belum_ukt_belum_krs_count'] }})</option>
                                </select>
                            </div>
                        </div>
                        <div class="table-responsive" style="max-height: 450px; overflow-y: auto;">
                            <table class="table table-sm table-bordered table-hover" style="font-size: 9.5pt;">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="35" class="text-center">#</th>
                                        <th>NIM</th>
                                        <th>Nama Mahasiswa</th>
                                        <th class="text-center">Angkatan</th>
                                        <th class="text-center">Status UKT TA {{ $monKrs['ta']->ta_kode }}</th>
                                        <th class="text-center">Biodata (*)</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody_belum_krs_kaprodi">
                                    @forelse ($monKrs['list_belum_krs'] as $idx => $item)
                                        <tr data-ukt="{{ $item['ukt_code'] }}">
                                            <td class="text-center row-num-krs">{{ $idx + 1 }}</td>
                                            <td><strong>{{ $item['mhs_nim'] }}</strong></td>
                                            <td>{{ $item['mhs_nama'] }}</td>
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
                                                <a href="{{ route('lead.mahasiswa.detail', $item['mhs_id']) }}" class="btn btn-sm btn-primary py-0 px-2">Detail</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-muted">Seluruh mahasiswa aktif telah mengisi KRS.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default btn-round" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection
@section('script')
    <script type="text/javascript">
        $('#mn1').addClass('active');

        function initMhs() {
            $('#modal1').modal('show');
        }

        function filterModalBelumKrsKaprodi() {
            let val = $('#filter_ukt_kaprodi_krs').val();
            let no = 1;
            $('#tbody_belum_krs_kaprodi tr[data-ukt]').each(function() {
                let code = $(this).data('ukt');
                let show = (val === 'all') || (val === 'valid' && code === 'valid') || (val === 'not_valid' && code !== 'valid');
                if (show) {
                    $(this).show();
                    $(this).find('.row-num-krs').text(no++);
                } else {
                    $(this).hide();
                }
            });
        }
    </script>
@endsection
