<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_creator_is_active_immediately(): void // D1
    {
        $this->post('/creator/register', [
            'name' => 'Test Creator', 'email' => 'tc@example.com', 'password' => 'secret123', 'username' => 'test.creator',
            'city_id' => Location::where('type', 'city')->value('id'), 'category_id' => Category::value('id'), 'terms' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('influencers', ['email' => 'tc@example.com', 'status' => 'active']);
    }

    public function test_brand_is_active_immediately(): void
    {
        $this->post('/register', [
            'name' => 'Owner', 'email' => 'shop@example.com', 'password' => 'secret123', 'business_name' => 'Chai Shop', 'brand_type' => 'restaurant',
            'city_id' => Location::where('type', 'city')->value('id'), 'terms' => true,
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'shop@example.com', 'status' => 'active']);
    }
}
