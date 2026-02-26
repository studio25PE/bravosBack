<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Product;

echo "Testing Product Scope Search...\n";

try {
    $p = Product::first();
    echo "Product instance loaded.\n";

    // Test the scope
    // A scope called 'scopeSearch' allows calling ->search() on the builder.
    
    $results = Product::where('id', '!=', '0')->search('a')->limit(1)->get();
    echo "Search success. Count: " . $results->count() . "\n";

} catch (\Throwable $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
