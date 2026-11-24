<?php

namespace App\Http\Middleware;

use App\Models\Course;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Members-only pages: the logged-in customer needs a running subscription
 * or a paid order for this course. Otherwise they go to the course page to buy it.
 */
class EnsureCourseAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $course = $request->route('course');

        abort_unless($course instanceof Course, 404);
        abort_if($course->status === 'draft', 404);

        if (! $request->user()?->canWatch($course)) {
            return redirect()
                ->route('courses.show', $course)
                ->with('access', 'You don\'t have access to this course yet. Buy it on its own or take a subscription.');
        }

        return $next($request);
    }
}
