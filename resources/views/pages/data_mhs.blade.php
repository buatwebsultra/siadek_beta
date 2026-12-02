@php
    $guard = Auth::getDefaultDriver();
    $action = route('student.data-diri.update');
    $actionFoto = route('student.data-diri.set-foto');
    $mn = '#mn4';
    if ($guard == 'admin') {
        $action = route('admin.mahasiswa.update');
        $actionFoto = route('admin.mahasiswa.set-foto');
        $mn = '#mn5';
    }

    if (@$isKaprodi) {
        $mn = '';
        $pageName = 'Detail Mahasiswa';
        $action = route('admin.mahasiswa.update');
        $actionFoto = route('admin.mahasiswa.set-foto');
    }

    $missingByTab = $mhs->getMissingRequiredFieldsByTab();
    $missingFlat = $mhs->getMissingRequiredFieldsFlat();
    $isBiodataComplete = empty($missingFlat);
    $cntTab1 = isset($missingByTab['Data Mahasiswa']) ? count($missingByTab['Data Mahasiswa']) : 0;
    $cntTab2 = isset($missingByTab['Alamat']) ? count($missingByTab['Alamat']) : 0;
    $cntTab3 = isset($missingByTab['Orang Tua']) ? count($missingByTab['Orang Tua']) : 0;
    $cleanInputVal = function ($val) {
        $t = trim((string) $val);
        return in_array($t, ['-', '_'], true) ? '' : $t;
    };
    $cleanNumVal = function ($val) {
        $t = preg_replace('/[^\d]/', '', (string) $val);
        return $t;
    };
@endphp
@extends('_layouts.app')
@section('css')
@endsection
@section('pageName', 'Detail Mahasiswa')
@section('body')
    <div class="page-wrapper">
        <!-- Page-header start -->
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Detail Mahasiswa</h4>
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
                            <li class="breadcrumb-item"><a href="#!">Mahasiswa</a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Detail</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page-header end -->

        <div class="page-body">
            <div class="row">
                @if ($guard == 'admin')
                    <div class="col-md-12 mb-3">
                        <a href="{{ route('admin.mahasiswa') }}" class="btn btn-sm btn-warning"> <i
                                class="icofont icofont-hand-drawn-left"></i> Kembali</a>
                    </div>
                @endif
                @if (@$isKaprodi)
                    <div class="col-md-12 mb-3">
                        <a href="{{ route('lead.mahasiswa') }}" class="btn btn-sm btn-warning"> <i
                                class="icofont icofont-hand-drawn-left"></i> Kembali</a>
                    </div>
                @endif

                @if (!$isBiodataComplete)
                    <div class="col-md-12">
                        <div class="alert alert-danger icons-alert m-b-15" style="border-left: 5px solid #eb3422;">
                            <p class="m-b-5">
                                <strong><i class="icofont icofont-warning-alt"></i> Data Wajib Bertanda Bintang (*) Belum Lengkap ({{ count($missingFlat) }} Kolom)!</strong>
                            </p>
                            <ul class="m-b-5 pl-3" style="font-size: 9.5pt;">
                                @foreach ($missingByTab as $tabTitle => $tabFields)
                                    <li><strong>Tab {{ $tabTitle }}:</strong> {{ implode(', ', $tabFields) }}</li>
                                @endforeach
                            </ul>
                            @if ($guard == 'student')
                                <small>Silakan lengkapi seluruh kolom bertanda bintang (<strong>*</strong>) pada masing-masing tab lalu klik <strong>Simpan</strong> sebelum menyetujui pernyataan dan mengunci biodata.</small>
                            @else
                                <small>Mahasiswa <strong>{{ $mhs->mhs_nama }} ({{ $mhs->mhs_nim }})</strong> masih memiliki kolom wajib bertanda bintang (<strong>*</strong>) yang belum dilengkapi.</small>
                            @endif
                        </div>
                    </div>
                @elseif ($mhs->mhs_kunci_data == 0 && $guard == 'student')
                    <div class="col-md-12">
                        <div class="card m-b-20" style="border: 1px solid #2ed8b6; border-left: 5px solid #2ed8b6; background-color: #f7fffd;">
                            <div class="card-block p-20">
                                <h6 class="f-w-600 text-success m-b-10">
                                    <i class="icofont icofont-law-document"></i> Pernyataan Kebenaran Data Mahasiswa (Seluruh Kolom Wajib * Telah Lengkap)
                                </h6>
                                <div class="p-15 m-b-15" style="background: #ffffff; border: 1px solid #d9f2ec; border-radius: 6px; font-size: 10pt; line-height: 1.65; color: #222; text-align: justify;">
                                    &ldquo;Saya menyatakan dengan sesungguhnya bahwa seluruh data pribadi, data orang tua/wali, serta dokumen pendukung yang saya isikan pada SIADEK adalah benar, sah, dan sesuai dengan dokumen resmi (KTP, KK, dan Ijazah). Apabila di kemudian hari ditemukan kesalahan penulisan atau ketidakbenaran data yang berdampak pada pelaporan PDDikti maupun penerbitan ijazah, saya bersedia menanggung segala risiko dan konsekuensi akademik yang timbul.&rdquo;
                                </div>
                                <form id="form-kunci-data" method="POST" action="{{ route('student.kunci.data-diri') }}">
                                    @csrf
                                    <input type="hidden" name="mhs_id" value="{{ $mhs->mhs_id }}">
                                    <div class="form-check m-b-15">
                                        <label class="form-check-label pointer" style="font-size: 9.8pt; font-weight: 600; color: #333;">
                                            <input type="checkbox" class="form-check-input" name="setuju_pernyataan" id="chk_setuju_pernyataan" value="1" onchange="syncCheckboxPernyataan(this.checked)">
                                            Saya telah memeriksa kembali seluruh isian data di bawah serta menyetujui pernyataan kebenaran data di atas secara sadar.
                                        </label>
                                    </div>
                                    <button type="button" id="btn_submit_pernyataan" onclick="initKunci()" class="btn btn-sm btn-success btn-square">
                                        <i class="icofont icofont-ui-lock"></i> Setujui Pernyataan &amp; Kunci Biodata
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @elseif ($mhs->mhs_kunci_data == 1)
                    <div class="col-md-12">
                        <div class="card m-b-20" style="border: 1px solid #4099ff; border-left: 5px solid #4099ff; background-color: #f5faff;">
                            <div class="card-block p-15">
                                <h6 class="f-w-600 text-primary m-b-10">
                                    <i class="icofont icofont-verification-check"></i> Pernyataan Kebenaran Data Telah Disetujui &amp; Biodata Terkunci
                                    @if (!empty($mhs->mhs_pernyataan_at))
                                        <small class="text-muted ml-2">({{ date('d-m-Y H:i', strtotime($mhs->mhs_pernyataan_at)) }} WITA)</small>
                                    @endif
                                </h6>
                                <div class="p-10" style="background: #ffffff; border: 1px solid #dcebff; border-radius: 5px; font-size: 9.5pt; line-height: 1.55; color: #333; text-align: justify; font-style: italic;">
                                    &ldquo;Saya menyatakan dengan sesungguhnya bahwa seluruh data pribadi, data orang tua/wali, serta dokumen pendukung yang saya isikan pada SIADEK adalah benar, sah, dan sesuai dengan dokumen resmi (KTP, KK, dan Ijazah). Apabila di kemudian hari ditemukan kesalahan penulisan atau ketidakbenaran data yang berdampak pada pelaporan PDDikti maupun penerbitan ijazah, saya bersedia menanggung segala risiko dan konsekuensi akademik yang timbul.&rdquo;
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <div class="col-md-12">
                        <div class="alert alert-success icons-alert m-b-15" style="border-left: 5px solid #2ed8b6;">
                            <p class="m-b-0">
                                <strong><i class="icofont icofont-check-circled"></i> Data Wajib Lengkap!</strong>
                                <span>Seluruh kolom wajib bertanda bintang (*) telah terisi lengkap (mahasiswa belum menyetujui pernyataan &amp; mengunci biodata).</span>
                            </p>
                        </div>
                    </div>
                @endif

                <div class="col-sm-12">
                    <div class="card border-left-1">
                        <div class="card-block">
                            <div class="row">
                                <div class="col-lg-12">
                                    <ul class="nav nav-tabs  tabs" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" data-toggle="tab" href="#data1" role="tab"><i
                                                    class="icofont icofont-user-alt-5 text-primary"></i> Data Mahasiswa
                                                @if ($cntTab1 > 0)
                                                    <span class="badge badge-danger ml-1">{{ $cntTab1 }}</span>
                                                @else
                                                    <i class="icofont icofont-check-circled text-success ml-1"></i>
                                                @endif
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#alamat1" role="tab">
                                                Alamat
                                                @if ($cntTab2 > 0)
                                                    <span class="badge badge-danger ml-1">{{ $cntTab2 }}</span>
                                                @else
                                                    <i class="icofont icofont-check-circled text-success ml-1"></i>
                                                @endif
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-toggle="tab" href="#keluarga1" role="tab">
                                                Orang Tua
                                                @if ($cntTab3 > 0)
                                                    <span class="badge badge-danger ml-1">{{ $cntTab3 }}</span>
                                                @else
                                                    <i class="icofont icofont-check-circled text-success ml-1"></i>
                                                @endif
                                            </a>
                                        </li>
                                    </ul>
                                    <!-- Tab panes -->
                                    <div class="tab-content tabs card-block">
                                        <div class="tab-pane active" id="data1" role="tabpanel">
                                            <div class="row">
                                                <div class="col-md-3">
                                                    <div class="card user-card-full">
                                                        <div class="row m-l-0 m-r-0">
                                                            <div class="col-md-12 bg-c-lite-green user-profile">
                                                                <div class="card-block text-center text-white">
                                                                    <div class="m-b-25">
                                                                        <img src="{{ asset($mhs->mhs_foto) }}"
                                                                            class="" alt="Foto"
                                                                            style="width: 85%">
                                                                    </div>
                                                                    <h6 class="f-w-600">{{ $mhs->mhs_nama }}</h6>
                                                                    <p>NIM : {{ $mhs->mhs_nim }}</p>
                                                                    <p>
                                                                        <button type="button" onclick="initFoto()"
                                                                            class="btn btn-sm btn-mat btn-primary b-w-100">
                                                                            <i class="icofont icofont-ui-user"></i>
                                                                            Ganti Foto
                                                                        </button>
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-9">
                                                    <form action="{{ $action }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="update_tipe" value="1">
                                                        <div class="row">
                                                            <div class="col-md-12">
                                                                <div class="row form-group">
                                                                    <label for="" class="col-md-3">Jurusan /
                                                                        Prodi</label>
                                                                    <select class="form-control form-control-sm col-md-9"
                                                                        name="mhs_jur_id" id="mhs_jur_id" readonly>
                                                                        @if ($mhs->jurusan)
                                                                            <option value="{{ $mhs->jurusan->jur_id }}">🏦
                                                                                {{ $mhs->jurusan->jur_nama }}
                                                                                ({{ $mhs->jurusan->jur_jenjang }})</option>
                                                                        @else
                                                                            <option value="">Belum Ditetapkan</option>
                                                                        @endif
                                                                    </select>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for=""
                                                                        class="col-md-3">Pembimbing Akademik (PA)</label>
                                                                    <select class="form-control form-control-sm col-md-9"
                                                                        name="mhs_dosen_id" id="mhs_dosen_id" readonly>
                                                                        @if ($mhs->pembimbing)
                                                                            <option value="{{ $mhs->pembimbing->ds_id }}">
                                                                                {{ $mhs->pembimbing->ds_nama }}{{ $mhs->pembimbing->ds_gelar ? ', ' . $mhs->pembimbing->ds_gelar : '' }}
                                                                            </option>
                                                                        @else
                                                                            <option value="">Belum Ditetapkan</option>
                                                                        @endif
                                                                    </select>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">Tahun
                                                                        Masuk</label>
                                                                    <input type="text"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_angkatan" id="mhs_angkatan"
                                                                        value="{{ $mhs->mhs_angkatan }}" readonly>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">NIM</label>
                                                                    <input type="text" onchange="clearWhiteSpace(this)"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_nim" id="mhs_nim"
                                                                        value="{{ $mhs->mhs_nim }}" readonly>
                                                                </div>

                                                                <div class="row form-group">
                                                                    <label for=""
                                                                        class="req col-md-3">Nama</label>
                                                                    <input type="text"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_nama" id="mhs_nama"
                                                                        value="{{ $mhs->mhs_nama }}" required>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">Jenis
                                                                        Kelamin</label>
                                                                    <select class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_jk" id="mhs_jk" required>
                                                                        <option value="Laki-laki">Laki-laki</option>
                                                                        <option value="Perempuan">Perempuan</option>
                                                                    </select>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for=""
                                                                        class="req col-md-3">Agama</label>
                                                                    <select class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_agama" id="mhs_agama" required>
                                                                        <option value="">-- Pilih --</option>
                                                                        @foreach ($agama as $agm)
                                                                            <option value="{{ $agm->agm_nama }}">
                                                                                {{ $agm->agm_nama }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">Tanggal
                                                                        Lahir</label>
                                                                    <input type="date"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_tgl_lahir" id="mhs_tgl_lahir"
                                                                        value="{{ $mhs->mhs_tgl_lahir }}" required>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">Tempat
                                                                        Lahir</label>
                                                                    <input type="text"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_tmpt_lahir" id="mhs_tmpt_lahir"
                                                                        value="{{ $mhs->mhs_tmpt_lahir }}" required>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">No
                                                                        Telepon</label>
                                                                    <input type="text"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_tlp" id="mhs_tlp"
                                                                        value="{{ $mhs->mhs_tlp }}" required>
                                                                </div>
                                                                <div class="row form-group">
                                                                    <label for=""
                                                                        class="req col-md-3">Email</label>
                                                                    <input type="text"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_email" id="mhs_email"
                                                                        value="{{ $mhs->mhs_email }}" required>
                                                                </div>

                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">
                                                                        Jalur Pendaftaran
                                                                    </label>
                                                                    <select class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_jalur_daftar" id="mhs_jalur_daftar"
                                                                        required>
                                                                        <option value="">-- Pilih --</option>
                                                                        @foreach ($jalurDaftar as $key1 => $val1)
                                                                            <option value="{{ $val1 }}">{{ $val1 }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">
                                                                        Jenis Pendaftaran
                                                                    </label>
                                                                    <select class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_jenis_daftar" id="mhs_jenis_daftar"
                                                                        required>
                                                                        <option value="">-- Pilih --</option>
                                                                        @foreach ($jenisDaftar as $key2 => $val2)
                                                                            <option value="{{ $val2 }}">{{ $val2 }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">
                                                                        Jenis Pembiayaan
                                                                    </label>
                                                                    <select class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_jenis_biaya" id="mhs_jenis_biaya"
                                                                        required>
                                                                        <option value="">-- Pilih --</option>
                                                                        @foreach ($jenisPembiayaan as $key3 => $val3)
                                                                            <option value="{{ $val3 }}">{{ $val3 }}</option>
                                                                        @endforeach
                                                                    </select>
                                                                </div>

                                                                <div class="row form-group">
                                                                    <label for="" class="req col-md-3">
                                                                        Tanggal Masuk Kuliah
                                                                    </label>
                                                                    <input type="date"
                                                                        class="col-md-9 form-control form-control-sm"
                                                                        name="mhs_tgl_masuk" id="mhs_tgl_masuk"
                                                                        value="{{ $mhs->mhs_tgl_masuk }}" required>
                                                                </div>

                                                            </div>
                                                            <div class="col-md-12 text-right">
                                                                <hr>
                                                                <button type="submit"
                                                                    class="btn btn-out-dashed btn-success btn-square"> <i
                                                                        class="ti-save"></i> Simpan</button>
                                                            </div>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="tab-pane" id="alamat1" role="tabpanel">
                                            <form action="{{ $action }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="update_tipe" value="2">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <div class="row form-group">
                                                            <label for=""
                                                                class="col-md-3 req">Kewarganegaraan</label>
                                                            <select class="form-control form-control-sm col-md-9"
                                                                name="mhs_wn" id="mhs_wn" required>
                                                                <option value="">-- Pilih --</option>
                                                                <option value="Indonesia">Indonesia</option>
                                                                <option value="Asing">Asing</option>
                                                            </select>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">NIK</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_nik" id="mhs_nik"
                                                                value="{{ $cleanInputVal($mhs->mhs_nik) }}" required>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">NISN</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_nisn" id="mhs_nisn"
                                                                value="{{ $cleanInputVal($mhs->mhs_nisn) }}" required>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3">NPWP</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_npwp" id="mhs_npwp"
                                                                value="{{ $cleanInputVal($mhs->mhs_npwp) }}">
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Alamat</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_alamat" id="mhs_alamat"
                                                                value="{{ $cleanInputVal($mhs->mhs_alamat) }}" required>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3">Dusun</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_dusun" id="mhs_dusun"
                                                                value="{{ $cleanInputVal($mhs->mhs_dusun) }}">
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3">RT</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_rt" id="mhs_rt"
                                                                value="{{ $cleanInputVal($mhs->mhs_rt) }}">
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3">RW</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_rw" id="mhs_rw"
                                                                value="{{ $cleanInputVal($mhs->mhs_rw) }}">
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Kelurahan /
                                                                Desa</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_kelurahan" id="mhs_kelurahan"
                                                                value="{{ $cleanInputVal($mhs->mhs_kelurahan) }}" required>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Kecamatan</label>
                                                            <div class="col-md-9" style="padding: 0 !important">
                                                                <table style="width: 100%">
                                                                    <tr>
                                                                        <td>
                                                                            <select class="form-control"
                                                                                name="mhs_kecamatan" id="mhs_kecamatan" required>
                                                                                @if (!empty($mhs->mhs_kecamatan) && $mhs->kecamatan)
                                                                                    <option value="{{ $mhs->mhs_kecamatan }}"
                                                                                        selected="selected">
                                                                                        {{ $mhs->kecamatan->kec_nama . ' - ' . $mhs->kecamatan->kec_kabkota }}
                                                                                    </option>
                                                                                @else
                                                                                    <option value="">-- Ketik minimal 3 huruf nama kecamatan --</option>
                                                                                @endif
                                                                            </select>
                                                                        </td>
                                                                    </tr>
                                                                </table>
                                                            </div>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3">Kode Pos</label>
                                                            <input type="text"
                                                                class="col-md-9 form-control form-control-sm"
                                                                name="mhs_kode_pos" id="mhs_kode_pos"
                                                                value="{{ $cleanInputVal($mhs->mhs_kode_pos) }}">
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Penerima KPS</label>
                                                            <select class="form-control form-control-sm col-md-9"
                                                                name="mhs_kps" id="mhs_kps" onchange="toggleKpsNo()" required>
                                                                <option value="">-- Pilih --</option>
                                                                <option value="Ya">Ya</option>
                                                                <option value="Tidak">Tidak</option>
                                                            </select>
                                                        </div>

                                                        <div class="row form-group">
                                                            <label for="" id="lbl_kps_no" class="col-md-3">No KPS <span id="star_kps_no" class="text-danger" style="display: none;">*</span></label>
                                                            <input type="text"
                                                                class="form-control form-control-sm col-md-9"
                                                                name="mhs_kps_no" id="mhs_kps_no"
                                                                placeholder="Kosongkan jika bukan penerima KPS"
                                                                value="{{ $cleanInputVal($mhs->mhs_kps_no) }}">
                                                        </div>

                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Jenis Tinggal</label>
                                                            <select class="form-control form-control-sm col-md-9"
                                                                name="mhs_jenis_tinggal" id="mhs_jenis_tinggal" required>
                                                                <option value="">-- Pilih --</option>
                                                                <option value="Bersama Orang Tua">Bersama Orang Tua</option>
                                                                <option value="Wali">Wali</option>
                                                                <option value="Sendiri">Sendiri / Kost</option>
                                                                <option value="Asrama">Asrama</option>
                                                                <option value="Panti Asuhan">Panti Asuhan</option>
                                                                <option value="Lainnya">Lainnya</option>
                                                            </select>
                                                        </div>
                                                        <div class="row form-group">
                                                            <label for="" class="col-md-3 req">Alat
                                                                Transportasi</label>
                                                            <select class="form-control form-control-sm col-md-9"
                                                                name="mhs_transportasi" id="mhs_transportasi" required>
                                                                <option value="">-- Pilih --</option>
                                                                <option value="Tidak Ada">Tidak Ada / Jalan Kaki</option>
                                                                <option value="Sepeda">Sepeda</option>
                                                                <option value="Sepeda Motor">Sepeda Motor</option>
                                                                <option value="Mobil">Mobil</option>
                                                                <option value="Lainnya">Lainnya / Angkutan Umum</option>
                                                            </select>
                                                        </div>

                                                    </div>
                                                    <div class="col-md-12 text-right">
                                                        <hr>
                                                        <button type="submit"
                                                            class="btn btn-out-dashed btn-success btn-square"> <i
                                                                class="ti-save"></i> Simpan</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                        <div class="tab-pane" id="keluarga1" role="tabpanel">
                                            <form action="{{ $action }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="update_tipe" value="3">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <div class="row">
                                                            <div class="col-md-12 text-center">
                                                                <h5>Ayah</h5>
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">NIK</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ayah_nik" id="mhs_ayah_nik"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ayah_nik) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="" class="req">Nama</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ayah_nama" id="mhs_ayah_nama"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ayah_nama) }}" required>
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Tanggal Lahir</label>
                                                                <input type="date" class="form-control form-control-sm"
                                                                    name="mhs_ayah_tgl_lahir" id="mhs_ayah_tgl_lahir"
                                                                    value="{{ $mhs->mhs_ayah_tgl_lahir }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Pendidikan</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ayah_pendidikan" id="mhs_ayah_pendidikan"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ayah_pendidikan) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Pekerjaan</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ayah_pekerjaan" id="mhs_ayah_pekerjaan"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ayah_pekerjaan) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Penghasilan</label>
                                                                <input type="number" step="any"
                                                                    class="form-control form-control-sm"
                                                                    name="mhs_ayah_penghasilan" id="mhs_ayah_penghasilan"
                                                                    value="{{ $cleanNumVal($mhs->mhs_ayah_penghasilan) }}">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="row">
                                                            <div class="col-md-12 text-center">
                                                                <h5>Ibu</h5>
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">NIK</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ibu_nik" id="mhs_ibu_nik"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ibu_nik) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="" class="req">Nama</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ibu_nama" id="mhs_ibu_nama"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ibu_nama) }}" required>
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Tanggal Lahir</label>
                                                                <input type="date" class="form-control form-control-sm"
                                                                    name="mhs_ibu_tgl_lahir" id="mhs_ibu_tgl_lahir"
                                                                    value="{{ $mhs->mhs_ibu_tgl_lahir }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Pendidikan</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ibu_pendidikan" id="mhs_ibu_pendidikan"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ibu_pendidikan) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Pekerjaan</label>
                                                                <input type="text" class="form-control form-control-sm"
                                                                    name="mhs_ibu_pekerjaan" id="mhs_ibu_pekerjaan"
                                                                    value="{{ $cleanInputVal($mhs->mhs_ibu_pekerjaan) }}">
                                                            </div>
                                                            <div class="form-group col-md-12">
                                                                <label for="">Penghasilan</label>
                                                                <input type="number" step="any"
                                                                    class="form-control form-control-sm"
                                                                    name="mhs_ibu_penghasilan" id="mhs_ibu_penghasilan"
                                                                    value="{{ $cleanNumVal($mhs->mhs_ibu_penghasilan) }}">
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-12 text-right">
                                                        <hr>
                                                        <button type="submit"
                                                            class="btn btn-out-dashed btn-success btn-square"> <i
                                                                class="ti-save"></i> Simpan</button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modal_foto" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="icofont icofont-ui-user"></i>
                        Ganti Foto</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ $actionFoto }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body" style="">
                        <div class="row">
                            <div class="col-md-12" style="overflow: auto">
                                <div class="form-group">
                                    <label for="">File Foto</label>
                                    <input type="file" class="form-control mb-2" name="foto" required>
                                    <span><code>Gunakan gambar dengan tipe .jpg atau .png</code></span>
                                    <br><span><code>Rekomendasi rasio 3 x 4; Max : 2 Mb</code></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default waves-effect btn-round"
                            data-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-primary waves-effect btn-round">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if ($isBiodataComplete && $mhs->mhs_kunci_data == 0 && $guard == 'student')
        <div class="modal fade" id="modal_pernyataan" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content" style="border-top: 4px solid #fe9365;">
                    <div class="modal-header bg-light">
                        <h5 class="modal-title text-dark">
                            <i class="icofont icofont-law-document text-warning"></i> Pernyataan Kebenaran Data Mahasiswa
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div id="alert_wajib_centang" class="alert alert-warning icons-alert m-b-15" style="border-left: 5px solid #fe9365;">
                            <p class="m-b-0">
                                <strong><i class="icofont icofont-warning-alt"></i> Perhatian!</strong>
                                <span>Mohon baca pernyataan resmi di bawah ini dengan saksama dan <strong>wajib mencentang kotak persetujuan</strong> untuk mengunci biodata Anda.</span>
                            </p>
                        </div>

                        <div class="p-15 m-b-15" style="background: #fffdf9; border: 1px solid #f5d8b8; border-radius: 6px; font-size: 10.2pt; line-height: 1.7; color: #111; text-align: justify;">
                            &ldquo;Saya menyatakan dengan sesungguhnya bahwa seluruh data pribadi, data orang tua/wali, serta dokumen pendukung yang saya isikan pada SIADEK adalah benar, sah, dan sesuai dengan dokumen resmi (KTP, KK, dan Ijazah). Apabila di kemudian hari ditemukan kesalahan penulisan atau ketidakbenaran data yang berdampak pada pelaporan PDDikti maupun penerbitan ijazah, saya bersedia menanggung segala risiko dan konsekuensi akademik yang timbul.&rdquo;
                        </div>

                        <div id="box_centang_modal" class="p-15" style="background: #eefaf7; border: 2px dashed #2ed8b6; border-radius: 6px; transition: all 0.2s;">
                            <div class="form-check m-b-0">
                                <label class="form-check-label pointer" style="font-size: 10pt; font-weight: 600; color: #1b4f44;">
                                    <input type="checkbox" class="form-check-input" id="chk_modal_pernyataan" onchange="syncCheckboxPernyataan(this.checked)" style="transform: scale(1.25); margin-right: 8px;">
                                    Saya telah memeriksa seluruh kebenaran data saya dan menyetujui pernyataan di atas.
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default waves-effect btn-round" data-dismiss="modal">Periksa Data Dulu</button>
                        <button type="button" onclick="konfirmasiKunciDariModal()" class="btn btn-success waves-effect btn-round">
                            <i class="icofont icofont-ui-lock"></i> Setujui &amp; Kunci Biodata
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @else
        <form id="form-kunci-data" method="POST" action="{{ route('student.kunci.data-diri') }}">
            @csrf
            <input type="hidden" name="mhs_id" value="{{ $mhs->mhs_id }}">
            <input type="hidden" name="setuju_pernyataan" value="1">
        </form>
    @endif
@endsection
@include('_lib.select2')
@section('script')
    <script type="text/javascript">
        @if (@$isKaprodi)
            $('#mn7').addClass('active');
            $('#mn7').addClass('active pcoded-trigger');
            $('#mn72').addClass('active');
        @else
            $('{{ $mn }}').addClass('active');
        @endif

        let kunciData = {{ $mhs->mhs_kunci_data }};
        const isBiodataComplete = @json($isBiodataComplete);
        const missingFlatList = @json($missingFlat);

        function toggleKpsNo() {
            let isYa = ($('#mhs_kps').val() === 'Ya');
            if (isYa) {
                $('#star_kps_no').show();
                $('#mhs_kps_no').prop('required', true).attr('placeholder', 'Masukkan Nomor KPS (Wajib)');
            } else {
                $('#star_kps_no').hide();
                $('#mhs_kps_no').prop('required', false).attr('placeholder', 'Kosongkan jika bukan penerima KPS');
            }
        }

        $(document).ready(function() {
            $('#mhs_jk').val("{{ $cleanInputVal($mhs->mhs_jk) ?: 'Perempuan' }}");
            $('#mhs_agama').val("{{ $cleanInputVal($mhs->mhs_agama) }}");

            $('#mhs_wn').val("{{ $cleanInputVal($mhs->mhs_wn) ?: 'Indonesia' }}");
            $('#mhs_kps').val("{{ $cleanInputVal($mhs->mhs_kps) }}");
            $('#mhs_jenis_tinggal').val("{{ $cleanInputVal($mhs->mhs_jenis_tinggal) }}");
            $('#mhs_transportasi').val("{{ $cleanInputVal($mhs->mhs_transportasi) }}");

            $('#mhs_kelurahan').val("{{ $cleanInputVal($mhs->mhs_kelurahan) }}");
            $('#mhs_kelurahan').trigger('change');
            $('#mhs_jalur_daftar').val("{{ $cleanInputVal($mhs->mhs_jalur_daftar) }}");
            $('#mhs_jenis_daftar').val("{{ $cleanInputVal($mhs->mhs_jenis_daftar) }}");
            $('#mhs_jenis_biaya').val("{{ $cleanInputVal($mhs->mhs_jenis_biaya) }}");
            toggleKpsNo();
            initKecamatan();

            @if ($isBiodataComplete && $mhs->mhs_kunci_data == 0 && $guard == 'student' && (request('pernyataan') == '1' || session('success')))
                setTimeout(function() {
                    $('#modal_pernyataan').modal('show');
                }, 400);
            @endif
        });

        function initKecamatan() {
            $('#mhs_kecamatan').select2({
                placeholder: 'Cari kecamatan (ketik min. 3 huruf)...',
                minimumInputLength: 3,
                ajax: {
                    url: "{{ route('data.kecamatan.cari') }}",
                    dataType: 'json',
                    delay: 250,
                    processResults: function(data) {
                        return {
                            results: $.map(data, function(item) {
                                return {
                                    text: item.kec_nama + ' - ' + item.kec_kabkota,
                                    id: item.kec_id,
                                }
                            })
                        };
                    },
                    cache: true
                }
            });
        }

        function initFoto() {
            $('#modal_foto').modal('show');
        }

        function syncCheckboxPernyataan(checked) {
            $('#chk_setuju_pernyataan').prop('checked', checked);
            $('#chk_modal_pernyataan').prop('checked', checked);
            if (checked) {
                $('#box_centang_modal').css({ 'border-color': '#2ed8b6', 'background': '#eefaf7' });
                $('#alert_wajib_centang').removeClass('alert-danger').addClass('alert-success')
                    .html('<p class="m-b-0"><strong><i class="icofont icofont-check-circled"></i> Terima kasih!</strong> <span>Kotak persetujuan telah dicentang. Silakan klik tombol <strong>Setujui &amp; Kunci Biodata</strong>.</span></p>');
            } else {
                $('#alert_wajib_centang').removeClass('alert-success').addClass('alert-warning')
                    .html('<p class="m-b-0"><strong><i class="icofont icofont-warning-alt"></i> Perhatian!</strong> <span>Mohon baca pernyataan resmi di bawah ini dengan saksama dan <strong>wajib mencentang kotak persetujuan</strong> untuk mengunci biodata Anda.</span></p>');
            }
        }

        function initKunci() {
            if (!isBiodataComplete) {
                alertWarning("Biodata belum dapat dikunci! Mohon lengkapi terlebih dahulu kolom bertanda bintang (*) berikut:\n• " + missingFlatList.join("\n• "));
                return;
            }
            if ($('#chk_setuju_pernyataan').length && !$('#chk_setuju_pernyataan').is(':checked')) {
                $('#box_centang_modal').css({ 'border-color': '#eb3422', 'background': '#fff2f2' });
                $('#alert_wajib_centang').removeClass('alert-warning alert-success').addClass('alert-danger')
                    .html('<p class="m-b-0"><strong><i class="icofont icofont-exclamation-tringle"></i> Anda Belum Mencentang Kotak Persetujuan!</strong> <span>Silakan centang kotak persetujuan di bawah ini terlebih dahulu untuk mengunci biodata Anda.</span></p>');
                $('#modal_pernyataan').modal('show');
                return;
            }
            tampilkanKonfirmasiAkhirKunci();
        }

        function konfirmasiKunciDariModal() {
            if (!$('#chk_modal_pernyataan').is(':checked')) {
                $('#box_centang_modal').css({ 'border-color': '#eb3422', 'background': '#fff2f2' });
                $('#alert_wajib_centang').removeClass('alert-warning alert-success').addClass('alert-danger')
                    .html('<p class="m-b-0"><strong><i class="icofont icofont-exclamation-tringle"></i> Kotak Persetujuan Wajib Dicentang!</strong> <span>Klik kotak centang pada bagian bawah pernyataan terlebih dahulu sebelum menekan tombol Setujui &amp; Kunci Biodata.</span></p>');
                $('#chk_modal_pernyataan').focus();
                return;
            }
            $('#modal_pernyataan').modal('hide');
            setTimeout(function() {
                tampilkanKonfirmasiAkhirKunci();
            }, 250);
        }

        function tampilkanKonfirmasiAkhirKunci() {
            swal({
                    title: "Konfirmasi & Kunci Biodata?",
                    text: "Setelah disetujui dan dikunci, biodata Anda tidak dapat diubah kembali tanpa pembukaan kunci oleh Admin/Kaprodi.",
                    type: "warning",
                    showCancelButton: true,
                    confirmButtonClass: "btn-success",
                    confirmButtonText: "Ya, Setujui & Kunci",
                    cancelButtonText: "Periksa Lagi"
                },
                function(isConfirm) {
                    if (isConfirm) {
                        $('#form-kunci-data').trigger('submit');
                    }
                });
        }

        $('form:not(#form-kunci-data)').on('submit', function(e) {
            if (kunciData == 1) {
                e.preventDefault();
                alertError("Data sudah dikunci. Perubahan gagal.");
            }
        });

        @if ($guard == 'admin' || @$isKaprodi)
            let input1 = '<input type="hidden" name="id_mhs" id="" value="{{ $mhs->mhs_id }}">';
            $('form:not(#form-kunci-data)').append(input1);
        @endif

        @if (@$isBiodata)
            let input2 = '<input type="hidden" name="isBiodata" id="" value="true">';
            $('form:not(#form-kunci-data)').append(input2);
        @endif

        @if ($mhs->mhs_kunci_data == 1)
            $('input:not([type="hidden"])').attr('readonly', 'readonly');
            $('select').attr('readonly', 'readonly').prop('disabled', true);
            $('button[type="submit"]').hide();
        @endif
    </script>
@endsection
