<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Sale;
use App\Notifications\NewSaleNotification;

$user = User::where('email', 'demo@bravos.pe')->first();
$sale = Sale::latest()->first();

if ($user && $sale) {
    echo "Sending notification to {$user->email} for sale #{$sale->id}...\n";
    try {
        $user->notify(new NewSaleNotification($sale));
        echo "Notification sent successfully.\n";
    } catch (\Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
} else {
    echo "User or Sale not found.\n";
}
