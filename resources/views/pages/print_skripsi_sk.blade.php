@php
    $tipeSk = $tipeSk ?? 'pembimbing'; // 'pembimbing' atau 'penguji'
    $isPenguji = ($tipeSk === 'penguji');
    $taConfig = \App\Helpers\SkripsiHelper::getConfigByJurusan($jurusan);
    $prodiNama = $jurusan ? strtoupper($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : 'SEMUA PROGRAM STUDI';
    $prodiNormal = $jurusan ? ($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : 'Semua Program Studi';
    $jenisTa = $taConfig['jenis_nama'];
    $punyaP2 = $taConfig['punya_pembimbing2'];
    $taLabel = $taLabel ?? (date('Y') . '/' . (date('Y') + 1));
    $nomorSk = $nomorSk ?? '....../UPI/' . date('m') . '/' . date('Y');
    $tglSkIndo = \App\Helpers\SkripsiHelper::tanggalIndo($tglSk ?? date('Y-m-d'));
    $ttd = $ttdConfig ?? \App\Helpers\SkripsiHelper::getSignatoryConfig();
    $ttdJabatan = $ttd['jabatan'] ?? 'Rektor Universitas Pelita Ibu';
    $ttdNama = $ttd['nama'] ?? 'Dr. Dra. Hj. Rosmawati Ibrahim, SST., MS., M.Kes';
    $ttdIdLabel = $ttd['id_label'] ?? 'NIDK.';
    $ttdIdNomor = $ttd['id_nomor'] ?? '9940011879';
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>SK {{ $isPenguji ? 'Penguji' : 'Pembimbing' }} {{ $jenisTa }} - {{ $prodiNormal }}</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            line-height: 1.45;
            color: #000;
            max-width: 900px;
            margin: 0 auto;
            padding: 10px 20px;
        }
        .kop-table {
            width: 100%;
            border-bottom: 3px double #000;
            margin-bottom: 14px;
            padding-bottom: 6px;
        }
        .kop-table td {
            vertical-align: middle;
        }
        .text-center { text-align: center; }
        .text-justify { text-align: justify; }
        .fw-bold { font-weight: bold; }
        .tbl-sk {
            width: 100%;
            border-collapse: collapse;
        }
        .tbl-sk td {
            vertical-align: top;
            padding: 3px 4px;
        }
        .tbl-lampiran {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 10.5pt;
        }
        .tbl-lampiran th, .tbl-lampiran td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: top;
        }
        .tbl-lampiran th {
            background-color: #f2f2f2;
            text-align: center;
        }
        .page-break {
            page-break-before: always;
        }
        ol.sk-ol {
            margin: 0;
            padding-left: 18px;
        }
        ol.sk-ol li {
            margin-bottom: 4px;
            text-align: justify;
        }
        @media print {
            @page {
                size: A4 portrait;
                margin: 15mm 18mm;
            }
            body { padding: 0; }
        }
    </style>
</head>

<body>
    <!-- KOP SURAT RESMI UNIVERSITAS PELITA IBU -->
    <table class="kop-table" border="0">
        <tr>
            <td width="85" class="text-center">
                <img src="{{ asset($appData->app_icon) }}" alt="Logo" width="75">
            </td>
            <td class="text-center">
                <div style="font-size: 15pt; font-weight: bold; letter-spacing: 0.5px;">UNIVERSITAS PELITA IBU</div>
                <div style="font-size: 11.5pt; font-weight: bold;">PROGRAM STUDI {{ $prodiNama }}</div>
                <div style="font-size: 9.5pt;">Alamat: Jl. Kampung Baru - Anduonohu, Kota Kendari 93231</div>
                <div style="font-size: 9.5pt;">Telp./Fax. (0401) 3136554 – 0852 8372 3551</div>
                <div style="font-size: 9pt; font-style: italic;">Laman: https://pelitaibu.ac.id &nbsp; E-mail: info@pelitaibu.ac.id</div>
            </td>
        </tr>
    </table>

    <!-- JUDUL SK -->
    <div class="text-center fw-bold" style="margin-bottom: 14px;">
        <div>SURAT KEPUTUSAN REKTOR UNIVERSITAS PELITA IBU KENDARI</div>
        <div>NOMOR : {{ $nomorSk }}</div>
        <div style="margin-top: 8px;">TENTANG</div>
        <div style="margin-top: 4px; text-transform: uppercase;">
            @if ($isPenguji)
                PENETAPAN PENGUJI PROPOSAL DAN {{ strtoupper($jenisTa) }} MAHASISWA PROGRAM STUDI {{ $prodiNama }}
            @else
                PENETAPAN PEMBIMBING {{ strtoupper($jenisTa) }} MAHASISWA PROGRAM STUDI {{ $prodiNama }}
            @endif
        </div>
        <div>UNIVERSITAS PELITA IBU TAHUN AKADEMIK {{ $taLabel }}</div>
    </div>

    <!-- KONSIDERANS -->
    <table class="tbl-sk">
        <tr>
            <td width="110" class="fw-bold">Menimbang</td>
            <td width="12">:</td>
            <td>
                <ol class="sk-ol">
                    <li>Bahwa dalam rangka pelaksanaan {{ $jenisTa }} mahasiswa Program Studi {{ $prodiNormal }} Universitas Pelita Ibu Tahun Akademik {{ $taLabel }} perlu ditetapkan {{ $isPenguji ? 'Penguji' : 'Pembimbing' }} kegiatan tersebut.</li>
                    <li>Bahwa mereka yang tercantum namanya dalam lampiran keputusan ini adalah Dosen Universitas Pelita Ibu yang dipandang mampu untuk melaksanakan tugas sebagai {{ $isPenguji ? 'Penguji' : 'Pembimbing' }} {{ $jenisTa }} mahasiswa Program Studi {{ $prodiNormal }} Universitas Pelita Ibu TA. {{ $taLabel }}.</li>
                    <li>Bahwa untuk maksud tersebut di atas perlu ditetapkan dengan Surat Keputusan Rektor Universitas Pelita Ibu.</li>
                </ol>
            </td>
        </tr>
        <tr>
            <td class="fw-bold" style="padding-top: 8px;">Mengingat</td>
            <td style="padding-top: 8px;">:</td>
            <td style="padding-top: 8px;">
                <ol class="sk-ol">
                    <li>Undang-undang No. 20 Tahun 2003 tentang Sistem Pendidikan Nasional.</li>
                    <li>Undang-undang No. 14 Tahun 2005 tentang Guru dan Dosen.</li>
                    <li>Undang-undang No. 12 Tahun 2012 tentang Pendidikan Tinggi.</li>
                    <li>Undang-undang No. 53 Tahun 2023 tentang Standar Nasional Pendidikan Tinggi.</li>
                    <li>Surat Keputusan Menteri Pendidikan Tinggi, Sains, dan Teknologi Republik Indonesia No. 572/B/O/2026 tanggal 25 Mei 2026 tentang Izin Perubahan Bentuk Sekolah Tinggi Ilmu Kesehatan Pelita Ibu Menjadi Universitas Pelita Ibu Kendari.</li>
                    <li>Surat Keputusan Ketua Lembaga Akreditasi Mandiri (LAM-PTKes) tentang Status, Nilai, dan Peringkat Akreditasi Program Studi {{ $prodiNormal }} Universitas Pelita Ibu.</li>
                    <li>Surat Keputusan Ketua Yayasan Pelita Ibu No. 033/UPIK/091096/VII/2026 tentang Struktur Pengelola yang Baru dalam Lingkungan Universitas Pelita Ibu Periode 01 Juli 2026 – 2030.</li>
                </ol>
            </td>
        </tr>
    </table>

    <div class="text-center fw-bold" style="margin: 14px 0 8px 0;">MEMUTUSKAN</div>

    <table class="tbl-sk">
        <tr>
            <td width="110" class="fw-bold">Menetapkan</td>
            <td width="12">:</td>
            <td></td>
        </tr>
        <tr>
            <td>Pertama</td>
            <td>:</td>
            <td class="text-justify">Menetapkan {{ $isPenguji ? 'Penguji Proposal dan ' . $jenisTa : 'Pembimbing ' . $jenisTa }} Mahasiswa Program Studi {{ $prodiNormal }} Tahun Akademik {{ $taLabel }} sebagaimana tersebut pada lampiran Keputusan ini.</td>
        </tr>
        <tr>
            <td>Kedua</td>
            <td>:</td>
            <td class="text-justify">Konsekuensi keuangan yang timbul akibat keputusan ini akan dibebankan kepada Dana Universitas Pelita Ibu yang relevan.</td>
        </tr>
        <tr>
            <td>Ketiga</td>
            <td>:</td>
            <td class="text-justify">Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan bahwa segala sesuatunya akan diperbaiki sebagaimana mestinya apabila di kemudian hari ternyata terdapat kekeliruan dalam penetapan ini.</td>
        </tr>
    </table>

    <!-- TANDA TANGAN REKTOR -->
    <table style="width: 100%; margin-top: 24px;">
        <tr>
            <td width="52%"></td>
            <td>
                <div class="fw-bold">DITETAPKAN DI &nbsp;&nbsp;&nbsp;&nbsp;: KENDARI</div>
                <div class="fw-bold" style="border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 4px;">PADA TANGGAL &nbsp;&nbsp;: {{ strtoupper($tglSkIndo) }}</div>
                <div class="fw-bold">{{ $ttdJabatan }},</div>
                <br><br><br><br>
                <div class="fw-bold"><u>{{ $ttdNama }}</u></div>
                <div class="fw-bold">{{ trim($ttdIdLabel . ' ' . $ttdIdNomor) }}</div>
            </td>
        </tr>
    </table>

    <div style="margin-top: 18px; font-size: 10.5pt;">
        <div class="fw-bold">Tembusan :</div>
        <ol style="margin: 4px 0 0 0; padding-left: 18px;">
            <li>Ketua Yayasan Pelita Ibu</li>
            <li>Para Wakil Rektor</li>
            <li>Masing-masing Dosen Bersangkutan</li>
            <li>Arsip</li>
        </ol>
    </div>

    <!-- HALAMAN 2: LAMPIRAN DAFTAR MAHASISWA -->
    <div class="page-break"></div>

    <table style="width: 100%; font-size: 10.5pt; margin-bottom: 14px;">
        <tr>
            <td width="90">Lampiran</td>
            <td width="10">:</td>
            <td>Keputusan Rektor Universitas Pelita Ibu</td>
        </tr>
        <tr>
            <td>Nomor</td>
            <td>:</td>
            <td>{{ $nomorSk }}</td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td>:</td>
            <td>{{ $tglSkIndo }}</td>
        </tr>
    </table>

    <div class="text-center fw-bold" style="margin-bottom: 10px; text-transform: uppercase;">
        <div>DAFTAR NAMA {{ $isPenguji ? 'PENGUJI PROPOSAL DAN ' . strtoupper($jenisTa) : 'PEMBIMBING ' . strtoupper($jenisTa) }} MAHASISWA PROGRAM STUDI</div>
        <div>{{ $prodiNama }} UNIVERSITAS PELITA IBU T.A {{ $taLabel }}</div>
    </div>

    <table class="tbl-lampiran">
        <thead>
            <tr>
                <th width="35">NO</th>
                <th width="95">NIM</th>
                <th>NAMA MAHASISWA</th>
                @if ($isPenguji)
                    <th>{{ $punyaP2 ? 'PEMBIMBING I & II' : 'PEMBIMBING' }}</th>
                    <th>PENGUJI I</th>
                    <th>PENGUJI II</th>
                @else
                    <th>{{ $punyaP2 ? 'PEMBIMBING I' : 'PEMBIMBING' }}</th>
                    @if ($punyaP2)
                        <th>PEMBIMBING II</th>
                    @endif
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($listSkripsi as $row)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $row->mahasiswa ? $row->mahasiswa->mhs_nim : '-' }}</td>
                    <td>{{ $row->mahasiswa ? $row->mahasiswa->mhs_nama : '-' }}</td>
                    @if ($isPenguji)
                        <td>
                            @if ($punyaP2)
                                @if ($row->pembimbing1)
                                    1. {{ $row->pembimbing1->ds_nama }}{{ $row->pembimbing1->ds_gelar ? ', ' . $row->pembimbing1->ds_gelar : '' }}<br>
                                @endif
                                @if ($row->pembimbing2)
                                    2. {{ $row->pembimbing2->ds_nama }}{{ $row->pembimbing2->ds_gelar ? ', ' . $row->pembimbing2->ds_gelar : '' }}
                                @endif
                            @else
                                @if ($row->pembimbing1)
                                    {{ $row->pembimbing1->ds_nama }}{{ $row->pembimbing1->ds_gelar ? ', ' . $row->pembimbing1->ds_gelar : '' }}
                                    @if ($row->pembimbing1->ds_nip)
                                        <br><small>NUPTK/NIDN. {{ $row->pembimbing1->ds_nip }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            @endif
                        </td>
                        <td>
                            @if ($row->penguji1)
                                {{ $row->penguji1->ds_nama }}{{ $row->penguji1->ds_gelar ? ', ' . $row->penguji1->ds_gelar : '' }}
                                @if ($row->penguji1->ds_nip)
                                    <br><small>NIDN/NUPTK. {{ $row->penguji1->ds_nip }}</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if ($row->penguji2)
                                {{ $row->penguji2->ds_nama }}{{ $row->penguji2->ds_gelar ? ', ' . $row->penguji2->ds_gelar : '' }}
                                @if ($row->penguji2->ds_nip)
                                    <br><small>NIDN/NUPTK. {{ $row->penguji2->ds_nip }}</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                    @else
                        <td>
                            @if ($row->pembimbing1)
                                {{ $row->pembimbing1->ds_nama }}{{ $row->pembimbing1->ds_gelar ? ', ' . $row->pembimbing1->ds_gelar : '' }}
                                @if ($row->pembimbing1->ds_nip)
                                    <br><small>NIDN/NUPTK. {{ $row->pembimbing1->ds_nip }}</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        @if ($punyaP2)
                            <td>
                                @if ($row->pembimbing2)
                                    {{ $row->pembimbing2->ds_nama }}{{ $row->pembimbing2->ds_gelar ? ', ' . $row->pembimbing2->ds_gelar : '' }}
                                    @if ($row->pembimbing2->ds_nip)
                                        <br><small>NIDN/NUPTK. {{ $row->pembimbing2->ds_nip }}</small>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                        @endif
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- TANDA TANGAN LAMPIRAN -->
    <table style="width: 100%; margin-top: 28px;">
        <tr>
            <td width="52%"></td>
            <td>
                <div class="fw-bold">DITETAPKAN DI &nbsp;&nbsp;&nbsp;&nbsp;: KENDARI</div>
                <div class="fw-bold" style="border-bottom: 1px solid #000; padding-bottom: 3px; margin-bottom: 4px;">PADA TANGGAL &nbsp;&nbsp;: {{ strtoupper($tglSkIndo) }}</div>
                <div class="fw-bold">{{ $ttdJabatan }},</div>
                <br><br><br><br>
                <div class="fw-bold"><u>{{ $ttdNama }}</u></div>
                <div class="fw-bold">{{ trim($ttdIdLabel . ' ' . $ttdIdNomor) }}</div>
            </td>
        </tr>
    </table>

    <script>window.print();</script>
</body>

</html>
