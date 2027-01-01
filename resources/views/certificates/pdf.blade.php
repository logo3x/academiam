<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Constancia {{ $certificate->folio }}</title>
    <style>
        @page { margin: 28px; }
        body { margin: 0; font-family: Helvetica, sans-serif; color: #152c49; text-align: center; }
        .frame { position: absolute; top: 0; left: 0; right: 0; bottom: 0; border: 4px solid #1c396b; }
        .inner { position: absolute; top: 12px; left: 12px; right: 12px; bottom: 12px; border: 1px solid #aebfd6; padding: 22px 60px; }
        .logo { height: 96px; }
        h1 { margin: 12px 0 14px; font-size: 27px; letter-spacing: 2px; }
        p { margin: 7px 0; font-size: 14px; }
        .name { margin: 8px 0; font-size: 30px; font-weight: bold; color: #08478a; }
        .course { margin: 10px 0; font-size: 20px; font-weight: bold; }
        .muted { color: #4a5f82; font-size: 12px; }
        .footer { position: absolute; left: 46px; right: 46px; bottom: 26px; }
        .footer td { vertical-align: bottom; font-size: 11px; }
        .signature { border-top: 1px solid #152c49; padding-top: 6px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="frame"></div>
    <div class="inner">
        <img class="logo" src="{{ public_path('images/logo.png') }}" alt="">
        <h1>CONSTANCIA DE ASISTENCIA</h1>
        <p>{{ $companyName }}, NIT {{ $companyTaxId }}, hace constar que</p>
        <div class="name">{{ $certificate->holder_name }}</div>
        @if ($certificate->holder_document)
            <p>{{ $certificate->holder_document }}</p>
        @endif
        <p>participó y aprobó el curso virtual</p>
        <div class="course">{{ $certificate->course_title }}</div>
        <p>con una intensidad de {{ $certificate->hours }} horas, terminado el {{ $certificate->completed_on->translatedFormat('j \d\e F \d\e Y') }}.</p>
        <p class="muted">Educación informal (Decreto 1075 de 2015, artículo 2.6.6.8). No conduce a título.</p>
    </div>
    <table class="footer" width="92%">
        <tr>
            <td width="36%" align="left">
                Folio: <strong>{{ $certificate->folio }}</strong><br>
                Expedida: {{ $certificate->issued_at->format('d/m/Y') }}<br>
                Verifica en {{ route('certificates.search') }}
            </td>
            <td width="36%" align="center">
                @if ($signerName)
                    <div class="signature"><strong>{{ $signerName }}</strong><br>{{ $signerTitle }}</div>
                @endif
            </td>
            <td width="28%" align="right"><img src="{{ $qrCode }}" width="104" height="104" alt=""></td>
        </tr>
    </table>
</body>
</html>
