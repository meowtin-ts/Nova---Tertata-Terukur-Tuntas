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
            color: #333;
            margin: 0;
            padding: 0;
        }
        .header {
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 10px;
            margin-bottom: 25px;
            text-align: center;
        }
        .header h1 {
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 0;
            font-size: 20px;
            color: #2c3e50;
        }
        .project-info {
            background-color: #f8f9fa;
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
            color: #7f8c8d;
            width: 120px;
            text-transform: uppercase;
            font-size: 10px;
        }
        .content-section {
            margin-bottom: 20px;
        }
        .section-title {
            background-color: #ecf0f1;
            padding: 6px 12px;
            font-weight: bold;
            color: #2c3e50;
            border-left: 4px solid #3498db;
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
            border: 1px solid #dee2e6;
            vertical-align: top;
            background-color: #fff;
        }
        .task-box.client { border-top: 3px solid #e74c3c; }
        .task-box.dev { border-top: 3px solid #2ecc71; }
        
        .footer {
            margin-top: 50px;
            font-size: 9px;
            text-align: center;
            color: #bdc3c7;
            border-top: 1px solid #eee;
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

    @php
        $participantsText = is_array($mom->participants)
            ? implode(', ', $mom->participants)
            : trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], [', ', "\n", "\n"], (string) ($mom->participants ?? ''))), ", \n");
        $discussionText = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], (string) ($mom->discussion_result ?? ''))));
        $noteText = trim(strip_tags(str_replace(['</li>', '<br>', '</p>'], ["\n", "\n", "\n"], (string) ($mom->note ?? ''))));
        $clientTasks = is_array($mom->client_tasks) ? $mom->client_tasks : (json_decode((string) $mom->client_tasks, true) ?? []);
        $devTasks = is_array($mom->developer_tasks) ? $mom->developer_tasks : (json_decode((string) $mom->developer_tasks, true) ?? []);
        $attachmentList = is_array($mom->attachments) ? $mom->attachments : (json_decode((string) $mom->attachments, true) ?? []);
    @endphp

    <div class="content-section">
        <div class="section-title">HASIL DISKUSI</div>
        <div class="text-content">
            {{ $discussionText !== '' ? $discussionText : '-' }}
        </div>
    </div>

        <div class="content-section">
            <div class="section-title">PESERTA & NOTED</div>
            <div class="text-content">
                <strong>Peserta:</strong> {{ $participantsText !== '' ? $participantsText : '-' }} <br>
                <strong>Catatan:</strong> {{ $noteText !== '' ? $noteText : '-' }}
            </div>
        </div>

        <div class="task-container">
        <div class="task-box client">
            <div style="font-weight: bold; color: #e74c3c; margin-bottom: 5px;">CLIENT TASK</div>
            <div class="text-content" style="padding: 0; font-size: 10.5px;">
                @if(is_array($clientTasks) && count($clientTasks) > 0 && !empty($clientTasks[0]['task']))
                    <ul style="padding-left: 15px; margin: 0;">
                        @foreach($clientTasks as $task)
                            @if(!empty($task['task']))
                                <li>
                                    {{ $task['task'] }} 
                                    <span style="color: #7f8c8d;">(DL: {{ $task['deadline'] ?? '-' }})</span>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <span style="color: #bdc3c7;">Tidak ada tugas khusus.</span>
                @endif
            </div>
        </div>

        <div style="display: table-cell; width: 2%;"></div> 

        <div class="task-box dev">
            <div style="font-weight: bold; color: #2ecc71; margin-bottom: 5px;">DEVELOPER TASK</div>
            <div class="text-content" style="padding: 0; font-size: 10.5px;">
                @if(is_array($devTasks) && count($devTasks) > 0 && !empty($devTasks[0]['task']))
                    <ul style="padding-left: 15px; margin: 0;">
                        @foreach($devTasks as $task)
                            @if(!empty($task['task']))
                                <li>
                                    <strong>[{{ $task['case_code'] ?? 'N/A' }}]</strong> 
                                    {{ $task['task'] }}
                                    <br><small style="color: #7f8c8d;">Deadline: {{ $task['deadline'] ?? '-' }}</small>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <span style="color: #bdc3c7;">Tidak ada tugas khusus.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="content-section" style="margin-top: 20px;">
        <div class="section-title">LAMPIRAN</div>
        <div class="text-content">
            @if(is_array($attachmentList) && count($attachmentList) > 0)
                {{ implode(', ', $attachmentList) }}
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