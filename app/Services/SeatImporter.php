<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Models\SeatPack;
use App\Support\Spreadsheet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SeatImporter
{
    public const HEADINGS = ['Nombre completo', 'Correo', 'Tipo de documento', 'Número de documento', 'Celular'];

    public function __construct(private EnrollmentService $enrollments, private StudentAccounts $accounts) {}

    /**
     * Carga todos los participantes o ninguno, para que el administrador corrija el archivo y lo repita.
     *
     * @return array{enrolled: int, skipped: int}
     */
    public function import(SeatPack $seatPack, string $path): array
    {
        $participants = $this->validate($this->readRows($path));

        return DB::transaction(function () use ($seatPack, $participants): array {
            $seatPack = SeatPack::query()->lockForUpdate()->findOrFail($seatPack->id);

            if ($seatPack->order->status !== OrderStatus::Paid) {
                $this->fail(['La compra de estos cupos no está aprobada.']);
            }

            $result = ['enrolled' => 0, 'skipped' => 0];

            foreach ($participants as $participant) {
                $student = $this->accounts->findOrCreate($participant);

                $hasAccess = $student->enrollments()
                    ->where('course_id', $seatPack->course_id)
                    ->where('status', '!=', EnrollmentStatus::Cancelled)
                    ->exists();

                if ($hasAccess) {
                    $result['skipped']++;

                    continue;
                }

                if ($seatPack->availableSeats() === 0) {
                    $this->fail(['El archivo tiene más participantes que cupos disponibles.']);
                }

                $this->enrollments->enroll($student, $seatPack->course, seatPack: $seatPack);
                $this->enrollments->notifyActivation($student, collect([$seatPack->course]));
                $result['enrolled']++;
            }

            return $result;
        });
    }

    /** @return array<int, list<string>> */
    private function readRows(string $path): array
    {
        $limit = config('academia.max_seats_per_order');

        try {
            $rows = Spreadsheet::read($path, count(self::HEADINGS), $limit);
        } catch (Throwable) {
            $this->fail(['No se pudo leer el archivo. Usa la plantilla de Excel (.xlsx).']);
        }

        if ($rows === []) {
            $this->fail(['El archivo no tiene participantes.']);
        }

        if (count($rows) > $limit) {
            $this->fail(["El archivo supera el máximo de {$limit} participantes."]);
        }

        return $rows;
    }

    /**
     * @param  array<int, list<string>>  $rows
     * @return list<array<string, string|null>>
     */
    private function validate(array $rows): array
    {
        $errors = [];
        $participants = [];

        foreach ($rows as $number => [$name, $email, $documentType, $documentNumber, $phone]) {
            $participant = [
                'name' => $name,
                'email' => Str::lower($email),
                'document_type' => Str::upper($documentType),
                'document_number' => $documentNumber,
                'phone' => $phone ?: null,
            ];

            $validator = Validator::make($participant, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'document_type' => ['required', Rule::enum(DocumentType::class)],
                'document_number' => ['required', 'string', 'max:30'],
                'phone' => ['nullable', 'string', 'max:30'],
            ], attributes: [
                'name' => 'nombre', 'email' => 'correo', 'document_type' => 'tipo de documento',
                'document_number' => 'número de documento', 'phone' => 'celular',
            ]);

            foreach ($validator->errors()->all() as $message) {
                $errors[] = "Fila {$number}: {$message}";
            }

            if (isset($participants[$participant['email']])) {
                $errors[] = "Fila {$number}: el correo está repetido en el archivo.";
            }

            $participants[$participant['email']] = $participant;
        }

        if ($errors !== []) {
            $this->fail(array_slice($errors, 0, 15));
        }

        return array_values($participants);
    }

    /** @param list<string> $messages */
    private function fail(array $messages): never
    {
        throw ValidationException::withMessages(['file' => $messages]);
    }
}
