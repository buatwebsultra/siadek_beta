@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Daftar Bimbingan & Pengujian Skripsi / KTI / COC')
@section('body')
    <div class="page-wrapper">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Mahasiswa Bimbingan &amp; Pengujian (Skripsi / KTI / COC)</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item">
                                <a href="{{ route('lecturer') }}"> <i class="feather icon-home"></i> </a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Skripsi / KTI / COC</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="row">
                <!-- Tabel 1: Sebagai Dosen Pembimbing -->
                <div class="col-sm-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-graduate-alt text-primary"></i> Daftar Mahasiswa Bimbingan (Sebagai Dosen Pembimbing)</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            <div class="table-responsive">
                                <table id="tbl_bimb" class="table table-hover table-striped" style="font-size: 9.5pt; width: 100%">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="30">#</th>
                                            <th>Mahasiswa</th>
                                            <th>Judul Skripsi / KTI / COC</th>
                                            <th width="120" class="text-center">Peran</th>
                                            <th>Jadwal Ujian</th>
                                            <th width="110" class="text-center">Nilai Akhir</th>
                                            <th width="120" class="text-center">Status</th>
                                            <th width="150" class="text-center">Dokumen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sebagaiPembimbing as $item)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong>{{ $item->mahasiswa->mhs_nama }}</strong><br>
                                                    <span class="text-primary">{{ $item->mahasiswa->mhs_nim }}</span> ({{ $item->mahasiswa->mhs_angkatan }})<br>
                                                    <small class="text-muted">{{ $item->jurusan ? $item->jurusan->jur_jenjang . ' ' . $item->jurusan->jur_nama : '-' }}</small>
                                                </td>
                                                <td style="white-space: normal; max-width: 280px;">
                                                    <span class="badge badge-default">{{ $item->skripsi_jenis }}</span>
                                                    @if ($item->skripsi_file_proposal)
                                                        <a href="{{ asset($item->skripsi_file_proposal) }}" target="_blank" class="badge badge-info"><i class="icofont icofont-file-pdf"></i> Proposal</a>
                                                    @endif
                                                    <br><strong>{{ $item->skripsi_judul }}</strong>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-primary">{{ $item->skripsi_pembimbing1_id == $dsId ? 'Pembimbing I' : 'Pembimbing II' }}</span>
                                                </td>
                                                <td>
                                                    <strong>{{ $item->skripsi_sidang_tahap ?? '-' }}</strong>
                                                    @if ($item->skripsi_sidang_tgl)
                                                        <br><small>{{ $item->skripsi_sidang_tgl }} ({{ $item->skripsi_sidang_jam ?? '-' }})<br>Ruang: {{ $item->skripsi_sidang_ruang ?? '-' }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($item->skripsi_nilai_akhir !== null)
                                                        <span class="badge badge-success" style="font-size: 9.5pt;">{{ $item->skripsi_nilai_akhir }} ({{ $item->skripsi_grade }})</span>
                                                    @else
                                                        <span class="text-muted">Belum dinilai</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">{!! $item->getStatusBadgeHtml() !!}</td>
                                                <td class="text-center">
                                                    @php $dBimb = \App\Helpers\SkripsiHelper::getDocumentAvailability($item); @endphp
                                                    @if ($dBimb['sk_pembimbing']['enabled'])
                                                        <a href="{{ route('print.skripsi.sk', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-success m-b-5" title="Unduh SK Pembimbing"><i class="icofont icofont-file-pdf"></i> SK Pembimbing</a>
                                                    @endif
                                                    @if ($dBimb['persetujuan']['enabled'])
                                                        <a href="{{ route('print.skripsi.persetujuan', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-primary m-b-5" title="Persetujuan Seminar"><i class="icofont icofont-checked"></i> Persetujuan</a>
                                                    @endif
                                                    @if ($dBimb['nilai']['enabled'])
                                                        <a href="{{ route('print.skripsi.nilai', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-warning m-b-5" title="Format Nilai"><i class="icofont icofont-star"></i> Nilai</a>
                                                    @endif
                                                    @if ($dBimb['berita_acara']['enabled'])
                                                        <a href="{{ route('print.skripsi.berita-acara', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-info m-b-5" title="Berita Acara"><i class="icofont icofont-law-document"></i> BA</a>
                                                    @endif
                                                    @if (!$dBimb['sk_pembimbing']['enabled'])
                                                        <span class="text-muted small"><i class="icofont icofont-lock"></i> Belum aktif</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel 2: Sebagai Dosen Penguji -->
                <div class="col-sm-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-law-document text-warning"></i> Daftar Mahasiswa Ujian (Sebagai Dosen Penguji)</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            <div class="table-responsive">
                                <table id="tbl_uji" class="table table-hover table-striped" style="font-size: 9.5pt; width: 100%">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="30">#</th>
                                            <th>Mahasiswa</th>
                                            <th>Judul Skripsi / KTI / COC</th>
                                            <th width="120" class="text-center">Peran</th>
                                            <th>Jadwal Ujian</th>
                                            <th width="110" class="text-center">Nilai Akhir</th>
                                            <th width="120" class="text-center">Status</th>
                                            <th width="150" class="text-center">Dokumen</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sebagaiPenguji as $item)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>
                                                    <strong>{{ $item->mahasiswa->mhs_nama }}</strong><br>
                                                    <span class="text-primary">{{ $item->mahasiswa->mhs_nim }}</span> ({{ $item->mahasiswa->mhs_angkatan }})<br>
                                                    <small class="text-muted">{{ $item->jurusan ? $item->jurusan->jur_jenjang . ' ' . $item->jurusan->jur_nama : '-' }}</small>
                                                </td>
                                                <td style="white-space: normal; max-width: 280px;">
                                                    <span class="badge badge-default">{{ $item->skripsi_jenis }}</span>
                                                    @if ($item->skripsi_file_proposal)
                                                        <a href="{{ asset($item->skripsi_file_proposal) }}" target="_blank" class="badge badge-info"><i class="icofont icofont-file-pdf"></i> Proposal</a>
                                                    @endif
                                                    <br><strong>{{ $item->skripsi_judul }}</strong>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-warning">{{ $item->skripsi_penguji1_id == $dsId ? 'Penguji I' : 'Penguji II' }}</span>
                                                </td>
                                                <td>
                                                    <strong>{{ $item->skripsi_sidang_tahap ?? '-' }}</strong>
                                                    @if ($item->skripsi_sidang_tgl)
                                                        <br><small>{{ $item->skripsi_sidang_tgl }} ({{ $item->skripsi_sidang_jam ?? '-' }})<br>Ruang: {{ $item->skripsi_sidang_ruang ?? '-' }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($item->skripsi_nilai_akhir !== null)
                                                        <span class="badge badge-success" style="font-size: 9.5pt;">{{ $item->skripsi_nilai_akhir }} ({{ $item->skripsi_grade }})</span>
                                                    @else
                                                        <span class="text-muted">Belum dinilai</span>
                                                    @endif
                                                </td>
                                                <td class="text-center">{!! $item->getStatusBadgeHtml() !!}</td>
                                                <td class="text-center">
                                                    @php $dUji = \App\Helpers\SkripsiHelper::getDocumentAvailability($item); @endphp
                                                    @if ($dUji['sk_penguji']['enabled'])
                                                        <a href="{{ route('print.skripsi.sk-penguji', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-info m-b-5" title="Unduh SK Penguji"><i class="icofont icofont-file-pdf"></i> SK Penguji</a>
                                                    @endif
                                                    @if ($dUji['persetujuan']['enabled'])
                                                        <a href="{{ route('print.skripsi.persetujuan', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-primary m-b-5" title="Persetujuan Seminar"><i class="icofont icofont-checked"></i> Persetujuan</a>
                                                    @endif
                                                    @if ($dUji['nilai']['enabled'])
                                                        <a href="{{ route('print.skripsi.nilai', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-warning m-b-5" title="Format Nilai"><i class="icofont icofont-star"></i> Nilai</a>
                                                    @endif
                                                    @if ($dUji['berita_acara']['enabled'])
                                                        <a href="{{ route('print.skripsi.berita-acara', $item->skripsi_id) }}" target="_blank" class="btn btn-mini btn-inverse m-b-5" title="Berita Acara"><i class="icofont icofont-law-document"></i> BA</a>
                                                    @endif
                                                    @if (!$dUji['sk_penguji']['enabled'])
                                                        <span class="text-muted small"><i class="icofont icofont-lock"></i> Belum aktif</span>
                                                    @endif
                                                </td>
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
@endsection
@include('_lib.datatable')
@section('script')
    <script type="text/javascript">
        $('#mn-dsn-skripsi').addClass('active');
        $(document).ready(function() {
            $('#tbl_bimb').DataTable();
            $('#tbl_uji').DataTable();
        });
    </script>
@endsection
