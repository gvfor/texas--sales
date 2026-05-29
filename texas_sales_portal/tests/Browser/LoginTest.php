<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class LoginTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test successful login for a Salesman.
     *
     * @return void
     */
    public function testSalesmanCanLogin()
    {
        User::unguard();
        $user = User::factory()->create([
            'email' => 'sales@test.com',
            'password' => bcrypthash('password'),
            'user_type' => 'Salesman',
            'is_active' => true,
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                    ->visit('/login')
                    ->type('email', $user->email)
                    ->type('password', 'password')
                    ->press('Sign In')
                    ->assertPathIs('/dashboard')
                    ->assertSee('Dashboard')
                    ->assertSee($user->name);
        });
    }

    /**
     * Test login failure with invalid credentials.
     *
     * @return void
     */
    public function testLoginFailsWithInvalidCredentials()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                    ->visit('/login')
                    ->type('email', 'wrong@test.com')
                    ->type('password', 'wrongpassword')
                    ->press('Sign In')
                    ->assertPathIs('/login')
                    ->assertSee('These credentials do not match our records.');
        });
    }

    /**
     * Test role-based access denial for Accounts user on Sales portal.
     *
     * @return void
     */
    public function testAccountsUserRedirectionOnSalesPortal()
    {
        User::unguard();
        $user = User::factory()->create([
            'email' => 'accounts@test.com',
            'password' => bcrypthash('password'),
            'user_type' => 'Accounts',
            'is_active' => true,
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                    ->visit('/login')
                    ->type('email', $user->email)
                    ->type('password', 'password')
                    ->press('Sign In')
                    ->assertPathIs('/login')
                    ->waitForText('Access denied. This portal is for Salesmen only.');
        });
    }

    /**
     * Test logout functionality.
     *
     * @return void
     */
    public function testUserCanLogout()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Salesman',
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/home')
                    ->click('#navbarDropdown') // Assuming Bootstrap dropdown
                    ->clickLink('Logout')
                    ->assertPathIs('/login');
        });
    }
}

/**
 * Helper function for hashing password if bcrypt is not available in some contexts,
 * but standard Laravel uses Hash::make or bcrypt.
 */
function bcrypthash($password) {
    return \Illuminate\Support\Facades\Hash::make($password);
}
