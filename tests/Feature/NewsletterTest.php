<?php

namespace Tests\Feature;

use App\Mail\NewsletterConfirm;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Support\ImportCleaner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['services.n8n.token' => 'test-token-123']);
    }

    private function subscriber(array $attributes = []): NewsletterSubscriber
    {
        return NewsletterSubscriber::create(array_merge([
            'email' => 'fan@example.test', 'source' => 'import', 'subscribed_at' => now(), 'confirmed_at' => now(),
        ], $attributes));
    }

    public function test_signing_up_sends_a_confirmation_mail_and_waits_for_the_click(): void
    {
        $this->post('/newsletter', ['email' => ' Fan@Example.TEST ', 'first_name' => 'Fien'])
            ->assertRedirect('/newsletter')->assertSessionHas('status');

        $subscriber = NewsletterSubscriber::firstWhere('email', 'fan@example.test');
        $this->assertFalse($subscriber->isActive(), 'not on the list before confirming');
        Mail::assertSent(NewsletterConfirm::class, fn ($mail) => $mail->hasTo('fan@example.test'));

        $this->get($subscriber->confirmUrl())->assertOk()->assertSee('You are subscribed');
        $this->assertTrue($subscriber->fresh()->isActive());
    }

    public function test_an_invalid_email_is_refused(): void
    {
        $this->post('/newsletter', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
        $this->assertSame(0, NewsletterSubscriber::count());
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        $this->post('/newsletter', ['email' => 'bot@example.test', 'website' => 'http://spam.example'])->assertRedirect('/newsletter');

        $this->assertSame(0, NewsletterSubscriber::count());
        Mail::assertNothingSent();
    }

    public function test_a_known_address_gets_the_same_answer_and_no_second_mail(): void
    {
        $this->subscriber();

        $this->post('/newsletter', ['email' => 'fan@example.test'])->assertSessionHas('status');

        Mail::assertNothingSent();
    }

    public function test_the_signed_unsubscribe_link_works_after_pressing_the_button(): void
    {
        $subscriber = $this->subscriber();
        $url = $subscriber->unsubscribeUrl();

        $this->get($url)->assertOk()->assertSee('Yes, unsubscribe me');
        $this->assertTrue($subscriber->fresh()->isActive(), 'opening the link alone (mail scanner) changes nothing');

        $this->post($url)->assertOk()->assertSee('You are unsubscribed');
        $subscriber->refresh();
        $this->assertFalse($subscriber->isActive());
        $this->assertSame('link', $subscriber->unsubscribe_reason);
    }

    public function test_a_tampered_unsubscribe_link_is_refused(): void
    {
        $victim = $this->subscriber(['email' => 'victim@example.test']);
        $mine = $this->subscriber(['email' => 'me@example.test']);

        // Take my own link and change the id to someone else's.
        $tampered = str_replace("/unsubscribe/{$mine->id}?", "/unsubscribe/{$victim->id}?", $mine->unsubscribeUrl());

        $this->get($tampered)->assertForbidden();
        $this->post($tampered)->assertForbidden();
        $this->post("/newsletter/unsubscribe/{$victim->id}")->assertForbidden();
        $this->assertTrue($victim->fresh()->isActive());
    }

    public function test_n8n_can_unsubscribe_a_reply_with_the_token_only(): void
    {
        $subscriber = $this->subscriber();

        $this->postJson('/n8n/newsletter/unsubscribe', ['email' => 'fan@example.test'])->assertUnauthorized();

        $this->postJson('/n8n/newsletter/unsubscribe', ['email' => 'FAN@example.test'], ['X-LoopCasts-Token' => 'test-token-123'])
            ->assertOk()->assertJson(['found' => true, 'unsubscribed_now' => true]);
        $this->assertSame('reply', $subscriber->fresh()->unsubscribe_reason);

        $this->postJson('/n8n/newsletter/unsubscribe', ['email' => 'unknown@example.test'], ['X-LoopCasts-Token' => 'test-token-123'])
            ->assertOk()->assertJson(['found' => false]);
    }

    public function test_staff_export_only_active_subscribers_with_their_own_link(): void
    {
        $this->subscriber(['email' => 'active@example.test']);
        $this->subscriber(['email' => 'left@example.test', 'unsubscribed_at' => now()]);
        $this->subscriber(['email' => 'pending@example.test', 'confirmed_at' => null]);
        $staff = User::create(['email' => 'staff@example.test', 'password' => 'a-long-password']);
        $staff->is_admin = true;
        $staff->save();

        $csv = $this->actingAs($staff)->get('/admin/newsletter/export')->assertOk()->streamedContent();

        $this->assertStringContainsString('active@example.test', $csv);
        $this->assertStringContainsString('/newsletter/unsubscribe/', $csv);
        $this->assertStringNotContainsString('left@example.test', $csv);
        $this->assertStringNotContainsString('pending@example.test', $csv);
    }

    public function test_hand_typed_list_addresses_are_repaired_or_reported(): void
    {
        $this->assertSame('maximilian87@mail.example', ImportCleaner::listEmail('mailto:maximilian87@mail.example'));
        $this->assertSame('ilse@example.com', ImportCleaner::listEmail(' Ilse@Example.com; '));
        $this->assertSame('m.baert@post.example', ImportCleaner::listEmail('m.baert@@post.example'));
        $this->assertSame('ruben24@example.com', ImportCleaner::listEmail('ruben24 at example.com'));
        $this->assertNull(ImportCleaner::listEmail('dries3@mail'));
        $this->assertNull(ImportCleaner::listEmail('femke34'));
    }
}
