<?php

namespace Tests\Unit;

use App\Models\Head;
use App\Models\User;
use App\Services\HeadApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeadApiServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @var HeadApiService */
    protected $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new HeadApiService();
    }

    public function test_list_active_returns_only_active_heads()
    {
        Head::factory()->create(['status' => 'active', 'first_name' => 'Active', 'last_name' => 'Head']);
        Head::factory()->inactive()->create();

        $results = $this->service->listActive();
        $this->assertCount(1, $results);
    }

    public function test_list_active_returns_formatted_fields()
    {
        Head::factory()->create([
            'first_name' => 'John',
            'last_name'  => 'Doe',
            'balance'    => 200.5,
            'status'     => 'active',
        ]);

        $result = $this->service->listActive()->first();

        $this->assertEquals('John Doe', $result['name']);
        $this->assertEquals(200.5, $result['balance']);
        $this->assertArrayHasKey('salesman_id', $result);
        $this->assertArrayHasKey('mobile_no', $result);
    }

    public function test_list_active_returns_empty_when_no_active_heads()
    {
        Head::factory()->inactive()->create();

        $results = $this->service->listActive();
        $this->assertCount(0, $results);
    }
}
