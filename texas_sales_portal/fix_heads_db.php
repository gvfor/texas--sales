<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;

echo "Starting DB Fix...\n";

try {
    // 1. Populate first/last name
    $heads = DB::table('heads')->get();
    foreach ($heads as $head) {
        $updateData = [];
        if (empty($head->first_name) || empty($head->last_name)) {
            // Check if name column exists to pull data from
            if (isset($head->name) && !empty($head->name)) {
                $parts = explode(' ', $head->name, 2);
                $firstName = $parts[0] ?? '-';
                $lastName = $parts[1] ?? '-';
                $updateData = [
                    'first_name' => $firstName,
                    'last_name' => $lastName
                ];
            } else {
                 // Fallback if name is also empty but first/last are required
                 if (empty($head->first_name)) $updateData['first_name'] = '-';
                 if (empty($head->last_name)) $updateData['last_name'] = '-';
            }
            
            if (!empty($updateData)) {
                DB::table('heads')->where('id', $head->id)->update($updateData);
                echo "Updated Head ID: {$head->id}\n";
            }
        }
    }

    // 2. Drop name column
    if (Schema::hasColumn('heads', 'name')) {
        Schema::table('heads', function (Blueprint $table) {
            $table->dropColumn('name');
        });
        echo "Dropped column 'name'.\n";
    } else {
        echo "Column 'name' already missing.\n";
    }

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
 echo "Done.\n";
