<?php

use App\Models\HeroSlide;
use App\Models\HomeSection;
use App\Models\PromoCard;
use App\Models\Setting;
use App\Services\Cache\HomeCacheService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('promo_cards')) {
            PromoCard::query()->get()->each(function (PromoCard $card): void {
                $dirty = false;

                if ($card->button_url === '/calculator') {
                    $card->button_url = '/finance/calculator';
                    $dirty = true;
                } elseif ($card->button_url === '/booking') {
                    $card->button_url = '/request-car';
                    $dirty = true;
                }

                $translations = $card->getTranslations('subtitle');
                $updatedTranslations = $translations;
                foreach ($translations as $locale => $text) {
                    $replaced = str_replace(['84 شهراً', '84 شهرًا', '84 months'], ['60 شهراً', '60 شهرًا', '60 months'], (string) $text);
                    if ($replaced !== $text) {
                        $updatedTranslations[$locale] = $replaced;
                        $dirty = true;
                    }
                }
                if ($updatedTranslations !== $translations) {
                    $card->setTranslations('subtitle', $updatedTranslations);
                }

                if ($dirty) {
                    $card->save();
                }
            });
        }

        if (Schema::hasTable('hero_slides')) {
            HeroSlide::query()->where('button_url', '/calculator')->update(['button_url' => '/finance/calculator']);
        }

        if (Schema::hasTable('home_sections')) {
            HomeSection::query()->where('button_url', '/calculator')->update(['button_url' => '/finance/calculator']);
        }

        if (Schema::hasTable('settings')) {
            $footerServices = Setting::query()->where('key', 'footer_service_links')->first();
            if ($footerServices && is_array($footerServices->value)) {
                $links = collect($footerServices->value)->map(function (array $item): array {
                    if (($item['url'] ?? null) === '/calculator') {
                        $item['url'] = '/finance/calculator';
                    } elseif (($item['url'] ?? null) === '/booking') {
                        $item['url'] = '/request-car';
                    }

                    return $item;
                })->all();

                $footerServices->update(['value' => $links]);
            }
        }

        app(HomeCacheService::class)->forgetHome();
    }

    public function down(): void
    {
        // Non-destructive data normalization migration.
    }
};
