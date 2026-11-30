@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Detail Bimbingan & Penilaian Skripsi')
@section('body')
    <div class="page-wrapper">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Detail Bimbingan & Penilaian Skripsi / KTI</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item"><a href="{{ route('lecturer.skripsi') }}">Skripsi</a></li>
                            <li class="breadcrumb-item"><a href="#!">Detail</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="row">
                <!-- Info Mahasiswa & Judul -->
                <div class="col-xl-7 col-md-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-book-alt text-primary"></i> Informasi Skripsi Mahasiswa</h5>
                            <div class="f-right">{!! $skripsi->getStatusBadgeHtml() !!}</div>
                            <hr>
                        </div>
                        <div class="card-block">
                            <table class="table table-sm table-bordered" style="font-size: 9.5pt;">
                                <tbody>
                                    <tr>
                                        <th width="150" class="bg-light">Mahasiswa</th>
                                        <td><strong>{{ $skripsi->mahasiswa->mhs_nama }}</strong> ({{ $skripsi->mahasiswa->mhs_nim }})</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Program Studi</th>
                                        <td>{{ $skripsi->mahasiswa->jurusan ? $skripsi->mahasiswa->jurusan->jur_nama . ' (' . $skripsi->mahasiswa->jurusan->jur_jenjang . ')' : '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Judul ({{ $skripsi->skripsi_jenis }})</th>
                                        <td style="white-space: normal;"><strong>{{ $skripsi->skripsi_judul }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Bidang / Topik</th>
                                        <td>{{ $skripsi->skripsi_bidang ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Berkas Naskah</th>
                                        <td>
                                            @if ($skripsi->skripsi_file_proposal)
                                                <a href="{{ asset($skripsi->skripsi_file_proposal) }}" target="_blank" class="btn btn-mini btn-info"><i class="icofont icofont-file-pdf"></i> Draft Proposal</a>
                                            @endif
                                            @if ($skripsi->skripsi_file_hasil)
                                                <a href="{{ asset($skripsi->skripsi_file_hasil) }}" target="_blank" class="btn btn-mini btn-success ml-1"><i class="icofont icofont-file-pdf"></i> Naskah Sidang</a>
                                            @endif
                                            @if (!$skripsi->skripsi_file_proposal && !$skripsi->skripsi_file_hasil)
                                                <span class="text-muted">Belum ada berkas diunggah</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th class="bg-light">Jadwal Sidang</th>
                                        <td>
                                            <strong>{{ $skripsi->skripsi_sidang_tahap ?? '-' }}</strong>
                                            @if ($skripsi->skripsi_sidang_tgl)
                                                <br><small>Tanggal: {{ $skripsi->skripsi_sidang_tgl }} | Jam: {{ $skripsi->skripsi_sidang_jam ?? '-' }} | Ruang: {{ $skripsi->skripsi_sidang_ruang ?? '-' }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <div class="m-t-10">
                                <a href="{{ route('print.skripsi.kartu', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-warning">
                                    <i class="icofont icofont-printer"></i> Cetak Kartu Bimbingan
                                </a>
                                <a href="{{ route('print.skripsi.berita-acara', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-info ml-1">
                                    <i class="icofont icofont-law-document"></i> Cetak Berita Acara Sidang
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel ACC Pembimbing & Input Nilai -->
                <div class="col-xl-5 col-md-12">
                    @if (in_array($dsId, [$skripsi->skripsi_pembimbing1_id, $skripsi->skripsi_pembimbing2_id]))
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="icofont icofont-check-circled text-success"></i> Persetujuan (ACC) Pembimbing</h5>
                                <hr>
                            </div>
                            <div class="card-block">
                                @php
                                    $myAcc = ($skripsi->skripsi_pembimbing1_id == $dsId) ? $skripsi->skripsi_acc_p1 : $skripsi->skripsi_acc_p2;
                                @endphp
                                <div class="form-group">
                                    <label>Status ACC Anda Saat Ini</label>
                                    <select id="select_acc_dosen" class="form-control form-control-sm">
                                        <option value="0" {{ $myAcc == 0 ? 'selected' : '' }}>Belum ACC (Masih Proses Bimbingan)</option>
                                        <option value="1" {{ $myAcc == 1 ? 'selected' : '' }}>ACC Maju Seminar Proposal</option>
                                        <option value="2" {{ $myAcc == 2 ? 'selected' : '' }}>ACC Maju Seminar Hasil / Sidang Akhir</option>
                                    </select>
                                </div>
                                <button type="button" onclick="simpanAccDosen()" class="btn btn-sm btn-success btn-block">
                                    <i class="icofont icofont-check"></i> Simpan Status ACC
                                </button>
                            </div>
                        </div>
                    @endif

                    <div class="card">
                        <div class="card-header">
                            <h5><i class="icofont icofont-star text-warning"></i> Input Nilai Seminar / Sidang</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            @php
                                $myScore = null;
                                if ($skripsi->skripsi_pembimbing1_id == $dsId) $myScore = $skripsi->skripsi_nilai_p1;
                                elseif ($skripsi->skripsi_pembimbing2_id == $dsId) $myScore = $skripsi->skripsi_nilai_p2;
                                elseif ($skripsi->skripsi_penguji1_id == $dsId) $myScore = $skripsi->skripsi_nilai_u1;
                                elseif ($skripsi->skripsi_penguji2_id == $dsId) $myScore = $skripsi->skripsi_nilai_u2;
                            @endphp
                            <div class="form-group">
                                <label>Nilai Angka (0 - 100)</label>
                                <input type="number" step="0.01" min="0" max="100" id="input_nilai_sidang" class="form-control form-control-sm" value="{{ $myScore }}" placeholder="Contoh: 85.5">
                            </div>
                            <p class="small text-muted m-b-10">
                                Rata-rata Nilai Akhir Saat Ini: <strong>{{ $skripsi->skripsi_nilai_akhir ?? '-' }}</strong> (Grade: <strong>{{ $skripsi->skripsi_grade ?? '-' }}</strong>)
                            </p>
                            <button type="button" onclick="simpanNilaiSidang()" class="btn btn-sm btn-warning btn-block">
                                <i class="icofont icofont-save"></i> Simpan Nilai
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tabel Log Bimbingan -->
                <div class="col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="icofont icofont-clip-board text-primary"></i> Riwayat Konsultasi / Bimbingan Mahasiswa</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered" style="font-size: 9.5pt;">
                                    <thead class="bg-light">
                                        <tr>
                                            <th width="30">#</th>
                                            <th width="105">Tanggal</th>
                                            <th width="180">Pembimbing</th>
                                            <th width="180">Bab / Materi</th>
                                            <th>Catatan Mahasiswa</th>
                                            <th>Catatan / Revisi Dosen</th>
                                            <th width="110" class="text-center">Status</th>
                                            <th width="100" class="text-center">Review</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($skripsi->bimbingans as $bimb)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $bimb->bimb_tgl }}</td>
                                                <td>{{ $bimb->dosen ? $bimb->dosen->ds_nama : '-' }}</td>
                                                <td>
                                                    <strong>{{ $bimb->bimb_bab }}</strong>
                                                    @if ($bimb->bimb_file)
                                                        <br><a href="{{ asset($bimb->bimb_file) }}" target="_blank" class="badge badge-info"><i class="icofont icofont-download"></i> Unduh Draft</a>
                                                    @endif
                                                </td>
                                                <td style="white-space: normal;">{{ $bimb->bimb_catatan_mhs ?? '-' }}</td>
                                                <td style="white-space: normal;">{{ $bimb->bimb_catatan_dosen ?? '-' }}</td>
                                                <td class="text-center">{!! $bimb->getStatusBadgeHtml() !!}</td>
                                                <td class="text-center">
                                                    <button type="button"
                                                        data-id="{{ $bimb->bimb_id }}"
                                                        data-status="{{ $bimb->bimb_status }}"
                                                        data-catatan="{{ $bimb->bimb_catatan_dosen ?? '' }}"
                                                        onclick="openModalReview(this)"
                                                        class="btn btn-sm btn-primary">
                                                        <i class="icofont icofont-edit"></i> Respon
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">Mahasiswa belum mengisi log konsultasi bimbingan.</td>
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

    <!-- Modal Respon Bimbingan -->
    <div class="modal fade" id="modal_respon_bimb" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="icofont icofont-edit"></i> Berikan Catatan Revisi / ACC Bimbingan</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="resp_bimb_id">
                    <div class="form-group">
                        <label>Status Review Bimbingan</label>
                        <select id="resp_bimb_status" class="form-control form-control-sm">
                            <option value="1">ACC / Lanjut ke Bab Berikutnya</option>
                            <option value="2">Revisi / Perlu Perbaikan</option>
                            <option value="0">Menunggu Review</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Catatan / Masukan Dosen Pembimbing</label>
                        <textarea id="resp_bimb_catatan" rows="4" class="form-control" placeholder="Tuliskan catatan perbaikan atau arahan untuk mahasiswa..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                    <button type="button" onclick="submitResponBimb()" class="btn btn-sm btn-primary"><i class="icofont icofont-save"></i> Simpan Review</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript">
        $('#mn-dsn-skripsi').addClass('active');

        function openModalReview(btn) {
            let id = $(btn).attr('data-id');
            let status = $(btn).attr('data-status');
            let catatan = $(btn).attr('data-catatan') || '';
            $('#resp_bimb_id').val(id);
            $('#resp_bimb_status').val(status == 0 ? 1 : status);
            $('#resp_bimb_catatan').val(catatan);
            $('#modal_respon_bimb').modal('show');
        }

        async function submitResponBimb() {
            let res = await sendAjax("{{ route('lecturer.skripsi.bimbingan.respon') }}", {
                bimb_id: $('#resp_bimb_id').val(),
                bimb_status: $('#resp_bimb_status').val(),
                bimb_catatan_dosen: $('#resp_bimb_catatan').val()
            });
            if (res.status) {
                $('#modal_respon_bimb').modal('hide');
                alertSuccess(res.msg);
                setTimeout(() => window.location.reload(), 1000);
            } else {
                alertError(res.msg);
            }
        }

        async function simpanAccDosen() {
            let res = await sendAjax("{{ route('lecturer.skripsi.acc') }}", {
                skripsi_id: "{{ $skripsi->skripsi_id }}",
                acc_val: $('#select_acc_dosen').val()
            });
            if (res.status) {
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        }

        async function simpanNilaiSidang() {
            let res = await sendAjax("{{ route('lecturer.skripsi.nilai') }}", {
                skripsi_id: "{{ $skripsi->skripsi_id }}",
                nilai: $('#input_nilai_sidang').val()
            });
            if (res.status) {
                alertSuccess(res.msg);
                setTimeout(() => window.location.reload(), 1200);
            } else {
                alertError(res.msg);
            }
        }
    </script>
@endsection
