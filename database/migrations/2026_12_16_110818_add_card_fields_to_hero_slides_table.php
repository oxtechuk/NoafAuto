<?php

use App\Models\HeroSlide;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('hero_slides', function (Blueprint $table) {
            $table->json('secondary_button_text')->nullable()->after('button_url');
            $table->string('secondary_button_url')->nullable()->after('secondary_button_text');
            $table->json('stage_car_name')->nullable()->after('secondary_button_url');
            $table->json('stage_car_tag')->nullable()->after('stage_car_name');
            $table->json('card_subtitle')->nullable()->after('stage_car_tag');
            $table->json('card_title')->nullable()->after('card_subtitle');
            $table->unsignedInteger('card_monthly_price')->nullable()->after('card_title');
        });

        if (! app()->runningUnitTests() && HeroSlide::query()->count() === 0) {
            HeroSlide::query()->create([
                'badge' => ['ar' => 'اختيارك يعكس طموحك', 'en' => 'Your choice reflects your ambition'],
                'title' => ['ar' => "وجهتك القادمة.\nتبدأ باختيارك.", 'en' => "Your next destination.\nStarts with your choice."],
                'description' => ['ar' => 'سيارات مختارة، وخيارات تملّك تناسبك. اكتشف سيارتك القادمة مع نواف أوتو.', 'en' => 'Curated cars and ownership options that fit you. Discover your next car with Nawaf Auto.'],
                'subtitle' => ['ar' => "THE NEXT\nCHAPTER", 'en' => "THE NEXT\nCHAPTER"],
                'image_desktop' => '/storefront/images/cars/cayenne-gts.png',
                'image_mobile' => '/storefront/images/cars/cayenne-gts.png',
                'button_text' => ['ar' => 'اكتشف السيارات', 'en' => 'Explore cars'],
                'button_url' => '/cars',
                'secondary_button_text' => ['ar' => 'اكتشف خيارات التمويل', 'en' => 'Explore finance options'],
                'secondary_button_url' => '/blog/car-finance-guide',
                'stage_car_name' => ['ar' => 'PORSCHE CAYENNE GTS', 'en' => 'PORSCHE CAYENNE GTS'],
                'stage_car_tag' => ['ar' => '2024 / SUV', 'en' => '2024 / SUV'],
                'card_subtitle' => ['ar' => 'بورشه · 2024', 'en' => 'Porsche · 2024'],
                'card_title' => ['ar' => 'Cayenne GTS', 'en' => 'Cayenne GTS'],
                'card_monthly_price' => 10600,
                'sort_order' => 1,
                'is_active' => true,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('hero_slides', function (Blueprint $table) {
            $table->dropColumn([
                'secondary_button_text',
                'secondary_button_url',
                'stage_car_name',
                'stage_car_tag',
                'card_subtitle',
                'card_title',
                'card_monthly_price',
            ]);
        });
    }
};
