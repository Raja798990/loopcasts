<?php

use App\Mcp\Servers\LoopCastsServer;
use Laravel\Mcp\Facades\Mcp;

// Local server: started by the AI client with `ddev artisan mcp:start loopcasts`.
// Only reachable from this laptop, nothing is exposed to the internet.
Mcp::local('loopcasts', LoopCastsServer::class);
