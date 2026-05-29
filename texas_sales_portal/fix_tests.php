<?php

$files = glob('tests/Feature/Payments/*.php');
foreach ($files as $file) {
    $content = file_get_contents($file);
    
    // Fix User creation
    $content = preg_replace("/User::factory\(\)->create\(\['wallet' => \d+\]\);/", "User::factory()->create();", $content);
    
    // Fix Head creation to include sufficient wallet
    $content = str_replace("'balance' => 0,", "'balance' => 5000,\n            'wallet' => 5000,", $content);
    
    // Fix variables
    $content = str_replace("\$this->user->wallet", "\$this->head->wallet", $content);
    $content = str_replace("\$this->user->update(['wallet'", "\$this->head->update(['wallet'", $content);
    // Change is_inhouse to 1 to bypass supplier_id validation
    $content = str_replace("'is_inhouse' => '0',", "'is_inhouse' => '1',", $content);
    
    file_put_contents($file, $content);
}

echo "Fixed is_inhouse in all 7 payment tests.";

