<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\Contracts\ApiResponse;
use App\Http\Api\Response\Builder\ApiResponseBuilder;
use App\Http\Controllers\Api\ApiBaseController;
use App\Http\Controllers\Api\Store\SettingsController;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BudgetRange;
use App\Models\Employee;
use App\Models\Faq;
use App\Models\FinanceStep;
use App\Models\HeroSlide;
use App\Models\HomeSection;
use App\Models\Partner;
use App\Models\PromoBanner;
use App\Models\PromoCard;
use App\Models\Testimonial;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsSubModuleController extends ApiBaseController
{
    public function __construct(
        ApiResponseBuilder $responseBuilder,
        protected ImageOptimizerService $imageOptimizer
    ) {
        parent::__construct($responseBuilder);
    }

    /**
     * @param  string|array<int, string>  $permissions
     */
    private function authorizePermission(string|array $permissions): void
    {
        /** @var Employee|null $employee */
        $employee = request()->user('employee');
        if (! $employee) {
            abort(403, 'Unauthorized action.');
        }

        if ($employee->isAdmin()) {
            return;
        }

        foreach ((array) $permissions as $permission) {
            if ($employee->checkPermissionTo($permission, 'employee')) {
                return;
            }
        }

        abort(403, 'Unauthorized action.');
    }

    // ==========================================
    // BLOG POSTS & CATEGORIES
    // ==========================================
    public function blogsIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $query = BlogPost::query()->with('categories');
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('title', 'like', "%{$s}%")
                    ->orWhere('meta_keywords', 'like', "%{$s}%");
            });
        }
        $posts = $query->latest()->paginate(20);
        $posts->getCollection()->transform(fn (BlogPost $post) => $this->formatBlogPost($post));

        return $this->respondPaginated($posts, 'Blog posts retrieved');
    }

    public function blogsStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $data = $request->validate([
            'title' => 'required',
            'excerpt' => 'nullable',
            'content' => 'required',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:blog_categories,id',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'tag' => 'nullable|string|max:100',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords' => 'nullable|string|max:1000',
            'thumbnail' => 'nullable|image|max:5120',
            'image' => 'nullable|image|max:5120',
        ]);

        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids'], $data['image']);

        $titleVal = is_array($data['title']) ? ($data['title']['en'] ?? $data['title']['ar'] ?? 'post') : (string) $data['title'];
        $data['slug'] = Str::slug($titleVal.'-'.uniqid());
        $data['employee_id'] = $request->user('employee')?->id;

        if (! empty($data['is_published'])) {
            $data['published_at'] = now();
        }

        $file = $request->file('thumbnail') ?? $request->file('image');
        if ($file) {
            $data['thumbnail'] = $this->imageOptimizer->storeAndOptimize(
                $file,
                'blogs',
                ['maxWidth' => 1200, 'quality' => 82]
            );
        }

        $post = BlogPost::create($data);
        if (! empty($categoryIds)) {
            $post->categories()->sync($categoryIds);
        }
        $post->load('categories');

        return $this->respondCreated($this->formatBlogPost($post), 'Blog post created');
    }

    public function blogsUpdate(Request $request, BlogPost $post): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $data = $request->validate([
            'title' => 'sometimes',
            'excerpt' => 'nullable',
            'content' => 'sometimes',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'exists:blog_categories,id',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'tag' => 'nullable|string|max:100',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords' => 'nullable|string|max:1000',
            'thumbnail' => 'nullable|image|max:5120',
            'image' => 'nullable|image|max:5120',
        ]);

        $hasCategories = array_key_exists('category_ids', $data);
        $categoryIds = $data['category_ids'] ?? [];
        unset($data['category_ids'], $data['image']);

        if (! empty($data['is_published']) && ! $post->published_at) {
            $data['published_at'] = now();
        }

        $file = $request->file('thumbnail') ?? $request->file('image');
        if ($file) {
            $data['thumbnail'] = $this->imageOptimizer->storeAndOptimize(
                $file,
                'blogs',
                ['maxWidth' => 1200, 'quality' => 82]
            );
        }

        $post->update($data);
        if ($hasCategories) {
            $post->categories()->sync($categoryIds);
        }
        $post->load('categories');

        return $this->respondSuccess($this->formatBlogPost($post), 'Blog post updated');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatBlogPost(BlogPost $post): array
    {
        $arr = $post->toArray();
        $arr['title_translations'] = $post->getTranslations('title');
        $arr['excerpt_translations'] = $post->getTranslations('excerpt');
        $arr['content_translations'] = $post->getTranslations('content');
        $arr['category_ids'] = $post->categories->pluck('id')->values()->all();

        return $arr;
    }

    public function blogsDestroy(BlogPost $post): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $post->delete();

        return $this->respondSuccess(null, 'Blog post deleted');
    }

    public function blogCategoriesIndex(): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        return $this->respondSuccess(BlogCategory::withCount('posts')->get(), 'Blog categories retrieved');
    }

    public function blogCategoriesStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $data = $request->validate(['name' => 'required']);
        $nameVal = is_array($data['name']) ? ($data['name']['en'] ?? $data['name']['ar'] ?? 'cat') : (string) $data['name'];
        $data['slug'] = Str::slug($nameVal.'-'.uniqid());
        $cat = BlogCategory::create($data);

        return $this->respondCreated($cat, 'Blog category created');
    }

    public function blogCategoriesDestroy(BlogCategory $category): ApiResponse
    {
        $this->authorizePermission('manage-blog');

        $category->delete();

        return $this->respondSuccess(null, 'Blog category deleted');
    }

    // ==========================================
    // PARTNERS & TESTIMONIALS & FAQS
    // ==========================================
    public function partnersIndex(): ApiResponse
    {
        $this->authorizePermission('manage-partners');

        return $this->respondSuccess(Partner::orderBy('sort_order')->get(), 'Partners retrieved');
    }

    public function partnersStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-partners');

        $data = $request->validate([
            'name' => 'required|string',
            'image' => 'required|image|max:5120',
            'link' => 'nullable|string',
            'sort_order' => 'nullable|integer',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $this->imageOptimizer->storeAndOptimize(
                $request->file('image'),
                'partners',
                ['maxWidth' => 600, 'quality' => 85]
            );
        }

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $partner = Partner::create($data);

        return $this->respondCreated($partner, 'Partner created');
    }

    public function partnersDestroy(Partner $partner): ApiResponse
    {
        $this->authorizePermission('manage-partners');

        $partner->delete();

        return $this->respondSuccess(null, 'Partner deleted');
    }

    public function testimonialsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-testimonials');

        return $this->respondSuccess(Testimonial::orderBy('sort_order')->latest()->get(), 'Testimonials retrieved');
    }

    public function testimonialsStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-testimonials');

        $data = $request->validate([
            'name' => 'required|string',
            'content' => 'required|string',
            'rating' => 'nullable|integer|min:1|max:5',
            'is_active' => 'boolean',
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $testimonial = Testimonial::create($data);

        return $this->respondCreated($testimonial, 'Testimonial created');
    }

    public function testimonialsDestroy(Testimonial $testimonial): ApiResponse
    {
        $this->authorizePermission('manage-testimonials');

        $testimonial->delete();

        return $this->respondSuccess(null, 'Testimonial deleted');
    }

    public function faqsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-faqs');

        return $this->respondSuccess(Faq::orderBy('sort_order')->get(), 'FAQs retrieved');
    }

    public function faqsStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-faqs');

        $data = $request->validate([
            'question' => 'required',
            'answer' => 'required',
            'is_active' => 'boolean',
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $faq = Faq::create($data);

        return $this->respondCreated($faq, 'FAQ created');
    }

    public function faqsDestroy(Faq $faq): ApiResponse
    {
        $this->authorizePermission('manage-faqs');

        $faq->delete();

        return $this->respondSuccess(null, 'FAQ deleted');
    }

    // ==========================================
    // HERO SLIDES & PROMO
    // ==========================================
    public function heroSlidesIndex(): ApiResponse
    {
        $this->authorizePermission('manage-hero-slides');

        $slides = HeroSlide::orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HeroSlide $slide): array => $this->formatHeroSlide($slide));

        return $this->respondSuccess($slides, 'Hero slides retrieved');
    }

    public function heroSlidesStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-hero-slides');

        $slide = $this->saveHeroSlide($request);

        return $this->respondCreated($this->formatHeroSlide($slide), 'Hero slide created');
    }

    public function heroSlidesUpdate(Request $request, HeroSlide $slide): ApiResponse
    {
        $this->authorizePermission('manage-hero-slides');

        $updated = $this->saveHeroSlide($request, $slide);

        return $this->respondSuccess($this->formatHeroSlide($updated), 'Hero slide updated');
    }

    public function heroSlidesDestroy(HeroSlide $slide): ApiResponse
    {
        $this->authorizePermission('manage-hero-slides');

        foreach (['image_desktop', 'image_mobile'] as $col) {
            $raw = $slide->getRawOriginal($col);
            if ($raw && ! str_starts_with($raw, '/') && ! str_starts_with($raw, 'http')) {
                Storage::disk('public')->delete($raw);
            }
        }

        $slide->delete();

        return $this->respondSuccess(null, 'Hero slide deleted');
    }

    private function saveHeroSlide(Request $request, ?HeroSlide $slide = null): HeroSlide
    {
        $isCreate = $slide === null;

        $rules = [
            'title' => 'nullable',
            'subtitle' => 'nullable',
            'description' => 'nullable',
            'badge' => 'nullable',
            'button_text' => 'nullable',
            'button_url' => 'nullable|string|max:255',
            'link' => 'nullable|string|max:255',
            'secondary_button_text' => 'nullable',
            'secondary_button_url' => 'nullable|string|max:255',
            'stage_car_name' => 'nullable',
            'stage_car_tag' => 'nullable',
            'card_subtitle' => 'nullable',
            'card_title' => 'nullable',
            'card_monthly_price' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable',
            'image' => $request->hasFile('image')
                ? 'image|max:10240'
                : 'nullable',
            'image_desktop' => $request->hasFile('image_desktop')
                ? 'image|max:10240'
                : ($isCreate && ! $request->hasFile('image') ? 'required_without:image' : 'nullable'),
            'image_mobile' => $request->hasFile('image_mobile') ? 'image|max:10240' : 'nullable',
        ];

        $data = $request->validate($rules);

        if (! $request->hasFile('image_desktop')) {
            unset($data['image_desktop']);
        }
        if (! $request->hasFile('image_mobile')) {
            unset($data['image_mobile']);
        }

        $desktopFile = $request->file('image_desktop') ?? $request->file('image');
        if ($desktopFile) {
            $rawOld = $slide?->getRawOriginal('image_desktop');
            if ($rawOld && ! str_starts_with($rawOld, '/') && ! str_starts_with($rawOld, 'http')) {
                Storage::disk('public')->delete($rawOld);
            }
            $data['image_desktop'] = $this->imageOptimizer->storeAndOptimize(
                $desktopFile,
                'hero-slides',
                ['maxWidth' => 1920, 'quality' => 82]
            );
        }

        if ($request->hasFile('image_mobile')) {
            $rawOldMobile = $slide?->getRawOriginal('image_mobile');
            if ($rawOldMobile && ! str_starts_with($rawOldMobile, '/') && ! str_starts_with($rawOldMobile, 'http')) {
                Storage::disk('public')->delete($rawOldMobile);
            }
            $data['image_mobile'] = $this->imageOptimizer->storeAndOptimize(
                $request->file('image_mobile'),
                'hero-slides',
                ['maxWidth' => 1080, 'quality' => 82]
            );
        }

        if (empty($data['button_url']) && ! empty($data['link'])) {
            $data['button_url'] = $data['link'];
        }
        unset($data['image'], $data['link']);

        $data['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($slide?->is_active ?? true);

        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        } elseif ($isCreate) {
            $data['sort_order'] = ((int) HeroSlide::max('sort_order')) + 1;
        }

        if ($slide) {
            $slide->update($data);

            return $slide->fresh();
        }

        return HeroSlide::create($data);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatHeroSlide(HeroSlide $slide): array
    {
        return [
            'id' => $slide->id,
            'title' => $slide->title,
            'title_translations' => $slide->getTranslations('title'),
            'subtitle' => $slide->subtitle,
            'subtitle_translations' => $slide->getTranslations('subtitle'),
            'description' => $slide->description,
            'description_translations' => $slide->getTranslations('description'),
            'badge' => $slide->badge,
            'badge_translations' => $slide->getTranslations('badge'),
            'button_text' => $slide->button_text,
            'button_text_translations' => $slide->getTranslations('button_text'),
            'button_url' => $slide->button_url,
            'link' => $slide->button_url,
            'secondary_button_text' => $slide->secondary_button_text,
            'secondary_button_text_translations' => $slide->getTranslations('secondary_button_text'),
            'secondary_button_url' => $slide->secondary_button_url,
            'stage_car_name' => $slide->stage_car_name,
            'stage_car_name_translations' => $slide->getTranslations('stage_car_name'),
            'stage_car_tag' => $slide->stage_car_tag,
            'stage_car_tag_translations' => $slide->getTranslations('stage_car_tag'),
            'card_subtitle' => $slide->card_subtitle,
            'card_subtitle_translations' => $slide->getTranslations('card_subtitle'),
            'card_title' => $slide->card_title,
            'card_title_translations' => $slide->getTranslations('card_title'),
            'card_monthly_price' => $slide->card_monthly_price,
            'image' => $slide->image_desktop,
            'image_desktop' => $slide->image_desktop,
            'image_mobile' => $slide->image_mobile,
            'sort_order' => (int) $slide->sort_order,
            'is_active' => (bool) $slide->is_active,
        ];
    }

    public function promoCardsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-promo-cards');

        return $this->respondSuccess(PromoCard::orderBy('sort_order')->get(), 'Promo cards retrieved');
    }

    public function promoBannersIndex(): ApiResponse
    {
        $this->authorizePermission('manage-promo-banners');

        return $this->respondSuccess(PromoBanner::orderBy('sort_order')->get(), 'Promo banners retrieved');
    }

    public function financeStepsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-finance-steps');

        return $this->respondSuccess(FinanceStep::orderBy('step_number')->get(), 'Finance steps retrieved');
    }

    public function budgetRangesIndex(): ApiResponse
    {
        $this->authorizePermission('manage-budget-ranges');

        return $this->respondSuccess(BudgetRange::orderBy('sort_order')->get(), 'Budget ranges retrieved');
    }

    public function homeSectionsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-home-sections');

        return $this->respondSuccess(HomeSection::all(), 'Home sections retrieved');
    }

    // ==========================================
    // LEGAL PAGES (PRIVACY POLICY & TERMS)
    // ==========================================
    public function legalPagesIndex(): ApiResponse
    {
        $this->authorizePermission(['manage-settings', 'manage-designs', 'manage-home-sections']);

        $privacySetting = Setting::where('key', 'page_privacy_policy')->first();
        $termsSetting = Setting::where('key', 'page_terms_conditions')->first();

        $privacy = $privacySetting?->value ?: SettingsController::defaultLegalData('privacy');
        $terms = $termsSetting?->value ?: SettingsController::defaultLegalData('terms');

        return $this->respondSuccess([
            'privacy' => [
                'slug' => 'privacy',
                'key' => 'page_privacy_policy',
                'title' => $privacy['title'] ?? ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
                'content' => $privacy['content'] ?? ['ar' => '', 'en' => ''],
                'updated_at' => $privacy['updated_at'] ?? $privacySetting?->updated_at?->toISOString() ?? now()->toISOString(),
            ],
            'terms' => [
                'slug' => 'terms',
                'key' => 'page_terms_conditions',
                'title' => $terms['title'] ?? ['ar' => 'الشروط والأحكام', 'en' => 'Terms & Conditions'],
                'content' => $terms['content'] ?? ['ar' => '', 'en' => ''],
                'updated_at' => $terms['updated_at'] ?? $termsSetting?->updated_at?->toISOString() ?? now()->toISOString(),
            ],
        ], 'Legal pages retrieved');
    }

    public function legalPagesShow(string $slug): ApiResponse
    {
        $this->authorizePermission(['manage-settings', 'manage-designs', 'manage-home-sections']);

        $normalized = match (str_replace('_', '-', strtolower($slug))) {
            'terms', 'terms-conditions', 'terms-and-conditions', 'terms-of-service' => 'terms',
            default => 'privacy',
        };

        $key = $normalized === 'terms' ? 'page_terms_conditions' : 'page_privacy_policy';
        $setting = Setting::where('key', $key)->first();
        $data = $setting?->value;

        if (! is_array($data) || empty($data['content'])) {
            $data = SettingsController::defaultLegalData($normalized);
        }

        return $this->respondSuccess([
            'slug' => $normalized,
            'key' => $key,
            'title' => $data['title'] ?? ($normalized === 'terms' ? ['ar' => 'الشروط والأحكام', 'en' => 'Terms & Conditions'] : ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy']),
            'content' => $data['content'] ?? ['ar' => '', 'en' => ''],
            'updated_at' => $data['updated_at'] ?? $setting?->updated_at?->toISOString() ?? now()->toISOString(),
        ], 'Legal page retrieved');
    }

    public function legalPagesUpdate(Request $request, string $slug): ApiResponse
    {
        $this->authorizePermission(['manage-settings', 'manage-designs', 'manage-home-sections']);

        $normalized = match (str_replace('_', '-', strtolower($slug))) {
            'terms', 'terms-conditions', 'terms-and-conditions', 'terms-of-service' => 'terms',
            default => 'privacy',
        };

        $key = $normalized === 'terms' ? 'page_terms_conditions' : 'page_privacy_policy';

        $data = $request->validate([
            'title' => 'required',
            'content' => 'required',
        ]);

        $title = is_array($data['title']) ? $data['title'] : ['ar' => $data['title'], 'en' => $data['title']];
        $content = is_array($data['content']) ? $data['content'] : ['ar' => $data['content'], 'en' => $data['content']];

        $payload = [
            'title' => $title,
            'content' => $content,
            'updated_at' => now()->toISOString(),
        ];

        Setting::updateOrCreate(['key' => $key], ['value' => $payload]);

        Cache::forget('store.legal.'.$normalized);
        Cache::forget('store.legal.privacy');
        Cache::forget('store.legal.terms');

        return $this->respondSuccess([
            'slug' => $normalized,
            'key' => $key,
            'title' => $title,
            'content' => $content,
            'updated_at' => $payload['updated_at'],
        ], 'Legal page updated successfully');
    }
}
