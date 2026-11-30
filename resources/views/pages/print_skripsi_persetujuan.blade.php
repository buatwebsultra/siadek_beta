@php
    $taConfig = \App\Helpers\SkripsiHelper::getConfigByJurusan($jurusan);
    $prodiNama = $jurusan ? strtoupper($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $prodiNormal = $jurusan ? ($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $tahapJudul = $skripsi->skripsi_sidang_tahap ? strtoupper(str_replace('Pengajuan ', '', $skripsi->skripsi_sidang_tahap)) : 'SEMINAR HASIL ' . strtoupper($taConfig['jenis_singkat']);
    $tglIndo = \App\Helpers\SkripsiHelper::tanggalIndo($skripsi->skripsi_sidang_tgl ?? date('Y-m-d'));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Surat Persetujuan Pelaksanaan Seminar - {{ $mhs->mhs_nim }}</title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 11.5pt;
            line-height: 1.5;
            color: #000;
            max-width: 900px;
            margin: 0 auto;
            padding: 10px 20px;
        }
        .kop-table { width: 100%; border-bottom: 3px double #000; margin-bottom: 18px; padding-bottom: 6px; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .tbl-info { width: 100%; border-collapse: collapse; margin: 10px 0 14px 15px; }
        .tbl-info td { padding: 4px 5px; vertical-align: top; }
        .tbl-ttd { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .tbl-ttd th, .tbl-ttd td { border: 1px solid #000; padding: 8px; vertical-align: middle; }
        .tbl-ttd th { background-color: #f2f2f2; text-align: center; }
        @media print {
            @page { size: A4 portrait; margin: 15mm 18mm; }
            body { padding: 0; }
        }
    </style>
</head>

<body>
    <table class="kop-table" border="0">
        <tr>
            <td width="85" class="text-center">
                <img src="{{ asset($appData->app_icon) }}" alt="Logo" width="75">
            </td>
            <td class="text-center">
                <div style="font-size: 15pt; font-weight: bold;">UNIVERSITAS PELITA IBU</div>
                <div style="font-size: 11.5pt; font-weight: bold;">PROGRAM STUDI {{ $prodiNama }}</div>
                <div style="font-size: 9.5pt;">Alamat: Jl. Kampung Baru - Anduonohu, Kota Kendari 93231</div>
                <div style="font-size: 9.5pt;">Telp./Fax. (0401) 3136554 – 0852 8372 3551</div>
                <div style="font-size: 9pt; font-style: italic;">Laman: https://pelitaibu.ac.id &nbsp; E-mail: info@pelitaibu.ac.id</div>
            </td>
        </tr>
    </table>

    <div class="text-center fw-bold" style="font-size: 12.5pt; margin-bottom: 16px; text-decoration: underline;">
        SURAT PERSETUJUAN PELAKSANAAN {{ $tahapJudul }}
    </div>

    <p style="text-align: justify;">
        Yang bertanda tangan di bawah ini, Tim Penguji dan Pembimbing pada sidang {{ strtolower($tahapJudul) }} Program Studi {{ $prodiNormal }} Universitas Pelita Ibu Kendari dengan ini menyatakan:
    </p>

    <table class="tbl-info">
        <tr>
            <td width="110">Nama</td>
            <td width="15">:</td>
            <td><strong>{{ $mhs->mhs_nama }}</strong></td>
        </tr>
        <tr>
            <td>NIM</td>
            <td>:</td>
            <td>{{ $mhs->mhs_nim }}</td>
        </tr>
        <tr>
            <td>Judul</td>
            <td>:</td>
            <td><strong>{{ $skripsi->skripsi_judul }}</strong></td>
        </tr>
    </table>

    <p>Dalam hal ini menyetujui untuk menghadiri {{ strtolower($tahapJudul) }} yang telah disesuaikan dengan jadwal yang telah ditentukan:</p>

    <table class="tbl-ttd">
        <thead>
            <tr>
                <th width="35">No</th>
                <th>Nama Dosen</th>
                <th width="130">Jabatan</th>
                <th width="130">Tanggal Seminar</th>
                <th width="130">Tanda Tangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td>{{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nama . ($skripsi->penguji1->ds_gelar ? ', ' . $skripsi->penguji1->ds_gelar : '')) : '' }}</td>
                <td class="text-center">Penguji I</td>
                <td class="text-center">{{ $skripsi->skripsi_sidang_tgl ?? '' }}</td>
                <td style="height: 36px;">1. ....................</td>
            </tr>
            <tr>
                <td class="text-center">2</td>
                <td>{{ $skripsi->penguji2 ? ($skripsi->penguji2->ds_nama . ($skripsi->penguji2->ds_gelar ? ', ' . $skripsi->penguji2->ds_gelar : '')) : '' }}</td>
                <td class="text-center">Penguji II</td>
                <td class="text-center">{{ $skripsi->skripsi_sidang_tgl ?? '' }}</td>
                <td style="height: 36px;">2. ....................</td>
            </tr>
            <tr>
                <td class="text-center">3</td>
                <td>{{ $skripsi->pembimbing1 ? ($skripsi->pembimbing1->ds_nama . ($skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '')) : '' }}</td>
                <td class="text-center">{{ $taConfig['label_pembimbing1'] }}</td>
                <td class="text-center">{{ $skripsi->skripsi_sidang_tgl ?? '' }}</td>
                <td style="height: 36px;">3. ....................</td>
            </tr>
            @if ($taConfig['punya_pembimbing2'])
                <tr>
                    <td class="text-center">4</td>
                    <td>{{ $skripsi->pembimbing2 ? ($skripsi->pembimbing2->ds_nama . ($skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '')) : '' }}</td>
                    <td class="text-center">Pembimbing II</td>
                    <td class="text-center">{{ $skripsi->skripsi_sidang_tgl ?? '' }}</td>
                    <td style="height: 36px;">4. ....................</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 35px;">
        <tr>
            <td width="55%"></td>
            <td class="text-center">
                Kendari, {{ $tglIndo }}<br>
                Ketua Program Studi {{ $jurusan ? $jurusan->jur_nama : '' }},
                <br><br><br><br><br>
                <strong><u>{{ ($jurusan && $jurusan->pimpinan) ? ($jurusan->pimpinan->ds_nama . ($jurusan->pimpinan->ds_gelar ? ', ' . $jurusan->pimpinan->ds_gelar : '')) : '........................................' }}</u></strong><br>
                NIDN / NUPTK : {{ ($jurusan && $jurusan->pimpinan) ? ($jurusan->pimpinan->ds_nip ?? '........................') : '........................' }}
            </td>
        </tr>
    </table>

    <script>window.print();</script>
</body>

</html>
