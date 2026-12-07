<?php
require __DIR__ . '/vendor/autoload.php';
use Illuminate\Support\Facades\Http;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$token = config('whatsapp.token');
$wabaId = config('whatsapp.waba_id');

echo "Token: " . substr($token, 0, 20) . "..." . PHP_EOL;
echo "WABA ID: " . $wabaId . PHP_EOL;

$res = Http::withToken($token)
    ->timeout(8)
    ->get("https://graph.facebook.com/v20.0/{$wabaId}/message_templates", [
        'fields' => 'name,status,language,components',
        'limit' => 200,
    ]);

echo "Status: " . $res->status() . PHP_EOL;
echo "Body (first 500 chars): " . substr(json_encode($res->json()), 0, 500) . PHP_EOL;

$data = $res->json('data', []);
echo "Data count: " . count($data) . PHP_EOL;

$approvers = collect($data)->where('status', 'APPROVED');
echo "Approved count: " . $approvers->count() . PHP_EOL;

if ($approvers->count() > 0) {
    echo "First approved template:" . PHP_EOL;
    print_r($approvers->first());
}
