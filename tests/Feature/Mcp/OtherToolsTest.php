<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\LoopCastsServer;
use App\Mcp\Tools\DataQualityReport;
use App\Mcp\Tools\FindCustomer;
use App\Mcp\Tools\OrderStatus;
use App\Mcp\Tools\SearchCourses;
use App\Mcp\Tools\SubscriptionsEnding;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

class OtherToolsTest extends McpTestCase
{
    public function test_order_status_shows_one_order(): void
    {
        $user = $this->customer('finance@example.test', ['company' => 'Acme NV']);
        $this->order($user, 'team', ['legacy_invoice_nr' => '2026-0015', 'vat_rate' => 21, 'vat_cents' => 12579, 'total_cents' => 72479]);

        LoopCastsServer::tool(OrderStatus::class, ['invoice_nr' => '2026-0015'])
            ->assertOk()
            ->assertStructuredContentPath('warning', null)
            ->assertStructuredContentPath('orders.0.status', 'paid')
            ->assertStructuredContentPath('orders.0.total', '€ 724,79')
            ->assertStructuredContentPath('orders.0.vat_rate', '21%');
    }

    public function test_order_status_warns_about_a_duplicate_invoice_number(): void
    {
        $user = $this->customer('dup@example.test');
        $this->order($user, 'yearly', ['legacy_invoice_nr' => '2026-0071']);
        $this->order($user, 'monthly', ['legacy_invoice_nr' => '2026-0071']);

        LoopCastsServer::tool(OrderStatus::class, ['invoice_nr' => '2026-0071'])
            ->assertStructuredContentCount(2, 'orders')
            ->assertSee('used 2 times');
    }

    public function test_order_status_for_an_unknown_number(): void
    {
        LoopCastsServer::tool(OrderStatus::class, ['invoice_nr' => '1999-9999'])->assertSee('No order found');
    }

    public function test_subscriptions_ending_lists_only_the_ones_in_the_window(): void
    {
        $this->subscription($this->customer('soon@example.test'), 'yearly', '2026-12-05');
        $this->subscription($this->customer('later@example.test'), 'yearly', '2027-03-01');
        $this->subscription($this->customer('past@example.test'), 'yearly', '2026-10-01');
        $this->subscription($this->customer('gone@example.test'), 'yearly', '2026-12-01', 'cancelled');

        LoopCastsServer::tool(SubscriptionsEnding::class, ['days' => 30])
            ->assertStructuredContentPath('count', 1)
            ->assertStructuredContentPath('subscriptions.0.customer', 'soon@example.test')
            ->assertStructuredContentPath('subscriptions.0.days_left', 11);
    }

    public function test_search_courses_by_word_level_and_status(): void
    {
        $this->course('Webhooks from zero', ['level' => 'beginner']);
        $this->course('Webhook security', ['level' => 'intermediate']);
        $this->course('Webhooks draft', ['status' => 'draft']);

        LoopCastsServer::tool(SearchCourses::class, ['query' => 'webhook'])
            ->assertStructuredContentPath('total_found', 2);

        LoopCastsServer::tool(SearchCourses::class, ['query' => 'webhook', 'level' => 'intermediate'])
            ->assertStructuredContentPath('courses.0.title', 'Webhook security');

        LoopCastsServer::tool(SearchCourses::class, ['query' => 'webhook', 'status' => 'any'])
            ->assertStructuredContentPath('total_found', 3);
    }

    public function test_data_quality_report_counts_open_problems(): void
    {
        $this->course('No level', ['level' => null, 'single_price_cents' => null]);
        $user = $this->customer('dq@example.test');
        $this->subscription($user, 'yearly', '2026-06-30');
        $this->order($user, 'yearly');

        LoopCastsServer::tool(DataQualityReport::class)
            ->assertOk()
            ->assertStructuredContentPath('totals.courses', 1)
            ->assertStructuredContentPath('open_problems.courses_without_level', 1)
            ->assertStructuredContentPath('open_problems.subscriptions_active_but_ended', 1)
            ->assertStructuredContentPath('open_problems.orders_without_invoice_nr', 1)
            ->assertDontSee('dq@example.test');
    }

    public function test_every_tool_is_registered_with_its_name(): void
    {
        LoopCastsServer::tools()->assertRegistered([
            FindCustomer::class, OrderStatus::class, SubscriptionsEnding::class, SearchCourses::class, DataQualityReport::class,
        ]);

        $names = array_map(fn ($class) => (new $class)->name(), [
            FindCustomer::class, OrderStatus::class, SubscriptionsEnding::class, SearchCourses::class, DataQualityReport::class,
        ]);
        $this->assertSame(['find-customer', 'order-status', 'subscriptions-ending', 'search-courses', 'data-quality-report'], $names);
    }

    public function test_every_tool_is_marked_read_only(): void
    {
        foreach ([FindCustomer::class, OrderStatus::class, SubscriptionsEnding::class, SearchCourses::class, DataQualityReport::class] as $class) {
            $attributes = (new \ReflectionClass($class))->getAttributes(IsReadOnly::class);
            $this->assertCount(1, $attributes, "{$class} must be read-only");
        }
    }
}
