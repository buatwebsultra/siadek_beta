@extends('_layouts.app')
@section('css')
    <style>
        .sim-box {
            border-radius: 4px;
            padding: 10px 14px;
            margin-top: 8px;
            font-size: 9.5pt;
        }
        .sim-safe { background: #e8f8f0; border-left: 4px solid #28a745; color: #155724; }
        .sim-warn { background: #fff8e6; border-left: 4px solid #f39c12; color: #856404; }
        .sim-danger { background: #fdecec; border-left: 4px solid #dc3545; color: #721c24; }
    </style>
@endsection
@section('pageName', $taConfig['jenis_nama'])
@section('body')
    <div class="page-wrapper">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>{{ $taConfig['jenis_nama'] }} ({{ $mhs->jurusan ? $mhs->jurusan->jur_jenjang . ' ' . $mhs->jurusan->jur_nama : '' }})</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item">
                                <a href="{{ route('student') }}"> <i class="feather icon-home"></i> </a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">{{ $taConfig['jenis_singkat'] }}</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            @if (!$isEligible && !$skripsi)
                <div class="alert alert-warning icons-alert m-b-20" style="border-left: 5px solid #fe9365;">
                    <p class="m-b-5">
                        <strong><i class="icofont icofont-warning-alt"></i> Syarat Pengajuan {{ $taConfig['jenis_nama'] }} Belum Terpenuhi</strong>
                    </p>
                    <p class="m-b-10">
                        Pengajuan judul {{ $taConfig['jenis_nama'] }} hanya terbuka bagi mahasiswa berstatus <strong>Aktif</strong> yang sudah mengambil mata kuliah <strong>{{ $taConfig['jenis_nama'] }}</strong> pada <strong>KRS</strong>.
                        @if ($mhs->mhs_status != 1)
                            <br><span class="text-danger">• Status mahasiswa Anda saat ini belum Aktif.</span>
                        @endif
                        @if (!$krsSkripsi)
                            <br><span class="text-danger">• Mata kuliah {{ $taConfig['jenis_nama'] }} belum terdeteksi pada KRS Anda.</span>
                        @endif
                    </p>
                    <a href="{{ route('student.krs') }}" class="btn btn-sm btn-warning">
                        <i class="icofont icofont-hat-alt"></i> Buka Menu KRS
                    </a>
                </div>
            @endif

            @if ($skripsi && $skripsi->skripsi_status == 2)
                <div class="alert alert-danger icons-alert m-b-20" style="border-left: 5px solid #eb3422;">
                    <p class="m-b-5"><strong><i class="icofont icofont-warning-alt"></i> Pengajuan Judul Perlu Revisi / Ditolak!</strong></p>
                    <p class="m-b-0"><strong>Catatan Kaprodi / Admin:</strong> {{ $skripsi->skripsi_catatan_kaprodi ?? 'Silakan perbaiki judul atau proposal Anda lalu simpan kembali.' }}</p>
                </div>
            @elseif ($skripsi && !empty($skripsi->skripsi_catatan_kaprodi))
                <div class="alert alert-info icons-alert m-b-20" style="border-left: 5px solid #01a9ac;">
                    <p class="m-b-0"><strong><i class="icofont icofont-info-circle"></i> Catatan Kaprodi / Admin:</strong> {{ $skripsi->skripsi_catatan_kaprodi }}</p>
                </div>
            @endif

            <div class="row">
                <!-- Kolom Kiri: Pengajuan Judul & Deteksi Plagiasi/Kemiripan -->
                <div class="col-xl-6 col-md-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-book-alt text-primary"></i> Pengajuan Judul {{ $taConfig['jenis_nama'] }}</h5>
                            @if ($skripsi)
                                <div class="f-right">{!! $skripsi->getStatusBadgeHtml() !!}</div>
                            @endif
                            <hr>
                        </div>
                        <div class="card-block">
                            @if ($krsSkripsi)
                                <div class="alert alert-success p-10 m-b-15" style="font-size: 9pt;">
                                    <i class="icofont icofont-check-circled"></i> Terdeteksi KRS: <strong>{{ $krsSkripsi->matkul ? $krsSkripsi->matkul->matkul_nama : $taConfig['jenis_nama'] }}</strong>
                                    (TA {{ $krsSkripsi->ta ? $krsSkripsi->ta->ta_kode : '-' }})
                                </div>
                            @endif

                            @php
                                $isJudulLocked = ($skripsi && $skripsi->skripsi_status >= 1 && $skripsi->skripsi_status != 2);
                            @endphp
                            <form id="form-pengajuan" action="{{ route('student.skripsi.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="form-group">
                                    <label class="req">Jenis Tugas Akhir</label>
                                    <input type="text" name="skripsi_jenis" class="form-control form-control-sm" value="{{ $taConfig['jenis_nama'] }}" readonly>
                                    <small class="text-muted">
                                        Komposisi Tim: <strong>{{ $taConfig['jumlah_pembimbing'] }} Pembimbing</strong> &amp; <strong>{{ $taConfig['jumlah_penguji'] }} Penguji</strong>
                                    </small>
                                </div>
                                <div class="form-group">
                                    <label class="req">Judul yang Diajukan {!! $isJudulLocked ? '<span class="badge badge-success ml-1"><i class="icofont icofont-lock"></i> Disetujui &amp; Terkunci</span>' : '' !!}</label>
                                    <textarea name="skripsi_judul" id="input_judul" rows="3" class="form-control" placeholder="Tuliskan judul lengkap penelitian Anda..." {{ (!$isEligible && !$skripsi) || $isJudulLocked ? 'disabled' : 'required' }}>{{ old('skripsi_judul', @$skripsi->skripsi_judul !== '(Menunggu Pengajuan Judul oleh Mahasiswa)' ? @$skripsi->skripsi_judul : '') }}</textarea>
                                    @if (!$isJudulLocked)
                                        <div class="m-t-5">
                                            <button type="button" id="btn_cek_sim" onclick="cekKemiripanJudul()" class="btn btn-mini btn-info" {{ (!$isEligible && !$skripsi) ? 'disabled' : '' }}>
                                                <i class="icofont icofont-search-document"></i> Cek Kemiripan / Plagiasi Judul di Database
                                            </button>
                                        </div>
                                        <div id="hasil_kemiripan"></div>
                                    @else
                                        <small class="text-muted d-block m-t-5"><i class="icofont icofont-info-circle"></i> Judul &amp; Bidang Kajian telah disetujui dan dikunci. Hubungi Kaprodi/Admin apabila terdapat perubahan judul.</small>
                                    @endif
                                </div>
                                <div class="form-group">
                                    <label>Bidang Kajian / Topik {!! $isJudulLocked ? '<span class="badge badge-success ml-1"><i class="icofont icofont-lock"></i> Terkunci</span>' : '' !!}</label>
                                    <input type="text" name="skripsi_bidang" class="form-control form-control-sm" value="{{ old('skripsi_bidang', @$skripsi->skripsi_bidang) }}" placeholder="Contoh: Kebidanan Komunitas / Farmasi Klinik / Manajemen RS" {{ (!$isEligible && !$skripsi) || $isJudulLocked ? 'disabled' : '' }}>
                                </div>
                                <div class="form-group">
                                    <label>Ringkasan / Abstrak Singkat</label>
                                    <textarea name="skripsi_abstrak" rows="3" class="form-control" placeholder="Tuliskan latar belakang singkat atau tujuan penelitian..." {{ (!$isEligible && !$skripsi) ? 'disabled' : '' }}>{{ old('skripsi_abstrak', @$skripsi->skripsi_abstrak) }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label>Unggah Draft Proposal (PDF/DOCX, Maks 5 MB)</label>
                                    <input type="file" name="file_proposal" class="form-control form-control-sm" {{ (!$isEligible && !$skripsi) ? 'disabled' : '' }}>
                                    @if (!empty($skripsi->skripsi_file_proposal))
                                        <small class="d-block m-t-5">
                                            File tersimpan: <a href="{{ asset($skripsi->skripsi_file_proposal) }}" target="_blank" class="text-primary f-w-600"><i class="icofont icofont-file-pdf"></i> Lihat Draft Proposal</a>
                                        </small>
                                    @endif
                                </div>
                                <div class="text-right">
                                    <hr>
                                    <button type="submit" id="btn_simpan_judul" class="btn btn-sm btn-primary" {{ (!$isEligible && !$skripsi) ? 'disabled' : '' }}>
                                        <i class="icofont icofont-save"></i> {{ $skripsi ? 'Simpan / Perbarui Pengajuan' : 'Ajukan Judul Sekarang' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Info Pembimbing, Penguji, Nilai & 5 Luaran Dokumen Resmi -->
                <div class="col-xl-6 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="icofont icofont-users-alt-4 text-success"></i> Tim Pembimbing, Penguji, Nilai &amp; Luaran Dokumen</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            @if ($skripsi)
                                <table class="table table-sm table-bordered m-b-15" style="font-size: 9.5pt;">
                                    <tbody>
                                        <tr>
                                            <th width="160" class="bg-light">Nomor SK</th>
                                            <td>{{ $skripsi->skripsi_no_sk ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">{{ $taConfig['label_pembimbing1'] }}</th>
                                            <td>
                                                @if ($skripsi->pembimbing1)
                                                    <strong>{{ $skripsi->pembimbing1->ds_nama }}{{ $skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '' }}</strong>
                                                @else
                                                    <em class="text-muted">Menunggu plotting Kaprodi / Admin</em>
                                                @endif
                                            </td>
                                        </tr>
                                        @if ($taConfig['punya_pembimbing2'])
                                            <tr>
                                                <th class="bg-light">Pembimbing II</th>
                                                <td>
                                                    @if ($skripsi->pembimbing2)
                                                        <strong>{{ $skripsi->pembimbing2->ds_nama }}{{ $skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '' }}</strong>
                                                    @else
                                                        <em class="text-muted">-</em>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                        <tr>
                                            <th class="bg-light">Penguji I</th>
                                            <td>{{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nama . ($skripsi->penguji1->ds_gelar ? ', ' . $skripsi->penguji1->ds_gelar : '')) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Penguji II</th>
                                            <td>{{ $skripsi->penguji2 ? ($skripsi->penguji2->ds_nama . ($skripsi->penguji2->ds_gelar ? ', ' . $skripsi->penguji2->ds_gelar : '')) : '-' }}</td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Jadwal Ujian</th>
                                            <td>
                                                <strong>{{ $skripsi->skripsi_sidang_tahap ?? '-' }}</strong>
                                                @if ($skripsi->skripsi_sidang_tgl)
                                                    <br><small>Tanggal: {{ $skripsi->skripsi_sidang_tgl }} | Jam: {{ $skripsi->skripsi_sidang_jam ?? '-' }} | Ruang: {{ $skripsi->skripsi_sidang_ruang ?? '-' }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light">Nilai Akhir {{ $taConfig['jenis_singkat'] }}</th>
                                            <td>
                                                @if ($skripsi->skripsi_nilai_akhir !== null)
                                                    <span class="badge badge-success" style="font-size: 10.5pt;">{{ $skripsi->skripsi_nilai_akhir }} (Grade: {{ $skripsi->skripsi_grade }})</span>
                                                @else
                                                    <span class="text-muted">Belum diinput oleh Admin / Kaprodi</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>

                                @php
                                    $docs = \App\Helpers\SkripsiHelper::getDocumentAvailability($skripsi);
                                @endphp
                                <h6 class="f-w-600 m-b-10"><i class="icofont icofont-printer text-primary"></i> Luaran Dokumen Resmi Mahasiswa (Bertahap)</h6>
                                <div class="d-flex flex-column" style="gap: 8px;">
                                    @if ($docs['sk_pembimbing']['enabled'])
                                        <a href="{{ route('print.skripsi.sk', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-success btn-block text-left">
                                            <i class="icofont icofont-file-pdf"></i> 1. Cetak / Unduh SK Pembimbing
                                            <span class="badge badge-light text-success f-right">Aktif</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-default btn-block text-left" disabled title="{{ $docs['sk_pembimbing']['reason'] }}">
                                            <i class="icofont icofont-lock text-muted"></i> 1. SK Pembimbing
                                            <small class="d-block text-muted" style="font-size: 8pt;">{{ $docs['sk_pembimbing']['reason'] }}</small>
                                        </button>
                                    @endif

                                    @if ($docs['sk_penguji']['enabled'])
                                        <a href="{{ route('print.skripsi.sk-penguji', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-info btn-block text-left">
                                            <i class="icofont icofont-file-pdf"></i> 2. Cetak / Unduh SK Penguji
                                            <span class="badge badge-light text-info f-right">Aktif</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-default btn-block text-left" disabled title="{{ $docs['sk_penguji']['reason'] }}">
                                            <i class="icofont icofont-lock text-muted"></i> 2. SK Penguji
                                            <small class="d-block text-muted" style="font-size: 8pt;">{{ $docs['sk_penguji']['reason'] }}</small>
                                        </button>
                                    @endif

                                    @if ($docs['persetujuan']['enabled'])
                                        <a href="{{ route('print.skripsi.persetujuan', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-primary btn-block text-left">
                                            <i class="icofont icofont-checked"></i> 3. Dokumen Waktu Persetujuan Proposal / {{ $taConfig['jenis_singkat'] }}
                                            <span class="badge badge-light text-primary f-right">Aktif</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-default btn-block text-left" disabled title="{{ $docs['persetujuan']['reason'] }}">
                                            <i class="icofont icofont-lock text-muted"></i> 3. Dokumen Waktu Persetujuan Proposal / {{ $taConfig['jenis_singkat'] }}
                                            <small class="d-block text-muted" style="font-size: 8pt;">{{ $docs['persetujuan']['reason'] }}</small>
                                        </button>
                                    @endif

                                    @if ($docs['nilai']['enabled'])
                                        <a href="{{ route('print.skripsi.nilai', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-warning btn-block text-left">
                                            <i class="icofont icofont-star"></i> 4. Format Nilai Ujian {{ $taConfig['jenis_singkat'] }}
                                            <span class="badge badge-light text-warning f-right">Aktif</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-default btn-block text-left" disabled title="{{ $docs['nilai']['reason'] }}">
                                            <i class="icofont icofont-lock text-muted"></i> 4. Format Nilai Ujian {{ $taConfig['jenis_singkat'] }}
                                            <small class="d-block text-muted" style="font-size: 8pt;">{{ $docs['nilai']['reason'] }}</small>
                                        </button>
                                    @endif

                                    @if ($docs['berita_acara']['enabled'])
                                        <a href="{{ route('print.skripsi.berita-acara', $skripsi->skripsi_id) }}" target="_blank" class="btn btn-sm btn-inverse btn-block text-left">
                                            <i class="icofont icofont-law-document"></i> 5. Format Berita Acara {{ $taConfig['jenis_singkat'] }}
                                            <span class="badge badge-light text-dark f-right">Aktif</span>
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-sm btn-default btn-block text-left" disabled title="{{ $docs['berita_acara']['reason'] }}">
                                            <i class="icofont icofont-lock text-muted"></i> 5. Format Berita Acara {{ $taConfig['jenis_singkat'] }}
                                            <small class="d-block text-muted" style="font-size: 8pt;">{{ $docs['berita_acara']['reason'] }}</small>
                                        </button>
                                    @endif
                                </div>
                            @else
                                <div class="text-center p-20 text-muted">
                                    <i class="icofont icofont-book-alt f-40"></i>
                                    <p class="m-t-10">Silakan ajukan judul {{ $taConfig['jenis_nama'] }} terlebih dahulu pada form di sebelah kiri.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript">
        $('#mn-skripsi').addClass('active');

        let simTimeout = null;
        $('#input_judul').on('keyup blur', function() {
            clearTimeout(simTimeout);
            let val = ($(this).val() || '').trim();
            if (val.length >= 15) {
                simTimeout = setTimeout(() => cekKemiripanJudul(true), 600);
            } else {
                $('#hasil_kemiripan').html('');
            }
        });

        async function cekKemiripanJudul(silent = false) {
            let judul = ($('#input_judul').val() || '').trim();
            if (judul.length < 10) {
                if (!silent) alertError('Masukkan minimal 10 karakter judul terlebih dahulu.');
                return;
            }

            try {
                let res = await $.ajax({
                    url: "{{ route('student.skripsi.cek-kemiripan') }}",
                    type: "POST",
                    data: { judul: judul }
                });

                if (!res.status) return;

                let maxSim = res.max_similarity || 0;
                let matches = res.matches || [];
                let html = '';

                if (maxSim >= 75) {
                    html += `<div class="sim-box sim-danger">
                        <strong><i class="icofont icofont-warning-alt"></i> Terindikasi Plagiasi / Sangat Mirip (${maxSim}%)!</strong>
                        <br>Judul terlalu mirip dengan judul yang sudah ada di database. Silakan ubah atau modifikasi judul Anda.`;
                } else if (maxSim >= 40) {
                    html += `<div class="sim-box sim-warn">
                        <strong><i class="icofont icofont-info-circle"></i> Kemiripan Sedang (${maxSim}%)</strong>
                        <br>Ditemukan judul dengan topik serupa di database:`;
                } else {
                    html += `<div class="sim-box sim-safe">
                        <strong><i class="icofont icofont-check-circled"></i> Judul Aman / Unik (Kemiripan: ${maxSim}%)</strong>
                        <br>Belum ditemukan judul yang identik di database.`;
                }

                if (matches.length > 0) {
                    html += '<ul class="m-t-5 m-b-0 pl-3">';
                    matches.forEach(m => {
                        html += `<li><strong>[${m.similarity}%]</strong> "${m.judul}" — <em>${m.mahasiswa} (${m.prodi})</em></li>`;
                    });
                    html += '</ul>';
                }
                html += '</div>';

                $('#hasil_kemiripan').html(html);
            } catch (err) {
                console.log(err);
            }
        }
    </script>
@endsection
