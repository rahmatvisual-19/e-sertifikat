<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle ?? 'Sertifikat' }}</title>
    <style>
        @foreach ($fontFaces as $face)
        @font-face {
            font-family: '{{ $face['family'] }}';
            font-style: normal;
            font-weight: {{ $face['weight'] }};
            src: url("{{ $face['path'] }}") format('truetype');
        }
        @endforeach

        @page {
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 297mm;
            height: 209.8mm;
            overflow: hidden;
            font-family: 'Poppins', 'DejaVu Sans', sans-serif;
        }

        .certificate-canvas {
            position: relative;
            width: 297mm;
            height: 209.8mm;
            overflow: hidden;
        }

        .certificate-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }

        .text-layer {
            position: absolute;
            width: 100%;
            white-space: nowrap;
            line-height: 1;
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<body>
    <div class="certificate-canvas">
        <img class="certificate-bg" src="{{ $imageDataUri }}" alt="Template Sertifikat">

        @foreach ($renderedLayers as $layer)
            <div
                class="text-layer"
                style="
                    font-family: {!! $layer['font_family'] !!};
                    font-weight: {{ $layer['font_weight'] }};
                    font-style: {{ $layer['font_style'] }};
                    text-align: {{ $layer['text_align'] }};
                    left: {{ $layer['left_percent'] }}%;
                    top: {{ $layer['top_px'] }}px;
                    font-size: {{ $layer['font_size'] }}px;
                    color: {{ $layer['color'] }};
                "
            >{{ $layer['text'] }}</div>
        @endforeach
    </div>
</body>
</html>
