<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bezetting</title>
    <style>
        @page { margin: 12mm 10mm 16mm 10mm; }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
            color: #111827;
            margin: 0;
        }

        h1 { font-size: 14pt; margin: 0 0 1mm; }
        .meta { font-size: 8pt; color: #4b5563; margin-bottom: 4mm; }

        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        th, td {
            border: 0.4pt solid #9ca3af;
            padding: 1.2mm 1.5mm;
            vertical-align: top;
        }

        th {
            background: #e5e7eb;
            font-size: 7.5pt;
            text-align: left;
        }

        .center { text-align: center; }
        .muted { color: #6b7280; }
        .badge {
            background: #ede9fe;
            color: #6d28d9;
            padding: 0 1mm;
            border-radius: 1mm;
            font-size: 6.5pt;
        }
        .neg { color: #dc2626; font-weight: bold; }
        .pos { color: #16a34a; font-weight: bold; }
        .zero { color: #6b7280; }

        .row-root { background: #dbeafe; font-weight: bold; }
        .row-unor { background: #f3f4f6; font-weight: bold; }
        .row-jabatan { background: #ffffff; }

        .emp { font-size: 7pt; margin-bottom: 0.4mm; }
    </style>
</head>
<body>
    <h1>Bezetting — Unit Organisasi &amp; Jabatan</h1>
    <div class="meta">
        Dicetak: {{ $generatedAt }}
        @if($opdName)
            &nbsp;·&nbsp; Perangkat Daerah: {{ $opdName }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th class="center" style="width: 8mm;">No</th>
                <th>Nama</th>
                <th class="center" style="width: 13mm;">Kelas</th>
                <th class="center" style="width: 17mm;">Kebutuhan</th>
                <th class="center" style="width: 17mm;">Bezetting</th>
                <th class="center" style="width: 15mm;">Selisih</th>
                <th style="width: 58mm;">NIP / Nama</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tree as $row)
                @php
                    $level = (int) $row['level'];
                    $isUnor = $row['type'] === 'unor';
                    $selisih = (int) ($row['selisih'] ?? 0);
                    $selisihClass = $selisih < 0 ? 'neg' : ($selisih > 0 ? 'pos' : 'zero');
                    $rowClass = $level === 0 ? 'row-root' : ($isUnor ? 'row-unor' : 'row-jabatan');
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="center">{{ $loop->iteration }}</td>
                    <td style="padding-left: {{ 1.5 + max(0, $level - 1) * 5 }}mm;">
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
                    <td class="center {{ $selisihClass }}">{{ $selisih }}</td>
                    <td>
                        @forelse($row['pegawai'] as $peg)
                            <div class="emp">
                                {{ $peg['nip'] }} — {{ $peg['nama'] }}
                                @foreach(($peg['tugas_tambahan'] ?? []) as $tugas)
                                    <span class="badge">{{ $tugas }}</span>
                                @endforeach
                            </div>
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
