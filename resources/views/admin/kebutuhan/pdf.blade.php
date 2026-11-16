<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kebutuhan</title>
    <style>
        @page { margin: 10mm 8mm 14mm 8mm; }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 7.5pt;
            color: #111827;
            margin: 0;
        }

        h1 { font-size: 13pt; margin: 0 0 1mm; }
        .meta { font-size: 7.5pt; color: #4b5563; margin-bottom: 3mm; }

        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        th, td {
            border: 0.4pt solid #9ca3af;
            padding: 0.9mm 1.1mm;
            vertical-align: top;
        }

        th {
            background: #e5e7eb;
            font-size: 7pt;
            text-align: left;
        }

        .center { text-align: center; }
        .muted { color: #9ca3af; }

        .group-pensiun, .cell-pensiun { background: #fef2f2; }
        .group-kebutuhan, .cell-kebutuhan { background: #fffbeb; }

        .val-pensiun { color: #dc2626; font-weight: bold; }
        .val-kebutuhan { color: #ea580c; font-weight: bold; }

        .row-root { background: #dbeafe; font-weight: bold; }
        .row-unor { background: #f3f4f6; font-weight: bold; }
        .row-jabatan { background: #ffffff; }

        .emp { font-size: 6.8pt; margin-bottom: 0.3mm; }
    </style>
</head>
<body>
    <h1>Kebutuhan — Unit Organisasi &amp; Jabatan</h1>
    <div class="meta">
        Dicetak: {{ $generatedAt }}
        @if($opdName)
            &nbsp;·&nbsp; Perangkat Daerah: {{ $opdName }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2" class="center" style="width: 7mm;">No</th>
                <th rowspan="2" style="width: 68mm;">Nama</th>
                <th rowspan="2" class="center" style="width: 9mm;">Kelas</th>
                <th rowspan="2" class="center" style="width: 11mm;">Keb.</th>
                <th rowspan="2" class="center" style="width: 13mm;">Bezetting</th>
                <th colspan="5" class="center group-pensiun">Proyeksi Pensiun</th>
                <th colspan="5" class="center group-kebutuhan">Proyeksi Kebutuhan</th>
                <th rowspan="2" style="width: 68mm;">NIP / Nama</th>
            </tr>
            <tr>
                @foreach($tahunLabels as $tahun)
                    <th class="center cell-pensiun">{{ $tahun }}</th>
                @endforeach
                @foreach($tahunLabels as $tahun)
                    <th class="center cell-kebutuhan">{{ $tahun }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($tree as $row)
                @php
                    $level = (int) $row['level'];
                    $isUnor = $row['type'] === 'unor';
                    $rowClass = $level === 0 ? 'row-root' : ($isUnor ? 'row-unor' : 'row-jabatan');
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="center">{{ $loop->iteration }}</td>
                    <td style="padding-left: {{ 1.5 + max(0, $level - 1) * 4.5 }}mm;">
                        {{ $row['nama_jabatan'] }}
                        @if($isUnor)
                            <span class="muted">[Unit Organisasi]</span>
                        @endif
                        @if(!empty($row['jenjang']))
                            <span class="muted">({{ $row['jenjang'] }})</span>
                        @endif
                    </td>
                    <td class="center">{{ $row['kelas_jabatan'] ?? '-' }}</td>
                    <td class="center">{{ $row['kebutuhan'] ?? 0 }}</td>
                    <td class="center">{{ $row['bezetting'] ?? 0 }}</td>

                    @for($n = 1; $n <= 5; $n++)
                        @php $val = (int) ($row['pensiun_proyeksi'][$n] ?? 0); @endphp
                        <td class="center cell-pensiun {{ $val > 0 ? 'val-pensiun' : 'muted' }}">{{ $val }}</td>
                    @endfor

                    @for($n = 1; $n <= 5; $n++)
                        @php $val = (int) ($row['kebutuhan_proyeksi'][$n] ?? 0); @endphp
                        <td class="center cell-kebutuhan {{ $val > 0 ? 'val-kebutuhan' : 'muted' }}">{{ $val }}</td>
                    @endfor

                    <td>
                        @forelse($row['pegawai_pensiun'] as $peg)
                            <div class="emp">{{ $peg['nip'] }} — {{ $peg['nama'] }}</div>
                        @empty
                            <span class="muted">-</span>
                        @endforelse
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
