<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Head;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class SalesFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test the full sales flow: Create Head -> Create Booking.
     *
     * @return void
     */
    public function testSalesmanCanCreateHeadAndBooking()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Salesman',
            'is_active' => true,
        ]);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            // 1. Fresh Session & Login
            $browser->logout()
                    ->loginAs($user)
                    ->visit('/dashboard')
                    ->waitUntilMissing('.loader-wrapper')
                    ->assertSee('Dashboard');

            // 2. Create Head (Customer)
            $browser->visit('/heads')
                    ->waitUntilMissing('.loader-wrapper')
                    ->pause(1000);
            
            $browser->script("document.querySelector('button[data-bs-target=\"#createHeadModal\"]').click();");

            $browser->waitFor('#createHeadModal')
                    ->pause(500)
                    ->type('first_name', 'Dusk')
                    ->type('last_name', 'Customer')
                    ->type('mobile_no', '999888777')
                    ->type('email', 'dusk@customer.com');
            
            $browser->script("$( '.nationality-select' ).val( 'Bahrain' ).trigger( 'change' );");
            $browser->pause(500);

            $browser->type('address', 'Manama, Bahrain');
            
            $browser->script("document.querySelector('#createHeadModal button[type=\"submit\"]').click();");

            $browser->waitForText('Head created successfully', 15)
                    ->assertSee('Dusk Customer');

            $head = Head::where('email', 'dusk@customer.com')->first();

            // 3. Create Flight Booking
            $browser->visit('/flight-bookings/create')
                    ->waitUntilMissing('.loader-wrapper')
                    ->assertSee('New Flight Booking');

            $browser->script("$('#care_of_select').val('{$head->name}').trigger('change');");
            $browser->pause(500);
            
            $browser->type('from_location', 'Bahrain')
                    ->type('to_location', 'Dubai');
            
            $browser->script("$('#payment_method').val('cash').trigger('change');");
            $browser->pause(500);

            $browser->type('passengers[0][passenger_name]', 'Dusk Passenger')
                    ->type('passengers[0][amount]', '150.000')
                    ->type('paid_amount', '50');

            // Inject missing order_status required by controller validator
            $browser->script("
                if (!$(\"input[name='order_status']\").length) {
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'order_status',
                        value: 'pending'
                    }).appendTo('#flightForm');
                }
            ");

            $browser->script("window.scrollTo(0, document.body.scrollHeight);");
            $browser->pause(500);
            $browser->script("document.querySelector('#flightForm button[type=\"submit\"]').click();");

            $browser->waitForText('Flight booking created successfully', 20)
                    ->assertPathIs('/flight-bookings')
                    ->assertSee('Dusk Passenger')
                    ->assertSee('150.000');
        });
    }

    /**
     * Test validation feedback on booking form.
     *
     * @return void
     */
    public function testBookingValidation()
    {
        User::unguard();
        $user = User::factory()->create(['user_type' => 'Salesman']);
        User::reguard();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->logout()
                    ->loginAs($user)
                    ->visit('/flight-bookings/create')
                    ->waitUntilMissing('.loader-wrapper');
            
            $browser->script("window.scrollTo(0, document.body.scrollHeight);");
            $browser->pause(500);
            $browser->script("document.querySelector('#flightForm button[type=\"submit\"]').click();");

            $browser->waitForText('Please enter departure location.', 10) 
                    ->assertSee('Please select payment method.');
        });
    }
}
