@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Audit Log Aktivitas')
@section('body')
    <div class="page-wrapper">
        <!-- Page-header start -->
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Audit Log (Riwayat Aktivitas Sistem)</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item">
                                <a href="{{ route('admin') }}"> <i class="feather icon-home"></i> </a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Audit Log</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page-header end -->

        <div class="page-body">
            <div class="row">
                <div class="col-sm-12">
                    <div class="card border-left-1">
                        <div class="card-header">
                            <h5><i class="icofont icofont-history text-primary"></i> Riwayat Aktivitas Admin, Dosen & Mahasiswa</h5>
                            <hr>
                            <div class="card-header-right">
                                <ul class="list-unstyled card-option">
                                    <li><i class="feather icon-maximize full-card"></i></li>
                                    <li><i class="feather icon-minus minimize-card"></i></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-block">
                            <div class="row m-b-15">
                                <div class="col-md-4">
                                    <label class="f-w-600">Filter Peran Pelaku</label>
                                    <select id="filter_role" class="form-control form-control-sm" onchange="reloadAuditTable()">
                                        <option value="all">-- Semua Peran --</option>
                                        <option value="admin_all">Admin & Admin Keuangan</option>
                                        <option value="dosen_all">Dosen & Kaprodi</option>
                                        <option value="mahasiswa">Mahasiswa</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="f-w-600">Filter Kategori Aktivitas</label>
                                    <select id="filter_kategori" class="form-control form-control-sm" onchange="reloadAuditTable()">
                                        <option value="all">-- Semua Kategori --</option>
                                        <option value="PENILAIAN">Penilaian Mahasiswa</option>
                                        <option value="KEUANGAN_UKT">Validasi & Pembayaran UKT</option>
                                        <option value="KEAMANAN_AKUN">Reset & Perubahan Password</option>
                                        <option value="DATA_MAHASISWA">Manajemen Data Mahasiswa</option>
                                        <option value="DATA_DOSEN">Manajemen Data Dosen</option>
                                        <option value="PENGATURAN_AKADEMIK">Tahun Ajaran & Jadwal Penilaian</option>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="button" onclick="reloadAuditTable()" class="btn btn-sm btn-primary m-t-5">
                                        <i class="icofont icofont-refresh"></i> Segarkan Log
                                    </button>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12" style="overflow: auto">
                                    <table id="tbl_audit" class="table table-hover table-striped" style="font-size: 9.5pt; width: 100%">
                                        <thead class="bg-grad-5 text-white">
                                            <tr>
                                                <th width="25">#</th>
                                                <th width="135">Waktu</th>
                                                <th width="180">Pelaku</th>
                                                <th width="150">Aksi / Kategori</th>
                                                <th width="180">Target / Objek</th>
                                                <th>Rincian Perubahan</th>
                                                <th width="100">IP Address</th>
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
    </div>
@endsection
@include('_lib.datatable')
@section('script')
    <script type="text/javascript">
        $('#mn-audit').addClass('active');

        $(document).ready(function() {
            initAuditTable();
        });

        function initAuditTable() {
            $('#tbl_audit').DataTable({
                ordering: false,
                responsive: false,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('data.audit-log') }}",
                    data: function(d) {
                        d.role = $('#filter_role').val();
                        d.kategori = $('#filter_kategori').val();
                    }
                },
                columns: [
                    { data: 'DT_RowIndex', name: 'DT_RowIndex', searchable: false, orderable: false },
                    { data: 'waktu', name: 'created_at' },
                    { data: 'pelaku', name: 'log_user_nama' },
                    { data: 'aksi_badge', name: 'log_aksi', className: 'text-center' },
                    { data: 'log_target', name: 'log_target' },
                    { data: 'log_deskripsi', name: 'log_deskripsi' },
                    { data: 'info_ip', name: 'log_ip', className: 'text-center' }
                ]
            });
        }

        function reloadAuditTable() {
            $('#tbl_audit').DataTable().ajax.reload();
        }
    </script>
@endsection
