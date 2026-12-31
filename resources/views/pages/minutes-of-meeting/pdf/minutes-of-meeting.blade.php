<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Konfirmasi MoM - {{ $mom->project->project_name }}</title>
    <style>
        @page {
            margin: 2cm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            line-height: 1.6;
            color: #111827;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #111827;
            padding-bottom: 10px;
            margin-bottom: 25px;
            text-align: center;
        }
        .header h1 {
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 0;
            font-size: 20px;
            color: #111827;
        }
        .project-info {
            background-color: #fafafa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        .project-info table {
            width: 100%;
            border: none;
        }
        .project-info td {
            border: none;
            padding: 4px 0;
            vertical-align: top;
        }
        .label {
            font-weight: bold;
            color: #6b7280;
            width: 120px;
            text-transform: uppercase;
            font-size: 10px;
        }
        .content-section {
            margin-bottom: 20px;
        }
        .section-title {
            background-color: #f0f0f0;
            padding: 6px 12px;
            font-weight: bold;
            color: #111827;
            border-left: 4px solid #1677ff;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .text-content {
            padding: 0 12px;
            font-size: 11.5px;
            white-space: pre-line; 
        }
        .task-container {
            display: table;
            width: 100%;
            margin-top: 20px;
        }
        .task-box {
            display: table-cell;
            width: 50%;
            padding: 10px;
            border: 1px solid #d9d9d9;
            vertical-align: top;
            background-color: #ffffff;
        }
        .task-box.client { border-top: 3px solid #dc2626; }
        .task-box.dev { border-top: 3px solid #16a34a; }
        
        .footer {
            margin-top: 50px;
            font-size: 9px;
            text-align: center;
            color: #9ca3af;
            border-top: 1px solid #f0f0f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Surat Konfirmasi Meeting</h1>
    </div>

    <div class="project-info">
        <table>
            <tr>
                <td class="label">Project</td>
                <td>: <strong>{{ $mom->project->project_name }}</strong></td>
                <td class="label">Tanggal</td>
                <td>: {{ $mom->meeting_date }}</td>
            </tr>
            <tr>
                <td class="label">Topik</td>
                <td>: {{ $mom->topic }}</td>
                <td class="label">Waktu</td>
                <td>: {{ $mom->meeting_time }}</td>
            </tr>
        </table>
    </div>

    <div class="content-section">
        <div class="section-title">HASIL DISKUSI</div>
        <div class="text-content">
            {{ $discussionText }}
        </div>
    </div>

        <div class="content-section">
            <div class="section-title">PESERTA & NOTED</div>
            <div class="text-content">
                <strong>Peserta:</strong> {{ $participantsText }} <br>
                <strong>Catatan:</strong> {{ $noteText }}
            </div>
        </div>

        <div class="task-container">
        <div class="task-box client">
            <div style="font-weight: bold; color: #dc2626; margin-bottom: 5px;">CLIENT TASK</div>
            <div class="text-content" style="padding: 0; font-size: 10.5px;">
                @if($hasClientTasks)
                    <ul style="padding-left: 15px; margin: 0;">
                        @foreach($clientTaskItems as $task)
                            <li>
                                {{ $task['task'] }}
                                <span style="color: #6b7280;">(DL: {{ $task['deadline'] }})</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <span style="color: #9ca3af;">Tidak ada tugas khusus.</span>
                @endif
            </div>
        </div>

        <div style="display: table-cell; width: 2%;"></div> 

        <div class="task-box dev">
            <div style="font-weight: bold; color: #16a34a; margin-bottom: 5px;">DEVELOPER TASK</div>
            <div class="text-content" style="padding: 0; font-size: 10.5px;">
                @if($hasDevTasks)
                    <ul style="padding-left: 15px; margin: 0;">
                        @foreach($devTaskItems as $task)
                            <li>
                                <strong>[{{ $task['case_code'] }}]</strong>
                                {{ $task['task'] }}
                                <br><small style="color: #6b7280;">Deadline: {{ $task['deadline'] }}</small>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <span style="color: #9ca3af;">Tidak ada tugas khusus.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="content-section" style="margin-top: 20px;">
        <div class="section-title">LAMPIRAN</div>
        <div class="text-content">
            @if($attachmentText !== '')
                {{ $attachmentText }}
            @else
                Tidak ada lampiran.
            @endif
        </div>
    </div>

    <div class="footer">
        Dokumen ini dihasilkan secara otomatis dan merupakan catatan resmi hasil pertemuan.
    </div>

</body>
</html>