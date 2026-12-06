<?php

namespace Tests\Feature;

use App\Models\TenderCategory;
use Database\Seeders\TenderCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenderCategoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_active_categories_in_seeder_order_without_auth(): void
    {
        $this->seed(TenderCategorySeeder::class);
        TenderCategory::where('slug', 'other')->update(['is_active' => false]);

        $response = $this->getJson('/api/tender-categories');

        $response->assertOk()
            ->assertJsonStructure(['success', 'data' => [['id', 'slug', 'name']], 'message'])
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.slug', 'construction')
            ->assertJsonPath('data.0.name', 'مقاولات وبناء');
    }
}
