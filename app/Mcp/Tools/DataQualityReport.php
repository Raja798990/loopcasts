<?php

namespace App\Mcp\Tools;

use App\Models\Course;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Video;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Live health check of the LoopCasts data: totals per table and the open data problems that a person still has to look at (missing course data, orders without invoice number, duplicate invoice numbers, subscriptions still marked active after their end date). Counts only, no customer data.')]
#[IsReadOnly]
#[IsIdempotent]
class DataQualityReport extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $today = now()->toDateString();

        $duplicateInvoices = Order::whereNotNull('invoice_nr')
            ->select('invoice_nr')
            ->groupBy('invoice_nr')
            ->havingRaw('count(*) > 1')
            ->pluck('invoice_nr')
            ->all();

        return Response::structured([
            'checked_on' => $today,
            'totals' => [
                'courses' => Course::count(),
                'courses_live' => Course::where('status', 'live')->count(),
                'courses_draft' => Course::where('status', 'draft')->count(),
                'courses_retired' => Course::where('status', 'retired')->count(),
                'videos' => Video::count(),
                'customers' => User::count(),
                'subscriptions' => Subscription::count(),
                'orders' => Order::count(),
            ],
            'open_problems' => [
                'courses_without_level' => Course::whereNull('level')->count(),
                'courses_without_single_price' => Course::whereNull('single_price_cents')->count(),
                'courses_without_duration' => Course::whereNull('duration_minutes')->count(),
                'live_courses_without_videos' => Course::where('status', 'live')->doesntHave('videos')->count(),
                'orders_without_invoice_nr' => Order::whereNull('invoice_nr')->count(),
                'orders_pending' => Order::where('status', 'pending')->count(),
                'orders_without_vat_calculated' => Order::whereNull('vat_rate')->count(),
                'duplicate_invoice_numbers' => $duplicateInvoices,
                'subscriptions_active_but_ended' => Subscription::where('status', 'active')
                    ->whereNotNull('ends_on')->whereDate('ends_on', '<', $today)->count(),
                'subscriptions_waiting_for_approval' => Subscription::where('status', 'pending_removal')->count(),
                'customers_without_name' => User::whereNull('name')->orWhere('name', '')->count(),
            ],
            'meaning' => [
                'subscriptions_active_but_ended' => 'These people still look active but their end date has passed. The daily check (subscriptions:check) moves them to "waiting for approval".',
                'subscriptions_waiting_for_approval' => 'Ended without renewal. Staff approve or keep them on /admin/subscriptions; until then the customer keeps access.',
                'orders_without_vat_calculated' => 'Imported orders: VAT was unknown in the old files and is recalculated by the VAT calculator.',
                'courses_without_single_price' => 'Only available with a subscription. Not an error, but worth a check.',
            ],
            'source' => 'Live database. Import history: docs/data-quality-report.md',
        ]);
    }
}
