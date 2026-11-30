<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Kartu Rencana Studi</title>
    <style>
        .w-100 {
            width: 100%;
        }

        .w-95 {
            width: 100%;
        }

        .text-center {
            text-align: center !important;
            vertical-align: middle !important;
        }

        .text-left {
            text-align: left !important;
            vertical-align: middle !important;
        }

        .table {
            border-collapse: collapse;
        }

        .table tr>td,
        th {
            padding: 5px;
            vertical-align: middle
        }

        .logo {
            position: absolute;
            z-index: 99999;
            top: 10px;
            left: 2px;
        }

        .tbl_head {
            border-bottom: 2px solid #000000
        }
    </style>
    <style type="text/css" media="print">
        @page {
            size: portrait;
        }
    </style>
</head>

<body style="font-size: 10pt; max-width: 1200px">
    @if (empty($krss) || count($krss) <= 0)
        <div style="margin: 60px auto; max-width: 520px; padding: 24px; border: 1px solid #f0ad4e; border-radius: 8px; background: #fcf8e3; font-family: Arial, sans-serif; text-align: center;">
            <h3 style="margin-top: 0; color: #8a6d3b;">Belum Ada Mata Kuliah pada KRS</h3>
            <p style="color: #555;">Mahasiswa <strong>{{ $mhs->mhs_nama ?? '-' }} ({{ $mhs->mhs_nim ?? '-' }})</strong> belum mengambil mata kuliah pada Tahun Ajaran <strong>{{ $ta->ta_kode ?? '-' }}</strong>.</p>
            <button onclick="window.close()" style="padding: 8px 18px; cursor: pointer; background: #337ab7; color: #fff; border: none; border-radius: 4px;">Tutup Halaman</button>
        </div>
    @else
    <img class="logo" src="{{ asset($appData->app_icon) }}" alt="LOGO" width="70">
    <table class="tbl_head w-95" border="0">
        <thead>
            <tr>
                <th class="text-center" style="font-size: 18pt">{{ $appData->app_author }}</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">{{ $appData->app_alamat }}</td>
            </tr>
            <tr>
                <td class="text-center">Email : {{ $appData->app_email }}; Telepon : {{ $appData->app_tlp }}</td>
            </tr>
            <tr>
                <td style="line-height: 3px">.</td>
            </tr>
        </tbody>
    </table>

    <table class="table w-95" border="0">
        <thead>
            <tr>
                <th colspan="6" class="text-center" style="text-transform: uppercase; line-height: 70px"><u>Kartu
                        Rencana Studi (KRS)</u></th>
            </tr>
            <tr>
                <th class="text-left" width="100">Nama</th>
                <th class="text-left" width="10">:</th>
                <th class="text-left">{{ $mhs->mhs_nama }}</th>
                <th class="text-left" width="90">Jurusan/Prodi</th>
                <th class="text-left" width="10">:</th>
                <th class="text-left">{{ $mhs->jurusan ? $mhs->jurusan->jur_nama : '-' }}</th>
            </tr>
            <tr>
                <th class="text-left">NIM</th>
                <th class="text-left">:</th>
                <th class="text-left">{{ $mhs->mhs_nim }}</th>
                <th class="text-left">Jenjang</th>
                <th class="text-left">:</th>
                <th class="text-left">{{ $mhs->jurusan ? $mhs->jurusan->jur_jenjang : '-' }}</th>
            </tr>
            <tr>
                <th class="text-left">Tahun Ajaran</th>
                <th class="text-left">:</th>
                <th class="text-left">{{ $ta ? $ta->ta_kode : '-' }}</th>
                <th class="text-left" colspan="3"></th>
            </tr>
        </thead>
    </table>
    <div style="width: 100%; height: 20px;"></div>
    <table class="table w-95" border="1" style="font-size: 9pt">
        <thead>
            <tr>
                <th class="text-center">No</th>
                <th class="text-center">Kode</th>
                <th class="text-center">Mata Kuliah</th>
                <th class="text-center">Dosen</th>
                <th class="text-center">Ruang</th>
                <th class="text-center">Hari / Jadwal</th>
                <th class="text-center">Semester</th>
                <th class="text-center">SKS</th>
            </tr>
        </thead>
        <tbody>
            @php
                $sks = 0;
            @endphp
            @foreach ($krss as $krs)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}.</td>
                    <td>{{ $krs->matkul->matkul_kode }}</td>
                    <td>{{ $krs->matkul->matkul_nama }}</td>
                    <td>
                        @forelse ($krs->dosens as $ds)
                            @if($ds)
                            - {{ $ds->ds_nama }}{{ $ds->ds_gelar ? ', ' . $ds->ds_gelar : '' }} <br>
                            @endif
                        @empty
                            -
                        @endforelse
                    </td>
                    <td class="text-center">{{ ($krs->matkul && $krs->matkul->ruang) ? $krs->matkul->ruang->ruang_nama : '-' }}</td>
                    <td class="text-center">
                        {{ $krs->matkul->matkul_hari ? ($krs->matkul->matkul_hari . ', ') : '' }}{{ $krs->matkul->matkul_jadwal ? date('H:i', strtotime($krs->matkul->matkul_jadwal)) : '-' }} s/d {{ $krs->matkul->matkul_end ? date('H:i', strtotime($krs->matkul->matkul_end)) : '-' }}
                    </td>
                    <td class="text-center">{{ $krs->matkul->matkul_semester }}</td>
                    <td class="text-center">{{ $krs->matkul->matkul_sks }}</td>
                </tr>
                @php
                    $sks = $sks + $krs->matkul->matkul_sks;
                @endphp
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7" class="text-center">Total SKS Terdaftar</th>
                <th class="text-center">{{ $sks }}</th>
            </tr>
        </tfoot>
    </table>
    <br><br>
    <table class="w-95">
        <thead>
            <tr>
                <th class="text-center"></th>
                <th class="text-center"></th>
                <td class="text-center"></td>
            </tr>
            <tr>
                <th class="text-center" style="width: 30%"></th>
                <th class="text-center" style="width: 35%">Menyetujui</th>
                <th class="text-center" style="width: 35%">Mengetahui</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">Mahasiswa</td>
                <td class="text-center">Pembimbing Akademik</td>
                <td class="text-center">Ketua Jurusan/Program Studi <br> {{ $jurusan ? $jurusan->jur_nama : '-' }}</td>
            </tr>
            <tr>
                <td class="text-center" style="line-height: 60px; color: #fff">.</td>
                <td class="text-center"></td>
                <td class="text-center"></td>
            </tr>
            <tr>
                <td class="text-center">
                    <strong><u>{{ $mhs->mhs_nama }}</u></strong><br>
                    NIM. {{ $mhs->mhs_nim }}
                </td>
                <td class="text-center">
                    @if ($mhs->pembimbing)
                        <strong><u>{{ $mhs->pembimbing->ds_nama . ($mhs->pembimbing->ds_gelar ? ', ' . $mhs->pembimbing->ds_gelar : '') }}</u></strong><br>
                        NIDN/NUPTK. {{ $mhs->pembimbing->ds_nip ?? '-' }}
                    @else
                        ( ........................................ )
                    @endif
                </td>
                <td class="text-center">
                    @if ($jurusan && $jurusan->pimpinan)
                        <strong><u>{{ $jurusan->pimpinan->ds_nama . ($jurusan->pimpinan->ds_gelar ? ', ' . $jurusan->pimpinan->ds_gelar : '') }}</u></strong><br>
                        NIDN/NUPTK. {{ $jurusan->pimpinan->ds_nip ?? '-' }}
                    @else
                        ( ........................................ )
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <script>
        window.print();
    </script>
    @endif
</body>

</html>
