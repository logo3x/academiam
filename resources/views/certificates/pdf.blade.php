<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia {{ $certificate->folio }}</title>
    <style>
        /* Carta horizontal: 1056 x 816 px a 96 ppp. Las posiciones son fijas para que siempre quepa en una hoja. */
        @page { margin: 0; }
        body { margin: 0; font-family: Helvetica, sans-serif; color: #152c49; text-align: center; }
        .frame { position: absolute; top: 28px; left: 28px; width: 992px; height: 752px; border: 4px solid #1c396b; }
        .inner { position: absolute; top: 42px; left: 42px; width: 970px; height: 730px; border: 1px solid #aebfd6; }
        .content { position: absolute; top: 66px; left: 100px; width: 856px; }
        .logo { height: 120px; }
        h1 { margin: 16px 0 20px; font-size: 32px; letter-spacing: 2px; }
        p { margin: 10px 0; font-size: 16px; }
        .name { margin: 12px 0; font-size: 36px; font-weight: bold; color: #08478a; }
        .course { margin: 14px 0; font-size: 24px; font-weight: bold; }
        .muted { color: #4a5f82; font-size: 13px; }
        .data, .signature, .qr { position: absolute; }
        .data { top: 680px; left: 72px; width: 330px; text-align: left; font-size: 12px; line-height: 1.5; }
        .signature { top: 690px; left: 408px; width: 240px; border-top: 1px solid #152c49; padding-top: 8px; font-size: 13px; }
        .qr { top: 626px; left: 860px; width: 124px; height: 124px; }
    </style>
</head>
<body>
    <div class="frame"></div>
    <div class="inner"></div>
    <div class="content">
        <img class="logo" src="{{ public_path('images/logo.png') }}" alt="">
        <h1>CONSTANCIA DE ASISTENCIA</h1>
        <p>{{ $companyName }}, NIT {{ $companyTaxId }}, hace constar que</p>
        <div class="name">{{ $certificate->holder_name }}</div>
        @if ($certificate->holder_document)
            <p>{{ $certificate->holder_document }}</p>
        @endif
        <p>{{ $certificate->enrollment->hasPassedExam() ? 'participó y aprobó el curso virtual' : 'asistió al curso virtual' }}</p>
        <div class="course">{{ $certificate->course_title }}</div>
        <p>con una intensidad de {{ $certificate->hours }} horas, terminado el {{ $certificate->completed_on->translatedFormat('j \d\e F \d\e Y') }}.</p>
        <p class="muted">Educación informal (Decreto 1075 de 2015, artículo 2.6.6.8). No conduce a título.</p>
    </div>
    <div class="data">
        Folio: <strong>{{ $certificate->folio }}</strong><br>
        Expedida: {{ $certificate->issued_at->format('d/m/Y') }}<br>
        Verifica en {{ route('certificates.search') }}
    </div>
    @if ($signerName)
        <div class="signature"><strong>{{ $signerName }}</strong><br>{{ $signerTitle }}</div>
    @endif
    <img class="qr" src="{{ $qrCode }}" alt="">
</body>
</html>
