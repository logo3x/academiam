<?php

namespace App\Services;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Notifications\CertificateIssued;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function issue(Enrollment $enrollment): Certificate
    {
        return DB::transaction(function () use ($enrollment): Certificate {
            $certificate = Certificate::query()->create([
                'enrollment_id' => $enrollment->id,
                'code' => Str::random(40),
                'holder_name' => $enrollment->user->name,
                'holder_document' => $enrollment->user->documentLabel(),
                'course_title' => $enrollment->course->title,
                'hours' => $enrollment->course->hours,
                'completed_on' => $enrollment->completed_at ?? now(),
                'status' => CertificateStatus::Valid,
                'issued_at' => now(),
            ]);

            $certificate->update([
                'folio' => sprintf('%s-%s-%06d', config('academia.certificate_prefix'), now()->year, $certificate->id),
            ]);

            $enrollment->user->notify(new CertificateIssued($certificate));

            return $certificate;
        });
    }

    /** Expide una constancia nueva con los datos actuales del estudiante y reemplaza la anterior. */
    public function reissue(Certificate $certificate, string $reason): Certificate
    {
        return DB::transaction(function () use ($certificate, $reason): Certificate {
            $certificate = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);

            if ($certificate->status === CertificateStatus::Replaced) {
                throw ValidationException::withMessages(['certificate' => 'Esta constancia ya fue reemplazada.']);
            }

            if ($certificate->enrollment->certificates()->where('status', CertificateStatus::Valid)->whereKeyNot($certificate->id)->exists()) {
                throw ValidationException::withMessages(['certificate' => 'El estudiante ya tiene otra constancia vigente de este curso.']);
            }

            $replacement = $this->issue($certificate->enrollment);
            $replacement->update(['course_title' => $certificate->course_title, 'hours' => $certificate->hours]);

            $certificate->update([
                'status' => CertificateStatus::Replaced,
                'status_reason' => $reason,
                'replaced_by_id' => $replacement->id,
                'revoked_at' => now(),
            ]);

            return $replacement;
        });
    }

    public function revoke(Certificate $certificate, string $reason): void
    {
        DB::transaction(function () use ($certificate, $reason): void {
            $certificate = Certificate::query()->lockForUpdate()->findOrFail($certificate->id);

            if ($certificate->status !== CertificateStatus::Valid) {
                throw ValidationException::withMessages(['certificate' => 'Solo se puede anular una constancia vigente.']);
            }

            $certificate->update([
                'status' => CertificateStatus::Revoked,
                'status_reason' => $reason,
                'revoked_at' => now(),
            ]);
        });
    }

    public function pdf(Certificate $certificate): PdfDocument
    {
        return Pdf::loadView('certificates.pdf', [
            'certificate' => $certificate,
            'qrCode' => $this->qrCode($certificate->verificationUrl()),
            'companyName' => Setting::read('company_name'),
            'companyTaxId' => Setting::read('company_tax_id'),
            'signerName' => Setting::read('signer_name'),
            'signerTitle' => Setting::read('signer_title'),
        ])->setPaper('letter', 'landscape');
    }

    private function qrCode(string $contents): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => 8,
            'imageBase64' => true,
        ])))->render($contents);
    }
}
