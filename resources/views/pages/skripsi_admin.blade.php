@php
    $guard = Auth::getDefaultDriver();
@endphp
@extends('_layouts.app')
@section('css')
    <style>
        .skripsi-table-wrap {
            overflow-x: auto;
        }
        .dropdown-menu-portal {
            z-index: 99999 !important;
            position: fixed !important;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.18);
        }
    </style>
@endsection
@section('pageName', $pageTitle ?? 'Manajemen Skripsi / KTI / COC')
@section('body')
    <div class="page-wrapper">
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>{{ $pageTitle ?? 'Manajemen Skripsi (S1) / KTI (D3) / COC (Profesi)' }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item"><a href="#"><i class="feather icon-home"></i></a></li>
                            <li class="breadcrumb-item"><a href="#!">Skripsi / KTI / COC</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-graduate-alt text-primary"></i> Daftar Pengajuan Judul, Pembimbing &amp; Sidang (Skripsi / KTI / COC)</h5>
                            <hr>
                        </div>
                        <div class="card-block">
                            <div class="row m-b-15">
                                @if ($guard == 'admin')
                                    <div class="col-md-3 m-b-10">
                                        <label class="f-w-600">Program Studi / Jurusan</label>
                                        <select id="filter_jur" class="form-control form-control-sm" onchange="reloadSkripsiTable()">
                                            <option value="all">-- Semua Program Studi --</option>
                                            @foreach ($jurusan as $jur)
                                                <option value="{{ $jur->jur_id }}">{{ $jur->jur_nama }} ({{ $jur->jur_jenjang }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-md-3 m-b-10">
                                    <label class="f-w-600">Tahun Ajaran (KRS)</label>
                                    <select id="filter_ta" class="form-control form-control-sm" onchange="reloadSkripsiTable()">
                                        <option value="all">-- Semua Tahun Ajaran --</option>
                                        @foreach ($tas as $taItem)
                                            <option value="{{ $taItem->ta_id }}">{{ $taItem->ta_kode }}{{ $taItem->ta_status == 1 ? ' (Aktif)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3 m-b-10">
                                    <label class="f-w-600">Status Pengajuan / Tahapan</label>
                                    <select id="filter_status" class="form-control form-control-sm" onchange="reloadSkripsiTable()">
                                        <option value="all">-- Semua Status --</option>
                                        <option value="plotted">Sudah Di-plotting Pembimbing / Penguji</option>
                                        <option value="0">Menunggu Verifikasi Judul</option>
                                        <option value="1">Disetujui / Proses Bimbingan</option>
                                        <option value="2">Revisi / Ditolak</option>
                                        <option value="3">Seminar Proposal</option>
                                        <option value="4">Seminar Hasil</option>
                                        <option value="5">Sidang Akhir</option>
                                        <option value="6">Lulus / Selesai</option>
                                    </select>
                                </div>
                                <div class="col-md-12 d-flex align-items-end flex-wrap m-t-5">
                                    <button type="button" onclick="openModalSyncKrs()" class="btn btn-sm btn-warning m-r-5 m-t-5" title="Tarik otomatis mahasiswa aktif yang mengambil MK Skripsi/KTI/COC di KRS">
                                        <i class="icofont icofont-refresh"></i> Tarik dari KRS
                                    </button>
                                    <button type="button" onclick="openModalTambah()" class="btn btn-sm btn-primary m-r-5 m-t-5">
                                        <i class="icofont icofont-ui-add"></i> Tambah Mahasiswa
                                    </button>
                                    <button type="button" onclick="openModalSkKolektif('pembimbing')" class="btn btn-sm btn-success m-r-5 m-t-5">
                                        <i class="icofont icofont-file-pdf"></i> SK Pembimbing
                                    </button>
                                    <button type="button" onclick="openModalSkKolektif('penguji')" class="btn btn-sm btn-info m-r-5 m-t-5">
                                        <i class="icofont icofont-file-pdf"></i> SK Penguji
                                    </button>
                                    <button type="button" onclick="openModalTtdSk()" class="btn btn-sm btn-inverse m-r-5 m-t-5" title="Atur Jabatan (Rektor / Plt. Rektor / Wakil Rektor), Nama & NIDK/NIDN/NUPTK penanda tangan SK">
                                        <i class="icofont icofont-pen-alt-2"></i> Penanda Tangan SK
                                    </button>
                                    <button type="button" onclick="openModalRekapDosen()" class="btn btn-sm btn-danger m-r-5 m-t-5" title="Lihat rekap jumlah bimbingan & menguji per Dosen">
                                        <i class="icofont icofont-chart-bar-graph"></i> Rekap Beban Dosen
                                    </button>
                                    <button type="button" onclick="downloadExcelSkripsi()" class="btn btn-sm btn-success m-t-5" title="Download laporan Excel daftar mahasiswa, judul, pembimbing 1-2 & penguji 1-2">
                                        <i class="icofont icofont-file-excel"></i> Download Excel
                                    </button>
                                </div>
                            </div>

                            <div class="skripsi-table-wrap">
                                <table id="tbl_skripsi" class="table table-hover table-striped" style="font-size: 9.5pt; width: 100%">
                                    <thead class="bg-grad-5 text-white">
                                        <tr>
                                            <th width="25">#</th>
                                            <th width="190">Mahasiswa</th>
                                            <th>Judul Skripsi / KTI</th>
                                            <th width="210">Dosen Pembimbing</th>
                                            <th width="190">Jadwal Sidang & Nilai</th>
                                            <th width="130" class="text-center">Status</th>
                                            <th width="80" class="text-center">Menu</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal 1: Verifikasi Judul & Penetapan Pembimbing -->
    <div class="modal fade" id="modal_verifikasi" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="form_verifikasi" action="{{ route('pro.skripsi.verifikasi') }}" method="POST">
                    @csrf
                    <input type="hidden" name="skripsi_id" id="ver_skripsi_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-check-circled text-primary"></i> Verifikasi Judul & Penetapan Pembimbing</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Mahasiswa</label>
                                    <input type="text" id="ver_mhs_info" class="form-control form-control-sm" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="req">Status Pengajuan Judul</label>
                                    <select name="skripsi_status" id="ver_status" class="form-control form-control-sm" required>
                                        <option value="0">Menunggu Verifikasi</option>
                                        <option value="1">Disetujui / Proses Bimbingan</option>
                                        <option value="2">Revisi / Ditolak (Perlu Perbaikan)</option>
                                        <option value="3">Seminar Proposal</option>
                                        <option value="4">Seminar Hasil</option>
                                        <option value="5">Sidang Akhir</option>
                                        <option value="6">Lulus / Selesai</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="req">Judul Skripsi / KTI</label>
                                    <textarea name="skripsi_judul" id="ver_judul" rows="2" class="form-control" required></textarea>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Ringkasan / Latar Belakang Pengajuan</label>
                                    <textarea id="ver_abstrak" rows="2" class="form-control" readonly></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label id="lbl_ver_p1">Dosen Pembimbing I (Utama)</label>
                                    <select name="skripsi_pembimbing1_id" id="ver_p1" class="form-control form-control-sm">
                                        <option value="">-- Pilih Pembimbing --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6" id="wrap_ver_p2">
                                <div class="form-group">
                                    <label>Dosen Pembimbing II (Pendamping)</label>
                                    <select name="skripsi_pembimbing2_id" id="ver_p2" class="form-control form-control-sm">
                                        <option value="">-- Pilih Pembimbing II --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nomor SK Pembimbing</label>
                                    <input type="text" name="skripsi_no_sk" id="ver_no_sk" class="form-control form-control-sm" placeholder="Contoh: 042/SK-BIMB/STIKES-PI/2026">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Catatan Kaprodi / Admin untuk Mahasiswa</label>
                                    <input type="text" name="skripsi_catatan_kaprodi" id="ver_catatan" class="form-control form-control-sm" placeholder="Catatan persetujuan atau alasan revisi...">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="icofont icofont-save"></i> Simpan Verifikasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 2: Jadwal Seminar/Sidang, Penguji & Nilai -->
    <div class="modal fade" id="modal_jadwal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="form_jadwal" action="{{ route('pro.skripsi.jadwal') }}" method="POST">
                    @csrf
                    <input type="hidden" name="skripsi_id" id="jdw_skripsi_id">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-calendar text-info"></i> Jadwal Seminar/Sidang, Penguji & Nilai</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Tahap Ujian</label>
                                    <select name="skripsi_sidang_tahap" id="jdw_tahap" class="form-control form-control-sm">
                                        <option value="">-- Pilih Tahap --</option>
                                        <option value="Seminar Proposal">Seminar Proposal</option>
                                        <option value="Seminar Hasil">Seminar Hasil</option>
                                        <option value="Sidang Akhir">Sidang Akhir / Komprehensif</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Update Status Skripsi</label>
                                    <select name="skripsi_status" id="jdw_status" class="form-control form-control-sm">
                                        <option value="1">Disetujui / Proses Bimbingan</option>
                                        <option value="3">Seminar Proposal</option>
                                        <option value="4">Seminar Hasil</option>
                                        <option value="5">Sidang Akhir</option>
                                        <option value="6">Lulus / Selesai Skripsi</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Tanggal Seminar / Sidang</label>
                                    <input type="date" name="skripsi_sidang_tgl" id="jdw_tgl" class="form-control form-control-sm">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Waktu / Jam</label>
                                    <input type="text" name="skripsi_sidang_jam" id="jdw_jam" class="form-control form-control-sm" placeholder="Contoh: 09:00 - 11:00 WITA">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Ruangan Sidang</label>
                                    <input type="text" name="skripsi_sidang_ruang" id="jdw_ruang" class="form-control form-control-sm" list="list_ruang" placeholder="Ketik atau pilih ruangan">
                                    <datalist id="list_ruang">
                                        @foreach ($ruangs as $r)
                                            <option value="{{ $r->ruang_nama }}">
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dosen Penguji I (Ketua Penguji)</label>
                                    <select name="skripsi_penguji1_id" id="jdw_u1" class="form-control form-control-sm">
                                        <option value="">-- Pilih Penguji I --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dosen Penguji II (Anggota Penguji)</label>
                                    <select name="skripsi_penguji2_id" id="jdw_u2" class="form-control form-control-sm">
                                        <option value="">-- Pilih Penguji II --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <hr>
                                <h6 class="f-w-600">
                                    Rekap Nilai Pembimbing &amp; Penguji (0 - 100)
                                    <span id="badge_nilai_lock" class="badge badge-default ml-2">Terkunci</span>
                                </h6>
                                <small id="hint_nilai_lock" class="text-muted d-block m-b-10">
                                    <i class="icofont icofont-lock"></i> Input nilai hanya aktif apabila <strong>Tahap Ujian = Sidang Akhir / Komprehensif</strong> dan <strong>Update Status Skripsi = Sidang Akhir</strong>.
                                </small>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label id="lbl_jdw_np1">Nilai Pembimbing I</label>
                                    <input type="number" step="0.01" min="0" max="100" name="skripsi_nilai_p1" id="jdw_np1" class="form-control form-control-sm input-nilai-sidang" disabled>
                                </div>
                            </div>
                            <div class="col-md-3" id="wrap_jdw_np2">
                                <div class="form-group">
                                    <label>Nilai Pembimbing II</label>
                                    <input type="number" step="0.01" min="0" max="100" name="skripsi_nilai_p2" id="jdw_np2" class="form-control form-control-sm input-nilai-sidang" disabled>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Nilai Penguji I</label>
                                    <input type="number" step="0.01" min="0" max="100" name="skripsi_nilai_u1" id="jdw_nu1" class="form-control form-control-sm input-nilai-sidang" disabled>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Nilai Penguji II</label>
                                    <input type="number" step="0.01" min="0" max="100" name="skripsi_nilai_u2" id="jdw_nu2" class="form-control form-control-sm input-nilai-sidang" disabled>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="icofont icofont-save"></i> Simpan Jadwal & Nilai</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 3: Cetak SK Kolektif per Program Studi -->
    <div class="modal fade" id="modal_sk_kolektif" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route('pro.skripsi.cetak-sk-kolektif') }}" method="POST" target="_blank">
                    @csrf
                    <input type="hidden" name="tipe_sk" id="sk_kol_tipe" value="pembimbing">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-file-pdf text-success"></i> <span id="sk_kol_title">Cetak SK Pembimbing Kolektif</span></h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        @if ($guard == 'admin')
                            <div class="form-group">
                                <label class="req">Program Studi</label>
                                <select name="jur_id" class="form-control form-control-sm" required>
                                    @foreach ($jurusan as $jur)
                                        <option value="{{ $jur->jur_id }}">{{ $jur->jur_nama }} ({{ $jur->jur_jenjang }})</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="form-group">
                            <label class="req">Nomor SK Rektor</label>
                            <input type="text" name="nomor_sk" class="form-control form-control-sm" placeholder="Contoh: 034/UPIK/091096/X/2026" required>
                        </div>
                        <div class="form-group">
                            <label class="req">Tanggal Penetapan SK</label>
                            <input type="date" name="tgl_sk" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="form-group">
                            <label class="req">Tahun Akademik</label>
                            <input type="text" name="ta_label" class="form-control form-control-sm" value="{{ date('Y') . '/' . (date('Y') + 1) }}" placeholder="Contoh: 2026/2027" required>
                        </div>
                        <hr>
                        <h6 class="f-w-600 m-b-10"><i class="icofont icofont-pen-alt-2"></i> Penanda Tangan SK (Otomatis dari Pengaturan, bisa diubah di sini)</h6>
                        <div class="form-group">
                            <label class="req">Jabatan Penanda Tangan</label>
                            <input type="text" name="ttd_jabatan" id="kol_ttd_jabatan" class="form-control form-control-sm" list="list_jabatan_ttd" value="{{ $ttdConfig['jabatan'] ?? 'Rektor Universitas Pelita Ibu' }}" required>
                        </div>
                        <div class="form-group">
                            <label class="req">Nama Lengkap &amp; Gelar</label>
                            <input type="text" name="ttd_nama" id="kol_ttd_nama" class="form-control form-control-sm" value="{{ $ttdConfig['nama'] ?? '' }}" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Jenis ID</label>
                                    <select name="ttd_id_label" id="kol_ttd_id_label" class="form-control form-control-sm">
                                        <option value="NIDK." {{ ($ttdConfig['id_label'] ?? '') == 'NIDK.' ? 'selected' : '' }}>NIDK.</option>
                                        <option value="NIDN." {{ ($ttdConfig['id_label'] ?? '') == 'NIDN.' ? 'selected' : '' }}>NIDN.</option>
                                        <option value="NUPTK." {{ ($ttdConfig['id_label'] ?? '') == 'NUPTK.' ? 'selected' : '' }}>NUPTK.</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Nomor NIDK / NIDN / NUPTK</label>
                                    <input type="text" name="ttd_id_nomor" id="kol_ttd_id_nomor" class="form-control form-control-sm" value="{{ $ttdConfig['id_nomor'] ?? '' }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-success"><i class="icofont icofont-printer"></i> Cetak SK & Lampiran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <datalist id="list_jabatan_ttd">
        <option value="Rektor Universitas Pelita Ibu">
        <option value="Plt. Rektor Universitas Pelita Ibu">
        <option value="Wakil Rektor I Bidang Akademik Universitas Pelita Ibu">
        <option value="Wakil Rektor II Bidang Keuangan &amp; Umum Universitas Pelita Ibu">
        <option value="Wakil Rektor III Bidang Kemahasiswaan Universitas Pelita Ibu">
    </datalist>

    <!-- Modal 6: Pengaturan Penanda Tangan SK Pembimbing & SK Penguji -->
    <div class="modal fade" id="modal_ttd_sk" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="form_ttd_sk" action="{{ route('pro.skripsi.save-ttd') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-pen-alt-2 text-primary"></i> Pengaturan Penanda Tangan SK Pembimbing &amp; Penguji</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Pengaturan ini berlaku sebagai standar penanda tangan untuk <strong>seluruh cetak SK Pembimbing &amp; SK Penguji</strong> (baik yang diunduh oleh Mahasiswa, Dosen, maupun cetak kolektif Kaprodi/Admin).
                        </p>
                        <div class="form-group">
                            <label class="req">Jabatan Penanda Tangan</label>
                            <input type="text" name="ttd_jabatan" id="set_ttd_jabatan" class="form-control form-control-sm" list="list_jabatan_ttd" value="{{ $ttdConfig['jabatan'] ?? 'Rektor Universitas Pelita Ibu' }}" placeholder="Pilih atau ketik: Rektor / Plt. Rektor / Wakil Rektor" required>
                            <small class="text-muted">Klik kolom untuk memilih cepat (Rektor, Plt. Rektor, Wakil Rektor) atau ketik langsung.</small>
                        </div>
                        <div class="form-group">
                            <label class="req">Nama Lengkap &amp; Gelar</label>
                            <input type="text" name="ttd_nama" id="set_ttd_nama" class="form-control form-control-sm" value="{{ $ttdConfig['nama'] ?? '' }}" placeholder="Contoh: Dr. Dra. Hj. Rosmawati Ibrahim, SST., MS., M.Kes" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="req">Jenis ID</label>
                                    <select name="ttd_id_label" id="set_ttd_id_label" class="form-control form-control-sm">
                                        <option value="NIDK." {{ ($ttdConfig['id_label'] ?? '') == 'NIDK.' ? 'selected' : '' }}>NIDK.</option>
                                        <option value="NIDN." {{ ($ttdConfig['id_label'] ?? '') == 'NIDN.' ? 'selected' : '' }}>NIDN.</option>
                                        <option value="NUPTK." {{ ($ttdConfig['id_label'] ?? '') == 'NUPTK.' ? 'selected' : '' }}>NUPTK.</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label class="req">Nomor NIDK / NIDN / NUPTK</label>
                                    <input type="text" name="ttd_id_nomor" id="set_ttd_id_nomor" class="form-control form-control-sm" value="{{ $ttdConfig['id_nomor'] ?? '' }}" placeholder="Contoh: 9940011879" required>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="icofont icofont-save"></i> Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 7: Rekap Jumlah Bimbingan & Menguji per Dosen -->
    <div class="modal fade" id="modal_rekap_dosen" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document" style="max-width: 900px;">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="icofont icofont-chart-bar-graph text-danger"></i> Rekap Beban Bimbingan &amp; Pengujian per Dosen</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted m-b-10">
                        Menampilkan jumlah mahasiswa bimbingan (Pembimbing I &amp; II) dan pengujian (Penguji I &amp; II) yang telah di-plotting berdasarkan filter <strong>Program Studi</strong> &amp; <strong>Tahun Ajaran</strong> yang sedang aktif.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered table-hover" style="font-size: 9.5pt;">
                            <thead class="bg-grad-5 text-white">
                                <tr>
                                    <th width="30" class="text-center">#</th>
                                    <th>Nama Dosen</th>
                                    <th width="70" class="text-center">P1</th>
                                    <th width="70" class="text-center">P2</th>
                                    <th width="95" class="text-center">Total Bimb.</th>
                                    <th width="70" class="text-center">U1</th>
                                    <th width="70" class="text-center">U2</th>
                                    <th width="95" class="text-center">Total Uji</th>
                                    <th width="95" class="text-center">Total Beban</th>
                                </tr>
                            </thead>
                            <tbody id="tbody_rekap_dosen">
                                <tr><td colspan="9" class="text-center text-muted">Memuat data...</td></tr>
                            </tbody>
                            <tfoot id="tfoot_rekap_dosen" class="bg-light f-w-600"></tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal 4: Tambah Mahasiswa Skripsi / KTI / COC langsung oleh Admin / Kaprodi -->
    <div class="modal fade" id="modal_tambah_skripsi" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <form id="form_tambah_skripsi" action="{{ route('pro.skripsi.store-admin') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="icofont icofont-ui-add text-primary"></i> Tambah Mahasiswa Skripsi / KTI / COC</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="req">Cari Mahasiswa (Ketik NIM atau Nama minimal 3 huruf)</label>
                                    <select name="mhs_id" id="add_mhs_id" class="form-control form-control-sm" style="width: 100%;" required></select>
                                    <small id="add_info_jenjang" class="text-primary f-w-600"></small>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label>Judul Skripsi / KTI / COC (Opsional saat penetapan awal)</label>
                                    <textarea name="skripsi_judul" id="add_judul" rows="2" class="form-control" placeholder="Tuliskan judul jika sudah ada, atau kosongkan sementara..."></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label id="lbl_add_p1">Dosen Pembimbing I</label>
                                    <select name="skripsi_pembimbing1_id" id="add_p1" class="form-control form-control-sm">
                                        <option value="">-- Pilih Pembimbing --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6" id="wrap_add_p2">
                                <div class="form-group">
                                    <label>Dosen Pembimbing II (Khusus S1)</label>
                                    <select name="skripsi_pembimbing2_id" id="add_p2" class="form-control form-control-sm">
                                        <option value="">-- Pilih Pembimbing II --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dosen Penguji I (Opsional)</label>
                                    <select name="skripsi_penguji1_id" id="add_u1" class="form-control form-control-sm">
                                        <option value="">-- Pilih Penguji I --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Dosen Penguji II (Opsional)</label>
                                    <select name="skripsi_penguji2_id" id="add_u2" class="form-control form-control-sm">
                                        <option value="">-- Pilih Penguji II --</option>
                                        @foreach ($dosens as $ds)
                                            <option value="{{ $ds->ds_id }}">{{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Nomor SK (Opsional)</label>
                                    <input type="text" name="skripsi_no_sk" class="form-control form-control-sm" placeholder="Contoh: 034/UPIK/091096/X/2026">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Status Awal</label>
                                    <select name="skripsi_status" class="form-control form-control-sm">
                                        <option value="1">Disetujui / Proses Bimbingan</option>
                                        <option value="3">Seminar Proposal</option>
                                        <option value="4">Seminar Hasil</option>
                                        <option value="5">Sidang Akhir</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="icofont icofont-save"></i> Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- Modal 5: Pilih Tahun Ajaran untuk Tarik Mahasiswa dari KRS -->
    <div class="modal fade" id="modal_sync_krs" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="icofont icofont-refresh text-warning"></i> Tarik Mahasiswa dari KRS (Skripsi / KTI / COC)</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Sistem akan menarik mahasiswa <strong>berstatus Aktif</strong> yang mengambil mata kuliah <strong>Skripsi / Proposal Skripsi / Laporan Tugas Akhir (KTI) / Continuity Of Care (COC)</strong> pada Tahun Ajaran yang dipilih.
                    </p>
                    <div class="form-group">
                        <label class="req">Pilih Tahun Ajaran KRS</label>
                        <select id="sync_krs_ta_id" class="form-control form-control-sm">
                            @foreach ($tas as $taItem)
                                <option value="{{ $taItem->ta_id }}">{{ $taItem->ta_kode }}{{ $taItem->ta_status == 1 ? ' (Aktif)' : '' }}</option>
                            @endforeach
                            <option value="all">-- Semua Tahun Ajaran (Hanya Mahasiswa Aktif) --</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Batal</button>
                    <button type="button" onclick="syncMahasiswaKrs()" class="btn btn-sm btn-warning"><i class="icofont icofont-refresh"></i> Tarik Sekarang</button>
                </div>
            </div>
        </div>
    </div>
@endsection
@include('_lib.datatable')
@include('_lib.select2')
@section('script')
    <script type="text/javascript">
        $('#mn-adm-skripsi').addClass('active');
        $('#mn7').addClass('active pcoded-trigger');

        const jurMap = @json($jurusan->keyBy('jur_id'));

        $(document).ready(function() {
            initSkripsiTable();
            initCariMahasiswaSkripsi();

            // Portal dropdown ke <body> agar tidak pernah terpotong oleh overflow tabel pada baris mana pun (baris 1 s/d baris terakhir)
            $(document).on('show.bs.dropdown', '#tbl_skripsi .dropdown', function(e) {
                let $dropdown = $(this);
                let $menu = $dropdown.find('.dropdown-menu');
                let $btn = $dropdown.find('.dropdown-toggle');
                if (!$menu.length) return;

                $dropdown.data('detached-menu', $menu);
                $('body').append($menu.addClass('dropdown-menu-portal').detach());

                setTimeout(function() {
                    let rect = $btn[0].getBoundingClientRect();
                    let menuH = $menu.outerHeight();
                    let menuW = $menu.outerWidth();
                    let winH = window.innerHeight;
                    let winW = window.innerWidth;

                    let topPos = rect.bottom + 4;
                    if (topPos + menuH > winH - 10) {
                        topPos = Math.max(10, rect.top - menuH - 4);
                    }
                    let leftPos = rect.right - menuW;
                    if (leftPos < 10) leftPos = 10;
                    if (leftPos + menuW > winW - 10) leftPos = winW - menuW - 10;

                    $menu.css({
                        top: topPos + 'px',
                        left: leftPos + 'px',
                        right: 'auto',
                        bottom: 'auto',
                        transform: 'none'
                    });
                }, 0);
            });

            $(document).on('hide.bs.dropdown', '#tbl_skripsi .dropdown', function() {
                let $dropdown = $(this);
                let $menu = $dropdown.data('detached-menu');
                if ($menu && $menu.length) {
                    $menu.removeClass('dropdown-menu-portal').removeAttr('style');
                    $dropdown.append($menu.detach());
                    $dropdown.removeData('detached-menu');
                }
            });

            $(window).on('scroll resize', function() {
                $('#tbl_skripsi .dropdown.show .dropdown-toggle').dropdown('hide');
            });
        });

        function initCariMahasiswaSkripsi() {
            $('#add_mhs_id').select2({
                dropdownParent: $('#modal_tambah_skripsi'),
                placeholder: 'Ketik NIM atau Nama Mahasiswa...',
                minimumInputLength: 3,
                ajax: {
                    url: "{{ route('pro.mahasiswa.cari') }}/{{ $kaprodiJurId ?? 'all' }}",
                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        return {
                            results: $.map(data, function(item) {
                                return {
                                    text: item.mhs_nim + ' - ' + item.mhs_nama + ' (' + item.mhs_angkatan + ')',
                                    id: item.mhs_id,
                                    jur_id: item.mhs_jur_id
                                };
                            })
                        };
                    },
                    cache: true
                }
            }).on('select2:select', function(e) {
                let d = e.params.data;
                let jur = jurMap[d.jur_id];
                let jenjang = jur ? (jur.jur_jenjang || 'S1').toUpperCase() : 'S1';
                if (jenjang === 'D3' || jenjang === 'DIII') {
                    $('#add_info_jenjang').text('Prodi D3 ' + (jur ? jur.jur_nama : '') + ' → Otomatis: Laporan Tugas Akhir (KTI) [1 Pembimbing & 2 Penguji]');
                    $('#lbl_add_p1').text('Dosen Pembimbing');
                    $('#wrap_add_p2').hide();
                    $('#add_p2').val('');
                } else if (jenjang.indexOf('PROFESI') !== -1) {
                    $('#add_info_jenjang').text('Prodi Profesi ' + (jur ? jur.jur_nama : '') + ' → Otomatis: Continuity Of Care (COC) [1 Pembimbing & 2 Penguji]');
                    $('#lbl_add_p1').text('Dosen Pembimbing');
                    $('#wrap_add_p2').hide();
                    $('#add_p2').val('');
                } else {
                    $('#add_info_jenjang').text('Prodi S1 ' + (jur ? jur.jur_nama : '') + ' → Otomatis: Skripsi [2 Pembimbing & 2 Penguji]');
                    $('#lbl_add_p1').text('Dosen Pembimbing I');
                    $('#wrap_add_p2').show();
                }
            });
        }

        function openModalTambah() {
            $('#form_tambah_skripsi').trigger('reset');
            $('#add_mhs_id').val(null).trigger('change');
            $('#add_info_jenjang').text('');
            $('#wrap_add_p2').show();
            $('#modal_tambah_skripsi').modal('show');
        }

        $('#form_tambah_skripsi').on('submit', async function(e) {
            e.preventDefault();
            let res = await sendAjax($(this).attr('action'), $(this).serialize());
            if (res.status) {
                $('#modal_tambah_skripsi').modal('hide');
                reloadSkripsiTable();
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        });

        function initSkripsiTable() {
            $('#tbl_skripsi').DataTable({
                ordering: false,
                responsive: false,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('data.skripsi') }}",
                    data: function(d) {
                        d.jur_id = $('#filter_jur').val() || 'all';
                        d.ta_id = $('#filter_ta').val() || 'all';
                        d.status = $('#filter_status').val() || 'all';
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false },
                    { data: 'mhs_info', name: 'mhs_info' },
                    { data: 'judul_info', name: 'judul_info' },
                    { data: 'pembimbing_info', name: 'pembimbing_info', searchable: false },
                    { data: 'jadwal_nilai', name: 'jadwal_nilai', searchable: false },
                    { data: 'status_html', name: 'status_html', className: 'text-center', searchable: false },
                    { data: 'menu', name: 'menu', className: 'text-center', searchable: false, orderable: false }
                ]
            });
        }

        function reloadSkripsiTable() {
            $('#tbl_skripsi').DataTable().ajax.reload();
        }

        function openModalSkKolektif(tipe) {
            $('#sk_kol_tipe').val(tipe);
            $('#sk_kol_title').text(tipe === 'penguji' ? 'Cetak SK Penguji (Kolektif Per Prodi)' : 'Cetak SK Pembimbing (Kolektif Per Prodi)');
            $('#modal_sk_kolektif').modal('show');
        }

        function openModalTtdSk() {
            $('#modal_ttd_sk').modal('show');
        }

        function downloadExcelSkripsi() {
            let jurId = $('#filter_jur').val() || 'all';
            let taId = $('#filter_ta').val() || 'all';
            let status = $('#filter_status').val() || 'all';
            let url = "{{ route('pro.skripsi.export-excel') }}?jur_id=" + encodeURIComponent(jurId)
                + "&ta_id=" + encodeURIComponent(taId)
                + "&status=" + encodeURIComponent(status);
            window.location.href = url;
        }

        async function openModalRekapDosen() {
            $('#modal_rekap_dosen').modal('show');
            $('#tbody_rekap_dosen').html('<tr><td colspan="9" class="text-center text-muted">Memuat rekap beban dosen...</td></tr>');
            $('#tfoot_rekap_dosen').html('');

            let jurId = $('#filter_jur').val() || 'all';
            let taId = $('#filter_ta').val() || 'all';
            let res = await sendAjax("{{ route('pro.skripsi.rekap-dosen') }}", { jur_id: jurId, ta_id: taId }, 'GET');

            if (res.status && res.data && res.data.length > 0) {
                let html = '';
                let sumP1 = 0, sumP2 = 0, sumBimb = 0, sumU1 = 0, sumU2 = 0, sumUji = 0, sumAll = 0;
                res.data.forEach((d, idx) => {
                    sumP1 += d.p1; sumP2 += d.p2; sumBimb += d.total_bimb;
                    sumU1 += d.u1; sumU2 += d.u2; sumUji += d.total_uji; sumAll += d.total_semua;
                    html += `<tr>
                        <td class="text-center">${idx + 1}</td>
                        <td><strong>${d.ds_nama}</strong><br><small class="text-muted">${d.ds_nip} &bull; ${d.prodi}</small></td>
                        <td class="text-center">${d.p1}</td>
                        <td class="text-center">${d.p2}</td>
                        <td class="text-center"><span class="badge badge-primary">${d.total_bimb}</span></td>
                        <td class="text-center">${d.u1}</td>
                        <td class="text-center">${d.u2}</td>
                        <td class="text-center"><span class="badge badge-warning">${d.total_uji}</span></td>
                        <td class="text-center"><span class="badge badge-success">${d.total_semua}</span></td>
                    </tr>`;
                });
                $('#tbody_rekap_dosen').html(html);
                $('#tfoot_rekap_dosen').html(`<tr>
                    <td colspan="2" class="text-right">TOTAL KESELURUHAN (${res.data.length} Dosen)</td>
                    <td class="text-center">${sumP1}</td>
                    <td class="text-center">${sumP2}</td>
                    <td class="text-center">${sumBimb}</td>
                    <td class="text-center">${sumU1}</td>
                    <td class="text-center">${sumU2}</td>
                    <td class="text-center">${sumUji}</td>
                    <td class="text-center">${sumAll}</td>
                </tr>`);
            } else {
                $('#tbody_rekap_dosen').html('<tr><td colspan="9" class="text-center text-muted">Belum ada dosen yang di-plotting pada filter ini.</td></tr>');
            }
        }

        $('#form_ttd_sk').on('submit', async function(e) {
            e.preventDefault();
            let res = await sendAjax($(this).attr('action'), $(this).serialize());
            if (res.status) {
                if (res.data) {
                    $('#kol_ttd_jabatan').val(res.data.jabatan);
                    $('#kol_ttd_nama').val(res.data.nama);
                    $('#kol_ttd_id_label').val(res.data.id_label);
                    $('#kol_ttd_id_nomor').val(res.data.id_nomor);
                }
                $('#modal_ttd_sk').modal('hide');
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        });

        function openModalSyncKrs() {
            $('#modal_sync_krs').modal('show');
        }

        async function syncMahasiswaKrs() {
            let jurId = $('#filter_jur').val() || 'all';
            let taId = $('#sync_krs_ta_id').val() || 'all';
            let res = await sendAjax("{{ route('pro.skripsi.sync-krs') }}", { jur_id: jurId, ta_id: taId });
            $('#modal_sync_krs').modal('hide');
            if (res.status) {
                if (taId !== 'all') {
                    $('#filter_ta').val(taId);
                }
                reloadSkripsiTable();
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        }

        async function initVerifikasi(id) {
            let res = await sendAjax("{{ route('pro.skripsi.get') }}/" + id, {}, 'GET');
            if (res.status) {
                let d = res.data;
                let cfg = d.ta_config || { punya_pembimbing2: true, label_pembimbing1: 'Pembimbing I', jenis_nama: 'Skripsi' };
                $('#ver_skripsi_id').val(d.skripsi_id);
                $('#ver_mhs_info').val(d.mahasiswa.mhs_nim + ' - ' + d.mahasiswa.mhs_nama + ' [' + cfg.jenis_nama + ']');
                $('#ver_status').val(d.skripsi_status == 0 ? 1 : d.skripsi_status);
                $('#ver_judul').val(d.skripsi_judul);
                $('#ver_abstrak').val(d.skripsi_abstrak || '-');
                $('#ver_p1').val(d.skripsi_pembimbing1_id || '');
                $('#ver_p2').val(d.skripsi_pembimbing2_id || '');
                $('#lbl_ver_p1').text('Dosen ' + cfg.label_pembimbing1);
                if (cfg.punya_pembimbing2) {
                    $('#wrap_ver_p2').show();
                } else {
                    $('#wrap_ver_p2').hide();
                    $('#ver_p2').val('');
                }
                $('#ver_no_sk').val(d.skripsi_no_sk || '');
                $('#ver_catatan').val(d.skripsi_catatan_kaprodi || '');
                $('#modal_verifikasi').modal('show');
            }
        }

        async function initJadwalNilai(id) {
            let res = await sendAjax("{{ route('pro.skripsi.get') }}/" + id, {}, 'GET');
            if (res.status) {
                let d = res.data;
                let cfg = d.ta_config || { punya_pembimbing2: true, label_pembimbing1: 'Pembimbing I' };
                $('#jdw_skripsi_id').val(d.skripsi_id);
                let tahapClean = (d.skripsi_sidang_tahap || '').replace('Pengajuan ', '');
                $('#jdw_tahap').val(tahapClean || 'Seminar Proposal');
                $('#jdw_status').val(d.skripsi_status >= 3 ? d.skripsi_status : 3);
                $('#jdw_tgl').val(d.skripsi_sidang_tgl || '');
                $('#jdw_jam').val(d.skripsi_sidang_jam || '');
                $('#jdw_ruang').val(d.skripsi_sidang_ruang || '');
                $('#jdw_u1').val(d.skripsi_penguji1_id || '');
                $('#jdw_u2').val(d.skripsi_penguji2_id || '');
                $('#jdw_np1').val(d.skripsi_nilai_p1 || '');
                $('#jdw_np2').val(d.skripsi_nilai_p2 || '');
                $('#lbl_jdw_np1').text('Nilai ' + cfg.label_pembimbing1);
                if (cfg.punya_pembimbing2) {
                    $('#wrap_jdw_np2').show();
                } else {
                    $('#wrap_jdw_np2').hide();
                    $('#jdw_np2').val('');
                }
                $('#jdw_nu1').val(d.skripsi_nilai_u1 || '');
                $('#jdw_nu2').val(d.skripsi_nilai_u2 || '');
                toggleNilaiInputs();
                $('#modal_jadwal').modal('show');
            }
        }

        function toggleNilaiInputs() {
            let tahap = $('#jdw_tahap').val();
            let status = $('#jdw_status').val();
            let canInputNilai = (tahap === 'Sidang Akhir' && String(status) === '5');

            $('.input-nilai-sidang').prop('disabled', !canInputNilai);
            if (canInputNilai) {
                $('#badge_nilai_lock').removeClass('badge-default').addClass('badge-success').text('Aktif');
                $('#hint_nilai_lock').html('<i class="icofont icofont-check-circled text-success"></i> Input nilai aktif. Silakan masukkan nilai Pembimbing &amp; Penguji (0 - 100).');
            } else {
                $('#badge_nilai_lock').removeClass('badge-success').addClass('badge-default').text('Nonaktif');
                $('#hint_nilai_lock').html('<i class="icofont icofont-lock"></i> Input nilai hanya aktif apabila <strong>Tahap Ujian = Sidang Akhir / Komprehensif</strong> dan <strong>Update Status Skripsi = Sidang Akhir</strong>.');
            }
        }

        $('#jdw_tahap, #jdw_status').on('change', toggleNilaiInputs);

        $('#form_verifikasi').on('submit', async function(e) {
            e.preventDefault();
            let res = await sendAjax($(this).attr('action'), $(this).serialize());
            if (res.status) {
                $('#modal_verifikasi').modal('hide');
                reloadSkripsiTable();
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        });

        $('#form_jadwal').on('submit', async function(e) {
            e.preventDefault();
            let res = await sendAjax($(this).attr('action'), $(this).serialize());
            if (res.status) {
                $('#modal_jadwal').modal('hide');
                reloadSkripsiTable();
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        });

        async function deleteSkripsi(id) {
            let res = await sendAjax("{{ route('pro.skripsi.delete') }}", { id: id });
            if (res.status) {
                reloadSkripsiTable();
                alertSuccess(res.msg);
            } else {
                alertError(res.msg);
            }
        }
    </script>
@endsection
