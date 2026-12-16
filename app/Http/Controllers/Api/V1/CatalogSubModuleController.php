<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Api\Contracts\ApiResponse;
use App\Http\Api\Response\Builder\ApiResponseBuilder;
use App\Http\Controllers\Api\ApiBaseController;
use App\Models\Brand;
use App\Models\BrandType;
use App\Models\CarCategory;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\Employee;
use App\Models\Feature;
use App\Models\Offer;
use App\Models\SafetyFeature;
use App\Models\Specification;
use App\Services\Cache\HomeCacheService;
use App\Services\Cache\OfferCacheService;
use App\Services\ImageOptimizerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogSubModuleController extends ApiBaseController
{
    public function __construct(
        ApiResponseBuilder $responseBuilder,
        protected ImageOptimizerService $imageOptimizer
    ) {
        parent::__construct($responseBuilder);
    }

    private function authorizePermission(string $permission): void
    {
        /** @var Employee|null $employee */
        $employee = request()->user('employee');
        if (! $employee || (! $employee->isAdmin() && ! $employee->checkPermissionTo($permission, 'employee'))) {
            abort(403, 'Unauthorized action.');
        }
    }

    // ==========================================
    // CAR MODELS
    // ==========================================
    public function modelsIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-cars');

        $query = CarModel::query()->with('brand')->withCount('cars');

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->input('brand_id'));
        }
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$s}%");
        }

        $models = $query->latest()->paginate(20);

        return $this->respondPaginated($models, 'Car models retrieved');
    }

    public function modelsStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-cars');

        $data = $request->validate([
            'brand_id' => 'required|exists:brands,id',
            'name' => 'required',
            'is_active' => 'boolean',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        $model = CarModel::create($data);

        return $this->respondCreated($model->load('brand'), 'Car model created');
    }

    public function modelsUpdate(Request $request, CarModel $model): ApiResponse
    {
        $this->authorizePermission('manage-cars');

        $data = $request->validate([
            'brand_id' => 'sometimes|exists:brands,id',
            'name' => 'sometimes',
            'is_active' => 'boolean',
        ]);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        $model->update($data);

        return $this->respondSuccess($model->load('brand'), 'Car model updated');
    }

    public function modelsDestroy(CarModel $model): ApiResponse
    {
        $this->authorizePermission('manage-cars');

        if ($model->cars()->exists()) {
            return $this->respondError('لا يمكن حذف الموديل: مرتبط بسيارات مسجلة', 422);
        }
        $model->delete();

        return $this->respondSuccess(null, 'Car model deleted');
    }

    // ==========================================
    // BRAND TYPES
    // ==========================================
    public function brandTypesIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-brand-types');

        $query = BrandType::query()->withCount('brands');
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$s}%");
        }
        $types = $query->orderBy('sort_order')->latest()->paginate(20);

        return $this->respondPaginated($types, 'Brand types retrieved');
    }

    public function brandTypesStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-brand-types');

        $data = $request->validate([
            'name' => 'required',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        $nameVal = is_array($data['name']) ? ($data['name']['en'] ?? $data['name']['ar'] ?? 'type') : (string) $data['name'];
        $data['slug'] = Str::slug($nameVal.'-'.uniqid());
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $type = BrandType::create($data);

        return $this->respondCreated($type, 'Brand type created');
    }

    public function brandTypesUpdate(Request $request, BrandType $brandType): ApiResponse
    {
        $this->authorizePermission('manage-brand-types');

        $data = $request->validate([
            'name' => 'sometimes',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }
        $brandType->update($data);

        return $this->respondSuccess($brandType, 'Brand type updated');
    }

    public function brandTypesDestroy(BrandType $brandType): ApiResponse
    {
        $this->authorizePermission('manage-brand-types');

        if ($brandType->brands()->exists()) {
            return $this->respondError('لا يمكن حذف نوع الماركة: مرتبط بماركات مسجلة', 422);
        }
        $brandType->delete();

        return $this->respondSuccess(null, 'Brand type deleted');
    }

    // ==========================================
    // CAR CATEGORIES
    // ==========================================
    public function categoriesIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-car-categories');

        $query = CarCategory::query()->withCount('cars');
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$s}%");
        }
        $categories = $query->orderBy('sort_order')->latest()->paginate(20);

        return $this->respondPaginated($categories, 'Categories retrieved');
    }

    public function categoriesStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-car-categories');

        $data = $request->validate([
            'name' => 'required',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        $nameVal = is_array($data['name']) ? ($data['name']['en'] ?? $data['name']['ar'] ?? 'cat') : (string) $data['name'];
        $data['slug'] = Str::slug($nameVal.'-'.uniqid());
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $category = CarCategory::create($data);

        return $this->respondCreated($category, 'Category created');
    }

    public function categoriesUpdate(Request $request, CarCategory $category): ApiResponse
    {
        $this->authorizePermission('manage-car-categories');

        $data = $request->validate([
            'name' => 'sometimes',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }
        $category->update($data);

        return $this->respondSuccess($category, 'Category updated');
    }

    public function categoriesDestroy(CarCategory $category): ApiResponse
    {
        $this->authorizePermission('manage-car-categories');

        if ($category->cars()->exists()) {
            return $this->respondError('لا يمكن حذف التصنيف: مرتبط بسيارات مسجلة', 422);
        }
        $category->delete();

        return $this->respondSuccess(null, 'Category deleted');
    }

    // ==========================================
    // CAR TYPES
    // ==========================================
    public function carTypesIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-car-types');

        $query = CarType::query();
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('name', 'like', "%{$s}%");
        }
        $types = $query->orderBy('sort_order')->latest()->paginate(20);

        return $this->respondPaginated($types, 'Car types retrieved');
    }

    public function carTypesStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-car-types');

        $data = $request->validate([
            'name' => 'required',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        $nameVal = is_array($data['name']) ? ($data['name']['en'] ?? $data['name']['ar'] ?? 'type') : (string) $data['name'];
        $data['slug'] = Str::slug($nameVal.'-'.uniqid());
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $type = CarType::create($data);

        return $this->respondCreated($type, 'Car type created');
    }

    public function carTypesUpdate(Request $request, CarType $carType): ApiResponse
    {
        $this->authorizePermission('manage-car-types');

        $data = $request->validate([
            'name' => 'sometimes',
            'sort_order' => 'nullable|integer',
            'is_active' => 'boolean',
        ]);
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }
        if (array_key_exists('sort_order', $data)) {
            $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        }
        $carType->update($data);

        return $this->respondSuccess($carType, 'Car type updated');
    }

    public function carTypesDestroy(CarType $carType): ApiResponse
    {
        $this->authorizePermission('manage-car-types');

        $carType->delete();

        return $this->respondSuccess(null, 'Car type deleted');
    }

    // ==========================================
    // SPECIFICATIONS, FEATURES, SAFETY
    // ==========================================
    public function specsIndex(): ApiResponse
    {
        $this->authorizePermission('manage-specifications');

        return $this->respondSuccess(Specification::latest()->get(), 'Specifications retrieved');
    }

    public function specsStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-specifications');

        $data = $request->validate([
            'name' => 'required',
            'icon' => 'nullable|string',
        ]);
        $spec = Specification::create($data);

        return $this->respondCreated($spec, 'Specification created');
    }

    public function specsUpdate(Request $request, Specification $spec): ApiResponse
    {
        $this->authorizePermission('manage-specifications');

        $data = $request->validate([
            'name' => 'sometimes',
            'icon' => 'nullable|string',
        ]);
        $spec->update($data);

        return $this->respondSuccess($spec, 'Specification updated');
    }

    public function specsDestroy(Specification $spec): ApiResponse
    {
        $this->authorizePermission('manage-specifications');

        $spec->delete();

        return $this->respondSuccess(null, 'Specification deleted');
    }

    public function featuresIndex(): ApiResponse
    {
        $this->authorizePermission('manage-features');

        return $this->respondSuccess(Feature::latest()->get(), 'Features retrieved');
    }

    public function featuresStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-features');

        $data = $request->validate([
            'name' => 'required',
            'icon' => 'nullable|string',
        ]);
        $feature = Feature::create($data);

        return $this->respondCreated($feature, 'Feature created');
    }

    public function featuresUpdate(Request $request, Feature $feature): ApiResponse
    {
        $this->authorizePermission('manage-features');

        $data = $request->validate([
            'name' => 'sometimes',
            'icon' => 'nullable|string',
        ]);
        $feature->update($data);

        return $this->respondSuccess($feature, 'Feature updated');
    }

    public function featuresDestroy(Feature $feature): ApiResponse
    {
        $this->authorizePermission('manage-features');

        $feature->delete();

        return $this->respondSuccess(null, 'Feature deleted');
    }

    public function safetyIndex(): ApiResponse
    {
        $this->authorizePermission('manage-safety-features');

        return $this->respondSuccess(SafetyFeature::latest()->get(), 'Safety features retrieved');
    }

    public function safetyStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-safety-features');

        $data = $request->validate([
            'name' => 'required',
            'icon' => 'nullable|string',
        ]);
        $safety = SafetyFeature::create($data);

        return $this->respondCreated($safety, 'Safety feature created');
    }

    public function safetyUpdate(Request $request, SafetyFeature $safety): ApiResponse
    {
        $this->authorizePermission('manage-safety-features');

        $data = $request->validate([
            'name' => 'sometimes',
            'icon' => 'nullable|string',
        ]);
        $safety->update($data);

        return $this->respondSuccess($safety, 'Safety feature updated');
    }

    public function safetyDestroy(SafetyFeature $safety): ApiResponse
    {
        $this->authorizePermission('manage-safety-features');

        $safety->delete();

        return $this->respondSuccess(null, 'Safety feature deleted');
    }

    // ==========================================
    // OFFERS
    // ==========================================
    public function offersIndex(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-offers');

        $query = Offer::query()->with(['car.brand', 'cars.brand']);
        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where('title', 'like', "%{$s}%");
        }
        $offers = $query->latest()->paginate((int) $request->input('per_page', 20));
        $offers->setCollection($offers->getCollection()->map(fn (Offer $offer): array => $this->formatOffer($offer)));

        return $this->respondPaginated($offers, 'Offers retrieved');
    }

    public function offersStore(Request $request): ApiResponse
    {
        $this->authorizePermission('manage-offers');

        $data = $request->validate($this->offerValidationRules($request, isCreate: true));
        $carIds = $this->extractOfferCarIds($request);

        unset($data['car_ids'], $data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->imageOptimizer->storeAndOptimize(
                $request->file('image'),
                'offers',
                ['maxWidth' => 1200, 'quality' => 82]
            );
        }

        if (! empty($data['ends_at']) && is_string($data['ends_at']) && strlen(trim($data['ends_at'])) === 10) {
            $data['ends_at'] = Carbon::parse($data['ends_at'])->endOfDay();
        }

        $data['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $data['car_id'] = $carIds[0] ?? null;

        $offer = Offer::create($data);
        $offer->cars()->sync($carIds);
        $this->forgetOfferCaches();

        return $this->respondCreated($this->formatOffer($offer->load(['car.brand', 'cars.brand'])), 'Offer created');
    }

    public function offersUpdate(Request $request, Offer $offer): ApiResponse
    {
        $this->authorizePermission('manage-offers');

        $data = $request->validate($this->offerValidationRules($request, isCreate: false));
        $shouldSyncCars = $request->has('car_ids') || $request->boolean('sync_cars') || $request->has('car_id');
        $carIds = $this->extractOfferCarIds($request);

        unset($data['car_ids'], $data['image']);

        if ($request->hasFile('image')) {
            $data['image'] = $this->imageOptimizer->storeAndOptimize(
                $request->file('image'),
                'offers',
                ['maxWidth' => 1200, 'quality' => 82]
            );
        }

        if (! empty($data['ends_at']) && is_string($data['ends_at']) && strlen(trim($data['ends_at'])) === 10) {
            $data['ends_at'] = Carbon::parse($data['ends_at'])->endOfDay();
        }

        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        } else {
            unset($data['is_active']);
        }

        if ($shouldSyncCars) {
            $data['car_id'] = $carIds[0] ?? null;
        }

        $offer->update($data);

        if ($shouldSyncCars) {
            $offer->cars()->sync($carIds);
        }

        $this->forgetOfferCaches();

        return $this->respondSuccess($this->formatOffer($offer->fresh(['car.brand', 'cars.brand'])), 'Offer updated');
    }

    public function offersDestroy(Offer $offer): ApiResponse
    {
        $this->authorizePermission('manage-offers');

        $offer->delete();
        $this->forgetOfferCaches();

        return $this->respondSuccess(null, 'Offer deleted');
    }

    /**
     * @return array<string, mixed>
     */
    private function offerValidationRules(Request $request, bool $isCreate): array
    {
        return [
            'title' => $isCreate ? 'required' : 'sometimes',
            'description' => 'nullable',
            'tag' => 'nullable|string|in:popular,exclusive,new,limited',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'special_price' => 'nullable|numeric|min:0',
            'special_installment' => 'nullable|numeric|min:0',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'is_active' => 'nullable',
            'car_id' => 'nullable|integer|exists:cars,id',
            'car_ids' => 'nullable|array',
            'car_ids.*' => 'integer|exists:cars,id',
            'image' => $request->hasFile('image') ? 'image|max:10240' : 'nullable',
        ];
    }

    /**
     * @return array<int, int>
     */
    private function extractOfferCarIds(Request $request): array
    {
        if ($request->has('car_ids')) {
            return collect((array) $request->input('car_ids', []))
                ->filter(fn ($id): bool => is_numeric($id) && (int) $id > 0)
                ->map(fn ($id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        if ($request->filled('car_id')) {
            return [(int) $request->input('car_id')];
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatOffer(Offer $offer): array
    {
        $linkedCars = $offer->cars->values();
        if ($offer->car && ! $linkedCars->contains('id', $offer->car->id)) {
            $linkedCars->prepend($offer->car);
        }

        return [
            'id' => $offer->id,
            'car_id' => $offer->car_id ?? $linkedCars->first()?->id,
            'car_ids' => $linkedCars->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
            'cars_count' => $linkedCars->count(),
            'cars_summary' => $linkedCars->map(fn ($car): string => trim(($car->brand?->name ? $car->brand->name.' ' : '').($car->model ?: $car->name).' ('.$car->year.')'))->values()->all(),
            'title' => $offer->title,
            'title_translations' => $offer->getTranslations('title'),
            'description' => $offer->description,
            'description_translations' => $offer->getTranslations('description'),
            'tag' => $offer->tag,
            'discount_percent' => $offer->discount_percent,
            'special_price' => $offer->special_price,
            'special_installment' => $offer->special_installment,
            'starts_at' => $offer->starts_at?->format('Y-m-d'),
            'ends_at' => $offer->ends_at?->format('Y-m-d'),
            'is_active' => (bool) $offer->is_active,
            'image' => $offer->image,
        ];
    }

    private function forgetOfferCaches(): void
    {
        app(OfferCacheService::class)->forgetOffers();
        app(HomeCacheService::class)->forgetHome();
    }
}
