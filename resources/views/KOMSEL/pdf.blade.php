<!DOCTYPE html>
<html>
<head><meta charset="utf-8">
    <title>Daftar Anggota</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; color: #333; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #444; padding-bottom: 10px; }
        .info { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #f2f2f2; border: 1px solid #ddd; padding: 10px; text-align: left; }
        td { border: 1px solid #ddd; padding: 8px; }
        .footer { margin-top: 30px; font-size: 10px; text-align: right; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h2 style="margin:0;">DAFTAR ANGGOTA KOMSEL</h2>
        <h3 style="margin:5px 0; color: #4f46e5;">{{ $komselName }}</h3>
    </div>

    <div class="info">
        <p><strong>Nama Leader:</strong> {{ $leaderName }}</p>
        <p><strong>Tanggal Cetak:</strong> {{ $date }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px; text-align: center;">No</th>
                <th>Nama Lengkap</th>
                <th>No. WhatsApp</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            @foreach($members as $index => $m)
            @php $m = (array)$m; @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td>{{ $m['nama'] ?? $m['name'] ?? '-' }}</td>
                <td>{{ $m['no_hp'] ?? $m['phone'] ?? '-' }}</td>
                <td>{{ $m['email'] ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Dicetak otomatis via TIME System - {{ now()->format('H:i:s') }}
    </div>
</body>
</html>