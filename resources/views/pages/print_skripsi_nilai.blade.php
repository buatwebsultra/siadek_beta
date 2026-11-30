@php
    $taConfig = \App\Helpers\SkripsiHelper::getConfigByJurusan($jurusan);
    $setNilai = \App\Helpers\SkripsiHelper::getSetNilaiByJurusan($jurusan ? $jurusan->jur_id : null);
    $minLulus = ($setNilai && $setNilai->sn_gd_b > 0) ? $setNilai->sn_gd_b : 66;
    $prodiNama = $jurusan ? strtoupper($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $prodiNormal = $jurusan ? ($jurusan->jur_jenjang . ' ' . $jurusan->jur_nama) : '-';
    $tglIndo = \App\Helpers\SkripsiHelper::tanggalIndo($skripsi->skripsi_sidang_tgl ?? date('Y-m-d'));
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Penilaian Ujian {{ $skripsi->skripsi_jenis }} - {{ $mhs->mhs_nim }}</title>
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
        .tbl-info { width: 100%; border-collapse: collapse; margin: 8px 0 14px 10px; }
        .tbl-info td { padding: 4px 5px; vertical-align: top; }
        .tbl-nilai { width: 92%; border-collapse: collapse; margin: 10px 0 15px 15px; }
        .tbl-nilai td { padding: 6px 5px; }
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

    <div class="text-center fw-bold" style="font-size: 13pt; margin-bottom: 16px; text-decoration: underline;">
        PENILAIAN UJIAN {{ strtoupper($skripsi->skripsi_jenis) }}
    </div>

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

    <div class="fw-bold" style="margin-left: 15px; margin-top: 12px;">Ujian {{ $skripsi->skripsi_jenis }} :</div>
    <table class="tbl-nilai">
        <tr>
            <td width="140">1. Penulisan</td>
            <td width="15">:</td>
            <td width="160">........................................</td>
            <td>(Nilai Maksimum <strong>20</strong>)</td>
        </tr>
        <tr>
            <td>2. Isi</td>
            <td>:</td>
            <td>........................................</td>
            <td>(Nilai Maksimum <strong>35</strong>)</td>
        </tr>
        <tr>
            <td>3. Presentase</td>
            <td>:</td>
            <td>........................................</td>
            <td>(Nilai Maksimum <strong>10</strong>)</td>
        </tr>
        <tr>
            <td>4. Tanya Jawab</td>
            <td>:</td>
            <td>........................................</td>
            <td>(Nilai Maksimum <strong>35</strong>)</td>
        </tr>
        <tr>
            <td class="fw-bold" style="border-top: 1px solid #000;">Total</td>
            <td style="border-top: 1px solid #000;">:</td>
            <td style="border-top: 1px solid #000;" class="fw-bold">........................................</td>
            <td style="border-top: 1px solid #000;">(Nilai Maksimum <strong>100</strong>)</td>
        </tr>
    </table>

    <table style="width: 100%; margin-top: 25px;">
        <tr>
            <td width="55%"></td>
            <td class="text-center">
                Kendari, {{ $tglIndo }}<br>
                Dosen Penguji,
                <br><br><br><br><br>
                ( ........................................................ )<br>
                NIDN / NUPTK : ....................................
            </td>
        </tr>
    </table>

    <div style="margin-top: 28px; font-size: 10pt; border-top: 1px dashed #666; padding-top: 10px;">
        <div class="fw-bold">Catatan :</div>
        <ol style="margin: 4px 0 6px 0; padding-left: 20px;">
            <li>Dibuat {{ $taConfig['total_tim'] }} rangkap, masing-masing untuk tim penguji &amp; pembimbing.</li>
            <li>Ketua penguji mengumpulkan nilai dari masing-masing penguji dan menjumlahkan serta membagi sesuai dengan jumlah penguji.</li>
            <li>Mahasiswa dinyatakan lulus ujian jika nilai <strong>&ge; {{ $minLulus }}</strong> atau minimal <strong>B</strong>.</li>
            <li>Perubahan nilai angka ke huruf mengikuti Pengaturan Penilaian Program Studi {{ $prodiNormal }}:
                <ul style="list-style: none; padding-left: 10px; margin-top: 4px;">
                    @if ($setNilai)
                        <li><strong>A</strong> setara dengan {{ $setNilai->sn_gd_a }} – {{ $setNilai->sn_gd_a_end }}</li>
                        @if ($setNilai->sn_gd_a_min > 0)
                            <li><strong>A-</strong> setara dengan {{ $setNilai->sn_gd_a_min }} – {{ $setNilai->sn_gd_a_min_end }}</li>
                        @endif
                        <li><strong>B</strong> setara dengan {{ $setNilai->sn_gd_b }} – {{ $setNilai->sn_gd_b_end }}</li>
                        @if ($setNilai->sn_gd_b_min > 0)
                            <li><strong>B-</strong> setara dengan {{ $setNilai->sn_gd_b_min }} – {{ $setNilai->sn_gd_b_min_end }}</li>
                        @endif
                        <li><strong>C</strong> setara dengan {{ $setNilai->sn_gd_c }} – {{ $setNilai->sn_gd_c_end }}</li>
                        <li><strong>D</strong> setara dengan {{ $setNilai->sn_gd_d }} – {{ $setNilai->sn_gd_d_end }}</li>
                        <li><strong>E</strong> setara dengan &lt; {{ $setNilai->sn_gd_d }}</li>
                    @else
                        <li><strong>A</strong> setara dengan 81 – 100</li>
                        <li><strong>B</strong> setara dengan 66 – 80</li>
                        <li><strong>C</strong> setara dengan 54 – 65</li>
                        <li><strong>D</strong> setara dengan 39 – 53</li>
                        <li><strong>E</strong> setara dengan 0 – 38</li>
                    @endif
                </ul>
            </li>
        </ol>
    </div>

    <script>window.print();</script>
</body>

</html>
