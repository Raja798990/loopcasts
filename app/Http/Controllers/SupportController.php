<?php

namespace App\Http\Controllers;

use App\Mail\SupportQuestion;
use App\Support\N8n;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/** The contact form: replaces "mail support@ and hope someone answers". */
class SupportController extends Controller
{
    public function create(Request $request): View
    {
        return view('support.create', ['user' => $request->user()]);
    }

    public function store(Request $request, N8n $n8n): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $question = [
            'from' => $data['email'],
            'name' => $data['name'] ?? null,
            'subject' => $data['subject'],
            'body' => $data['message'],
            'sent_at' => now()->timezone('Europe/Brussels')->format('Y-m-d H:i'),
            'logged_in' => $request->user()?->email === $data['email'],
        ];

        // n8n sorts it and prepares an answer for support; if n8n is down the question still arrives.
        if (! $n8n->supportRequest($question)) {
            Mail::to(config('services.support.inbox'))->send(new SupportQuestion($question));
        }

        return redirect()->route('support.create')
            ->with('status', 'Thank you! We received your question and answer within one working day.');
    }
}
