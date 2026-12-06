<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterConfirm;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Sign up and leave the newsletter without anybody editing an Excel sheet.
 * Double opt-in (confirmation mail) and a signed unsubscribe link in every newsletter.
 */
class NewsletterController extends Controller
{
    private const THANKS = 'Almost done: check your mailbox and click the link to confirm.';

    public function create(): View
    {
        return view('newsletter.create');
    }

    public function store(Request $request): RedirectResponse
    {
        // Bots fill in every field; people never see this one.
        if (filled($request->input('website'))) {
            return redirect()->route('newsletter.create')->with('status', self::THANKS);
        }

        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:100'],
        ]);

        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $data['email']]);

        if (! $subscriber->exists || ! $subscriber->isActive()) {
            $subscriber->fill([
                'first_name' => $data['first_name'] ?: $subscriber->first_name,
                'source' => $subscriber->source ?? 'form',
                'subscribed_at' => now(),
                'confirmed_at' => null,
                'unsubscribed_at' => null,
                'unsubscribe_reason' => null,
            ])->save();

            Mail::to($subscriber->email)->send(new NewsletterConfirm($subscriber));
        }

        // Same answer whether the address was already on the list or not: no list of addresses to fish for.
        return redirect()->route('newsletter.create')->with('status', self::THANKS);
    }

    public function confirm(NewsletterSubscriber $subscriber): View
    {
        if ($subscriber->confirmed_at === null && $subscriber->unsubscribed_at === null) {
            $subscriber->forceFill(['confirmed_at' => now()])->save();
        }

        return view('newsletter.done', [
            'title' => 'You are subscribed',
            'message' => 'Thank you! You get LoopCasts weekly every Thursday. Every newsletter has a link to unsubscribe.',
        ]);
    }

    /** A page with a button, not an instant unsubscribe: mail scanners open links, people press buttons. */
    public function showUnsubscribe(Request $request, NewsletterSubscriber $subscriber): View
    {
        return view('newsletter.unsubscribe', ['subscriber' => $subscriber, 'action' => $request->fullUrl()]);
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): View
    {
        $subscriber->unsubscribe('link');

        return view('newsletter.done', [
            'title' => 'You are unsubscribed',
            'message' => "{$subscriber->email} gets no more newsletters. Changed your mind? You can sign up again any time.",
        ]);
    }

    /** For the n8n "newsletter replies" flow: an unsubscribe reply by mail (token protected). */
    public function unsubscribeByReply(Request $request): JsonResponse
    {
        $email = strtolower(trim((string) $request->input('email')));
        abort_unless(filter_var($email, FILTER_VALIDATE_EMAIL), 422, 'A valid email is required.');

        $subscriber = NewsletterSubscriber::where('email', $email)->first();

        return response()->json([
            'found' => $subscriber !== null,
            'unsubscribed_now' => $subscriber?->unsubscribe('reply') ?? false,
        ]);
    }
}
