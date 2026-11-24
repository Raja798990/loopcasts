<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $courses = Course::live()->orderBy('slug')->get(['slug', 'updated_at']);

        return response()
            ->view('sitemap', ['courses' => $courses])
            ->header('Content-Type', 'application/xml');
    }
}
