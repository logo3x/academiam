<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const DURATIONS = ['corto' => [0, 20], 'medio' => [21, 60], 'largo' => [61, 65535]];

    private const SORTS = [
        'recientes' => ['created_at', 'desc'],
        'precio-menor' => ['price', 'asc'],
        'precio-mayor' => ['price', 'desc'],
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('buscar')->limit(100, ''));
        $category = (string) $request->string('categoria');
        $duration = self::DURATIONS[(string) $request->string('duracion')] ?? null;
        [$column, $direction] = self::SORTS[(string) $request->string('orden')] ?? self::SORTS['recientes'];

        $courses = Course::query()
            ->published()
            ->with('category')
            ->withCount('lessons')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $term = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query
                    ->whereLike('title', $term)
                    ->orWhereLike('summary', $term)
                    ->orWhereHas('category', fn (Builder $query) => $query->whereLike('name', $term)));
            })
            ->when($category !== '', fn (Builder $query) => $query->whereRelation('category', 'slug', $category))
            ->when($duration, fn (Builder $query) => $query->whereBetween('hours', $duration))
            ->orderBy($column, $direction)
            ->orderBy('id', 'desc')
            ->paginate(9)
            ->withQueryString();

        return view('catalog.index', [
            'courses' => $courses,
            'categories' => Category::query()->whereHas('courses', fn (Builder $query) => $query->published())->orderBy('position')->get(),
            'bundles' => Bundle::query()->current()->with('courses')->get()->filter->isAvailable(),
            'search' => $search,
            'activeCategory' => $category,
            'hasFilters' => $search !== '' || $category !== '' || $duration !== null,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        abort_unless($course->isPublished(), 404);

        $course->load(['category', 'teacher', 'lessons', 'exam']);

        return view('catalog.show', [
            'course' => $course,
            'enrollment' => $request->user()?->enrollments()->where('course_id', $course->id)->first(),
        ]);
    }

    public function bundle(Bundle $bundle): View
    {
        $bundle->load('courses');

        abort_unless($bundle->isAvailable(), 404);

        return view('catalog.bundle', ['bundle' => $bundle]);
    }
}
