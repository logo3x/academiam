<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Enums\QuestionType;
use App\Models\Exam;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class QuestionsRelationManager extends RelationManager
{
    protected static string $relationship = 'questions';

    protected static ?string $title = 'Preguntas de la evaluación';

    protected static ?string $modelLabel = 'pregunta';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Exam::query()->whereBelongsTo($ownerRecord)->exists();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Select::make('type')->label('Tipo')->options(QuestionType::class)->default(QuestionType::Single)->required()->live()
                ->afterStateUpdated(function (Set $set, mixed $state): void {
                    if (self::isTrueFalse($state)) {
                        $set('options', [
                            (string) Str::uuid() => ['text' => 'Verdadero', 'is_correct' => true],
                            (string) Str::uuid() => ['text' => 'Falso', 'is_correct' => false],
                        ]);
                    }
                }),
            Textarea::make('statement')->label('Enunciado')->required()->maxLength(2000),
            Repeater::make('options')->label('Respuestas')
                ->schema([
                    TextInput::make('text')->label('Texto')->required()->maxLength(500)->columnSpan(3),
                    Toggle::make('is_correct')->label('Correcta')->inline(false),
                ])
                ->columns(4)
                ->defaultItems(3)
                ->minItems(2)
                ->maxItems(fn (Get $get): int => self::isTrueFalse($get('type')) ? 2 : 8)
                ->addActionLabel('Agregar respuesta')
                ->rules([
                    fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                        $correct = collect($value)->filter(fn (array $option): bool => (bool) ($option['is_correct'] ?? false))->count();
                        $isMultiple = in_array($get('type'), [QuestionType::Multiple, QuestionType::Multiple->value], true);

                        if ($isMultiple && $correct < 1) {
                            $fail('Marca al menos una respuesta correcta.');
                        }

                        if (! $isMultiple && $correct !== 1) {
                            $fail('Marca exactamente una respuesta correcta.');
                        }
                    },
                ]),
            Textarea::make('explanation')->label('Explicación')->maxLength(1000)->helperText('Se muestra al estudiante después de aprobar.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('statement')
            ->columns([
                TextColumn::make('statement')->label('Enunciado')->wrap()->limit(120),
                TextColumn::make('type')->label('Tipo')->badge(),
            ])
            ->headerActions([
                CreateAction::make()->modalHeading('Crear pregunta')->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'exam_id' => Exam::query()->whereBelongsTo($this->getOwnerRecord())->sole()->id,
                ]),
            ])
            ->recordActions([EditAction::make()->modalHeading('Editar pregunta'), DeleteAction::make()->modalHeading('Borrar pregunta')]);
    }

    private static function isTrueFalse(mixed $type): bool
    {
        return in_array($type, [QuestionType::TrueFalse, QuestionType::TrueFalse->value], true);
    }
}
