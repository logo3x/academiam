<?php

namespace App\Models;

use App\Enums\CertificateStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'folio',
    'code',
    'holder_name',
    'holder_document',
    'course_title',
    'hours',
    'completed_on',
    'status',
    'status_reason',
    'replaced_by_id',
    'issued_at',
    'revoked_at',
])]
class Certificate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CertificateStatus::class,
            'completed_on' => 'date',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return BelongsTo<Certificate, $this> */
    public function replacement(): BelongsTo
    {
        return $this->belongsTo(Certificate::class, 'replaced_by_id');
    }

    public function verificationUrl(): string
    {
        return route('certificates.show', $this);
    }

    /** Nombre abreviado para la consulta pública: primer nombre e inicial del apellido. */
    public function maskedHolderName(): string
    {
        $parts = preg_split('/\s+/', trim($this->holder_name));
        $surname = match (true) {
            count($parts) >= 4 => $parts[count($parts) - 2],
            count($parts) > 1 => $parts[1],
            default => null,
        };

        return $surname ? $parts[0].' '.mb_strtoupper(mb_substr($surname, 0, 1)).'.' : $parts[0];
    }
}
