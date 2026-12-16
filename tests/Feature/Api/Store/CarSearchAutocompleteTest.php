<?php

declare(strict_types=1);

namespace Tests\Feature\Api\Store;

use App\Models\Brand;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarSearchAutocompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_arabic_brand_and_car_names_and_excludes_inactive_cars(): void
    {
        $mercedes = Brand::factory()->create([
            'name' => ['ar' => 'مرسيدس', 'en' => 'Mercedes'],
            'slug' => 'mercedes',
            'is_active' => true,
        ]);

        $toyota = Brand::factory()->create([
            'name' => ['ar' => 'تويوتا', 'en' => 'Toyota'],
            'slug' => 'toyota',
            'is_active' => true,
        ]);

        $matching = Car::factory()->create([
            'brand_id' => $mercedes->id,
            'name' => ['ar' => 'C200 AMG', 'en' => 'C200 AMG'],
            'model' => 'C200',
            'is_active' => true,
        ]);

        $inactive = Car::factory()->create([
            'brand_id' => $mercedes->id,
            'name' => ['ar' => 'CLA200', 'en' => 'CLA200'],
            'model' => 'CLA200',
            'is_active' => false,
        ]);

        $other = Car::factory()->create([
            'brand_id' => $toyota->id,
            'name' => ['ar' => 'كامري', 'en' => 'Camry'],
            'model' => 'Camry',
            'is_active' => true,
        ]);

        $ids = collect(
            $this->getJson(route('v1.store.api.cars.search', ['q' => 'مرسي']))
                ->assertOk()
                ->json('data')
        )->pluck('id');

        $this->assertContains($matching->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertNotContains($other->id, $ids);
    }

    public function test_search_limits_suggestions_to_eight_cars(): void
    {
        $brand = Brand::factory()->create([
            'name' => ['ar' => 'بورش', 'en' => 'Porsche'],
            'slug' => 'porsche',
            'is_active' => true,
        ]);

        Car::factory()->count(10)->create([
            'brand_id' => $brand->id,
            'name' => ['ar' => 'كايين', 'en' => 'Cayenne'],
            'model' => 'Cayenne',
            'is_active' => true,
        ]);

        $this->getJson(route('v1.store.api.cars.search', ['q' => 'Cayenne']))
            ->assertOk()
            ->assertJsonCount(8, 'data');
    }
}
