<?php
$app = \App\Models\SalesVisaApplication::latest()->first();
echo "App ID: " . $app->id . "\n";
echo "User ID: " . $app->user_id . "\n";
echo "Has User: " . ($app->user ? 'Yes' : 'No') . "\n";
if ($app->user) {
    echo "User Email: " . $app->user->email . "\n";
}
