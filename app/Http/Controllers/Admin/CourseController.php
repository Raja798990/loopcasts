<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Support\ImportCleaner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseController extends Controller
{
    /** Filters for the list; "attention" = data a person still has to fill in. */
    private const FILTERS = ['attention', 'all', 'live', 'draft', 'retired'];

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'attention';

        $courses = Course::withCount('videos')
            ->when($filter === 'attention', fn ($q) => $q->needsAttention())
            ->when(in_array($filter, ['live', 'draft', 'retired'], true), fn ($q) => $q->where('status', $filter))
            ->orderBy('title')
            ->get();

        return view('admin.courses.index', [
            'courses' => $courses,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'attentionCount' => Course::needsAttention()->count(),
        ]);
    }

    public function edit(Course $course): View
    {
        return view('admin.courses.edit', ['course' => $course]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['nullable', Rule::in(['beginner', 'intermediate', 'advanced'])],
            'status' => ['required', Rule::in(['draft', 'live', 'retired'])],
            'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:6000'],
            'price' => ['nullable', 'string', 'max:20', function ($attribute, $value, $fail) {
                if (ImportCleaner::priceCents($value) === null) {
                    $fail('The price must look like 39, 39,50 or 39.50 (euro, excl. VAT).');
                }
            }],
            'published_on' => ['nullable', 'date'],
        ]);

        $course->update([
            'title' => $data['title'],
            'level' => $data['level'] ?? null,
            'status' => $data['status'],
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'single_price_cents' => filled($data['price'] ?? null) ? ImportCleaner::priceCents($data['price']) : null,
            'published_on' => $data['published_on'] ?? null,
        ]);

        return redirect()
            ->route('admin.courses.index', ['filter' => $request->query('back', 'attention')])
            ->with('status', "Saved \"{$course->title}\".");
    }
}
