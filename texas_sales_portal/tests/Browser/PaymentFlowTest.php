<?php

namespace Tests\Browser;

use App\Models\User;
use App\Models\Head;
use App\Models\FlightBooking;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class PaymentFlowTest extends DuskTestCase
{
    use DatabaseMigrations;

    /**
     * Test different payment methods: Cash, Wallet, Credit.
     *
     * @return void
     */
    public function testDiversePaymentMethods()
    {
        User::unguard();
        $user = User::factory()->create([
            'user_type' => 'Salesman',
            'is_active' => true,
        ]);
        User::reguard();

        $head = Head::factory()->create([
            'first_name' => 'Dusk',
            'last_name' => 'Payment Head',
            'created_by' => $user->id,
            'wallet' => 500.000,
            'type' => 'customer',
        ]);

        $this->browse(function (Browser $browser) use ($user, $head) {
            $browser->logout()
                    ->loginAs($user);

            // 1. Cash Payment (Full)
            $browser->visit('/flight-bookings/create')
                    ->waitUntilMissing('.loader-wrapper');

            $browser->script("$('#care_of_select').val('{$head->name}').trigger('change');");
            $browser->pause(500);

            $browser->type('from_location', 'BAH')
                    ->type('to_location', 'DXB');
            
            $browser->script("$('#payment_method').val('cash').trigger('change');");
            $browser->pause(500);

            $browser->type('passengers[0][passenger_name]', 'Cash Pax')
                    ->type('passengers[0][amount]', '100.000')
                    ->type('paid_amount', '100');
            
            // Inject missing order_status
            $browser->script("$('<input>').attr({type: 'hidden', name: 'order_status', value: 'pending'}).appendTo('#flightForm');");

            $browser->script("window.scrollTo(0, document.body.scrollHeight);");
            $browser->pause(500);
            $browser->script("document.querySelector('#flightForm button[type=\"submit\"]').click();");

            $browser->waitForText('successfully', 20)
                    ->assertSee('Cash Pax');

            // 2. Wallet Payment
            $browser->visit('/flight-bookings/create')
                    ->waitUntilMissing('.loader-wrapper');

            $browser->script("$('#care_of_select').val('{$head->name}').trigger('change');");
            $browser->pause(500);

            $browser->type('from_location', 'BAH')
                    ->type('to_location', 'DXB');
            
            $browser->script("$('#payment_method').val('wallet').trigger('change');");
            $browser->pause(500);

            $browser->waitForText('Wallet: 500.000', 10) // AJAX hint
                    ->type('passengers[0][passenger_name]', 'Wallet Pax')
                    ->type('passengers[0][amount]', '50.000')
                    ->type('paid_amount', '50');

            // Inject missing order_status
            $browser->script("$('<input>').attr({type: 'hidden', name: 'order_status', value: 'pending'}).appendTo('#flightForm');");

            $browser->script("window.scrollTo(0, document.body.scrollHeight);");
            $browser->pause(500);
            $browser->script("document.querySelector('#flightForm button[type=\"submit\"]').click();");

            $browser->waitForText('successfully', 20);

            // 3. Credit Payment (No Advance)
            $browser->visit('/flight-bookings/create')
                    ->waitUntilMissing('.loader-wrapper');

            $browser->script("$('#care_of_select').val('{$head->name}').trigger('change');");
            $browser->pause(500);

            $browser->type('from_location', 'BAH')
                    ->type('to_location', 'DXB');
            
            $browser->script("$('#payment_method').val('credit').trigger('change');");
            $browser->pause(500);

            $browser->type('passengers[0][passenger_name]', 'Credit Pax')
                    ->type('passengers[0][amount]', '200.000')
                    ->type('paid_amount', '0');

            // Inject missing order_status
            $browser->script("$('<input>').attr({type: 'hidden', name: 'order_status', value: 'pending'}).appendTo('#flightForm');");

            $browser->script("window.scrollTo(0, document.body.scrollHeight);");
            $browser->pause(500);
            $browser->script("document.querySelector('#flightForm button[type=\"submit\"]').click();");

            $browser->waitForText('successfully', 20);
        });
    }
}
