<?php

namespace Tests\Feature;

use App\Models\Head;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_200_for_authenticated_user()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/heads')->assertStatus(200);
    }

    public function test_store_creates_head_and_redirects()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/heads/store', [
            'first_name'  => 'Ahmed',
            'last_name'   => 'Al Mansoori',
            'type'        => 'customer',
            'mobile_no'   => '33334444',
            'email'       => 'ahmed@example.com',
            'nationality' => 'Bahraini',
            'address'     => '123 Test St',
            'status'      => 'active',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/heads'); // Adjust if it redirects elsewhere like index
        $this->assertDatabaseHas('heads', [
            'first_name'  => 'Ahmed',
            'last_name'   => 'Al Mansoori',
            'created_by'  => $user->id,
        ]);
    }

    public function test_store_fails_validation_when_first_name_is_missing()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/heads/store', [
            'last_name' => 'Smith',
        ])->assertSessionHasErrors(['first_name']);
    }

    public function test_show_returns_not_found_for_another_users_head()
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();
        $head   = Head::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($other)->get("/heads/{$head->id}")
            ->assertStatus(403); // Controller explicitly aborts 403
    }

    public function test_destroy_soft_deletes_own_head()
    {
        $user = User::factory()->create();
        $head = Head::factory()->create(['created_by' => $user->id]);

        $this->actingAs($user)->delete("/heads/{$head->id}")
            ->assertRedirect();

        $this->assertSoftDeleted('heads', ['id' => $head->id]);
    }

    public function test_destroy_cannot_delete_another_users_head()
    {
        $owner  = User::factory()->create();
        $other  = User::factory()->create();
        $head   = Head::factory()->create(['created_by' => $owner->id]);

        $this->actingAs($other)->delete("/heads/{$head->id}")
            ->assertRedirect(); // Controller redirects back on error

        $this->assertDatabaseHas('heads', ['id' => $head->id, 'deleted_at' => null]);
    }
}
