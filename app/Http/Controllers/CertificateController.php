<?php

namespace App\Http\Controllers;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        return view('certificates.index', [
            'certificates' => Certificate::query()
                ->whereRelation('enrollment', 'user_id', $request->user()->id)
                ->latest('id')
                ->get(),
        ]);
    }

    public function download(Request $request, Certificate $certificate, CertificateService $certificates): Response
    {
        $canDownload = $request->user()->isAdmin() || $certificate->enrollment->user_id === $request->user()->id;

        abort_unless($canDownload, 404);
        abort_unless($certificate->status === CertificateStatus::Valid, 410, 'Esta constancia ya no está vigente.');

        return $certificates->pdf($certificate)->download("constancia-{$certificate->folio}.pdf");
    }

    public function search(Request $request): View|RedirectResponse
    {
        $folio = Str::upper(trim((string) $request->string('folio')));
        $certificate = $folio !== '' ? Certificate::query()->where('folio', $folio)->first() : null;

        return view('certificates.verify', ['folio' => $folio, 'certificate' => $certificate]);
    }

    public function show(Certificate $certificate): View
    {
        return view('certificates.verify', ['folio' => $certificate->folio, 'certificate' => $certificate]);
    }
}
