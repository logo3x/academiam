<?php

namespace App\Models;

use App\Enums\CourseStatus;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id',
    'teacher_id',
    'title',
    'slug',
    'summary',
    'description',
    'objectives',
    'audience',
    'requirements',
    'hours',
    'price',
    'cover_path',
    'status',
])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CourseStatus::class,
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasOne<Exam, $this> */
    public function exam(): HasOne
    {
        return $this->hasOne(Exam::class);
    }

    /** @return HasManyThrough<Question, Exam, $this> */
    public function questions(): HasManyThrough
    {
        return $this->hasManyThrough(Question::class, Exam::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return BelongsToMany<Bundle, $this> */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class);
    }

    /** @param Builder<Course> $query */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', CourseStatus::Published);
    }

    public function isPublished(): bool
    {
        return $this->status === CourseStatus::Published;
    }

    /** Un curso de 160 horas o más deja de ser educación informal (Decreto 1075 de 2015, art. 2.6.6.8). */
    public function exceedsInformalEducationLimit(): bool
    {
        return $this->hours >= config('academia.informal_hours_limit');
    }

    /**
     * Razones por las que el curso todavía no puede publicarse.
     *
     * @return list<string>
     */
    public function publicationBlockers(): array
    {
        $blockers = [];

        if ($this->price === null) {
            $blockers[] = 'Un administrador debe asignar el precio.';
        }

        if (! $this->lessons()->exists()) {
            $blockers[] = 'Agrega al menos una lección.';
        }

        $exam = $this->exam()->withCount('questions')->first();

        if ($exam && $exam->questions_count === 0) {
            $blockers[] = 'La evaluación no tiene preguntas.';
        }

        if ($exam && $exam->questions_per_attempt > $exam->questions_count) {
            $blockers[] = 'La evaluación pide más preguntas al azar de las que tiene el banco.';
        }

        return $blockers;
    }
}
