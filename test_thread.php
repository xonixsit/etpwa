<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$controller = new \App\Http\Controllers\InboxController();
$templates = $controller->fetchTemplates();
$choices = array_keys($templates);

echo "Templates count: " . count($templates) . "\n";
echo "Choices count: " . count($choices) . "\n";
echo "\nTemplates array:\n";
print_r($templates);
echo "\nChoices array:\n";
print_r($choices);
