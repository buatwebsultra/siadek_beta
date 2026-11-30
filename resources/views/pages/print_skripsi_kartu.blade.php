@php
    $taConfig = \App\Helpers\SkripsiHelper::getConfigByJurusan($jurusan);
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Kartu Bimbingan {{ $skripsi->skripsi_jenis }} - {{ $mhs->mhs_nim }}</title>
    <style>
        .w-100 { width: 100%; }
        .text-center { text-align: center !important; vertical-align: middle !important; }
        .text-left { text-align: left !important; vertical-align: top !important; }
        .table { border-collapse: collapse; width: 100%; }
        .table td, .table th { padding: 6px; }
        .logo { position: absolute; top: 10px; left: 2px; }
        .tbl_head { border-bottom: 2px solid #000000; width: 100%; }
    </style>
    <style type="text/css" media="print">
        @page { size: portrait; }
    </style>
</head>

<body style="font-size: 10pt; max-width: 1100px; font-family: Arial, sans-serif;">
    <img class="logo" src="{{ asset($appData->app_icon) }}" alt="LOGO" width="70">
    <table class="tbl_head" border="0">
        <thead>
            <tr><th class="text-center" style="font-size: 16pt">{{ $appData->app_author }}</th></tr>
        </thead>
        <tbody>
            <tr><td class="text-center">{{ $appData->app_alamat }}</td></tr>
            <tr><td class="text-center">Email : {{ $appData->app_email }}; Telepon : {{ $appData->app_tlp }}</td></tr>
            <tr><td style="line-height: 4px">&nbsp;</td></tr>
        </tbody>
    </table>

    <div class="text-center" style="margin: 15px 0;">
        <h3 style="margin: 0; text-decoration: underline; text-transform: uppercase;">
            KARTU KONTROL BIMBINGAN {{ strtoupper($skripsi->skripsi_jenis) }}
        </h3>
    </div>

    <table class="table" border="0" style="margin-bottom: 15px;">
        <tr>
            <td width="140"><strong>Nama Mahasiswa</strong></td>
            <td width="10">:</td>
            <td>{{ $mhs->mhs_nama }}</td>
            <td width="140"><strong>{{ $taConfig['label_pembimbing1'] }}</strong></td>
            <td width="10">:</td>
            <td>{{ $skripsi->pembimbing1 ? ($skripsi->pembimbing1->ds_nama . ($skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '')) : '-' }}</td>
        </tr>
        <tr>
            <td><strong>NIM / Prodi</strong></td>
            <td>:</td>
            <td>{{ $mhs->mhs_nim }} / {{ $jurusan ? $jurusan->jur_jenjang . ' ' . $jurusan->jur_nama : '-' }}</td>
            @if ($taConfig['punya_pembimbing2'])
                <td><strong>Pembimbing II</strong></td>
                <td>:</td>
                <td>{{ $skripsi->pembimbing2 ? ($skripsi->pembimbing2->ds_nama . ($skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '')) : '-' }}</td>
            @else
                <td colspan="3"></td>
            @endif
        </tr>
        <tr>
            <td><strong>Judul {{ $taConfig['jenis_singkat'] }}</strong></td>
            <td>:</td>
            <td colspan="4"><strong>{{ $skripsi->skripsi_judul }}</strong></td>
        </tr>
    </table>

    <table class="table" border="1" style="font-size: 9.5pt;">
        <thead>
            <tr style="background-color: #f1f3f5;">
                <th width="30" class="text-center">No</th>
                <th width="90" class="text-center">Tanggal</th>
                <th width="180">Dosen Pembimbing</th>
                <th width="150">Bab / Materi</th>
                <th>Catatan / Saran Perbaikan Dosen</th>
                <th width="90" class="text-center">Status / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($skripsi->bimbingans->sortBy('bimb_tgl') as $bimb)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td class="text-center">{{ $bimb->bimb_tgl }}</td>
                    <td>{{ $bimb->dosen ? ($bimb->dosen->ds_nama . ($bimb->dosen->ds_gelar ? ', ' . $bimb->dosen->ds_gelar : '')) : '-' }}</td>
                    <td>{{ $bimb->bimb_bab }}</td>
                    <td>{{ $bimb->bimb_catatan_dosen ?? $bimb->bimb_catatan_mhs ?? '-' }}</td>
                    <td class="text-center">
                        @if ($bimb->bimb_status == 1)
                            ACC
                        @elseif ($bimb->bimb_status == 2)
                            Revisi
                        @else
                            Menunggu
                        @endif
                    </td>
                </tr>
            @empty
                @for ($i = 1; $i <= 8; $i++)
                    <tr>
                        <td class="text-center" style="height: 28px;">{{ $i }}</td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                        <td></td>
                    </tr>
                @endfor
            @endforelse
        </tbody>
    </table>

    <table class="w-100" style="margin-top: 35px;">
        <tr>
            <td width="{{ $taConfig['punya_pembimbing2'] ? '33%' : '50%' }}" class="text-center">
                {{ $taConfig['label_pembimbing1'] }}<br><br><br><br>
                <strong><u>{{ $skripsi->pembimbing1 ? ($skripsi->pembimbing1->ds_nama . ($skripsi->pembimbing1->ds_gelar ? ', ' . $skripsi->pembimbing1->ds_gelar : '')) : '....................................' }}</u></strong>
            </td>
            @if ($taConfig['punya_pembimbing2'])
                <td width="33%" class="text-center">
                    Pembimbing II<br><br><br><br>
                    <strong><u>{{ $skripsi->pembimbing2 ? ($skripsi->pembimbing2->ds_nama . ($skripsi->pembimbing2->ds_gelar ? ', ' . $skripsi->pembimbing2->ds_gelar : '')) : '....................................' }}</u></strong>
                </td>
            @endif
            <td width="{{ $taConfig['punya_pembimbing2'] ? '34%' : '50%' }}" class="text-center">
                Ketua Program Studi {{ $jurusan ? $jurusan->jur_nama : '' }}<br><br><br><br>
                <strong><u>{{ ($jurusan && $jurusan->pimpinan) ? ($jurusan->pimpinan->ds_nama . ($jurusan->pimpinan->ds_gelar ? ', ' . $jurusan->pimpinan->ds_gelar : '')) : '....................................' }}</u></strong>
            </td>
        </tr>
    </table>

    <script>window.print();</script>
</body>

</html>
