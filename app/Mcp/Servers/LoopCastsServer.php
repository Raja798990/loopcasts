<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\DataQualityReport;
use App\Mcp\Tools\FindCustomer;
use App\Mcp\Tools\OrderStatus;
use App\Mcp\Tools\SearchCourses;
use App\Mcp\Tools\SubscriptionsEnding;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('LoopCasts')]
#[Version('1.0.0')]
#[Instructions(<<<'TEXT'
    Read-only access to the LoopCasts video portal database.
    Use find-customer for questions like "does this person have access?",
    order-status for invoice questions, subscriptions-ending for renewals,
    search-courses for the catalogue and data-quality-report for the state of the data.
    Prices are in euro excl. VAT unless a field says otherwise. Nothing can be changed through these tools.
    TEXT)]
class LoopCastsServer extends Server
{
    protected array $tools = [
        FindCustomer::class,
        OrderStatus::class,
        SubscriptionsEnding::class,
        SearchCourses::class,
        DataQualityReport::class,
    ];

    protected array $resources = [];

    protected array $prompts = [];
}
