<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$cacheKey = 'wa_templates';
$cached = cache()->get($cacheKey);

echo "Cache key: $cacheKey\n";
echo "Cached value type: " . gettype($cached) . "\n";
if (is_array($cached)) {
    echo "Array count: " . count($cached) . "\n";
    echo "First 3 items:\n";
    print_r(array_slice($cached, 0, 3, true));
} else {
    echo "Cached value: ";
    var_dump($cached);
}
