<?php

namespace Tests\Feature;

use App\Mail\AccessReady;
use App\Models\Order;
use App\Models\User;
use App\Payments\FakeGateway;
use Database\Seeders\ProductSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class N8nOrderPaidTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-24 10:00:00');
        Mail::fake();
        $this->seed(ProductSeeder::class);
        $this->user = User::create(['email' => 'buyer@example.test', 'company' => 'Bakker BV', 'password' => 'correct-horse-battery']);
    }

    private function buyAndPay(): Order
    {
        $this->actingAs($this->user)->post('/order/yearly', ['name' => 'Buyer', 'company' => 'Bakker BV', 'country' => 'NL', 'vat_number' => 'NL861234567B01']);
        $order = Order::latest('id')->first();
        $this->actingAs($this->user)->post("/orders/{$order->id}/pay");
        FakeGateway::setStatus($order->refresh()->payment_id, 'paid');
        $this->actingAs($this->user)->get("/orders/{$order->id}/return");

        return $order->refresh();
    }

    public function test_a_paid_order_is_sent_to_n8n_with_the_token(): void
    {
        config(['services.n8n.order_paid_url' => 'http://n8n:5678/webhook/order-paid']);
        Http::fake(['n8n:5678/*' => Http::response(['ok' => true])]);

        $order = $this->buyAndPay();

        Http::assertSent(fn (Request $request) => $request->url() === 'http://n8n:5678/webhook/order-paid'
            && $request->hasHeader('X-LoopCasts-Token', 'test-token')
            && $request['invoice_nr'] === $order->invoice_nr
            && $request['total_cents'] === 14900
            && $request['vat_rule'] === 'reverse_charge'
            && $request['company'] === 'Bakker BV');
        Http::assertSentCount(1);
    }

    public function test_the_customer_still_gets_access_when_n8n_is_down(): void
    {
        config(['services.n8n.order_paid_url' => 'http://n8n:5678/webhook/order-paid']);
        Http::fake(fn () => throw new ConnectionException('Connection refused'));

        $order = $this->buyAndPay();

        $this->assertSame('paid', $order->status);
        $this->assertNotNull($this->user->fresh()->currentSubscription());
        Mail::assertSent(AccessReady::class);
    }

    public function test_an_error_answer_from_n8n_does_not_block_access_either(): void
    {
        config(['services.n8n.order_paid_url' => 'http://n8n:5678/webhook/order-paid']);
        Http::fake(['*' => Http::response(['error' => 'unauthorized'], 401)]);

        $this->assertSame('paid', $this->buyAndPay()->status);
    }

    public function test_nothing_is_sent_when_n8n_is_not_configured(): void
    {
        Http::fake();

        $this->buyAndPay();

        Http::assertNothingSent();
    }
}
