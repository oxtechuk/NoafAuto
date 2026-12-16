<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Brand;
use App\Models\Employee;
use App\Models\HeroSlide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class CatalogSubModuleTest extends TestCase
{
    use RefreshDatabase;

    private Employee $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Employee::factory()->admin()->create();
    }

    public function test_can_create_car_category(): void
    {
        $response = $this->actingAs($this->admin, 'employee')
            ->postJson('/api/v1/catalog/categories', [
                'name' => ['ar' => 'سيدان', 'en' => 'Sedan'],
                'sort_order' => 1,
                'is_active' => true,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('car_categories', [
            'is_active' => true,
        ]);
    }

    public function test_can_create_car_model(): void
    {
        $brand = Brand::factory()->create();

        $response = $this->actingAs($this->admin, 'employee')
            ->postJson('/api/v1/catalog/models', [
                'brand_id' => $brand->id,
                'name' => ['ar' => 'كامري', 'en' => 'Camry'],
                'sort_order' => 1,
            ]);

        $response->assertStatus(201);
    }

    public function test_can_create_blog_category(): void
    {
        $response = $this->actingAs($this->admin, 'employee')
            ->postJson('/api/v1/content/blog-categories', [
                'name' => ['ar' => 'أخبار السيارات', 'en' => 'Car News'],
            ]);

        $response->assertStatus(201);
    }

    public function test_can_create_faq(): void
    {
        $response = $this->actingAs($this->admin, 'employee')
            ->postJson('/api/v1/content/faqs', [
                'question' => ['ar' => 'كيف أطلب تمويل؟', 'en' => 'How to apply?'],
                'answer' => ['ar' => 'عبر حاسبة التمويل', 'en' => 'Via calculator'],
                'is_active' => true,
            ]);

        $response->assertStatus(201);
    }

    public function test_can_manage_hero_slides_and_expose_them_on_store_home(): void
    {
        Storage::fake('public');

        $createRes = $this->actingAs($this->admin, 'employee')
            ->post('/api/v1/content/hero-slides', [
                'badge' => ['ar' => 'اختيارك يعكس طموحك', 'en' => 'Your choice reflects your ambition'],
                'title' => ['ar' => 'وجهتك القادمة.', 'en' => 'Your next destination.'],
                'subtitle' => ['ar' => "THE NEXT\nCHAPTER", 'en' => "THE NEXT\nCHAPTER"],
                'description' => ['ar' => 'وصف تجريبي', 'en' => 'Sample description'],
                'button_text' => ['ar' => 'اكتشف السيارات', 'en' => 'Explore cars'],
                'button_url' => '/cars',
                'secondary_button_text' => ['ar' => 'اكتشف التمويل', 'en' => 'Explore finance'],
                'secondary_button_url' => '/blog/car-finance-guide',
                'stage_car_name' => ['ar' => 'PORSCHE CAYENNE GTS', 'en' => 'PORSCHE CAYENNE GTS'],
                'stage_car_tag' => ['ar' => '2024 / SUV', 'en' => '2024 / SUV'],
                'card_subtitle' => ['ar' => 'بورشه · 2024', 'en' => 'Porsche · 2024'],
                'card_title' => ['ar' => 'Cayenne GTS', 'en' => 'Cayenne GTS'],
                'card_monthly_price' => 10600,
                'image_desktop' => UploadedFile::fake()->image('hero.png', 800, 500),
                'is_active' => true,
            ], ['Accept' => 'application/json']);

        $createRes->assertCreated()
            ->assertJsonPath('data.card_monthly_price', 10600)
            ->assertJsonPath('data.title_translations.en', 'Your next destination.');

        $slideId = $createRes->json('data.id');

        $this->actingAs($this->admin, 'employee')
            ->putJson("/api/v1/content/hero-slides/{$slideId}", [
                'title' => ['ar' => 'عنوان محدث', 'en' => 'Updated title'],
                'card_title' => ['ar' => 'كايين توربو', 'en' => 'Cayenne Turbo'],
                'card_monthly_price' => 12500,
                'image_desktop' => 'http://example.com/ignored-existing-string.png',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.card_monthly_price', 12500)
            ->assertJsonPath('data.card_title_translations.en', 'Cayenne Turbo');

        $homeResEn = $this->getJson(route('v1.store.api.home'), ['Accept-Language' => 'en'])
            ->assertOk()
            ->assertJsonPath('data.hero_slides.0.title', 'Updated title')
            ->assertJsonPath('data.hero_slides.0.card_title', 'Cayenne Turbo')
            ->assertJsonPath('data.hero_slides.0.card_monthly_price', 12500);

        $this->getJson(route('v1.store.api.home'), ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.hero_slides.0.title', 'عنوان محدث')
            ->assertJsonPath('data.hero_slides.0.card_title', 'كايين توربو');

        $this->assertNotNull($homeResEn->json('data.hero_slides.0.image_desktop'));

        // Verify storefront static image paths are served without /storage/ prefix
        $staticSlide = HeroSlide::create([
            'title' => ['ar' => 'ثابت', 'en' => 'Static'],
            'image_desktop' => '/storefront/images/cars/cayenne-gts.png',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $this->assertStringContainsString('/storefront/images/cars/cayenne-gts.png', (string) $staticSlide->image_desktop);
        $this->assertStringNotContainsString('/storage/storefront/', (string) $staticSlide->image_desktop);
    }
}
