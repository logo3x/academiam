<?php

namespace App\Models;

use Database\Factories\LessonFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable([
    'course_id',
    'title',
    'position',
    'video_url',
    'audio_path',
    'pdf_path',
    'body',
])]
class Lesson extends Model
{
    /** @use HasFactory<LessonFactory> */
    use HasFactory;

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** Tipos de contenido que tiene la lección, para mostrarlos en la ficha del curso. */
    public function formats(): string
    {
        return Str::ucfirst(collect([
            'video' => $this->video_url,
            'audio' => $this->audio_path,
            'PDF' => $this->pdf_path,
            'lectura' => $this->body,
        ])->filter()->keys()->implode(', '));
    }
}
