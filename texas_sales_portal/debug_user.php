<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(1);
echo "ID: {$user->id}\n";
echo "Email: {$user->email}\n";
echo "RemoteID: " . ($user->remote_id ?? 'NULL') . "\n";
