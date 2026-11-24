<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    private const LEVELS = ['beginner', 'intermediate', 'advanced'];

    public function home(): View
    {
        return view('home', [
            'liveCount' => Course::live()->count(),
            'latest' => Course::live()->withCount('videos')->whereNotNull('published_on')->latest('published_on')->take(3)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $level = in_array($request->query('level'), self::LEVELS, true) ? $request->query('level') : null;

        $courses = Course::live()
            ->withCount('videos')
            ->when($level, fn ($query) => $query->where('level', $level))
            ->orderBy('title')
            ->get();

        return view('courses.index', [
            'courses' => $courses,
            'levels' => self::LEVELS,
            'level' => $level,
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        abort_unless($course->isLive(), 404);

        $course->load('videos');

        return view('courses.show', [
            'course' => $course,
            'canWatch' => (bool) $request->user()?->canWatch($course),
        ]);
    }

    /** Old static pages like /courses/mollie-payments.html keep working. */
    public function legacy(string $slug): RedirectResponse
    {
        return redirect()->route('courses.show', $slug, 301);
    }
}
