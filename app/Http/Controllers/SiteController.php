<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Category;
use App\Models\Course;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class SiteController extends Controller
{
    public function home(): View
    {
        return view('site.home', [
            'courses' => Course::query()->published()->with('category')->latest()->limit(6)->get(),
            'bundles' => Bundle::query()->current()->with('courses')->latest()->limit(3)->get()->filter->isAvailable(),
            'categories' => Category::query()->whereHas('courses', fn (Builder $query) => $query->published())->orderBy('position')->limit(6)->get(),
            'services' => Service::query()->visible()->get(),
            'faqs' => Faq::query()->visible()->limit(4)->get(),
        ]);
    }

    public function services(): View
    {
        return view('site.services', ['services' => Service::query()->visible()->get()]);
    }

    public function service(Service $service): View
    {
        abort_unless($service->is_active, 404);

        return view('site.service', ['service' => $service]);
    }

    public function faqs(): View
    {
        return view('site.faqs', ['faqs' => Faq::query()->visible()->get()]);
    }

    public function companies(): View
    {
        return view('site.companies');
    }

    public function page(Page $page): View
    {
        return view('site.page', ['page' => $page]);
    }
}
