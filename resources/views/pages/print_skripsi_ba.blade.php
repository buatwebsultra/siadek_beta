@php
    $taConfig = \App\Helpers\SkripsiHelper::getConfigByJurusan($jurusan);
    $setNilai = \App\Helpers\SkripsiHelper::getSetNilaiByJurusan($jurusan ? $jurusan->jur_id : null);
    $minLulus = ($setNilai && $setNilai->sn_gd_b > 0) ? $setNilai->sn_gd_b : 66;
    $prodiNama = $jurusan ? strtoupper($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $prodiNormal = $jurusan ? ($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $hariSidang = \App\Helpers\SkripsiHelper::hariIndo($skripsi->skripsi_sidang_tgl);
    $tglSidangIndo = $skripsi->skripsi_sidang_tgl ? \App\Helpers\SkripsiHelper::tanggalIndo($skripsi->skripsi_sidang_tgl) : '........................';
    $isLulus = ($skripsi->skripsi_nilai_akhir !== null && round($skripsi->skripsi_nilai_akhir) >= $minLulus);
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Berita Acara & Lembar Revisi - {{ $mhs->mhs_nim }}</title>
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
        .kop-table {
            width: 100%;
            border-bottom: 3px double #000;
            margin-bottom: 18px;
            padding-bottom: 6px;
        }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .tbl-info { width: 100%; border-collapse: collapse; margin: 10px 0 14px 15px; }
        .tbl-info td { padding: 4px 5px; vertical-align: top; }
        .page-break { page-break-before: always; }
        .box-revisi {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .box-revisi th, .box-revisi td {
            border: 1px solid #000;
            padding: 8px;
        }
        @media print {
            @page { size: A4 portrait; margin: 15mm 18mm; }
            body { padding: 0; }
        }
    </style>
</head>

<body>
    <!-- HALAMAN 1: BERITA ACARA UJIAN SKRIPSI -->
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

    <div class="text-center fw-bold" style="font-size: 13pt; margin-bottom: 18px; text-decoration: underline;">
        BERITA ACARA
    </div>

    <p style="text-align: justify;">
        Pada hari ini <strong>{{ $hariSidang }}</strong> tanggal <strong>{{ $tglSidangIndo }}</strong> jam <strong>{{ $skripsi->skripsi_sidang_jam ?? '............' }}</strong> WITA bertempat di Ruang <strong>{{ $skripsi->skripsi_sidang_ruang ?? 'Universitas Pelita Ibu' }}</strong> Universitas Pelita Ibu dilakukan <strong>{{ $skripsi->skripsi_sidang_tahap ?? 'Ujian ' . $skripsi->skripsi_jenis }}</strong> atas mahasiswa yang tersebut di bawah ini:
    </p>

    <table class="tbl-info">
        <tr>
            <td width="130">Nama</td>
            <td width="15">:</td>
            <td><strong>{{ $mhs->mhs_nama }}</strong></td>
        </tr>
        <tr>
            <td>NIM</td>
            <td>:</td>
            <td>{{ $mhs->mhs_nim }}</td>
        </tr>
        <tr>
            <td>Program Studi</td>
            <td>:</td>
            <td>{{ $prodiNormal }}</td>
        </tr>
        <tr>
            <td>Judul</td>
            <td>:</td>
            <td><strong>{{ $skripsi->skripsi_judul }}</strong></td>
        </tr>
    </table>

    <div class="fw-bold" style="margin-top: 14px;">Susunan Panitia Penguji :</div>
    <table class="tbl-info">
        <tr>
            <td width="130">Ketua</td>
            <td width="15">:</td>
            <td>{{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nama . ($skripsi->penguji1->ds_gelar ? ', ' . $skripsi->penguji1->ds_gelar : '')) : '..................................................' }}</td>
        </tr>
        <tr>
            <td>Sekretaris</td>
            <td>:</td>
            <td>{{ $skripsi->penguji2 ? ($skripsi->penguji2->ds_nama . ($skripsi->penguji2->ds_gelar ? ', ' . $skripsi->penguji2->ds_gelar : '')) : '..................................................' }}</td>
        </tr>
        <tr>
            <td>Anggota</td>
            <td>:</td>
            <td>{{ $skripsi->pembimbing1 ? ($skripsi->pembimbing1->ds_nama . ($skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '')) : '..................................................' }}</td>
        </tr>
        @if ($taConfig['punya_pembimbing2'])
            <tr>
                <td>Anggota</td>
                <td>:</td>
                <td>{{ $skripsi->pembimbing2 ? ($skripsi->pembimbing2->ds_nama . ($skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '')) : '..................................................' }}</td>
            </tr>
        @endif
    </table>

    <p style="margin-top: 16px;">
        Menyatakan hasil ujian {{ strtolower($skripsi->skripsi_jenis) }} :
        @if ($skripsi->skripsi_nilai_akhir !== null)
            <strong>{{ $isLulus ? 'LULUS' : 'TIDAK LULUS' }}</strong> dengan nilai rata-rata <strong>{{ $skripsi->skripsi_nilai_akhir }} (Grade {{ $skripsi->skripsi_grade }})</strong>
        @else
            <strong>LULUS / TIDAK LULUS</strong> dengan nilai rata-rata ........................................
        @endif
    </p>

    <table style="width: 100%; margin-top: 35px;">
        <tr>
            <td width="55%"></td>
            <td class="text-center">
                Kendari, {{ $tglSidangIndo }}<br>
                Ketua Penguji,
                <br><br><br><br><br>
                <strong><u>{{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nama . ($skripsi->penguji1->ds_gelar ? ', ' . $skripsi->penguji1->ds_gelar : '')) : '........................................' }}</u></strong><br>
                NIDN / NUPTK : {{ $skripsi->penguji1 ? ($skripsi->penguji1->ds_nip ?? '........................') : '........................' }}
            </td>
        </tr>
    </table>

    <!-- HALAMAN 2: LEMBAR REVISI SEMINAR -->
    <div class="page-break"></div>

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
            </td>
        </tr>
    </table>

    <div class="text-center fw-bold" style="margin-bottom: 12px;">
        <div style="font-size: 12.5pt;">LEMBAR REVISI {{ strtoupper($skripsi->skripsi_sidang_tahap ?? 'SEMINAR HASIL PENELITIAN') }}</div>
        <div>PRODI {{ $prodiNama }}</div>
        <div>UNIVERSITAS PELITA IBU</div>
    </div>

    <table class="tbl-info" style="margin-left: 0;">
        <tr><td width="110">Nama / NIM</td><td width="10">:</td><td><strong>{{ $mhs->mhs_nama }}</strong> ({{ $mhs->mhs_nim }})</td></tr>
        <tr><td>Judul</td><td>:</td><td>{{ $skripsi->skripsi_judul }}</td></tr>
    </table>

    <table class="box-revisi">
        <thead>
            <tr style="background-color: #f2f2f2;">
                <th class="text-center">REVISI SEMINAR / SIDANG</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="height: 430px; vertical-align: top;">&nbsp;</td>
            </tr>
        </tbody>
    </table>

    <table style="width: 100%; margin-top: 28px;">
        <tr>
            <td width="55%"></td>
            <td class="text-center">
                Kendari, {{ $tglSidangIndo }}<br>
                Dosen Penilai,
                <br><br><br><br><br>
                ( ........................................................ )<br>
                NIDN / NUPTK : ....................................
            </td>
        </tr>
    </table>

    <script>window.print();</script>
</body>

</html>
