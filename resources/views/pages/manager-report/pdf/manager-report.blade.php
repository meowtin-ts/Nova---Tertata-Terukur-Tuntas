<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Manager</title>
</head>
<body style="font-family: Helvetica, Arial, sans-serif; line-height: 1.5; color: #1f2937; margin: 0; padding: 0; font-size: 11px;">

    <div style="border-bottom: 2px solid #1b4f9c; padding-bottom: 10px; margin-bottom: 18px;">
        <h1 style="margin: 0; font-size: 18px; color: #1b4f9c;">Laporan Manager</h1>
        <div style="font-size: 10px; color: #6b7280; margin-top: 4px;">
            Dibuat oleh: <strong>{{ $generatedBy }}</strong> &middot;
            Tanggal: {{ $generatedAt->format('d-m-Y H:i') }}
        </div>
    </div>

    <div style="margin-bottom: 18px;">
        <div style="font-weight: bold; font-size: 12px; margin-bottom: 8px; color: #1b4f9c;">Ringkasan</div>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">Total Project</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['total'] ?? 0 }}</div>
                </td>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">Perencanaan</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['planning'] ?? 0 }}</div>
                </td>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">Berjalan</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['running'] ?? 0 }}</div>
                </td>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">Selesai</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['completed'] ?? 0 }}</div>
                </td>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">Dibatalkan</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['cancelled'] ?? 0 }}</div>
                </td>
                <td style="border: 1px solid #d1d5db; padding: 8px; text-align: center; width: 16%;">
                    <div style="font-size: 9px; color: #6b7280;">MoM Bulan Ini</div>
                    <div style="font-size: 16px; font-weight: bold;">{{ $stats['total_mom'] ?? 0 }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="6" style="border: 1px solid #d1d5db; padding: 8px; text-align: center;">
                    Tindak lanjut MoM &mdash;
                    Total Tugas: <strong>{{ $stats['total_task'] ?? 0 }}</strong> &middot;
                    Tugas Developer: <strong>{{ $stats['developer'] ?? 0 }}</strong> &middot;
                    Tugas Klien: <strong>{{ $stats['client'] ?? 0 }}</strong>
                </td>
            </tr>
        </table>
    </div>

    <div style="margin-bottom: 18px;">
        <div style="font-weight: bold; font-size: 12px; margin-bottom: 8px; color: #1b4f9c;">Progres Project</div>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f3f4f6;">
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 5%;">No</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left;">Nama Project</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 18%;">Client</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 12%;">Status</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 9%;">Progres</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 12%;">Tenggat</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 14%;">PIC</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($projects as $project)
                    <tr>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $loop->iteration }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $project->project_name }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $project->client->client_name ?? '-' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $project->status ?? 'planning' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ (int) ($project->progress ?? 0) }}%</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $project->end_date ? $project->end_date->format('d-m-Y') : '-' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $project->pic_internal ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="border: 1px solid #d1d5db; padding: 8px; text-align: center; color: #6b7280;">Tidak ada data project.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        <div style="font-weight: bold; font-size: 12px; margin-bottom: 8px; color: #1b4f9c;">Daftar Minutes of Meeting</div>
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f3f4f6;">
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 5%;">No</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left;">Project</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 24%;">Topik</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 12%;">Tanggal</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 9%;">Waktu</th>
                    <th style="border: 1px solid #d1d5db; padding: 6px; text-align: left; width: 16%;">Lokasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($moms as $mom)
                    <tr>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $loop->iteration }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $mom->project->project_name ?? '-' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $mom->topic }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $mom->meeting_date ? $mom->meeting_date->format('d-m-Y') : '-' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $mom->meeting_time ? \Carbon\Carbon::parse($mom->meeting_time)->format('H:i') : '-' }}</td>
                        <td style="border: 1px solid #d1d5db; padding: 6px;">{{ $mom->location ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="border: 1px solid #d1d5db; padding: 8px; text-align: center; color: #6b7280;">Tidak ada data MoM.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 24px; border-top: 1px solid #e5e7eb; padding-top: 8px; font-size: 9px; color: #9ca3af; text-align: center;">
        Dokumen ini dihasilkan otomatis oleh sistem Nova.
    </div>

</body>
</html>
