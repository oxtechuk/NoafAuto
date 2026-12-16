<?php

declare(strict_types=1);

namespace App\Services\Api\Store;

use App\Http\Resources\Store\BrandResource;
use App\Http\Resources\Store\BrandTypeResource;
use App\Http\Resources\Store\CarCategoryResource;
use App\Http\Resources\Store\CarMiniResource;
use App\Http\Resources\Store\CarTypeResource;
use App\Http\Resources\Store\HomeOfferResource;
use App\Http\Resources\Store\PartnerResource;
use App\Http\Resources\Store\TestimonialResource;
use App\Models\Car;
use App\Models\FinanceStep;
use App\Models\HeroSlide;
use App\Models\HomeSection;
use App\Models\Offer;
use App\Models\PromoBanner;
use App\Models\PromoCard;
use App\Services\Cache\HomeCacheService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class HomeApiService
{
    /** @var string[] page_sections keys that are still backed by a HomeSection CMS row */
    private const TEXT_SECTION_KEYS = [
        'hero',
        'filter',
        'featured_cars',
        'latest_cars',
        'offers',
        'brands',
        'budget',
        'finance',
        'promo',
        'featured_banner',
    ];

    public function __construct(
        private readonly HomeCacheService $cache,
    ) {}

    /**
     * The GET /home payload with every model resolved through its API resource.
     * Shared by the API and the SPA shell (inlined as window.__BOOT_HOME__), cached per locale.
     *
     * @return array<string, mixed>
     */
    public function resolved(): array
    {
        $locale = app()->getLocale();

        return Cache::remember("store.api.home.resolved.{$locale}", 600, function (): array {
            $data = $this->home();

            $data['featured_cars'] = CarMiniResource::collection($data['featured_cars'])->resolve();
            $data['active_offers'] = HomeOfferResource::collection($data['active_offers'])->resolve();
            $data['offer_cars'] = CarMiniResource::collection($data['offer_cars'] ?? [])->resolve();
            $data['highlighted_cars'] = CarMiniResource::collection($data['highlighted_cars'])->resolve();
            $data['brands'] = BrandResource::collection($data['brands'])->resolve();
            $data['filter_brands'] = BrandResource::collection($data['filter_brands'])->resolve();
            $data['filter_categories'] = CarCategoryResource::collection($data['filter_categories'])->resolve();
            $data['filter_types'] = CarTypeResource::collection($data['filter_types'])->resolve();
            $data['filter_brand_types'] = BrandTypeResource::collection($data['filter_brand_types'])->resolve();
            $data['latest_posts'] = $data['latest_posts']->toArray();
            $data['testimonials'] = TestimonialResource::collection($data['testimonials'])->resolve();
            $data['partners'] = PartnerResource::collection($data['partners'])->resolve();

            return $data;
        });
    }

    public function home(): array
    {
        $data = $this->cache->rememberHomeData();

        $homepageStats = $this->cache->rememberSetting('homepage_stats', []);
        if (! is_array($homepageStats)) {
            $homepageStats = json_decode((string) $homepageStats, true) ?: [];
        }

        /** @var Collection<string, HomeSection> $homeSections */
        $homeSections = $data['homeSections'] ?? collect();

        return [
            'hero' => $this->sectionMeta($homeSections->get('hero')),
            'featured_cars' => ($data['featuredCars'] ?? collect())->values(),
            'active_offers' => ($data['activeOffers'] ?? collect())->values(),
            'offer_cars' => $this->offerCars($data['activeOffers'] ?? collect()),
            'brands' => ($data['brands'] ?? collect())->values(),
            'latest_posts' => ($data['latestPosts'] ?? collect())->values(),
            'stats' => $data['stats'] ?? [],
            'testimonials' => ($data['testimonials'] ?? collect())->values(),
            'partners' => ($data['partners'] ?? collect())->values(),
            'filter_brands' => ($data['filterBrands'] ?? collect())->values(),
            'filter_categories' => ($data['filterCategories'] ?? collect())->values(),
            'filter_types' => ($data['filterTypes'] ?? collect())->values(),
            'filter_years' => ($data['filterYears'] ?? collect())->values(),
            'filter_prices' => ($data['filterPrices'] ?? collect())->values(),
            'filter_fuels' => ($data['filterFuels'] ?? collect())->values(),
            'filter_horsepowers' => ($data['filterHorsepowers'] ?? collect())->values(),
            'filter_highlights' => ($data['filterHighlights'] ?? collect())->values(),
            'filter_brand_types' => ($data['filterBrandTypes'] ?? collect())->values(),
            'highlighted_cars' => ($data['highlightedCars'] ?? collect())->values(),
            'hero_slides' => $this->heroSlides($data['heroSlides'] ?? collect()),
            'featured_section' => $this->featuredBanner($homeSections->get('featured_banner')),
            'promo_countdown_banner' => $this->featuredBanner($homeSections->get('featured_banner')),
            'homepage_stats' => $homepageStats,
            'page_sections' => $this->pageSections($homeSections),
            'finance_steps' => $this->financeSteps($data['financeSteps'] ?? collect()),
            'budget_ranges' => $this->budgetRanges($data['budgetRanges'] ?? collect()),
            'promo_cards' => $this->promoCards($data['promoCards'] ?? collect()),
            'promo_banners' => $this->promoBanners($data['promoBanners'] ?? collect()),
        ];
    }

    /** @return array<int, Car> */
    private function offerCars(Collection $offers): array
    {
        return $offers
            ->flatMap(fn (Offer $offer) => $offer->cars)
            ->unique('id')
            ->values()
            ->all();
    }

    private function heroSlides(Collection $slides): array
    {
        return $slides->map(fn (HeroSlide $slide): array => [
            'id' => $slide->id,
            'title' => $slide->title,
            'subtitle' => $slide->subtitle,
            'description' => $slide->description,
            'image' => $slide->image_desktop,
            'image_desktop' => $slide->image_desktop,
            'image_mobile' => $slide->image_mobile,
            'link' => $this->normalizeStoreUrl($slide->button_url), // kept for backward compatibility with existing consumers
            'button_url' => $this->normalizeStoreUrl($slide->button_url),
            'button_text' => $slide->button_text,
            'badge' => $slide->badge,
            'secondary_button_text' => $slide->secondary_button_text,
            'secondary_button_url' => $this->normalizeStoreUrl($slide->secondary_button_url),
            'stage_car_name' => $slide->stage_car_name,
            'stage_car_tag' => $slide->stage_car_tag,
            'card_subtitle' => $slide->card_subtitle,
            'card_title' => $slide->card_title,
            'card_monthly_price' => $slide->card_monthly_price,
        ])->values()->all();
    }

    private function financeSteps(Collection $steps): array
    {
        return $steps->map(fn (FinanceStep $step): array => [
            'number' => $step->number,
            'title' => $step->title,
            'description' => $step->description,
            'icon' => $step->icon,
        ])->values()->all();
    }

    private function sectionMeta(?HomeSection $section): array
    {
        if (! $section) {
            return ['title' => '', 'subtitle' => '', 'image' => null];
        }

        return [
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'image' => $section->image,
        ];
    }

    private function featuredBanner(?HomeSection $section): ?array
    {
        if (! $section || ! $section->is_active) {
            return null;
        }

        $locale = app()->getLocale();
        $image = $locale === 'en' && $section->background_image
            ? $section->background_image
            : ($section->image ?: $section->background_image);

        return [
            'is_active' => (bool) $section->is_active,
            'title' => $section->title,
            'subtitle' => $section->subtitle,
            'description' => $section->description,
            'badge' => $section->badge,
            'extra_tag' => $section->extra_tag,
            'disclaimer' => $section->disclaimer,
            'countdown_end' => $section->countdown_end?->toIso8601String(),
            'button' => ['text' => $section->button_text, 'url' => $section->button_url],
            'button_text' => $section->button_text,
            'button_url' => $section->button_url,
            'image' => $image,
            'background_image' => $section->background_image,
        ];
    }

    /** @param Collection<string, HomeSection> $homeSections */
    private function pageSections(Collection $homeSections): array
    {
        // 'filter' maps to the 'search' CMS row; every other key matches its HomeSection row directly.
        $keyMap = ['filter' => 'search'] + array_combine(self::TEXT_SECTION_KEYS, self::TEXT_SECTION_KEYS);

        return collect(self::TEXT_SECTION_KEYS)->mapWithKeys(function (string $outputKey) use ($homeSections, $keyMap): array {
            $section = $homeSections->get($keyMap[$outputKey]);

            if (! $section) {
                return [$outputKey => null];
            }

            return [$outputKey => [
                'badge' => $section->badge,
                'title' => $section->title,
                'subtitle' => $section->subtitle,
                'description' => $section->description,
                'button_text' => $section->button_text,
                'button_url' => $section->button_url,
            ]];
        })->all();
    }

    private function budgetRanges(Collection $ranges): array
    {
        return $ranges->map(function (array $entry): array {
            $range = $entry['range'];

            return [
                'label' => $range->label,
                'min' => $range->min,
                'max' => $range->max,
                'cars' => CarMiniResource::collection($entry['cars'])->resolve(),
            ];
        })->values()->all();
    }

    private function promoCards(Collection $cards): array
    {
        return $cards->map(fn (PromoCard $card): array => [
            'id' => $card->id,
            'type' => $card->type,
            'title' => $card->title,
            'subtitle' => str_replace(['84 شهراً', '84 شهرًا', '84 months'], ['60 شهراً', '60 شهرًا', '60 months'], (string) ($card->subtitle ?? '')),
            'image' => $card->image,
            'button_text' => $card->button_text,
            'button_url' => $this->normalizeStoreUrl($card->button_url),
            'badge' => $card->badge,
        ])->values()->all();
    }

    private function promoBanners(Collection $banners): array
    {
        return $banners->map(fn (PromoBanner $banner): array => [
            'id' => $banner->id,
            'title' => $banner->title,
            'subtitle' => $banner->subtitle,
            'description' => $banner->description,
            'image' => $banner->image,
            'button_text' => $banner->button_text,
            'button_url' => $this->normalizeStoreUrl($banner->button_url),
        ])->values()->all();
    }

    private function normalizeStoreUrl(?string $url): ?string
    {
        if (! $url) {
            return $url;
        }

        $trimmed = trim($url);
        if (str_starts_with($trimmed, '/calculator')) {
            return '/finance'.$trimmed;
        }
        if (str_starts_with($trimmed, '/booking')) {
            return '/request-car'.substr($trimmed, strlen('/booking'));
        }

        return $trimmed;
    }
}
