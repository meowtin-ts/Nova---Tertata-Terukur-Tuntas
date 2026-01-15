<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Surat Konfirmasi MoM</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td, th {
            border: 1px solid #000;
            padding: 6px;
        }
    </style>
</head>
<body>

<h3 style="text-align:center;">SURAT KONFIRMASI</h3>

<p><strong>Project:</strong> {{ $mom->project->project_name }}</p>
<p><strong>Tanggal:</strong> {{ $mom->meeting_date }}</p>
<p><strong>Waktu:</strong> {{ $mom->meeting_time }}</p>
<p><strong>Topik:</strong> {{ $mom->topic }}</p>

<hr>

<p><strong>Hasil Diskusi:</strong></p>
<p>{{ $mom->discussion_result }}</p>

</body>
</html>
