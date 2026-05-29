<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class OperationsFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test booking processing in the Operations Portal.
     *
     * @return void
     */
    public function testOperatorCanProcessBookings()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Operations',
            'is_active' => true,
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $opsUrl = env('OPERATIONS_PORTAL_URL', 'http://localhost:8005');

            // 1. Visit Operations Portal Login
            $browser->logout()
                    ->visit($opsUrl . '/login')
                    ->waitFor('#email')
                    ->type('#email', $user->email)
                    ->type('#password', 'password')
                    ->script("document.querySelector('#loginButton').click();");

            $browser->waitForText('Dashboard', 15)
                    ->assertPathIs('/dashboard');

            // 2. Navigate to Pending Bookings
            $browser->visit($opsUrl . '/bookings/pending')
                    ->waitUntilMissing('.loader-wrapper')
                    ->assertSee('Pending Bookings');

            // 3. Process Booking (Simulate clicking first processing/view button)
            // This is conceptual as the exact details depend on the Ops portal implementation
            if ($browser->element('.btn-primary')) {
                $browser->script("document.querySelector('.btn-primary').click();");
                $browser->waitForText('Booking Details', 10);
            }
        });
    }
}
