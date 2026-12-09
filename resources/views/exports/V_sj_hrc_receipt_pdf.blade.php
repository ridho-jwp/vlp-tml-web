<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page {
            margin: 0;
            size: A4 portrait;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 210mm;
        }

        .scan-page {
            height: 297mm;
            margin: 0;
            overflow: hidden;
            padding: 0;
            page-break-after: always;
            position: relative;
            text-align: center;
            width: 210mm;
        }

        .scan-page:last-child {
            page-break-after: auto;
        }

        .scan-image {
            display: block;
            height: auto;
            margin: 0 auto;
            max-height: 297mm;
            max-width: 210mm;
            width: 100%;
        }
    </style>
</head>
<body>
    @foreach ($pages as $page)
        <div class="scan-page">
            <img class="scan-image" src="{{ $page }}" alt="Scan surat jalan {{ $receipt->document_number }}">
        </div>
    @endforeach
</body>
</html>
