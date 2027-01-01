<?php

namespace App\Filament\Resources\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Support\AcademyResource;
use App\Filament\Support\Domain;
use App\Filament\Support\ExcelExport;
use App\Filament\Support\Filters;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\SeatPack;
use App\Models\User;
use App\Services\EnrollmentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class EnrollmentResource extends AcademyResource
{
    protected static ?string $model = Enrollment::class;

    protected static ?string $modelLabel = 'matrícula';

    protected static ?string $pluralModelLabel = 'estudiantes y avance';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Academia';

    protected static ?int $navigationSort = 30;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['user', 'course.lessons', 'course.exam', 'lessonCompletions', 'examAttempts', 'seatPack', 'validCertificate'])
            ->when(! auth()->user()?->isAdmin(), fn (Builder $query) => $query->whereRelation('course', 'teacher_id', auth()->id()));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Estudiante')->searchable(['name', 'email', 'document_number'])->description(fn (Enrollment $record): string => $record->user->email),
                TextColumn::make('course.title')->label('Curso')->wrap(),
                TextColumn::make('seatPack.company_name')->label('Empresa')->placeholder('Individual'),
                TextColumn::make('progress')->label('Avance')->state(fn (Enrollment $record): string => "{$record->progress()} %"),
                TextColumn::make('best_score')->label('Mejor nota')->state(fn (Enrollment $record): ?string => $record->examAttempts->max('score') === null ? null : "{$record->examAttempts->max('score')} %")->placeholder('Sin presentar'),
                TextColumn::make('attempts')->label('Intentos')->state(fn (Enrollment $record): string => "{$record->examAttempts->count()} de {$record->allowedAttempts()}"),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('created_at')->label('Matrícula')->date('d/m/Y')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('course_id')->label('Curso')->searchable()
                    ->options(fn (): array => Course::query()->when(! auth()->user()->isAdmin(), fn (Builder $query) => $query->where('teacher_id', auth()->id()))->pluck('title', 'id')->all()),
                SelectFilter::make('status')->label('Estado')->options(EnrollmentStatus::class),
                SelectFilter::make('seat_pack_id')->label('Cupos de empresa')->searchable()
                    ->options(fn (): array => SeatPack::query()->with('order')->get()->mapWithKeys(fn (SeatPack $pack): array => [$pack->id => "{$pack->company_name}, pedido {$pack->order->number}"])->all())
                    ->visible(fn (): bool => auth()->user()->isAdmin()),
                Filters::dates('created_at', 'Matrícula'),
            ])
            ->headerActions([
                Action::make('enroll')
                    ->label('Matricular')
                    ->visible(fn (): bool => auth()->user()->isAdmin())
                    ->modalDescription('Matrícula de cortesía, sin venta asociada.')
                    ->schema([
                        Select::make('user_id')->label('Estudiante')->required()->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => User::query()->where('role', UserRole::Student)
                                ->where(fn (Builder $query) => $query->whereLike('name', "%{$search}%")->orWhereLike('email', "%{$search}%")->orWhere('document_number', $search))
                                ->limit(20)->pluck('name', 'id')->all())
                            ->getOptionLabelUsing(fn ($value): ?string => User::query()->find($value)?->name),
                        Select::make('course_id')->label('Curso')->required()->searchable()->options(fn (): array => Course::query()->published()->pluck('title', 'id')->all()),
                    ])
                    ->action(fn (Action $action, array $data, EnrollmentService $enrollments) => Domain::run($action, 'Estudiante matriculado', function () use ($data, $enrollments): void {
                        $student = User::query()->whereKey($data['user_id'])->firstOrFail();
                        $course = Course::query()->whereKey($data['course_id'])->firstOrFail();

                        if (! $enrollments->enroll($student, $course)) {
                            throw ValidationException::withMessages(['user_id' => 'El estudiante ya tiene acceso a este curso.']);
                        }

                        $enrollments->notifyActivation($student, collect([$course]));
                    })),
                ExcelExport::make('matriculas', [
                    'Estudiante' => fn (Enrollment $enrollment): string => $enrollment->user->name,
                    'Correo' => fn (Enrollment $enrollment): string => $enrollment->user->email,
                    'Documento' => fn (Enrollment $enrollment): string => $enrollment->user->documentLabel() ?? '',
                    'Curso' => fn (Enrollment $enrollment): string => $enrollment->course->title,
                    'Empresa' => fn (Enrollment $enrollment): string => $enrollment->seatPack->company_name ?? '',
                    'Matrícula' => fn (Enrollment $enrollment): string => $enrollment->created_at->format('Y-m-d'),
                    'Estado' => fn (Enrollment $enrollment): string => $enrollment->status->getLabel(),
                    'Avance (%)' => fn (Enrollment $enrollment): int => $enrollment->progress(),
                    'Mejor nota' => fn (Enrollment $enrollment): ?int => $enrollment->examAttempts->max('score'),
                    'Terminó' => fn (Enrollment $enrollment): string => $enrollment->completed_at?->format('Y-m-d') ?? '',
                    'Folio' => fn (Enrollment $enrollment): string => $enrollment->validCertificate->folio ?? '',
                ]),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('extraAttempt')
                        ->label('Dar un intento adicional')
                        ->visible(fn (Enrollment $record): bool => auth()->user()->isAdmin() && $record->status === EnrollmentStatus::Active && $record->course->exam !== null)
                        ->requiresConfirmation()
                        ->action(function (Enrollment $record): void {
                            $record->increment('extra_attempts');
                            Notification::make()->success()->title('Intento adicional habilitado')->send();
                        }),
                    Action::make('cancel')
                        ->label('Cancelar matrícula')
                        ->color('danger')
                        ->visible(fn (Enrollment $record): bool => auth()->user()->isAdmin() && $record->grantsAccess())
                        ->requiresConfirmation()
                        ->modalDescription('El estudiante pierde el acceso al curso. No registra una devolución.')
                        ->action(fn (Enrollment $record) => $record->update(['status' => EnrollmentStatus::Cancelled])),
                ]),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEnrollments::route('/'),
        ];
    }
}
