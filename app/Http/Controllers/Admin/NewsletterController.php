<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** For Yasmine: how many receive the newsletter, who left and why, and the list to send to. */
class NewsletterController extends Controller
{
    public function index(): View
    {
        return view('admin.newsletter.index', [
            'active' => NewsletterSubscriber::active()->count(),
            'pending' => NewsletterSubscriber::whereNull('confirmed_at')->whereNull('unsubscribed_at')->count(),
            'unsubscribed' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->count(),
            'byReason' => NewsletterSubscriber::whereNotNull('unsubscribed_at')
                ->selectRaw('unsubscribe_reason, count(*) as total')->groupBy('unsubscribe_reason')->pluck('total', 'unsubscribe_reason'),
            'latest' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->latest('unsubscribed_at')->take(10)->get(),
            'newThisMonth' => NewsletterSubscriber::active()->where('source', 'form')->where('confirmed_at', '>=', now()->startOfMonth())->count(),
        ]);
    }

    /**
     * CSV for the mailing tool: only confirmed, not unsubscribed, each with its own signed unsubscribe link
     * (merge field in the newsletter). Replaces copying 90 addresses into BCC 69 times.
     */
    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'first_name', 'unsubscribe_url']);
            NewsletterSubscriber::active()->orderBy('id')->chunkById(500, function ($subscribers) use ($out) {
                foreach ($subscribers as $s) {
                    fputcsv($out, [$s->email, $s->first_name, $s->unsubscribeUrl()]);
                }
            });
            fclose($out);
        }, 'newsletter-recipients-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
