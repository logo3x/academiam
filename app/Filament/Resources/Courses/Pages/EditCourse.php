<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Enums\CourseStatus;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Support\Domain;
use App\Models\Course;
use App\Models\ExamAttempt;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Illuminate\Validation\ValidationException;

class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label('Publicar')
                ->color('success')
                ->visible(fn (Course $record): bool => ! $record->isPublished())
                ->requiresConfirmation()
                ->modalDescription(fn (Course $record): string => $record->exceedsInformalEducationLimit()
                    ? 'Este curso tiene 160 horas o más y deja de ser educación informal. Publícalo solo si el asesor legal lo aprobó.'
                    : 'El curso quedará visible y a la venta.')
                ->action(fn (Action $action, Course $record) => Domain::run($action, 'Curso publicado', function () use ($record): void {
                    if ($blockers = $record->publicationBlockers()) {
                        throw ValidationException::withMessages(['course' => $blockers]);
                    }

                    $record->update(['status' => CourseStatus::Published]);
                })),
            Action::make('exam')
                ->label('Configurar evaluación')
                ->color('gray')
                ->fillForm(fn (Course $record): array => $record->exam?->attributesToArray() ?? ['title' => 'Evaluación final', 'max_attempts' => 3, 'passing_score' => 70])
                ->schema([
                    TextInput::make('title')->label('Título')->required()->maxLength(255),
                    Textarea::make('instructions')->label('Instrucciones'),
                    Grid::make(2)->schema([
                        TextInput::make('passing_score')->label('Nota mínima (%)')->integer()->minValue(1)->maxValue(100)->required(),
                        TextInput::make('max_attempts')->label('Intentos')->integer()->minValue(1)->maxValue(20)->required(),
                        TextInput::make('time_limit_minutes')->label('Tiempo en minutos')->integer()->minValue(1)->maxValue(600)->placeholder('Sin límite'),
                        TextInput::make('questions_per_attempt')->label('Preguntas al azar por intento')->integer()->minValue(1)->maxValue(200)->placeholder('Todas'),
                    ]),
                ])
                ->action(function (Course $record, array $data): void {
                    $record->exam()->updateOrCreate([], $data);
                    Notification::make()->success()->title('Evaluación guardada')->send();
                    $this->redirect(CourseResource::getUrl('edit', ['record' => $record]));
                }),
            ActionGroup::make([
                Action::make('removeExam')
                    ->label('Quitar evaluación')
                    ->requiresConfirmation()
                    ->modalDescription('Se eliminan también sus preguntas.')
                    ->visible(fn (Course $record): bool => $record->exam !== null && ExamAttempt::query()->where('exam_id', $record->exam->id)->doesntExist())
                    ->action(function (Course $record): void {
                        $record->exam->delete();
                        $this->redirect(CourseResource::getUrl('edit', ['record' => $record]));
                    }),
                Action::make('draft')
                    ->label('Pasar a borrador')
                    ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Draft)
                    ->requiresConfirmation()
                    ->modalDescription('Deja de venderse. Los estudiantes matriculados conservan el acceso.')
                    ->action(fn (Course $record) => $record->update(['status' => CourseStatus::Draft])),
                Action::make('archive')
                    ->label('Archivar')
                    ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Archived)
                    ->requiresConfirmation()
                    ->modalDescription('Deja de venderse. Los estudiantes matriculados conservan el acceso.')
                    ->action(fn (Course $record) => $record->update(['status' => CourseStatus::Archived])),
                DeleteAction::make(),
            ]),
        ];
    }
}
