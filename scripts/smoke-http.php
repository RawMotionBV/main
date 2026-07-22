<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require_once $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$user = App\Models\User::query()->first();
if ($user === null) {
    echo "No users in database — skip HTTP smoke.\n";
    exit(0);
}

Illuminate\Support\Facades\Auth::login($user);

$routes = [
    'GET /dashboard',
    'GET /sectors',
    'GET /market',
    'GET /alliances',
    'GET /diplomacy',
    'GET /combat',
    'GET /war',
    'GET /battles',
    'GET /leaderboards',
    'GET /inbox',
    'GET /changelog',
    'GET /queues/research',
    'GET /queues/shipyard',
    'GET /support',
    'GET /suggestions',
    'GET /help',
    'GET /news',
    'GET /',
];

$failed = [];
foreach ($routes as $line) {
    [$method, $uri] = explode(' ', $line, 2);
    $request = Illuminate\Http\Request::create($uri, $method);
    $request->setUserResolver(fn () => $user);
    try {
        $response = $kernel->handle($request);
        $status = $response->getStatusCode();
        $kernel->terminate($request, $response);
        if ($status >= 500) {
            $failed[] = "{$line} → HTTP {$status}";
        } elseif ($status >= 400 && ! in_array($uri, ['/help'], true)) {
            $failed[] = "{$line} → HTTP {$status}";
        } else {
            echo "OK {$line} ({$status})\n";
        }
    } catch (Throwable $e) {
        $failed[] = "{$line} → ".$e->getMessage();
    }
}

if ($failed !== []) {
    echo "\nFAILURES:\n";
    foreach ($failed as $f) {
        echo "  {$f}\n";
    }
    exit(1);
}

echo "\nAll smoke routes OK for user #{$user->id}.\n";
