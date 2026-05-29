<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();
$booking = \App\Models\FlightBooking::with('passengers')->find(33);
echo json_encode($booking, JSON_PRETTY_PRINT);
