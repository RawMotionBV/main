<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require_once $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$router = app('router');
$registered = collect($router->getRoutes()->getRoutesByName())->keys()->all();

$viewsDir = $root.'/resources/views';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
$missing = [];
$pattern = "/route\\(['\"]([^'\"]+)['\"]/";

foreach ($iterator as $file) {
    if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
        continue;
    }
    $content = file_get_contents($file->getPathname());
    if ($content === false) {
        continue;
    }
    if (preg_match_all($pattern, $content, $matches)) {
        foreach ($matches[1] as $name) {
            if (str_contains($name, '$') || str_contains($name, '{')) {
                continue;
            }
            if (! in_array($name, $registered, true)) {
                $missing[$name][] = str_replace($root.DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
    }
}

if ($missing === []) {
    echo "OK: all static route() names in Blade exist.\n";
    exit(0);
}

foreach ($missing as $name => $files) {
    echo "MISSING: {$name}\n";
    foreach (array_unique($files) as $f) {
        echo "  - {$f}\n";
    }
}
exit(1);
