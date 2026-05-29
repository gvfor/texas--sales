<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$application = DB::table('sales_visa_applications')->where('id', 2)->first();

if (!$application) {
    echo "NOT FOUND in DB\n";
} else {
    echo "visa_pack_id: " . $application->visa_pack_id . "\n";
    echo "country_id: " . $application->country_id . "\n";
    
    $applicants = DB::table('sales_visa_applicants')->where('sales_visa_application_id', 2)->get();
    foreach ($applicants as $a) {
        echo "applicant f_name=" . $a->f_name . " l_name=" . $a->l_name . " passport=" . $a->passport_no . "\n";
    }
}
