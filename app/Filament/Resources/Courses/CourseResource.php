<?php

namespace App\Filament\Resources\Courses;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\LessonsRelationManager;
use App\Filament\Resources\Courses\RelationManagers\QuestionsRelationManager;
use App\Filament\Support\AcademyResource;
use App\Models\Course;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

class CourseResource extends AcademyResource
{
    protected static ?string $model = Course::class;

    protected static ?string $modelLabel = 'curso';

    protected static ?string $pluralModelLabel = 'cursos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Academia';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->when(! auth()->user()?->isAdmin(), fn (Builder $query) => $query->where('teacher_id', auth()->id()));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Información')->columns(2)->columnSpanFull()->schema([
                    TextInput::make('title')->label('Título')->required()->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug($state ?? '')) : null),
                    TextInput::make('slug')->label('Dirección web')->required()->maxLength(255)->alphaDash()->unique(),
                    Select::make('category_id')->label('Categoría')->relationship('category', 'name')->required()->preload()->searchable(),
                    TextInput::make('hours')->label('Intensidad en horas')->integer()->minValue(1)->maxValue(2000)->required()->live(onBlur: true)
                        ->helperText(fn (Get $get): ?string => (int) $get('hours') >= config('academia.informal_hours_limit')
                            ? 'Atención: con 160 horas o más el curso deja de ser educación informal (Decreto 1075 de 2015). Consulta con el asesor legal antes de publicarlo.'
                            : 'La educación informal comprende cursos de menos de 160 horas.'),
                    TextInput::make('price')->label('Precio')->prefix('$')->integer()->minValue(0)->maxValue(100000000)
                        ->visible(fn (): bool => auth()->user()->isAdmin())
                        ->required(fn (?Course $record): bool => $record?->isPublished() === true)
                        ->helperText('Pesos colombianos. Usa 0 para un curso gratuito.'),
                    Select::make('teacher_id')->label('Docente')
                        ->relationship('teacher', 'name', fn (Builder $query) => $query->where('role', UserRole::Teacher))
                        ->searchable()->preload()->visible(fn (): bool => auth()->user()->isAdmin()),
                    Textarea::make('summary')->label('Resumen')->required()->maxLength(500)->columnSpanFull(),
                    FileUpload::make('cover_path')->label('Imagen')->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->disk('public')->visibility('public')->directory('covers')->maxSize(2048)->columnSpanFull(),
                ]),
                Section::make('Ficha del curso')->columnSpanFull()->collapsible()->schema([
                    RichEditor::make('description')->label('Descripción')->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])->columnSpanFull(),
                    Textarea::make('objectives')->label('Qué vas a aprender')->rows(4),
                    Textarea::make('audience')->label('A quién está dirigido')->rows(2),
                    Textarea::make('requirements')->label('Requisitos')->rows(2),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Título')->searchable()->wrap(),
                TextColumn::make('category.name')->label('Categoría'),
                TextColumn::make('hours')->label('Horas')->sortable()
                    ->color(fn (Course $record): ?string => $record->exceedsInformalEducationLimit() ? 'danger' : null)
                    ->tooltip(fn (Course $record): ?string => $record->exceedsInformalEducationLimit() ? 'Supera el límite de la educación informal' : null),
                TextColumn::make('price')->label('Precio')->formatStateUsing(fn (int $state): string => Money::format($state))->placeholder('Sin precio')->sortable(),
                TextColumn::make('teacher.name')->label('Docente')->placeholder('Sin docente'),
                TextColumn::make('enrollments_count')->label('Matrículas')->counts('enrollments'),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(CourseStatus::class),
                SelectFilter::make('category')->label('Categoría')->relationship('category', 'name'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [
            LessonsRelationManager::class,
            QuestionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
