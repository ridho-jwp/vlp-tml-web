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
        }

        .scan-page {
            align-items: center;
            box-sizing: border-box;
            display: table;
            height: 297mm;
            page-break-after: always;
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
            width: auto;
        }

        .page-content {
            display: table-cell;
            vertical-align: middle;
        }
    </style>
</head>
<body>
    @foreach ($pages as $page)
        <div class="scan-page">
            <div class="page-content">
                <img class="scan-image" src="{{ $page }}" alt="Scan surat jalan {{ $receipt->document_number }}">
            </div>
        </div>
    @endforeach
</body>
</html>
