@extends('_layouts.app')
@section('css')
    <style>
        .komponen_aktif {
            display: none;
        }
    </style>
@endsection
@section('pageName', 'Kartu Rencana Studi')
@section('body')
    <div class="page-wrapper">
        <!-- Page-header start -->
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Kartu Rencana Studi</h4>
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
                            <li class="breadcrumb-item"><a href="#!">KRS</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page-header end -->

        <div class="page-body">
            @if (!($isBiodataComplete ?? true))
                <div class="row">
                    <div class="col-md-12">
                        <div class="alert alert-danger icons-alert m-b-15" style="border-left: 5px solid #eb3422;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-lock"></i> Pengisian KRS Terkunci Sementara — Biodata Wajib (*) Belum Lengkap!</strong>
                            </p>
                            <p class="m-b-5">
                                Anda wajib melengkapi seluruh kolom bertanda bintang (<strong>*</strong>) pada menu <strong>Data Diri</strong> terlebih dahulu sebelum dapat mengisi Kartu Rencana Studi (KRS):
                            </p>
                            <ul class="m-b-10 pl-3" style="font-size: 9.5pt;">
                                @foreach ($missingBiodataByTab ?? [] as $tabTitle => $tabFields)
                                    <li><strong>Tab {{ $tabTitle }}:</strong> {{ implode(', ', $tabFields) }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('student.data-diri') }}" class="btn btn-sm btn-danger btn-square">
                                <i class="icofont icofont-ui-user"></i> Lengkapi Biodata Sekarang
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            @if (isset($taAktif) && $taAktif && $taAktif->ta_status == 1 && isset($uktTaAktif) && $uktTaAktif && $uktTaAktif->byr_status == 1)
                <div class="row">
                    <div class="col-md-12">
                        @if (($totSksTaAktif ?? 0) <= 0)
                            <div class="alert alert-success icons-alert m-b-15" style="border-left: 5px solid #2ed8b6;">
                                <p class="m-b-0">
                                    <strong><i class="icofont icofont-verification-check"></i> Pembayaran SPP/UKT TA {{ $taAktif->ta_kode }} Telah Divalidasi!</strong>
                                    <span>Silakan pilih Tahun Ajaran <strong>{{ $taAktif->ta_kode }} (Aktif)</strong> di bawah lalu klik <strong>Submit</strong> untuk mengisi KRS (Batas maksimal: <strong>{{ $maxSks ?? 24 }} SKS</strong>).</span>
                                </p>
                            </div>
                        @else
                            <div class="alert alert-info icons-alert m-b-15" style="border-left: 5px solid #4099ff;">
                                <p class="m-b-0">
                                    <strong><i class="icofont icofont-info-circle"></i> Status KRS TA {{ $taAktif->ta_kode }}:</strong>
                                    <span>Pembayaran UKT Valid. Anda telah mengambil <strong>{{ $totSksTaAktif }} SKS</strong> dari batas maksimal <strong>{{ $maxSks ?? 24 }} SKS</strong>.</span>
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="row">
                <div class="col-md-5">
                    <div class="card bg-c-blue order-card">
                        <div class="card-block">
                            <h6>{{ $mhs->mhs_nama }}</h6>
                            <h2>{{ $mhs->mhs_nim }}</h2>
                            <p class="m-b-0"><i class="icofont icofont-briefcase-alt-2"></i> {{ $mhs->jurusan ? ($mhs->jurusan->jur_nama . ' (' . $mhs->jurusan->jur_jenjang . ')') : '-' }} &bull; Maks. {{ $maxSks ?? 24 }} SKS
                            </p>
                            <i class="card-icon feather icon-users"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card border-left-1">
                        <div class="card-body" style="min-height: 130px;">
                            <form action="#" id="form_ta">
                                <div class="form-group">
                                    <label for="">Tahun Ajaran</label>
                                    <div class="row">
                                        <div class="col-md-7 mb-2">
                                            <select class="form-control form-control-sm" name="pilih_ta" id="pilih_ta"
                                                required>
                                                <option value="">-- Pilih Tahun Ajaran --</option>
                                                @foreach ($tas as $ta)
                                                    <option
                                                        value="{{ $ta->ta_id . '-' . $ta->ta_kode . '-' . $ta->ta_status }}"
                                                        {{ (isset($taAktif) && $taAktif && $taAktif->ta_id == $ta->ta_id) ? 'selected' : '' }}>
                                                        {{ $ta->ta_kode }}{{ $ta->ta_status == 1 ? ' (Aktif - Pengisian Dibuka)' : '' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <span class="m-t-3"></span>
                                            <button type="submit" class="btn btn-sm btn-out btn-info btn-block"><i
                                                    class="ti-layout-grid2"></i> Submit</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 mb-3" id="col-btn-ukt" style="display: none;">
                    <a href="{{ route('student.ukt') }}" class="btn btn-warning btn-round"><i class="icofont icofont-clip-board"></i> Periksa Pembayaran SPP</a>
                </div>

                <div class="col-sm-12" id="card_krs" style="display: none">
                    <div class="card ">
                        <div class="card-header">
                            <h5>
                                <i class="icofont icofont-hat-alt text-primary"></i> Kartu Rencana Studi
                                <span>Tahun Ajaran <b class="ta_show">-</b></span>
                                <span class="text-primary">Semester <b id="sms_show">1</b></span>
                            </h5>
                            <hr>
                            <div class="card-header-right">
                                <ul class="list-unstyled card-option">
                                    <li><i class="feather icon-maximize full-card"></i>
                                    </li>
                                    <li><i class="feather icon-minus minimize-card"></i>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-block">
                            <div class="row mb-3" style="margin-top: -10px;">
                                <div class="col-md-6 mb-3">
                                    @if ($isBiodataComplete ?? true)
                                        <button type="button" onclick="addKrs()"
                                            class="btn btn-sm btn-success btn-outline-success btn-round komponen_aktif"><i
                                                class="icofont icofont-ui-add"></i> Tambah Mata Kuliah</button>
                                    @else
                                        <a href="{{ route('student.data-diri') }}"
                                            class="btn btn-sm btn-danger btn-round komponen_aktif"
                                            title="Lengkapi kolom berbintang (*) pada Data Diri terlebih dahulu">
                                            <i class="icofont icofont-lock"></i> Lengkapi Biodata (*) untuk Isi KRS
                                        </a>
                                    @endif

                                    <a href="#" target="_blank" id="btn-cetak-krs"
                                        class="btn btn-sm btn-warning btn-round"><i class="icofont icofont-file-pdf"></i>
                                        Cetak KRS</a>
                                </div>
                                <div class="col-md-6 mb-3 text-right">
                                    <button type="button" class="btn btn-sm btn-success btn-outline-success"><i
                                            class="icofont icofont-check-circled"></i> Terambil: <strong><span id="show-sks">0</span> / <span id="show-max-sks">{{ $maxSks ?? 24 }}</span> SKS</strong></button>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12" style="overflow: auto">
                                    <table id="tbl_krs" class="table table-hover" style="font-size: 10pt; width: 100%">
                                        <thead class="bg-grad-6">
                                            <tr>
                                                <th width="20">#</th>
                                                <th>Kode</th>
                                                <th>Mata Kuliah</th>
                                                <th>Dosen</th>
                                                <th>Ruangan</th>
                                                <th>Hari</th>
                                                <th>Jadwal</th>
                                                <th>SKS</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div class="modal fade" id="modal_add" tabindex="-1" role="dialog">
        <div class="modal-dialog " role="document" style="max-width: 95%;">
            <div class="modal-content border-top-1">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="icofont icofont-ui-add"></i> Tambah KRS (<span id="ta-nama"
                            style="text-transform: capitalize"></span>)</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="">
                    <div class="row">
                        <div class="col-md-12" style="overflow: auto">
                            <table id="tbl_matkul" class="table table-hover"
                                style="font-size: 9pt; width: 100% !important">
                                <thead class="bg-light">
                                    <tr>
                                        <th width="20">#</th>
                                        <th>Kode</th>
                                        <th>Mata Kuliah</th>
                                        <th>Semester</th>
                                        <th>Dosen</th>
                                        <th>Ruangan</th>
                                        <th>Jadwal</th>
                                        <th>SKS</th>
                                        <th></th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default waves-effect btn-round"
                        data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

@endsection
@include('_lib.datatable')
@section('script')
    <script type="text/javascript">
        $('#mn2').addClass('active');
        // $('#mn2').addClass('active pcoded-trigger');
        // $('#mn21').addClass('active');

        let localMhsJurusan = '{{ $mhs->mhs_jur_id }}';
        let localMhsId = '{{ $mhs->mhs_id }}';
        let localMhsSemester = '{{ $mhs->mhs_semester }}';
        let rawSemesterJson = @json($mhs->mhs_semester_data);
        let localMhsSemesterData = rawSemesterJson ? JSON.parse(rawSemesterJson) : {};
        let localSemesterPilih = '1';
        const isBiodataCompleteKrs = @json($isBiodataComplete ?? true);
        const missingBiodataKrs = @json($missingBiodataFlat ?? []);

        $.extend(true, $.fn.dataTable.defaults, configDataTable);

        $(document).ready(function() {
            // Biarkan sidebar tetap tampil normal tanpa hideSidebar() otomatis
        });

        $('#form_ta').on('submit', async function(e) {
            e.preventDefault();
            let mix_val = $('#pilih_ta').val();
            if (!mix_val) {
                return false;
            }
            setTahunAjaran(mix_val);
            setSemester();
            let cek = await refreshDataTa();

            if (cek == 0) {
                return false;
            }

            initTableKrs();
            $('#ta-nama').html(globalTaTipe + ' - Maks. ' + $('#show-max-sks').text() + ' SKS');
            showKrs();
        });

        async function refreshDataTa() {
            let res = await sendAjax("{{ route('data.get.mahasiswa.krs-detail') }}", {
                krs_semester: localSemesterPilih,
                krs_mhs_id: localMhsId,
                krs_ta_id: globalTaPilih,
                krs_ta_kode: globalTaKode
            }, 'GET');
            if (res.status) {
                $('#col-btn-ukt').fadeOut(300);
                $('#show-sks').html(res.data.totSks);
                if (res.data.maxSks) {
                    $('#show-max-sks').html(res.data.maxSks);
                }
                return 1;
            } else {
                $('#card_krs').hide();
                $('#col-btn-ukt').fadeIn(300);
                alertWarning(res.msg);
                return 0;
            }
        }

        function showKrs() {
            $('#card_krs').fadeOut(200);
            if (globalTaKunci == '0') {
                $('.komponen_aktif').hide();
            } else {
                $('.komponen_aktif').show();
                if (isBiodataCompleteKrs) {
                    initTableMatkul();
                }
            }
            let printUrl = "{{ route('print.krs') }}/" + localSemesterPilih + '-' + localMhsId + '-' + globalTaPilih;
            $('#btn-cetak-krs').attr('href', printUrl);
            $('#card_krs').fadeIn(300);
        }

        function addKrs() {
            if (!isBiodataCompleteKrs) {
                alertWarning("Anda wajib melengkapi seluruh kolom bertanda bintang (*) pada menu Data Diri terlebih dahulu sebelum mengisi KRS:\n• " + missingBiodataKrs.join("\n• "));
                return;
            }
            $('#modal_add').modal('show');
        }

        function setSemester() {
            localSemesterPilih = (localMhsSemesterData && localMhsSemesterData[globalTaKode])
                ? localMhsSemesterData[globalTaKode]
                : (localMhsSemester || '1');
            $('#sms_show').html(localSemesterPilih);
        }

        async function initTableKrs() {
            if ($.fn.DataTable.isDataTable('#tbl_krs')) {
                await $('#tbl_krs').DataTable().destroy();
            }
            $('#tbl_krs').DataTable({
                ordering: true,
                serverSide: false,
                responsive: false,
                processing: true,
                ajax: "{{ route('data.krs') }}/" + localSemesterPilih + '-' + localMhsId + '-' + globalTaPilih,
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        searchable: false
                    },
                    {
                        data: 'matkul.matkul_kode',
                        name: 'matkul.matkul_kode',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul.matkul_nama',
                        name: 'matkul.matkul_nama',
                        defaultContent: '-'
                    },
                    {
                        data: 'dosens',
                        name: 'dosens',
                        render: function(data) {
                            let ds = [];
                            if (Array.isArray(data)) {
                                ds = data;
                            } else if (typeof data === 'string' && data.trim() !== '') {
                                try { ds = JSON.parse(data); } catch (err) { ds = []; }
                            }
                            let show = '';
                            let index = 1;
                            ds.forEach(el => {
                                if (el) {
                                    show += `${index}. ${el.ds_nama}${el.ds_gelar ? ', ' + el.ds_gelar : ''} <br>`;
                                    index++;
                                }
                            });
                            return show || '-';
                        }
                    },
                    {
                        data: 'ruang_nama',
                        name: 'ruang_nama',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul.matkul_hari',
                        name: 'matkul.matkul_hari',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul.matkul_jadwal',
                        name: 'matkul.matkul_jadwal',
                        className: 'text-center',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul.matkul_sks',
                        name: 'matkul.matkul_sks',
                        className: 'text-center',
                        defaultContent: '0'
                    },
                    {
                        data: 'menu',
                        name: 'menu',
                        searchable: false,
                        className: 'text-center',
                        orderable: false
                    },
                ]
            });
        }

        async function initTableMatkul() {
            if ($.fn.DataTable.isDataTable('#tbl_matkul')) {
                await $('#tbl_matkul').DataTable().destroy();
            }
            $('#tbl_matkul').DataTable({
                ordering: true,
                responsive: false,
                processing: true,
                serverSide: false,
                ajax: "{{ route('data.matkul') }}/" + globalTaTipe + "-" + localMhsJurusan + "?ta_id=" + encodeURIComponent(globalTaPilih),
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        searchable: false
                    },
                    {
                        data: 'matkul_kode',
                        name: 'matkul_kode',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul_nama',
                        name: 'matkul_nama',
                        defaultContent: '-'
                    },
                    {
                        data: 'matkul_semester',
                        name: 'matkul_semester',
                        className: 'text-center',
                        defaultContent: '-'
                    },
                    {
                        data: 'dosens',
                        name: 'dosens',
                        render: function(data) {
                            let show = '';
                            let index = 1;
                            if (Array.isArray(data) && data.length > 0) {
                                data.forEach(el => {
                                    if (el) {
                                        show += `${index}. ${el.ds_nama}${el.ds_gelar ? ', ' + el.ds_gelar : ''} <br>`;
                                        index++;
                                    }
                                });
                            }
                            return show || '-';
                        }
                    },
                    {
                        data: 'ruang_nama',
                        name: 'ruang_nama',
                        defaultContent: '-'
                    },
                    {
                        data: 'jadwal',
                        name: 'jadwal',
                        className: 'text-center'
                    },
                    {
                        data: 'matkul_sks',
                        name: 'matkul_sks',
                        className: 'text-center'
                    },
                    {
                        data: 'menu',
                        name: 'menu',
                        searchable: false,
                        className: 'text-center',
                        orderable: false
                    },
                ]
            });
        }

        async function ambilKuliah(matkul) {
            let res = await sendAjax("{{ route('student.krs.create') }}", {
                krs_matkul_id: matkul,
                krs_ta_id: globalTaPilih,
                krs_semester: localSemesterPilih
            });
            if (res.status) {
                refreshDataTa();
                $('#tbl_krs').DataTable().ajax.reload();
                if ($.fn.DataTable.isDataTable('#tbl_matkul')) {
                    $('#tbl_matkul').DataTable().ajax.reload(null, false);
                }
                $('#modal_add').modal('hide');
                alertSuccess(res.msg);
            } else {
                $('#modal_add').modal('hide');
                alertWarning(res.msg);
            }
        }

        async function deleteKrs(krs_id) {
            let res = await sendAjax("{{ route('student.krs.delete') }}", {
                id: krs_id
            });
            if (res.status) {
                refreshDataTa();
                $('#tbl_krs').DataTable().ajax.reload();
                if ($.fn.DataTable.isDataTable('#tbl_matkul')) {
                    $('#tbl_matkul').DataTable().ajax.reload(null, false);
                }
                alertSuccess(res.msg);
            } else {
                alertWarning(res.msg);
            }
        }
    </script>
@endsection
