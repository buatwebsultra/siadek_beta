@php
    $semester = json_decode($mhs->mhs_semester_data);
    $ipk = 0.0;
    if (@$nilai) {
        $ipk = $nilai->nilai_ip;
    }
    $arrHari = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
@endphp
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

            @php
                $missingBiodataByTab = $mhs->getMissingRequiredFieldsByTab();
                $missingBiodataFlat = $mhs->getMissingRequiredFieldsFlat();
            @endphp
            @if (!empty($missingBiodataFlat))
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-danger icons-alert m-b-15" style="border-left: 5px solid #eb3422;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-warning-alt"></i> Perhatian! Data Diri Wajib Bertanda Bintang (*) Belum Lengkap ({{ count($missingBiodataFlat) }} Kolom)</strong>
                            </p>
                            <ul class="m-b-10 pl-3" style="font-size: 9.5pt;">
                                @foreach ($missingBiodataByTab as $tabTitle => $tabFields)
                                    <li><strong>Tab {{ $tabTitle }}:</strong> {{ implode(', ', $tabFields) }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('student.data-diri') }}" class="btn btn-sm btn-danger btn-square">
                                <i class="icofont icofont-ui-user"></i> Lengkapi Biodata Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            @elseif ($mhs->mhs_kunci_data == 0)
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-warning icons-alert">
                            <p><strong>Perhatian!</strong> <span>Seluruh kolom wajib (*) sudah terisi lengkap. Silakan setujui <strong>Pernyataan Kebenaran Data</strong> dan kunci biodata Anda : <a
                                        href="{{ route('student.data-diri', ['pernyataan' => 1]) }}"
                                        class="btn btn-sm btn-out btn-warning btn-square"><i
                                            class="icofont icofont-law-document"></i> Setujui Pernyataan &amp; Kunci Biodata</a></span></p>
                        </div>
                    </div>
                </div>
            @endif

            @if (isset($ta) && $ta && $ta->ta_status == 1 && isset($cekUkt) && $cekUkt && $cekUkt->byr_status == 1)
                <div class="row">
                    <div class="col-md-12">
                        @if (($totSks ?? 0) <= 0)
                            <div class="alert alert-success icons-alert m-b-15" style="border-left: 5px solid #2ed8b6;">
                                <p class="m-b-5">
                                    <strong><i class="icofont icofont-verification-check"></i> Pembayaran SPP/UKT Tahun Ajaran {{ $ta->ta_kode }} Telah Divalidasi!</strong>
                                </p>
                                <p class="m-b-10">
                                    Anda sudah dapat melakukan pengisian <strong>Kartu Rencana Studi (KRS)</strong> untuk Tahun Ajaran {{ $ta->ta_kode }} (Batas maksimal: <strong>{{ $maxSks ?? 24 }} SKS</strong>).
                                </p>
                                @if (!empty($missingBiodataFlat))
                                    <a href="{{ route('student.data-diri') }}" class="btn btn-sm btn-warning btn-square">
                                        <i class="icofont icofont-ui-user"></i> Lengkapi Biodata (*) Dulu Lalu Isi KRS
                                    </a>
                                @else
                                    <a href="{{ route('student.krs') }}" class="btn btn-sm btn-success btn-square">
                                        <i class="icofont icofont-hat-alt"></i> Isi KRS Sekarang
                                    </a>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-info icons-alert m-b-15" style="border-left: 5px solid #4099ff;">
                                <p class="m-b-0">
                                    <strong><i class="icofont icofont-hat-alt"></i> Status KRS TA {{ $ta->ta_kode }}:</strong>
                                    <span>Pembayaran UKT Valid &bull; Anda telah mengambil <strong>{{ $totSks }} / {{ $maxSks ?? 24 }} SKS</strong>.</span>
                                    <a href="{{ route('student.krs') }}" class="btn btn-sm btn-primary btn-square ml-2 py-0 px-2">Lihat KRS</a>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            @php
                $ditolakUkts = $ukts->where('byr_status', 2);
            @endphp
            @if ($ditolakUkts->count() > 0)
                <div class="row">
                    <div class="col-md-12">
                        @foreach ($ditolakUkts as $dUkt)
                            <div class="alert alert-danger icons-alert m-b-15" style="border-left: 5px solid #eb3422;">
                                <p class="m-b-5">
                                    <strong><i class="icofont icofont-warning-alt"></i> Bukti Pembayaran UKT Semester {{ $dUkt->byr_semester }} (TA {{ $dUkt->byr_ta }}) Ditolak!</strong>
                                </p>
                                <p class="m-b-10">
                                    <strong>Catatan Verifikator:</strong>
                                    <span>{{ (!empty($dUkt->byr_ket) && $dUkt->byr_ket !== '-') ? $dUkt->byr_ket : 'Bukti pembayaran tidak valid. Silakan periksa kembali dan unggah ulang bukti yang benar.' }}</span>
                                </p>
                                <a href="{{ route('student.ukt') }}" class="btn btn-sm btn-danger btn-square">
                                    <i class="icofont icofont-upload-alt"></i> Unggah Ulang Bukti UKT
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card bg-c-blue text-white widget-visitor-card">
                                <div class="card-block-small text-center">
                                    <h2>{{ $totSks }}</h2>
                                    <h6>Total SKS</h6>
                                    <i class="feather icon-file-text"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-c-yellow text-white widget-visitor-card">
                                <div class="card-block-small text-center">
                                    <h2>{{ number_format($ipk, 2) }}</h2>
                                    <h6>IP Semester </h6>
                                    <i class="feather icon-award"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-12 col-md-12 mb-3">
                            <div class="card user-card-full">
                                <div class="row m-l-0 m-r-0">
                                    <div class="col-sm-5 bg-grad-4 user-profile">
                                        <div class="card-block text-center text-white">
                                            <div class="m-b-25">
                                                <img class="img-fluid img-radius" src="{{ asset($mhs->mhs_foto) }}"
                                                    alt="Foto" style="width: 120px">
                                            </div>
                                            <h6 class="f-w-600">{{ $mhs->mhs_nama }}</h6>
                                            <p>NIM : {{ $mhs->mhs_nim }}</p>
                                            <p><strong>{{ $mhs->mhs_angkatan }}</strong></p>
                                            {{-- <i class="feather icon-edit m-t-10 f-16"></i> --}}
                                        </div>
                                    </div>
                                    <div class="col-sm-7">
                                        <div class="card-block">
                                            <h6 class="m-b-20 p-b-5 b-b-default f-w-600">Information</h6>
                                            <div class="row">

                                                <div class="col-sm-12 ">
                                                    <p class="m-b-10 f-w-600">Jurusan/Prodi</p>
                                                    <h6 class="text-muted f-w-400"><a href="#"
                                                            class="">{{ $mhs->jurusan ? ($mhs->jurusan->jur_nama . ' (' . $mhs->jurusan->jur_jenjang . ')') : 'Belum Ditetapkan' }}</a></h6>
                                                </div>
                                                <div class="col-sm-12 ">
                                                    <hr>
                                                    <p class="m-b-10 f-w-600">Pembimbing Akademik</p>
                                                    @if ($mhs->pembimbing)
                                                        <h6 class="text-muted f-w-400"><a href="#"
                                                                class="">{{ $mhs->pembimbing->ds_nama }}{{ $mhs->pembimbing->ds_gelar ? ', ' . $mhs->pembimbing->ds_gelar : '' }}</a></h6>
                                                        <p>({{ $mhs->pembimbing->ds_nip }})</p>
                                                    @else
                                                        <h6 class="text-muted f-w-400">Belum Ditetapkan</h6>
                                                    @endif
                                                </div>
                                            </div>

                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">

                            </div>
                        </div>

                    </div>
                </div>
                <div class="col-md-6">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <button class="btn btn-block btn-out-dashed btn-primary btn-square">Semester
                                {{ end($semester) }}</button>
                        </div>
                        <div class="col-md-6 mb-3">
                            <button class="btn btn-block btn-out-dashed btn-primary btn-square">TA
                                {{ $ta->ta_kode }}</button>
                        </div>

                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="icofont icofont-ui-timer text-warning"></i> Kuliah Hari Ini
                                        ({{ $arrHari[date('N')] }})</h5>
                                </div>
                                <div class="card-block table-border-style">
                                    <div class="table-responsive" style="overflow: auto">
                                        <table class="table table-hover table-striped" style="font-size: 10pt">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Mata Kuliah</th>
                                                    <th>Ruangan</th>
                                                    <th class="text-center">Jadwal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @if ($cekUkt)
                                                    @forelse ($jadwal as $jdw)
                                                        <tr>
                                                            <th scope="row">{{ $loop->iteration }}.</th>
                                                            <td>{{ $jdw->matkul->matkul_nama }}</td>
                                                            <td>{{ $jdw->matkul->ruang->ruang_nama }}</td>
                                                            <td class="text-center">{{ $jdw->matkul->matkul_jadwal }} s/d
                                                                {{ $jdw->matkul->matkul_end }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="text-center">
                                                                <code>Tidak ada jadwal hari ini</code>
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                @else
                                                    <tr>
                                                        <td colspan="4" class="text-center">
                                                            <code>Bukti Pembayaran UKT {{ $ta->ta_kode }} Belum Ada</code>
                                                        </td>
                                                    </tr>
                                                @endif


                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (!empty($skripsi))
                            <div class="col-md-12">
                                <div class="card border-left-1">
                                    <div class="card-header bg-light">
                                        <h5><i class="icofont icofont-graduate-alt text-primary"></i> Status &amp; Nilai {{ $taConfig['jenis_nama'] }}</h5>
                                        <div class="f-right">{!! $skripsi->getStatusBadgeHtml() !!}</div>
                                    </div>
                                    <div class="card-block">
                                        <table class="table table-sm table-bordered m-b-10" style="font-size: 9.5pt;">
                                            <tbody>
                                                <tr>
                                                    <th width="130" class="bg-light">Judul</th>
                                                    <td style="white-space: normal;"><strong>{{ $skripsi->skripsi_judul }}</strong></td>
                                                </tr>
                                                <tr>
                                                    <th class="bg-light">{{ $taConfig['label_pembimbing1'] }}</th>
                                                    <td>{{ $skripsi->pembimbing1 ? ($skripsi->pembimbing1->ds_nama . ($skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '')) : '-' }}</td>
                                                </tr>
                                                @if ($taConfig['punya_pembimbing2'])
                                                    <tr>
                                                        <th class="bg-light">Pembimbing II</th>
                                                        <td>{{ $skripsi->pembimbing2 ? ($skripsi->pembimbing2->ds_nama . ($skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '')) : '-' }}</td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <th class="bg-light">Tim Penguji</th>
                                                    <td>
                                                        1. {{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nama . ($skripsi->penguji1->ds_gelar ? ', ' . $skripsi->penguji1->ds_gelar : '')) : '-' }}<br>
                                                        2. {{ $skripsi->penguji2 ? ($skripsi->penguji2->ds_nama . ($skripsi->penguji2->ds_gelar ? ', ' . $skripsi->penguji2->ds_gelar : '')) : '-' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <th class="bg-light">Nilai Akhir</th>
                                                    <td>
                                                        @if ($skripsi->skripsi_nilai_akhir !== null)
                                                            <span class="badge badge-success" style="font-size: 10pt;">{{ $skripsi->skripsi_nilai_akhir }} (Grade: {{ $skripsi->skripsi_grade }})</span>
                                                        @else
                                                            <span class="text-muted">Belum dinilai</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        @php
                                            $mhsDocs = \App\Helpers\SkripsiHelper::getDocumentAvailability($skripsi);
                                        @endphp
                                        <div class="m-b-10">
                                            @if ($mhsDocs['sk_pembimbing']['enabled'])
                                                <a href="{{ route('print.skripsi.sk', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-mini btn-success m-b-5"><i class="icofont icofont-file-pdf"></i> SK Pembimbing</a>
                                            @endif
                                            @if ($mhsDocs['sk_penguji']['enabled'])
                                                <a href="{{ route('print.skripsi.sk-penguji', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-mini btn-info m-b-5"><i class="icofont icofont-file-pdf"></i> SK Penguji</a>
                                            @endif
                                            @if ($mhsDocs['persetujuan']['enabled'])
                                                <a href="{{ route('print.skripsi.persetujuan', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-mini btn-primary m-b-5"><i class="icofont icofont-checked"></i> Persetujuan</a>
                                            @endif
                                            @if ($mhsDocs['nilai']['enabled'])
                                                <a href="{{ route('print.skripsi.nilai', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-mini btn-warning m-b-5"><i class="icofont icofont-star"></i> Format Nilai</a>
                                            @endif
                                            @if ($mhsDocs['berita_acara']['enabled'])
                                                <a href="{{ route('print.skripsi.berita-acara', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-mini btn-inverse m-b-5"><i class="icofont icofont-law-document"></i> Berita Acara</a>
                                            @endif
                                        </div>
                                        <a href="{{ route('student.skripsi') }}" class="btn btn-sm btn-primary btn-block">
                                            <i class="icofont icofont-file-pdf"></i> Buka Menu &amp; Detail {{ $taConfig['jenis_singkat'] }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <h5> Riwayat Pembayaran UKT</h5>
                                </div>
                                <div class="card-block table-border-style">
                                    <div class="table-responsive" style="overflow: auto">
                                        <table class="table table-hover table-striped" style="font-size: 10pt">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Tahun Ajaran</th>
                                                    <th class="text-center">Semester</th>
                                                    <th class="text-center">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($ukts as $ukt)
                                                    <tr>
                                                        <td scope="row">{{ $loop->iteration }}.</td>
                                                        <td>{{ $ukt->byr_ta }}</td>
                                                        <td class="text-center">{{ $ukt->byr_semester }}</td>
                                                        <td class="text-center">
                                                            {!! $ukt->getStatusHtml() !!}
                                                            @if ($ukt->byr_status == 2 && !empty($ukt->byr_ket) && $ukt->byr_ket !== '-')
                                                                <div class="m-t-5 text-danger" style="font-size: 8.5pt; white-space: normal;">
                                                                    <strong>Catatan:</strong> {{ $ukt->byr_ket }}
                                                                </div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="4" class="text-center">
                                                            <code>Data belum ada</code>
                                                        </td>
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
        </div>
    </div>

@endsection
@section('script')
    <script type="text/javascript">
        $('#mn1').addClass('active');

        @if ($mhs->mhs_kunci_data == 0 && !session('force_change_password'))
            $(document).ready(function() {
                setTimeout(function() {
                    @if (!empty($missingBiodataFlat))
                        swal({
                            title: "Lengkapi Data Diri Anda",
                            text: "Masih ada {{ count($missingBiodataFlat) }} kolom wajib bertanda bintang (*) yang belum diisi:\n• " + @json(implode("\n• ", $missingBiodataFlat)),
                            type: "warning",
                            confirmButtonText: "Lengkapi Sekarang",
                            closeOnConfirm: false
                        }, function() {
                            window.location.href = "{{ route('student.data-diri') }}";
                        });
                    @else
                        swal({
                            title: "Pernyataan Kebenaran Data",
                            text: "Seluruh kolom wajib telah terisi. Anda wajib membaca, mencentang persetujuan Pernyataan Kebenaran Data, lalu mengunci biodata.",
                            type: "info",
                            confirmButtonText: "Baca & Setujui Pernyataan",
                            closeOnConfirm: false
                        }, function() {
                            window.location.href = "{{ route('student.data-diri', ['pernyataan' => 1]) }}";
                        });
                    @endif
                }, 500);
            });
        @endif
    </script>
@endsection
