<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan Panggilan - {{ $kategori }}</title>
    <style>
        body {
            font-family: sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        th,
        td {
            border: 1px solid #999;
            padding: 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #eee;
        }

        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }

        img {
            max-width: 80px;
            height: auto;
            display: block;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>

    @foreach ($dataChunks as $chunkIndex => $panggilan)
    <h2 style="text-align: center">
        DATA TELEPON MASUK LAYANAN POLISI 110 POLDA D.I YOGYAKARTA <br>
        &lt; {{ strtoupper($kategori) }} &gt;
    </h2>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No Laporan</th>
                <th>Nomor Telepon</th>
                <th>Jumlah Panggilan</th>
                <th>Nama Pelapor</th>
                <th>Waktu Laporan</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Dokumentasi</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($panggilan as $index => $row)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $row->no_laporan }}</td>
                <td>{{ $row->nomor_telepon }}</td>
                <td>{{ $row->jumlah_panggilan }}x</td>
                <td>{{ $row->nama_pelapor }}</td>
                <td>{{ \Carbon\Carbon::parse($row->waktu_laporan)->format('d/m/Y H:i') }}</td>
                <td>{{ $row->kategori }}</td>
                <td>{{ $row->status }}</td>
                <td>
                    @php
                    $path = public_path('dokumentasi/' . $row->dokumentasi);
                    $type = pathinfo($path, PATHINFO_EXTENSION);
                    $src = (file_exists($path) && in_array($type, ['jpg','jpeg','png']))
                    ? 'data:image/' . $type . ';base64,' . base64_encode(file_get_contents($path))
                    : null;
                    @endphp

                    @if ($src)
                    <img src="{{ $src }}">
                    @else
                    -
                    @endif
                </td>
                <td>{{ $row->keterangan ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if (!$loop->last)
    <div class="page-break"></div>
    @endif
    @endforeach

</body>

</html>