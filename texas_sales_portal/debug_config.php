<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$countries = config('countries');
echo "Count: " . count($countries) . "\n";
$first = reset($countries);
echo "First Item Type: " . gettype($first) . "\n";
print_r(array_slice($countries, 0, 1));

// Check if any is string
foreach ($countries as $k => $v) {
    if (!is_array($v)) {
        echo "Found non-array item at key $k: " . var_export($v, true) . "\n";
    }
}
