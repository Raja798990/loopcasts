<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\LoopCastsServer;
use App\Mcp\Tools\FindCustomer;

class FindCustomerTest extends McpTestCase
{
    public function test_a_customer_with_a_running_subscription_has_access(): void
    {
        $user = $this->customer('jan@example.test', ['company' => 'Jan BV']);
        $this->subscription($user, 'yearly', '2027-01-31');
        $this->order($user, 'yearly', ['legacy_invoice_nr' => '2026-0001']);

        LoopCastsServer::tool(FindCustomer::class, ['email' => '  JAN@example.test '])
            ->assertOk()
            ->assertStructuredContentPath('has_access', true)
            ->assertStructuredContentPath('access', 'all courses (subscription)')
            ->assertStructuredContentPath('current_subscription.ends_on', '2027-01-31')
            ->assertStructuredContentPath('orders.0.invoice_nr', '2026-0001');
    }

    public function test_active_but_ended_subscription_gives_no_access(): void
    {
        $user = $this->customer('old@example.test');
        $this->subscription($user, 'yearly', '2026-06-01');

        LoopCastsServer::tool(FindCustomer::class, ['email' => 'old@example.test'])
            ->assertOk()
            ->assertStructuredContentPath('has_access', false)
            ->assertStructuredContentPath('access', 'no access');
    }

    public function test_a_monthly_subscription_without_end_date_gives_access(): void
    {
        $user = $this->customer('monthly@example.test');
        $this->subscription($user, 'monthly', null);

        LoopCastsServer::tool(FindCustomer::class, ['email' => 'monthly@example.test'])
            ->assertStructuredContentPath('has_access', true)
            ->assertStructuredContentPath('current_subscription.ends_on', 'runs until cancelled');
    }

    public function test_a_paid_single_course_gives_access_to_that_course_only(): void
    {
        $user = $this->customer('single@example.test');
        $course = $this->course('Mollie payments');
        $this->order($user, 'single', ['course_id' => $course->id]);
        $this->order($user, 'single', ['course_id' => $this->course('Unpaid course')->id, 'status' => 'pending']);

        LoopCastsServer::tool(FindCustomer::class, ['email' => 'single@example.test'])
            ->assertStructuredContentPath('has_access', true)
            ->assertStructuredContentPath('single_courses', ['Mollie payments']);
    }

    public function test_it_never_returns_password_hashes(): void
    {
        $this->customer('secret@example.test', ['password' => 'Geheim123!', 'legacy_md5' => md5('old')]);

        LoopCastsServer::tool(FindCustomer::class, ['email' => 'secret@example.test'])
            ->assertOk()
            ->assertDontSee([md5('old'), '$2y$', 'password', 'legacy_md5']);
    }

    public function test_an_unknown_email_gives_a_clear_message(): void
    {
        LoopCastsServer::tool(FindCustomer::class, ['email' => 'nobody@example.test'])
            ->assertOk()
            ->assertSee('No customer found');
    }

    public function test_an_invalid_email_is_rejected(): void
    {
        LoopCastsServer::tool(FindCustomer::class, ['email' => 'not-an-email'])
            ->assertHasErrors();
    }
}
