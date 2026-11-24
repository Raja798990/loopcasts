<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Video;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembersController extends Controller
{
    /** "My courses": what this customer can watch today and why. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $subscription = $user->currentSubscription();

        $courses = $subscription
            ? Course::live()->withCount('videos')->orderBy('title')->get()
            : Course::whereIn('id', $user->boughtCourseIds())->where('status', '!=', 'draft')->withCount('videos')->orderBy('title')->get();

        return view('members.index', [
            'user' => $user,
            'subscription' => $subscription,
            'courses' => $courses,
        ]);
    }

    public function watch(Course $course, Video $video): View
    {
        $course->load('videos');
        $index = $course->videos->search(fn (Video $v) => $v->is($video));

        return view('members.watch', [
            'course' => $course,
            'video' => $video,
            'previous' => $index > 0 ? $course->videos[$index - 1] : null,
            'next' => $course->videos[$index + 1] ?? null,
        ]);
    }
}
