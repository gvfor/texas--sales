<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RoleAccessTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test that an authenticated Salesman can access the dashboard.
     *
     * @return void
     */
    public function testSalesmanCanAccessDashboard()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Salesman',
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                    ->loginAs($user)
                    ->visit('/dashboard')
                    ->assertPathIs('/dashboard')
                    ->assertSee('Dashboard');
        });
    }

    /**
     * Test that unauthenticated users are redirected to login.
     *
     * @return void
     */
    public function testGuestRedirectToLogin()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                    ->visit('/dashboard')
                    ->assertPathIs('/login');
        });
    }

    /**
     * Test that visiting a non-existent route still requires auth (or redirects).
     */
    public function testGuestCannotAccessHeads()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                    ->visit('/heads')
                    ->assertPathIs('/login');
        });
    }
}
