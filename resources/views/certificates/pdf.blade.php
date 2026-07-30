<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $certificateNumber }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #1f2933;
            text-align: center;
            padding: 60px;
        }

        .border {
            border: 6px solid #1d4ed8;
            padding: 50px;
        }

        .logo {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 4px;
            color: #1d4ed8;
        }

        .title {
            font-size: 34px;
            font-weight: bold;
            margin: 30px 0 10px;
            text-transform: uppercase;
        }

        .subtitle {
            font-size: 14px;
            color: #52606d;
        }

        .name {
            font-size: 28px;
            font-weight: bold;
            margin: 25px 0 5px;
            color: #1d4ed8;
        }

        .department {
            font-size: 14px;
            color: #52606d;
            margin-bottom: 30px;
        }

        .meta {
            font-size: 12px;
            color: #7b8794;
            margin-top: 40px;
        }
    </style>
</head>

<body>
    <div class="border">
        <div class="logo">Power in AI</div>

        <div class="title">Certificate of Completion</div>
        <div class="subtitle">This certificate is proudly presented to</div>

        <div class="name">{{ $userName }}</div>
        <div class="department">{{ $department }}</div>

        <div class="subtitle">for successfully completing the required training program.</div>

        <div class="meta">
            Certificate No: {{ $certificateNumber }} &nbsp;&bull;&nbsp; Issued: {{ $issuedAt }}
        </div>
    </div>
</body>

</html>
