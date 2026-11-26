<?php

namespace Tests\Feature;

use App\Mail\SupportQuestion;
use App\Models\Course;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SupportTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'test-token-123';

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-26 10:00');
        Mail::fake();
        config([
            'services.n8n.token' => self::TOKEN,
            'services.n8n.support_url' => 'http://n8n:5678/webhook/support-request',
        ]);
    }

    private function question(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jesse', 'email' => ' Jesse@Example.TEST ', 'subject' => 'login problem',
            'message' => 'I paid yesterday but cannot log in.',
        ], $overrides);
    }

    public function test_the_form_is_public(): void
    {
        $this->get('/support')->assertOk()->assertSee('Ask a question');
    }

    public function test_a_question_goes_to_n8n_with_the_token(): void
    {
        Http::fake(['n8n:5678/*' => Http::response(['ok' => true])]);

        $this->post('/support', $this->question())->assertRedirect('/support')->assertSessionHas('status');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://n8n:5678/webhook/support-request'
            && $request->hasHeader('X-LoopCasts-Token', self::TOKEN)
            && $request['from'] === 'jesse@example.test'
            && $request['subject'] === 'login problem');
        Mail::assertNothingSent();
    }

    public function test_when_n8n_is_down_the_question_is_mailed_to_support(): void
    {
        Http::fake(['n8n:5678/*' => Http::response('down', 500)]);

        $this->post('/support', $this->question())->assertRedirect('/support');

        Mail::assertSent(SupportQuestion::class, fn ($mail) => $mail->hasTo('support@loopcasts.example')
            && $mail->hasReplyTo('jesse@example.test'));
    }

    public function test_a_question_needs_an_email_and_some_text(): void
    {
        Http::fake();

        $this->post('/support', $this->question(['email' => 'nope', 'message' => 'hi']))
            ->assertSessionHasErrors(['email', 'message']);

        Http::assertNothingSent();
    }

    public function test_the_support_api_refuses_calls_without_the_token(): void
    {
        $this->getJson('/n8n/support-context?email=jesse@example.test')->assertUnauthorized();
        $this->getJson('/n8n/support-context?email=jesse@example.test', ['X-LoopCasts-Token' => 'wrong'])->assertUnauthorized();
    }

    public function test_the_support_api_is_closed_when_no_token_is_configured(): void
    {
        config(['services.n8n.token' => '']);

        $this->getJson('/n8n/support-context?email=jesse@example.test', ['X-LoopCasts-Token' => ''])->assertUnauthorized();
    }

    public function test_the_support_api_returns_the_facts_of_one_customer_without_secrets(): void
    {
        $this->seed(ProductSeeder::class);
        Course::create(['title' => 'Mollie payments', 'slug' => 'mollie-payments', 'status' => 'live', 'level' => 'beginner']);
        $user = User::create(['email' => 'jesse@example.test', 'name' => 'Jesse', 'password' => 'secret-password-1', 'legacy_md5' => md5('old')]);
        Subscription::create([
            'user_id' => $user->id, 'product_id' => Product::where('code', 'yearly')->value('id'),
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'active',
        ]);
        User::create(['email' => 'someone.else@example.test']);

        $response = $this->getJson('/n8n/support-context?email=JESSE@example.test', ['X-LoopCasts-Token' => self::TOKEN])
            ->assertOk()
            ->assertJsonPath('known_customer', true)
            ->assertJsonPath('customer.has_access', true)
            ->assertJsonPath('customer.subscription.ends_on', '2026-12-31')
            ->assertJsonPath('customer.has_logged_in_on_new_site', false)
            ->assertJsonPath('catalogue.0.title', 'Mollie payments');

        $body = $response->getContent();
        $this->assertStringNotContainsString('someone.else', $body);
        $this->assertStringNotContainsString(md5('old'), $body);
        $this->assertStringNotContainsString('"password"', $body);
        $this->assertStringNotContainsString('"legacy_md5"', $body);
    }

    public function test_an_unknown_email_is_reported_as_unknown(): void
    {
        $this->getJson('/n8n/support-context?email=new@example.test', ['X-LoopCasts-Token' => self::TOKEN])
            ->assertOk()
            ->assertJsonPath('known_customer', false)
            ->assertJsonPath('customer', null);
    }
}
