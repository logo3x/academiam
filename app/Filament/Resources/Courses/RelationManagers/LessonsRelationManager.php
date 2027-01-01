<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Models\Lesson;
use App\Support\VideoEmbed;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    protected static ?string $title = 'Lecciones';

    protected static ?string $modelLabel = 'lección';

    protected static ?string $pluralModelLabel = 'lecciones';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('title')->label('Título')->required()->maxLength(255),
            TextInput::make('video_url')->label('Enlace del video')->url()->startsWith(['https://'])->maxLength(500)->live(onBlur: true)
                ->helperText(fn (?string $state): string => filled($state) && VideoEmbed::url($state) === null
                    ? 'Este enlace no se puede incrustar: el estudiante lo abrirá en otra ventana.'
                    : 'YouTube, Vimeo o Google Drive. Los videos por enlace no tienen protección contra copia.'),
            FileUpload::make('audio_path')->label('Audio')->disk('local')->visibility('private')->directory('lessons/audio')
                ->acceptedFileTypes(['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/ogg', 'audio/wav', 'audio/x-wav'])->maxSize(51200),
            FileUpload::make('pdf_path')->label('Guía en PDF')->disk('local')->visibility('private')->directory('lessons/pdf')
                ->acceptedFileTypes(['application/pdf'])->maxSize(20480),
            RichEditor::make('body')->label('Texto')->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Título'),
                IconColumn::make('video_url')->label('Video')->boolean()->state(fn (Lesson $record): bool => filled($record->video_url)),
                IconColumn::make('audio_path')->label('Audio')->boolean()->state(fn (Lesson $record): bool => filled($record->audio_path)),
                IconColumn::make('pdf_path')->label('PDF')->boolean()->state(fn (Lesson $record): bool => filled($record->pdf_path)),
            ])
            ->defaultSort('position')
            ->reorderable('position')
            ->headerActions([
                CreateAction::make()->modalHeading('Crear lección')->mutateDataUsing(fn (array $data): array => [
                    ...$data,
                    'position' => $this->getOwnerRecord()->lessons()->max('position') + 1,
                ]),
            ])
            ->recordActions([
                EditAction::make()->modalHeading('Editar lección'),
                DeleteAction::make()->modalHeading('Borrar lección')->modalDescription('También se borra el avance de los estudiantes en esta lección.'),
            ]);
    }
}
