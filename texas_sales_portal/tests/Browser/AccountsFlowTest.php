<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AccountsFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test creating and verifying a supplier in the Accounts Portal.
     *
     * @return void
     */
    public function testAccountantCanManageSuppliers()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Accounts',
            'is_active' => true,
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $accountsUrl = env('ACCOUNTS_PORTAL_URL', 'http://localhost:8001');

            // 1. Visit Accounts Portal Login
            $browser->logout()
                    ->visit($accountsUrl . '/login')
                    ->waitFor('#tx-email')
                    ->type('#tx-email', $user->email)
                    ->type('#tx-password', 'password')
                    ->script("document.querySelector('.tx-btn').click();");
            
            $browser->waitForText('Dashboard', 15)
                    ->assertPathIs('/accounts/dashboard');

            // 2. Navigate to Suppliers
            $browser->visit($accountsUrl . '/master/suppliers')
                    ->waitUntilMissing('.loader-wrapper')
                    ->script("document.querySelector('a[href*=\"create\"]').click();"); // Robust way to click "Add New"

            $browser->waitFor('#supplierForm') // Assuming form ID
                    ->type('name', 'Dusk Supplier')
                    ->type('code', 'DUSK-SUP-001')
                    ->type('wallet', '1000')
                    ->script("document.querySelector('button[type=\"submit\"]').click();");

            $browser->waitForText('Supplier created successfully', 15)
                    ->assertSee('Dusk Supplier');

            // 3. Verify Supplier (Simulate clicking first verify button in table)
            $browser->script("document.querySelector('.btn-outline-success').click();");
            $browser->waitForText('Supplier verified successfully', 15);
        });
    }
}
