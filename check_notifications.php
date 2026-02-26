<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Sale;
use App\Models\Notification;

$user = User::where('email', 'demo@bravos.pe')->first();

if (!$user) {
    echo "User demo not found.\n";
    exit;
}

echo "User: " . $user->name . " (ID: " . $user->id . ")\n";

echo "\n--- Recent Sales ---\n";
$sales = Sale::latest()->take(5)->get();
foreach ($sales as $sale) {
    echo "Sale ID: " . $sale->id . " | Time: " . $sale->created_at . " | Total: " . $sale->total . "\n";
}

echo "\n--- Recent Notifications ---\n";
$notifications = $user->notifications()->latest()->take(5)->get();
foreach ($notifications as $n) {
    echo "ID: " . $n->id . " | Type: " . $n->type . " | Time: " . $n->created_at . " | Read: " . ($n->read_at ? 'Yes' : 'No') . "\n";
    echo "Data: " . json_encode($n->data) . "\n\n";
}
