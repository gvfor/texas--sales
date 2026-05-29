<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(1);
if ($user) {
    echo "Email: " . $user->email . "\n";
} else {
    echo "User 1 not found.\n";
}
