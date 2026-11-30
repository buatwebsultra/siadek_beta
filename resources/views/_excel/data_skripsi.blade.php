@php
    $statusMap = [
        0 => 'Menunggu Verifikasi',
        1 => 'Disetujui / Bimbingan',
        2 => 'Revisi / Ditolak',
        3 => 'Seminar Proposal',
        4 => 'Seminar Hasil',
        5 => 'Sidang Akhir',
        6 => 'Lulus / Selesai',
    ];
    $punyaP2 = $taConfig['punya_pembimbing2'] ?? true;
    $labelP1 = strtoupper($taConfig['label_pembimbing1'] ?? 'PEMBIMBING I');
@endphp
<table border="1">
    <thead>
        <tr style="background-color: #d9edf7; font-weight: bold;">
            <th>NO</th>
            <th>NIM</th>
            <th>NAMA MAHASISWA</th>
            <th>ANGKATAN</th>
            <th>PROGRAM STUDI</th>
            <th>TAHUN AJARAN</th>
            <th>JENIS</th>
            <th>NIDN/NUPTK {{ $labelP1 }}</th>
            <th>NAMA {{ $labelP1 }}</th>
            @if ($punyaP2)
                <th>NIDN/NUPTK PEMBIMBING II</th>
                <th>NAMA PEMBIMBING II</th>
            @endif
            <th>NIDN/NUPTK PENGUJI I</th>
            <th>NAMA PENGUJI I</th>
            <th>NIDN/NUPTK PENGUJI II</th>
            <th>NAMA PENGUJI II</th>
            <th>NOMOR SK</th>
            <th>TAHAP &amp; JADWAL UJIAN</th>
            <th>NILAI AKHIR</th>
            <th>GRADE</th>
            <th>STATUS</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($items as $row)
            @php
                $mhs = $row->mahasiswa;
                $jur = $row->jurusan ?? ($mhs ? $mhs->jurusan : null);
                $rowCfg = \App\Helpers\SkripsiHelper::getConfigByJurusan($jur);
                $p1 = $row->pembimbing1;
                $p2 = $row->pembimbing2;
                $u1 = $row->penguji1;
                $u2 = $row->penguji2;
                $jadwalStr = trim(($row->skripsi_sidang_tahap ?? '') . ($row->skripsi_sidang_tgl ? ' (' . $row->skripsi_sidang_tgl . ' ' . ($row->skripsi_sidang_jam ?? '') . ' - ' . ($row->skripsi_sidang_ruang ?? '') . ')' : ''));
            @endphp
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $mhs ? $mhs->mhs_nim : '-' }}</td>
                <td>{{ $mhs ? $mhs->mhs_nama : '-' }}</td>
                <td>{{ $mhs ? $mhs->mhs_angkatan : '-' }}</td>
                <td>{{ $jur ? ($jur->jur_jenjang . ' ' . $jur->jur_nama) : '-' }}</td>
                <td>{{ $row->ta ? $row->ta->ta_kode : '-' }}</td>
                <td>{{ $rowCfg['jenis_nama'] }}</td>
                <td>{{ $p1 ? ($p1->ds_nip ?: '-') : '-' }}</td>
                <td>{{ $p1 ? trim($p1->ds_nama . ($p1->ds_gelar ? ', ' . $p1->ds_gelar : '')) : '-' }}</td>
                @if ($punyaP2)
                    <td>{{ $rowCfg['punya_pembimbing2'] ? ($p2 ? ($p2->ds_nip ?: '-') : '-') : '-' }}</td>
                    <td>{{ $rowCfg['punya_pembimbing2'] ? ($p2 ? trim($p2->ds_nama . ($p2->ds_gelar ? ', ' . $p2->ds_gelar : '')) : '-') : '-' }}</td>
                @endif
                <td>{{ $u1 ? ($u1->ds_nip ?: '-') : '-' }}</td>
                <td>{{ $u1 ? trim($u1->ds_nama . ($u1->ds_gelar ? ', ' . $u1->ds_gelar : '')) : '-' }}</td>
                <td>{{ $u2 ? ($u2->ds_nip ?: '-') : '-' }}</td>
                <td>{{ $u2 ? trim($u2->ds_nama . ($u2->ds_gelar ? ', ' . $u2->ds_gelar : '')) : '-' }}</td>
                <td>{{ $row->skripsi_no_sk ?? '-' }}</td>
                <td>{{ $jadwalStr !== '' ? $jadwalStr : '-' }}</td>
                <td>{{ $row->skripsi_nilai_akhir ?? '-' }}</td>
                <td>{{ $row->skripsi_grade ?? '-' }}</td>
                <td>{{ $statusMap[$row->skripsi_status] ?? '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
